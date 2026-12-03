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
	 * Description: Entité de test auditée, cible de la relation plusieurs-à-plusieurs de Profile.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Fixtures\Entity;

	use DH\Auditor\Attribute\Auditable;
	use Doctrine\ORM\Mapping as ORM;
	use Symfony\Component\Uid\Uuid;

	/**
	 * Étiquette de test, auditée : cible de la relation plusieurs-à-plusieurs de Profile.
	 */
	#[ORM\Entity]
	#[ORM\Table(name: 'tag')]
	#[Auditable]
	class Tag {
		#[ORM\Id]
		#[ORM\Column(type: 'uuid')]
		private Uuid $id;

		#[ORM\Column(length: 50)]
		private string $label;

		public function __construct(string $label) {
			$this->id = Uuid::v7();
			$this->label = $label;
		}

		public function getId(): Uuid {
			return $this->id;
		}

		public function __toString(): string {
			return $this->label;
		}
	}
