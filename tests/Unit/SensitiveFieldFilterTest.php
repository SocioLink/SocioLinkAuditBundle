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
	 * Description: Tests de la détection des champs sensibles : liste globale, par entité, remplacement.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Unit;

	use PHPUnit\Framework\Attributes\DataProvider;
	use PHPUnit\Framework\TestCase;
	use SocioLink\AuditBundle\Sanitizer\SensitiveFieldFilter;

	/**
	 * Détection des champs sensibles : liste globale (exacte ou en fin de nom) et liste par entité.
	 */
	final class SensitiveFieldFilterTest extends TestCase {
		/** @return iterable<string, array{string, bool}> */
		public static function fields(): iterable {
			foreach (['password', 'plainPassword', 'plain_password', 'PASSWORD', 'token', 'resetToken', 'accessToken', 'secret', 'clientSecret', 'apikey', 'apiKey', 'api_key', 'privateKey', 'passphrase'] as $field) {
				yield $field => [$field, true];
			}
			foreach (['displayName', 'email', 'id', 'title', 'tokenType', 'secretary'] as $field) {
				yield $field => [$field, false];
			}
		}

		#[DataProvider('fields')]
		public function testDefaultList(string $field, bool $sensitive): void {
			self::assertSame($sensitive, new SensitiveFieldFilter()->isSensitive('Profile', $field));
		}

		public function testPerEntityListAppliesToThatEntityOnly(): void {
			$filter = new SensitiveFieldFilter(entities: ['Document' => ['internalNote', 'ssn']]);

			self::assertTrue($filter->isSensitive('Document', 'internal_note'));
			self::assertTrue($filter->isSensitive('Document', 'ssn'));
			self::assertFalse($filter->isSensitive('Profile', 'ssn'));
		}

		public function testGlobalListCanBeReplaced(): void {
			$filter = new SensitiveFieldFilter(['pin']);

			self::assertTrue($filter->isSensitive('Profile', 'pin'));
			self::assertFalse($filter->isSensitive('Profile', 'password'));
		}

		public function testEmptyNamesAreNeverSensitive(): void {
			self::assertFalse(new SensitiveFieldFilter([''])->isSensitive('Profile', ''));
			self::assertFalse(new SensitiveFieldFilter([''])->isSensitive('Profile', 'anything'));
		}
	}
