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
	 * Description: Tests des filtres de nature et de période, et des entrées d'association.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Profile;
	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Tag;

	/**
	 * Filtres de nature (`type`) et de période (`after`, `before`).
	 */
	final class FilterTest extends AuditTestCase {
		public function testTypeFilterKeepsOnlyTheRequestedNatures(): void {
			$profile = $this->createProfile('Régie A');
			$this->writeAs(['X-Test-Author' => 'a'], function ($em) use ($profile): void {
				$profile->setDisplayName('Régie B');
				$em->flush();
			});
			$this->writeAs(['X-Test-Author' => 'a'], function ($em) use ($profile): void {
				$em->remove($profile);
				$em->flush();
			});
			$id = (string)$profile->getId();

			$update = $this->get('/api/audits', query: ['entity' => 'Profile', 'id' => $id, 'type' => 'update']);
			$several = $this->get('/api/audits', query: ['entity' => 'Profile', 'id' => $id, 'type' => 'insert, remove']);
			$remove = $this->get('/api/audits', query: ['entity' => 'Profile', 'id' => $id, 'type' => 'remove']);

			self::assertSame(['update'], array_column($update['body'], 'type'));
			self::assertEqualsCanonicalizing(['insert', 'remove'], array_column($several['body'], 'type'));
			/* Suppression : le descriptif de l'objet est rendu en « avant » */
			self::assertSame($id, $remove['body'][0]['diffs']['id']['old']);
			self::assertNull($remove['body'][0]['diffs']['id']['new']);
		}

		public function testAssociateAndDissociateAreReadable(): void {
			$profile = $this->createProfile();
			$tag = new Tag('urgent');
			$this->writeAs(['X-Test-Author' => 'a'], function ($em) use ($tag): void {
				$em->persist($tag);
				$em->flush();
			});
			$this->writeAs(['X-Test-Author' => 'a'], function ($em) use ($profile, $tag): void {
				$em->find(Profile::class, $profile->getId())->addTag($em->find(Tag::class, $tag->getId()));
				$em->flush();
			});
			$this->writeAs(['X-Test-Author' => 'a'], function ($em) use ($profile, $tag): void {
				$em->find(Profile::class, $profile->getId())->removeTag($em->find(Tag::class, $tag->getId()));
				$em->flush();
			});

			$result = $this->get('/api/audits', query: ['entity' => 'Profile', 'id' => (string)$profile->getId(), 'type' => 'associate,dissociate']);

			self::assertSame(['dissociate', 'associate'], array_column($result['body'], 'type'));
			self::assertSame('Tag', preg_replace('/^.*\\\\/', '', $result['body'][1]['diffs']['target']['class']));
		}

		public function testPeriodFilters(): void {
			$january = $this->createProfile('Janvier');
			$february = $this->createProfile('Février');
			$march = $this->createProfile('Mars');
			$this->setAuditDate('profile_audit', 1, '2026-01-10 12:00:00.000000');
			$this->setAuditDate('profile_audit', 2, '2026-02-10 12:00:00.000000');
			$this->setAuditDate('profile_audit', 3, '2026-03-10 12:00:00.000000');

			$names = fn(array $query): array => array_map(static fn(array $e): string => $e['diffs']['displayName']['new'], $this->get('/api/audits', query: ['entity' => 'Profile'] + $query)['body']);

			self::assertSame(['Mars', 'Février', 'Janvier'], $names([]));
			self::assertSame(['Mars', 'Février'], $names(['after' => '2026-02-01']));
			self::assertSame(['Février', 'Janvier'], $names(['before' => '2026-02-28']));
			self::assertSame(['Février'], $names(['after' => '2026-02-10', 'before' => '2026-02-10']), 'un jour seul couvre toute la journée');
			self::assertSame(['Février'], $names(['after' => '2026-02-10T12:00:00Z', 'before' => '2026-02-10T12:00:00Z']));
			self::assertSame([], $names(['after' => '2026-02-10T12:00:01Z', 'before' => '2026-02-11T00:00:00Z']));
			/* Décalage horaire : 13:00+01:00 = 12:00 UTC */
			self::assertSame(['Février'], $names(['after' => '2026-02-10T13:00:00+01:00', 'before' => '2026-02-10T13:00:00+01:00']));
			self::assertNotEmpty([$january, $february, $march]);
		}

		public function testFiltersCombineWithTheObjectHistory(): void {
			$profile = $this->createProfile('Régie A');
			$this->writeAs(['X-Test-Author' => 'a'], function ($em) use ($profile): void {
				$profile->setDisplayName('Régie B');
				$em->flush();
			});

			$result = $this->get('/api/audits', query: ['entity' => 'Profile', 'id' => (string)$profile->getId(), 'type' => 'update', 'after' => '2000-01-01']);

			self::assertCount(1, $result['body']);
		}
	}
