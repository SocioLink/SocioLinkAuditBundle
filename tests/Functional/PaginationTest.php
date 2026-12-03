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
	 * Description: Tests de la pagination : taille par défaut, taille choisie, maximum, valeurs invalides.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
	use SocioLink\AuditBundle\ApiResource\AuditEntry;

	/**
	 * Pagination par page, cohérente avec API Platform : `page`, `itemsPerPage`, maximum réglable.
	 */
	final class PaginationTest extends AuditTestCase {
		public function testDefaultPageSizeIsApiPlatformsAndTotalIsExposed(): void {
			for ($i = 1; $i <= 17; ++$i) {
				$this->createProfile('Régie ' . $i);
			}

			$page1 = $this->get('/api/audits', query: ['entity' => 'Profile'], accept: 'application/ld+json');
			$page2 = $this->get('/api/audits', query: ['entity' => 'Profile', 'page' => '2'], accept: 'application/ld+json');

			self::assertSame(17, $page1['body']['totalItems']);
			self::assertCount(15, $page1['body']['member']);
			self::assertCount(2, $page2['body']['member']);
			self::assertSame('Régie 17', $page1['body']['member'][0]['diffs']['displayName']['new'], 'le plus récent d\'abord');
		}

		public function testClientCanChooseTheSizeAndEmptyPageIsEmpty(): void {
			for ($i = 1; $i <= 5; ++$i) {
				$this->createProfile('Régie ' . $i);
			}

			$sized = $this->get('/api/audits', query: ['entity' => 'Profile', 'itemsPerPage' => '2', 'page' => '3']);
			$beyond = $this->get('/api/audits', query: ['entity' => 'Profile', 'itemsPerPage' => '2', 'page' => '4']);

			self::assertCount(1, $sized['body']);
			self::assertSame(200, $beyond['status']);
			self::assertSame([], $beyond['body']);
		}

		public function testDefaultMaximumPageSizeIs150OnEveryCollection(): void {
			$metadata = self::getContainer()->get(ResourceMetadataCollectionFactoryInterface::class)->create(AuditEntry::class);

			foreach ([AuditEntry::OPERATION_LIST, AuditEntry::OPERATION_TRANSACTION] as $name) {
				self::assertSame(150, $metadata->getOperation($name)->getPaginationMaximumItemsPerPage(), $name);
			}
		}
		public function testInvalidPaginationIs422(): void {
			$this->createProfile();

			foreach ([['page' => '0'], ['page' => 'abc'], ['itemsPerPage' => '0'], ['itemsPerPage' => '-3'], ['itemsPerPage' => '1.5']] as $query) {
				self::assertSame(422, $this->get('/api/audits', query: ['entity' => 'Profile'] + $query)['status'], json_encode($query));
			}
		}
	}
