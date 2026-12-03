<?php

	/*
	 * Copyright (c) 2026, SocioLINK SAS.
	 * All rights reserved.
	 *
	 * This source code is proprietary and confidential.
	 * Unauthorized copying, distribution, modification, publication,
	 * or use of this source code, in whole or in part, is strictly prohibited
	 * without the prior written authorization of the copyright owner.
	 *
	 * Author: Xavier KONGOLO <xsompwe@gmail.com>
	 * Creation Date: 03/12/2026 18:01
	 *
	 * Description: Catalogue calculé des entités auditées lisibles : clé = nom court de la classe, doublons refusés, exclusions,
	 *              connexion de stockage.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Catalogue;

	use DH\Auditor\Provider\Doctrine\Configuration;
	use DH\Auditor\Provider\Doctrine\DoctrineProvider;
	use Doctrine\DBAL\Connection;
	use ReflectionClass;

	/**
	 * Catalogue CALCULÉ des entités dont l'historique est lisible : il se déduit de la configuration du provider Doctrine
	 * d'auditor (attribut #[Auditable] et section `entities`), sans liste à tenir à la main. La clé publique est le nom court
	 * de la classe (`Profile`, `Document`).
	 *
	 * Règles :
	 *   - une entité dont l'audit est désactivé, ou exclue par `excluded_entities`, n'apparaît pas ;
	 *   - deux entités de même nom court (après exclusions) sont une erreur explicite : la clé serait ambiguë ;
	 *   - toutes les tables d'audit doivent se trouver sur la même connexion (une requête unique les parcourt).
	 *
	 * Le calcul est paresseux : les métadonnées Doctrine ne sont lues qu'à la première utilisation, jamais au démarrage.
	 */
	final class AuditCatalogue {
		/** @var array<string, AuditedEntity>|null Entités par clé publique, null tant que non calculé */
		private ?array $entities = null;

		/** Connexion qui porte les tables d'audit */
		private ?Connection $connection = null;

		/**
		 * @param DoctrineProvider $provider Provider Doctrine d'auditor
		 * @param list<string>     $excluded Entités exclues (nom court ou nom de classe complet)
		 */
		public function __construct(private readonly DoctrineProvider $provider, private readonly array $excluded = []) {}

		/**
		 * Construit les entrées du catalogue à partir des couples classe => table d'audit (logique pure, sans Doctrine).
		 *
		 * @param array<class-string, string> $tables   Table d'audit de chaque classe auditée
		 * @param list<string>                $excluded Exclusions (nom court ou nom de classe complet)
		 *
		 * @return array<string, AuditedEntity> Entités par clé publique, triées par clé
		 *
		 * @throws AuditCatalogueException si deux classes restantes ont le même nom court
		 */
		public static function build(array $tables, array $excluded = []): array {
			$entities = [];

			foreach ($tables as $class => $table) {
				$key = new ReflectionClass($class)->getShortName();

				if (in_array($key, $excluded, true) || in_array($class, $excluded, true)) {
					continue;
				}

				if (isset($entities[$key])) {
					throw new AuditCatalogueException(sprintf(
						'Deux entités auditées portent le nom court « %s » : %s et %s. La clé publique serait ambiguë ; excluez-en une avec sociolink_audit.excluded_entities (nom complet de la classe) ou renommez-la.',
						$key,
						$entities[$key]->class,
						$class,
					));
				}

				$entities[$key] = new AuditedEntity($key, $class, $table);
			}

			ksort($entities);

			return $entities;
		}

		/**
		 * @return array<string, AuditedEntity> Entités lisibles par clé publique
		 *
		 * @throws AuditCatalogueException
		 */
		public function entities(): array {
			return $this->entities ??= $this->compute();
		}

		/**
		 * @return list<string> Clés publiques
		 */
		public function keys(): array {
			return array_keys($this->entities());
		}

		/**
		 * @param string $key Clé publique (sensible à la casse)
		 */
		public function find(string $key): ?AuditedEntity {
			return $this->entities()[$key] ?? null;
		}

		/**
		 * Connexion DBAL qui porte les tables d'audit.
		 *
		 * @throws AuditCatalogueException
		 */
		public function connection(): Connection {
			$this->entities();

			return $this->connection ?? throw new AuditCatalogueException('Aucune entité auditée : il n\'y a pas de connexion de stockage des audits.');
		}

		/**
		 * Fuseau horaire dans lequel auditor écrit `created_at` (réglage `dh_auditor.timezone`).
		 */
		public function timezone(): string {
			return $this->provider->getAuditor()->getConfiguration()->timezone;
		}

		/**
		 * Lit les entités auditées dans le provider d'auditor et vérifie les règles du catalogue.
		 *
		 * @return array<string, AuditedEntity>
		 */
		private function compute(): array {
			$configuration = $this->provider->getConfiguration();
			\assert($configuration instanceof Configuration);

			$tables = [];
			$connections = [];

			foreach ($configuration->getEntities() as $class => $options) {
				$table = $options['computed_audit_table_name'] ?? null;

				/* Désactivée, ou non gérée par un EntityManager d'audit (table jamais calculée) : rien à lire */
				if (($options['enabled'] ?? true) !== true || !is_string($table) || !class_exists($class)) {
					continue;
				}

				$tables[$class] = $table;
				$connections[$class] = $this->provider->getStorageServiceForEntity($class)->getEntityManager()->getConnection();
			}

			$entities = self::build($tables, $this->excluded);

			/* Une seule connexion : la requête qui parcourt toutes les tables est un UNION, impossible entre deux bases */
			foreach ($entities as $entity) {
				$this->connection ??= $connections[$entity->class];

				if ($connections[$entity->class] !== $this->connection) {
					throw new AuditCatalogueException(sprintf('Les audits de %s et de %s sont stockés sur deux connexions différentes : le bundle ne gère qu\'une connexion de stockage.', $entity->class, array_first($entities)->class));
				}
			}

			return $entities;
		}
	}
