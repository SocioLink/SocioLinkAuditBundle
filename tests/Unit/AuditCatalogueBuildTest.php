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
	 * Description: Tests des règles pures du catalogue : noms courts, doublons, exclusions.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Unit;

	use PHPUnit\Framework\TestCase;
	use SocioLink\AuditBundle\Catalogue\AuditCatalogue;
	use SocioLink\AuditBundle\Catalogue\AuditCatalogueException;
	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Document;
	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Profile;
	use SocioLink\AuditBundle\Tests\Fixtures\Other;

	/**
	 * Règles pures du catalogue : noms courts, doublon refusé, exclusions.
	 */
	final class AuditCatalogueBuildTest extends TestCase {
		public function testKeysAreShortClassNamesSorted(): void {
			$entities = AuditCatalogue::build([Profile::class => 'profile_audit', Document::class => 'document_audit']);

			self::assertSame(['Document', 'Profile'], array_keys($entities));
			self::assertSame(Profile::class, $entities['Profile']->class);
			self::assertSame('profile_audit', $entities['Profile']->table);
		}

		public function testTwoEntitiesWithTheSameShortNameAreAnExplicitError(): void {
			$this->expectException(AuditCatalogueException::class);
			$this->expectExceptionMessageMatches('/« Profile ».*' . preg_quote(Profile::class, '/') . '.*' . preg_quote(Other\Profile::class, '/') . '.*excluded_entities/s');

			AuditCatalogue::build([Profile::class => 'a_audit', Other\Profile::class => 'b_audit']);
		}

		public function testExcludingOneOfTwoHomonymsByFullNameResolvesTheConflict(): void {
			$entities = AuditCatalogue::build([Profile::class => 'a_audit', Other\Profile::class => 'b_audit'], [Other\Profile::class]);

			self::assertSame(Profile::class, $entities['Profile']->class);
		}

		public function testExcludingByShortNameRemovesAllHomonyms(): void {
			self::assertSame([], AuditCatalogue::build([Profile::class => 'a_audit', Other\Profile::class => 'b_audit'], ['Profile']));
		}

		public function testExclusionByShortNameAndByClass(): void {
			$tables = [Profile::class => 'p', Document::class => 'd'];

			self::assertSame(['Profile'], array_keys(AuditCatalogue::build($tables, ['Document'])));
			self::assertSame(['Document'], array_keys(AuditCatalogue::build($tables, [Profile::class])));
		}
	}
