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
	 * Description: Tests de la lecture d'une transaction : toutes tables, casse du hachage, 404, 422, entité exclue.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Document;
	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Profile;

	/**
	 * GET /api/audits/transactions/{hash} : toutes les entrées d'une même transaction, toutes tables confondues.
	 */
	final class TransactionTest extends AuditTestCase {
		public function testAllEntriesOfATransactionAcrossTablesAreReturned(): void {
			$this->writeAs(['X-Test-Author' => 'a'], function ($em): void {
				$em->persist(new Profile('Régie A'));
				$em->persist(new Document('Contrat'));
				$em->flush();
			});
			$hash = $this->get('/api/audits', query: ['entity' => 'Document'])['body'][0]['transactionHash'];
			self::assertMatchesRegularExpression('/^[0-9a-f]{40}$/', $hash);

			$result = $this->get('/api/audits/transactions/' . $hash);

			self::assertSame(200, $result['status']);
			self::assertEqualsCanonicalizing(['Document', 'Profile'], array_column($result['body'], 'entity'));
			self::assertSame([$hash], array_unique(array_column($result['body'], 'transactionHash')));
		}

		public function testHashIsCaseInsensitive(): void {
			$this->createProfile();
			$hash = $this->get('/api/audits', query: ['entity' => 'Profile'])['body'][0]['transactionHash'];

			self::assertSame(200, $this->get('/api/audits/transactions/' . strtoupper($hash))['status']);
		}

		public function testUnknownTransactionIs404(): void {
			$this->createProfile();

			self::assertSame(404, $this->get('/api/audits/transactions/' . str_repeat('a', 40))['status']);
		}

		public function testMalformedHashIs422(): void {
			foreach (['abc', str_repeat('g', 40), str_repeat('a', 41)] as $hash) {
				self::assertSame(422, $this->get('/api/audits/transactions/' . $hash)['status'], $hash);
			}
		}

		public function testExcludedEntityIsNeverExposedByATransaction(): void {
			$this->writeAs(['X-Test-Author' => 'a'], function ($em): void {
				$em->persist(new Profile('Régie A'));
				$em->persist(new \SocioLink\AuditBundle\Tests\Fixtures\Entity\Journal('ligne'));
				$em->flush();
			});
			$hash = $this->get('/api/audits', query: ['entity' => 'Profile'])['body'][0]['transactionHash'];

			$result = $this->get('/api/audits/transactions/' . $hash);

			self::assertSame(['Profile'], array_column($result['body'], 'entity'));
		}
	}
