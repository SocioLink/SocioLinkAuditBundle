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
	 * Description: Tests de la recherche par auteur : toutes tables, tri, pagination commune.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Document;

	/**
	 * GET /api/audits?author=… : toutes les modifications d'un auteur, toutes tables confondues, triées et paginées ensemble.
	 */
	final class AuthorTest extends AuditTestCase {
		private const string ALICE = '0198c2f4-6d1e-7a3b-8c52-4f6a1b2c3d4e';

		private const string BOB = 'e5d46200-3cca-44ca-9e47-104564e0d075';

		public function testAuthorEntriesSpanAllTablesNewestFirst(): void {
			$this->createProfile('Régie A', self::ALICE);
			$this->createProfile('Régie B', self::BOB);
			$this->writeAs(['X-Test-Author' => self::ALICE], function ($em): void {
				$em->persist(new Document('Contrat'));
				$em->flush();
			});

			$result = $this->get('/api/audits', query: ['author' => strtoupper(self::ALICE)]);

			self::assertSame(200, $result['status']);
			self::assertCount(2, $result['body']);
			self::assertEqualsCanonicalizing(['Profile', 'Document'], array_column($result['body'], 'entity'));
			self::assertSame([self::ALICE], array_unique(array_column($result['body'], 'author')));
			$dates = array_column($result['body'], 'createdAt');
			$sorted = $dates;
			rsort($sorted);
			self::assertSame($sorted, $dates);
		}

		public function testAuthorCanBeCombinedWithAnEntity(): void {
			$this->createProfile('Régie A', self::ALICE);
			$this->writeAs(['X-Test-Author' => self::ALICE], function ($em): void {
				$em->persist(new Document('Contrat'));
				$em->flush();
			});

			$result = $this->get('/api/audits', query: ['author' => self::ALICE, 'entity' => 'Document']);

			self::assertSame(['Document'], array_column($result['body'], 'entity'));
		}

		public function testPaginationCountsAcrossTables(): void {
			for ($i = 1; $i <= 3; ++$i) {
				$this->createProfile('Régie ' . $i, self::ALICE);
				$this->writeAs(['X-Test-Author' => self::ALICE], function ($em) use ($i): void {
					$em->persist(new Document('Doc ' . $i));
					$em->flush();
				});
			}

			$page1 = $this->get('/api/audits', query: ['author' => self::ALICE, 'itemsPerPage' => '4', 'page' => '1'], accept: 'application/ld+json');
			$page2 = $this->get('/api/audits', query: ['author' => self::ALICE, 'itemsPerPage' => '4', 'page' => '2'], accept: 'application/ld+json');

			self::assertSame(6, $page1['body']['totalItems']);
			self::assertCount(4, $page1['body']['member']);
			self::assertCount(2, $page2['body']['member']);
			$ids = array_merge(array_column($page1['body']['member'], 'id'), array_column($page2['body']['member'], 'id'));
			self::assertCount(6, array_unique($ids), 'aucune entrée répétée ni perdue entre les pages');
		}

		public function testUnknownAuthorGivesAnEmptyList(): void {
			$this->createProfile();

			$result = $this->get('/api/audits', query: ['author' => self::BOB]);

			self::assertSame(200, $result['status']);
			self::assertSame([], $result['body']);
		}
	}
