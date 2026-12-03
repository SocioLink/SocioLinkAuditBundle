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
	 * Creation Date: 03/12/2026 18:15
	 *
	 * Description: Tests avec API Platform sans use_symfony_listeners : sécurité avant validation, 422 et 404.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	/**
	 * Mêmes garanties avec `use_symfony_listeners: false` (APIs qui n'activent pas les écouteurs Symfony d'API Platform) :
	 * la sécurité passe avant toute lecture et les paramètres invalides restent des 422.
	 */
	final class StateChainTest extends AuditTestCase {
		protected static string $variant = 'state_chain';

		public function testHistoryWorks(): void {
			$profile = $this->createProfile('Régie A');

			$result = $this->get('/api/audits', query: ['entity' => 'Profile', 'id' => (string)$profile->getId()]);

			self::assertSame(200, $result['status']);
			self::assertSame('insert', $result['body'][0]['type']);
		}

		public function testSecurityIsEvaluatedBeforeValidation(): void {
			self::assertSame(401, $this->get('/api/audits', '', ['entity' => 'Nothing'])['status']);
			self::assertSame(403, $this->get('/api/audits', 'nobody', ['entity' => 'Nothing'])['status']);
			self::assertSame(403, $this->get('/api/audits/Nothing-1', 'nobody')['status']);
		}

		public function testInvalidParametersAre422AndUnknownEntryIs404(): void {
			self::assertSame(422, $this->get('/api/audits', query: ['entity' => 'Nothing'])['status']);
			self::assertSame(422, $this->get('/api/audits', query: ['entity' => 'Profile', 'page' => '0'])['status']);
			self::assertSame(404, $this->get('/api/audits/Profile-99')['status']);
			self::assertSame(404, $this->get('/api/audits/transactions/' . str_repeat('b', 40))['status']);
		}
	}
