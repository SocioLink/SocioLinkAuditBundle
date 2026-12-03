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
	 * Description: Lecture des tables d'audit par un UNION ALL paginé (tri, décompte et pagination corrects sur toutes les tables),
	 *              en deux temps.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Reader;

	use DateTimeImmutable;
	use DateTimeZone;
	use DH\Auditor\Model\Entry;
	use Doctrine\DBAL\ArrayParameterType;
	use SocioLink\AuditBundle\Catalogue\AuditCatalogue;
	use SocioLink\AuditBundle\Catalogue\AuditedEntity;
	use SocioLink\AuditBundle\Query\AuditCriteria;

	/**
	 * Lit les tables d'audit d'auditor par une requête unique, qu'elle porte sur une table ou sur toutes (modifications d'un
	 * auteur, transaction) : un UNION ALL des tables concernées donne un tri, un décompte et une pagination corrects sur
	 * l'ensemble, ce qu'une lecture table par table ne peut pas faire.
	 *
	 * Deux temps, pour ne pas trier des colonnes JSON volumineuses :
	 *   1. l'UNION ne porte que (clé, id, date) : tri du plus récent au plus ancien, puis LIMIT/OFFSET ;
	 *   2. les lignes complètes de la page sont relues table par table, par identifiants.
	 * Tous les critères sont des paramètres liés ; seuls les noms de table, issus d'auditor, et les clés publiques, validées
	 * par le catalogue, entrent dans le SQL.
	 */
	final readonly class AuditReader {
		/** Format de date des tables d'audit */
		private const string DATE_FORMAT = 'Y-m-d H:i:s.u';

		/** @param AuditCatalogue $catalogue Entités lisibles et connexion de stockage */
		public function __construct(private AuditCatalogue $catalogue) {}

		/**
		 * Une page de lignes d'audit répondant aux critères, du plus récent au plus ancien (à date égale : clé d'entité
		 * croissante, puis numéro décroissant, pour un ordre stable d'une page à l'autre).
		 *
		 * @param AuditCriteria $criteria Critères validés
		 * @param int           $page     Numéro de page, à partir de 1
		 * @param int           $perPage  Lignes par page, au moins 1
		 */
		public function search(AuditCriteria $criteria, int $page, int $perPage): AuditPage {
			$connection = $this->catalogue->connection();
			$entities = $criteria->entity !== null ? [$criteria->entity] : array_values($this->catalogue->entities());

			if ($entities === []) {
				return new AuditPage([], 0);
			}

			$params = [];
			$branches = [];
			foreach ($entities as $entity) {
				$branches[] = sprintf('SELECT %s AS k, id AS i, created_at AS c FROM %s%s', $connection->quote($entity->key), $entity->table, $this->where($criteria, $params));
			}
			$union = implode(' UNION ALL ', $branches);

			$total = (int)$connection->fetchOne(sprintf('SELECT COUNT(*) FROM (%s) AS audit_count', $union), $params);

			$sql = $connection->getDatabasePlatform()->modifyLimitQuery($union . ' ORDER BY c DESC, k ASC, i DESC', $perPage, ($page - 1) * $perPage);
			/** @var list<array{k: string, i: int|string}> $ids */
			$ids = $connection->fetchAllAssociative($sql, $params);

			return new AuditPage($this->hydrate($ids), $total);
		}

		/**
		 * Une ligne par son numéro dans la table d'audit de l'entité.
		 *
		 * @param AuditedEntity $entity Entité auditée
		 * @param int           $number Numéro de la ligne (colonne `id`)
		 */
		public function find(AuditedEntity $entity, int $number): ?AuditRecord {
			return $this->hydrate([['k' => $entity->key, 'i' => $number]])[0] ?? null;
		}

		/**
		 * Relit les lignes complètes des identifiants donnés, en conservant l'ordre reçu.
		 *
		 * @param list<array{k: string, i: int|string}> $ids Couples (clé d'entité, numéro) dans l'ordre d'affichage
		 *
		 * @return list<AuditRecord>
		 */
		private function hydrate(array $ids): array {
			$connection = $this->catalogue->connection();
			$timezone = new DateTimeZone($this->catalogue->timezone());

			$byEntity = [];
			foreach ($ids as $row) {
				$byEntity[$row['k']][] = (int)$row['i'];
			}

			$rows = [];
			foreach ($byEntity as $key => $numbers) {
				$entity = $this->catalogue->find((string)$key);
				if ($entity === null) {
					continue;
				}

				$found = $connection->fetchAllAssociative(sprintf('SELECT * FROM %s WHERE id IN (?)', $entity->table), [$numbers], [ArrayParameterType::INTEGER]);

				foreach ($found as $data) {
					$data['created_at'] = new DateTimeImmutable((string)$data['created_at'], $timezone);
					$rows[$key . '#' . $data['id']] = new AuditRecord($entity, Entry::fromArray($data));
				}
			}

			$records = [];
			foreach ($ids as $row) {
				$record = $rows[$row['k'] . '#' . $row['i']] ?? null;
				if ($record !== null) {
					$records[] = $record;
				}
			}

			return $records;
		}

		/**
		 * Clause WHERE d'une table ; les valeurs sont ajoutées, dans l'ordre, à $params (paramètres positionnels : un même
		 * nom ne peut pas être réutilisé par chaque branche de l'UNION).
		 *
		 * @param list<mixed> $params Paramètres cumulés de la requête
		 */
		private function where(AuditCriteria $criteria, array &$params): string {
			$conditions = [];

			if ($criteria->objectId !== null) {
				$conditions[] = 'object_id = ?';
				$params[] = $criteria->objectId;
			}

			if ($criteria->author !== null) {
				$conditions[] = 'blame_id = ?';
				$params[] = $criteria->author;
			}

			if ($criteria->transactionHash !== null) {
				$conditions[] = 'transaction_hash = ?';
				$params[] = $criteria->transactionHash;
			}

			if ($criteria->types !== []) {
				$conditions[] = 'type IN (' . implode(', ', array_fill(0, count($criteria->types), '?')) . ')';
				array_push($params, ...$criteria->types);
			}

			$timezone = new DateTimeZone($this->catalogue->timezone());

			if ($criteria->after !== null) {
				$conditions[] = 'created_at >= ?';
				$params[] = $criteria->after->setTimezone($timezone)->format(self::DATE_FORMAT);
			}

			if ($criteria->before !== null) {
				$conditions[] = 'created_at <= ?';
				$params[] = $criteria->before->setTimezone($timezone)->format(self::DATE_FORMAT);
			}

			return $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);
		}
	}
