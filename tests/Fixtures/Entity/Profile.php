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
	 * Description: Entité de test auditée : champs ordinaires et sensibles, JSON et relation plusieurs-à-plusieurs.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Fixtures\Entity;

	use DH\Auditor\Attribute\Auditable;
	use Doctrine\Common\Collections\ArrayCollection;
	use Doctrine\Common\Collections\Collection;
	use Doctrine\DBAL\Types\Types;
	use Doctrine\ORM\Mapping as ORM;
	use Symfony\Component\Uid\Uuid;

	/**
	 * Profil de test, audité : champs ordinaires, champs sensibles (password, apiToken) et relation plusieurs-à-plusieurs.
	 */
	#[ORM\Entity]
	#[ORM\Table(name: 'profile')]
	#[Auditable]
	class Profile {
		#[ORM\Id]
		#[ORM\Column(type: 'uuid')]
		private Uuid $id;

		#[ORM\Column(length: 100)]
		private string $displayName;

		#[ORM\Column(length: 255, nullable: true)]
		private ?string $password = null;

		#[ORM\Column(length: 255, nullable: true)]
		private ?string $apiToken = null;

		#[ORM\Column(type: Types::JSON, nullable: true)]
		private ?array $settings = null;

		/** @var Collection<int, Tag> */
		#[ORM\ManyToMany(targetEntity: Tag::class)]
		private Collection $tags;

		public function __construct(string $displayName) {
			$this->id = Uuid::v7();
			$this->displayName = $displayName;
			$this->tags = new ArrayCollection();
		}

		public function getId(): Uuid {
			return $this->id;
		}

		public function setDisplayName(string $displayName): void {
			$this->displayName = $displayName;
		}

		public function setPassword(?string $password): void {
			$this->password = $password;
		}

		public function setApiToken(?string $apiToken): void {
			$this->apiToken = $apiToken;
		}

		public function setSettings(?array $settings): void {
			$this->settings = $settings;
		}

		public function addTag(Tag $tag): void {
			$this->tags->add($tag);
		}

		public function removeTag(Tag $tag): void {
			$this->tags->removeElement($tag);
		}

		public function __toString(): string {
			return $this->displayName;
		}
	}
