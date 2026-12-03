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
	 * Creation Date: 03/12/2026 18:03
	 *
	 * Description: State provider de la ressource AuditEntry : entrée unique, transaction et recherche paginées, du plus récent au
	 *              plus ancien.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\State;

	use ApiPlatform\Metadata\Operation;
	use ApiPlatform\State\Pagination\Pagination;
	use ApiPlatform\State\Pagination\TraversablePaginator;
	use ApiPlatform\State\ProviderInterface;
	use ArrayIterator;
	use SocioLink\AuditBundle\ApiResource\AuditEntry;
	use SocioLink\AuditBundle\Catalogue\AuditCatalogue;
	use SocioLink\AuditBundle\Query\AuditCriteria;
	use SocioLink\AuditBundle\Query\AuditCriteriaFactory;
	use SocioLink\AuditBundle\Reader\AuditReader;
	use Symfony\Component\HttpFoundation\Request;
	use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
	use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

	/**
	 * State provider de la ressource AuditEntry. Aiguille par nom d'opération :
	 *   - sociolink_audit_get         → une entrée par son identifiant « Entité-numéro » ;
	 *   - sociolink_audit_transaction → les entrées d'une transaction (paginées) ;
	 *   - sociolink_audit_list        → recherche par entité, objet, auteur, nature et période (paginée).
	 *
	 * L'accès (rôle) n'est PAS contrôlé ici : l'attribut `security` posé sur chaque opération par
	 * AuditResourceMetadataFactory est évalué par API Platform avant ce provider.
	 *
	 * @implements ProviderInterface<AuditEntry>
	 */
	final readonly class AuditEntryProvider implements ProviderInterface {
		/** Identifiant d'une entrée : « clé d'entité-numéro » (le tiret n'existe pas dans un nom court de classe, donc la coupure est sans ambiguïté) */
		private const string ID_PATTERN = '/^([A-Za-z][A-Za-z0-9_]*)-([1-9]\d{0,17})$/';

		/**
		 * @param AuditReader          $reader     Lecture des tables d'audit
		 * @param AuditCatalogue       $catalogue  Entités lisibles
		 * @param AuditCriteriaFactory $criteria   Validation des paramètres
		 * @param AuditEntryFactory    $factory    Conversion en ressource
		 * @param Pagination           $pagination Page et taille demandées
		 */
		public function __construct(
			private AuditReader $reader,
			private AuditCatalogue $catalogue,
			private AuditCriteriaFactory $criteria,
			private AuditEntryFactory $factory,
			private Pagination $pagination,
		) {}

		/**
		 * @param Operation            $operation    Opération API Platform
		 * @param array<string, mixed> $uriVariables Variables de l'URL (id, hash)
		 * @param array<string, mixed> $context      Contexte de la requête
		 *
		 * @return AuditEntry|TraversablePaginator<AuditEntry>
		 *
		 * @throws UnprocessableEntityHttpException paramètre invalide (422)
		 * @throws NotFoundHttpException            entrée ou transaction introuvable (404)
		 */
		public function provide(Operation $operation, array $uriVariables = [], array $context = []): object {
			if ($operation->getName() === AuditEntry::OPERATION_GET) {
				return $this->entry((string)($uriVariables['id'] ?? ''));
			}

			$request = $context['request'] ?? null;
			/** @var array<string, mixed> $query */
			$query = $request instanceof Request ? $request->query->all() : ($context['filters'] ?? []);
			$this->criteria->assertPagination($query);

			if ($operation->getName() === AuditEntry::OPERATION_TRANSACTION) {
				return $this->page($operation, $context, $this->criteria->fromTransaction((string)($uriVariables['hash'] ?? '')), true);
			}

			return $this->page($operation, $context, $this->criteria->fromQuery($query), false);
		}

		/**
		 * Une entrée par son identifiant public.
		 *
		 * @throws UnprocessableEntityHttpException identifiant mal formé
		 * @throws NotFoundHttpException            entité hors catalogue ou entrée inexistante
		 */
		private function entry(string $id): AuditEntry {
			if (preg_match(self::ID_PATTERN, $id, $matches) !== 1) {
				throw new UnprocessableEntityHttpException('id : l\'identifiant d\'une entrée d\'audit a la forme « Entité-numéro » (ex. Profile-42).');
			}

			$entity = $this->catalogue->find($matches[1]);
			$record = $entity === null ? null : $this->reader->find($entity, (int)$matches[2]);

			return $record === null ? throw new NotFoundHttpException('Entrée d\'audit introuvable.') : $this->factory->create($record);
		}

		/**
		 * Une page de résultats, du plus récent au plus ancien.
		 *
		 * @param array<string, mixed> $context      Contexte API Platform (pagination)
		 * @param bool                 $notFoundIfNone 404 quand rien ne correspond (transaction) au lieu d'une liste vide
		 *
		 * @return TraversablePaginator<AuditEntry>
		 */
		private function page(Operation $operation, array $context, AuditCriteria $criteria, bool $notFoundIfNone): TraversablePaginator {
			[$page, , $perPage] = $this->pagination->getPagination($operation, $context);
			/* itemsPerPage=0 est refusé en amont ; ce plancher protège d'une division par zéro si la configuration le permettait */
			$perPage = max(1, $perPage);

			$result = $this->reader->search($criteria, $page, $perPage);

			if ($notFoundIfNone && $result->total === 0) {
				throw new NotFoundHttpException('Aucune entrée d\'audit pour cette transaction.');
			}

			return new TraversablePaginator(new ArrayIterator(array_map($this->factory->create(...), $result->records)), $page, $perPage, $result->total);
		}
	}
