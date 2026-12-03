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
	 * Creation Date: 03/12/2026 18:10
	 *
	 * Description: Tests de la configuration personnalisée : préfixe de route, sécurité, taille maximale, auteur système.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Profile;

	/**
	 * Configuration personnalisée : préfixe de route, expression de sécurité, taille maximale de page, auteur système.
	 */
	final class PrefixedKernelTest extends AuditTestCase {
		protected static string $variant = 'prefixed';

		public function testRoutesAreUnderTheConfiguredPrefix(): void {
			$this->createProfile();

			self::assertSame(200, $this->get('/api/internal/audits', 'nobody', ['entity' => 'Profile'])['status']);
			self::assertSame(404, $this->get('/api/audits', 'nobody', ['entity' => 'Profile'])['status']);
			self::assertSame(200, $this->get('/api/internal/audits/Profile-1', 'nobody')['status']);
		}

		public function testSecurityExpressionIsConfigurable(): void {
			$this->createProfile();

			/* ROLE_USER suffit ; l'anonyme reste refusé */
			self::assertSame(200, $this->get('/api/internal/audits', 'nobody', ['entity' => 'Profile'])['status']);
			self::assertSame(401, $this->get('/api/internal/audits', '', ['entity' => 'Profile'])['status']);
		}

		public function testMaximumPageSizeIsConfigurable(): void {
			for ($i = 1; $i <= 4; ++$i) {
				$this->createProfile('Régie ' . $i);
			}

			$result = $this->get('/api/internal/audits', 'nobody', ['entity' => 'Profile', 'itemsPerPage' => '50']);

			self::assertCount(2, $result['body']);
		}

		public function testSystemActorIsConfigurable(): void {
			$em = $this->em();
			$em->persist(new Profile('Donnée initiale'));
			$em->flush();

			self::assertSame('e5d46200-3cca-44ca-9e47-104564e0d075', $this->get('/api/internal/audits/Profile-1', 'nobody')['body']['author']);
		}
	}
