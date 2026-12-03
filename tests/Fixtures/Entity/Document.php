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
	 * Description: Entité de test auditée à identifiant entier, avec un champ sensible propre à l'entité.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Fixtures\Entity;

	use DH\Auditor\Attribute\Auditable;
	use Doctrine\ORM\Mapping as ORM;

	/**
	 * Document de test, audité, à identifiant entier : montre que le bundle ne suppose pas des UUID, et porte un champ
	 * sensible propre à l'entité (internalNote, masqué par la configuration du noyau de test).
	 */
	#[ORM\Entity]
	#[ORM\Table(name: 'document')]
	#[Auditable]
	class Document {
		#[ORM\Id]
		#[ORM\GeneratedValue]
		#[ORM\Column]
		private ?int $id = null;

		#[ORM\Column(length: 100)]
		private string $title;

		#[ORM\Column(length: 255, nullable: true)]
		private ?string $internalNote = null;

		public function __construct(string $title) {
			$this->title = $title;
		}

		public function getId(): ?int {
			return $this->id;
		}

		public function setTitle(string $title): void {
			$this->title = $title;
		}

		public function setInternalNote(?string $internalNote): void {
			$this->internalNote = $internalNote;
		}
	}
