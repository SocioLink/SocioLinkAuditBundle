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
	 * Description: Une ligne d'audit lue en base, avec l'entité du catalogue dont elle provient.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Reader;

	use DH\Auditor\Model\Entry;
	use SocioLink\AuditBundle\Catalogue\AuditedEntity;

	/**
	 * Une ligne d'audit lue en base, avec l'entité du catalogue dont elle provient (sa table d'audit).
	 */
	final readonly class AuditRecord {
		/**
		 * @param AuditedEntity $entity Entité auditée
		 * @param Entry         $entry  Ligne telle que la restitue auditor
		 */
		public function __construct(public AuditedEntity $entity, public Entry $entry) {}
	}
