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
	 * Description: Critères validés d'une recherche d'historique (entité, objet, auteur, transaction, natures, période).
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Query;

	use DateTimeImmutable;
	use SocioLink\AuditBundle\Catalogue\AuditedEntity;

	/**
	 * Critères validés d'une recherche d'historique. Construit uniquement par AuditCriteriaFactory, qui garantit que chaque
	 * valeur est conforme (entité du catalogue, nature connue, bornes cohérentes) : le lecteur n'a plus à se méfier.
	 */
	final readonly class AuditCriteria {
		/**
		 * @param AuditedEntity|null    $entity          Entité ciblée ; null = toutes les tables d'audit du catalogue
		 * @param string|null           $objectId        Identifiant de l'objet audité (nécessite $entity)
		 * @param string|null           $author          Identifiant de l'auteur de la modification
		 * @param string|null           $transactionHash Empreinte de la transaction
		 * @param list<string>          $types           Natures retenues (insert, update…) ; vide = toutes
		 * @param DateTimeImmutable|null $after          Borne basse incluse
		 * @param DateTimeImmutable|null $before         Borne haute incluse
		 */
		public function __construct(
			public ?AuditedEntity $entity = null,
			public ?string $objectId = null,
			public ?string $author = null,
			public ?string $transactionHash = null,
			public array $types = [],
			public ?DateTimeImmutable $after = null,
			public ?DateTimeImmutable $before = null,
		) {}
	}
