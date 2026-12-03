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
	 * Creation Date: 03/12/2026 18:05
	 *
	 * Description: Entité de test auditée mais exclue de l'API par la configuration.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Fixtures\Entity;

	use DH\Auditor\Attribute\Auditable;
	use Doctrine\ORM\Mapping as ORM;

	/**
	 * Entité auditée mais exclue de l'API par la configuration du noyau de test (excluded_entities).
	 */
	#[ORM\Entity]
	#[ORM\Table(name: 'journal')]
	#[Auditable]
	class Journal {
		#[ORM\Id]
		#[ORM\GeneratedValue]
		#[ORM\Column]
		private ?int $id = null;

		#[ORM\Column(length: 100)]
		private string $line;

		public function __construct(string $line) {
			$this->line = $line;
		}
	}
