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
	 * Creation Date: 03/12/2026 18:08
	 *
	 * Description: Tests de la lecture d'une entrée par son identifiant public : unicité entre tables, 404 et 422.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	/**
	 * GET /api/audits/{id} : une entrée par son identifiant public « Entité-numéro ».
	 */
	final class EntryTest extends AuditTestCase {
		public function testOneEntryIsReadByItsPublicId(): void {
			$profile = $this->createProfile('Régie A');

			$list = $this->get('/api/audits', query: ['entity' => 'Profile', 'id' => (string)$profile->getId()]);
			$id = $list['body'][0]['id'];
			self::assertMatchesRegularExpression('/^Profile-\d+$/', $id);

			$entry = $this->get('/api/audits/' . $id);

			self::assertSame(200, $entry['status']);
			self::assertSame($id, $entry['body']['id']);
			self::assertSame('insert', $entry['body']['type']);
			self::assertSame((string)$profile->getId(), $entry['body']['objectId']);
			self::assertSame(['old' => null, 'new' => 'Régie A'], $entry['body']['diffs']['displayName']);
		}

		public function testIdIsUnambiguousAcrossTables(): void {
			/* Une ligne n° 1 existe dans la table de Profile ET dans celle de Tag : l'identifiant public les distingue */
			$this->createProfile();
			$this->writeAs(['X-Test-Author' => 'a'], function ($em): void {
				$em->persist(new \SocioLink\AuditBundle\Tests\Fixtures\Entity\Tag('urgent'));
				$em->flush();
			});

			$profile = $this->get('/api/audits/Profile-1');
			$tag = $this->get('/api/audits/Tag-1');

			self::assertSame('Profile', $profile['body']['entity']);
			self::assertSame('Tag', $tag['body']['entity']);
			self::assertNotSame($profile['body']['objectId'], $tag['body']['objectId']);
		}

		public function testUnknownEntryIs404(): void {
			$this->createProfile();

			self::assertSame(404, $this->get('/api/audits/Profile-999')['status']);
			/* Entité inconnue ou exclue : introuvable, sans révéler qu'elle existe */
			self::assertSame(404, $this->get('/api/audits/Nothing-1')['status']);
			self::assertSame(404, $this->get('/api/audits/Journal-1')['status']);
		}

		public function testMalformedIdIs422(): void {
			foreach (['Profile-0', 'Profile-abc', 'profile_1', '42', 'Profile-1-2'] as $id) {
				self::assertSame(422, $this->get('/api/audits/' . $id)['status'], $id);
			}
		}
	}
