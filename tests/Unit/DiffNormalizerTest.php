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
	 * Description: Tests de la normalisation des différences et du retrait des champs sensibles.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Unit;

	use PHPUnit\Framework\TestCase;
	use SocioLink\AuditBundle\Sanitizer\DiffNormalizer;
	use SocioLink\AuditBundle\Sanitizer\SensitiveFieldFilter;

	/**
	 * Normalisation des différences : forme {old, new} complète, champs sensibles retirés, associations conservées.
	 */
	final class DiffNormalizerTest extends TestCase {
		private DiffNormalizer $normalizer;

		protected function setUp(): void {
			$this->normalizer = new DiffNormalizer(new SensitiveFieldFilter());
		}

		public function testInsertAndUpdateLeavesAlwaysHaveBothKeys(): void {
			$diffs = ['name' => ['new' => 'A'], 'email' => ['old' => 'x', 'new' => 'y'], 'nickname' => ['old' => 'z']];

			self::assertSame(
				['name' => ['old' => null, 'new' => 'A'], 'email' => ['old' => 'x', 'new' => 'y'], 'nickname' => ['old' => 'z', 'new' => null]],
				$this->normalizer->normalize('Profile', 'update', $diffs),
			);
		}

		public function testSensitiveFieldsAreRemovedAtAnyDepth(): void {
			$diffs = ['password' => ['new' => 'x'], 'settings' => ['theme' => ['new' => 'dark'], 'apiToken' => ['new' => 'x']]];

			self::assertSame(['settings' => ['theme' => ['old' => null, 'new' => 'dark']]], $this->normalizer->normalize('Profile', 'insert', $diffs));
		}

		public function testRemoveDescribesTheObjectAsBeforeValues(): void {
			$result = $this->normalizer->normalize('Profile', 'remove', ['id' => 'abc', 'label' => 'Régie A', 'class' => 'X', 'table' => 'profile']);

			self::assertSame(['old' => 'abc', 'new' => null], $result['id']);
			self::assertSame(['old' => 'Régie A', 'new' => null], $result['label']);
		}

		public function testAssociationsKeepTheirStructure(): void {
			$diffs = ['source' => ['id' => '1', 'field' => 'tags'], 'target' => ['id' => '2', 'label' => 'urgent'], 'is_owning_side' => true, 'table' => 'profile_tag'];

			self::assertSame($diffs, $this->normalizer->normalize('Profile', 'associate', $diffs));
		}

		public function testEmptyDiffsStayEmpty(): void {
			self::assertSame([], $this->normalizer->normalize('Profile', 'update', []));
		}
	}
