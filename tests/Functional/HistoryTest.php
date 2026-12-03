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
	 * Description: Test de l'historique d'un objet, du plus récent au plus ancien.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Profile;

	/**
	 * Historique d'un objet par HTTP : GET /api/audits?entity=Profile&id=…
	 */
	final class HistoryTest extends AuditTestCase {
		private const string AUTHOR = '0198c2f4-6d1e-7a3b-8c52-4f6a1b2c3d4e';

		public function testHistoryOfAnObjectIsReturnedNewestFirst(): void {
			$profile = $this->writeAs(['X-Test-Author' => self::AUTHOR], function ($em): Profile {
				$profile = new Profile('Régie A');
				$em->persist($profile);
				$em->flush();

				return $profile;
			});
			$this->writeAs(['X-Test-Author' => self::AUTHOR], function ($em) use ($profile): void {
				$profile->setDisplayName('Régie B');
				$em->flush();
			});

			$result = $this->get('/api/audits', query: ['entity' => 'Profile', 'id' => (string)$profile->getId()]);

			self::assertSame(200, $result['status'], json_encode($result['body']));
			self::assertCount(2, $result['body']);
			self::assertSame('update', $result['body'][0]['type']);
			self::assertSame('insert', $result['body'][1]['type']);
			self::assertSame(['old' => 'Régie A', 'new' => 'Régie B'], $result['body'][0]['diffs']['displayName']);
			self::assertSame(self::AUTHOR, $result['body'][0]['author']);
			self::assertSame('Profile', $result['body'][0]['entity']);
		}
	}
