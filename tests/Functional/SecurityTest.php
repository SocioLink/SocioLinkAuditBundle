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
	 * Creation Date: 03/12/2026 18:09
	 *
	 * Description: Tests de l'accès : 401 anonyme, 403 sans rôle, rôles par défaut, sécurité avant validation.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	/**
	 * Accès : expression `security` (par défaut ROLE_SOCIOLINK_ADMIN ou ROLE_AUDIT_READ), évaluée avant toute lecture.
	 */
	final class SecurityTest extends AuditTestCase {
		/** @return iterable<string, array{string, array<string, string>}> */
		public static function routes(): iterable {
			yield 'recherche' => ['/api/audits', ['entity' => 'Profile']];
			yield 'entrée' => ['/api/audits/Profile-1', []];
			yield 'transaction' => ['/api/audits/transactions/' . 'a94a8fe5ccb19ba61c4c0873d391e987982fbbd3', []];
		}

		/** @param array<string, string> $query */
		#[\PHPUnit\Framework\Attributes\DataProvider('routes')]
		public function testAnonymousIs401(string $path, array $query): void {
			$this->createProfile();

			self::assertSame(401, $this->get($path, '', $query)['status']);
		}

		/** @param array<string, string> $query */
		#[\PHPUnit\Framework\Attributes\DataProvider('routes')]
		public function testUserWithoutTheRoleIs403(string $path, array $query): void {
			$this->createProfile();

			self::assertSame(403, $this->get($path, 'nobody', $query)['status']);
		}

		public function testBothDefaultRolesAreAccepted(): void {
			$this->createProfile();

			self::assertSame(200, $this->get('/api/audits', 'admin', ['entity' => 'Profile'])['status']);
			self::assertSame(200, $this->get('/api/audits', 'reader', ['entity' => 'Profile'])['status']);
		}

		public function testForbiddenWinsOverValidationAndNotFound(): void {
			/* Un non-autorisé ne doit pas pouvoir distinguer un paramètre invalide (422) ou une entité inconnue (404) d'un 403 */
			self::assertSame(403, $this->get('/api/audits', 'nobody', ['entity' => 'Nothing'])['status']);
			self::assertSame(403, $this->get('/api/audits', 'nobody')['status']);
			self::assertSame(403, $this->get('/api/audits/Nothing-1', 'nobody')['status']);
			self::assertSame(403, $this->get('/api/audits/transactions/zzz', 'nobody')['status']);
		}
	}
