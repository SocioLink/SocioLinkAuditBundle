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
	 * Description: Tests de la validation des paramètres : normalisation des UUID, dates, natures, messages.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	use SocioLink\AuditBundle\Query\AuditCriteriaFactory;
	use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

	/**
	 * Valeurs produites par la validation des paramètres (au-delà du code HTTP testé par ValidationTest).
	 */
	final class CriteriaFactoryTest extends AuditTestCase {
		private function factory(): AuditCriteriaFactory {
			return self::getContainer()->get(AuditCriteriaFactory::class);
		}

		public function testUuidsAreNormalizedToTheCanonicalForm(): void {
			$criteria = $this->factory()->fromQuery(['entity' => 'Profile', 'id' => '0198C2F4-6D1E-7A3B-8C52-4F6A1B2C3D4E', 'author' => 'E5D46200-3CCA-44CA-9E47-104564E0D075']);

			self::assertSame('0198c2f4-6d1e-7a3b-8c52-4f6a1b2c3d4e', $criteria->objectId);
			self::assertSame('e5d46200-3cca-44ca-9e47-104564e0d075', $criteria->author);
		}

		public function testNonUuidIdentifiersAreKeptAsIs(): void {
			$criteria = $this->factory()->fromQuery(['entity' => 'Document', 'id' => '42']);

			self::assertSame('42', $criteria->objectId);
		}

		public function testDatesAreInterpretedInUtcAndDayBoundsAreExpanded(): void {
			$criteria = $this->factory()->fromQuery(['entity' => 'Profile', 'after' => '2026-02-10', 'before' => '2026-02-10']);

			self::assertSame('2026-02-10T00:00:00+00:00', $criteria->after?->format('c'));
			self::assertSame('2026-02-10T23:59:59+00:00', $criteria->before?->format('c'));
		}

		public function testEmptyParametersAreIgnored(): void {
			$criteria = $this->factory()->fromQuery(['entity' => 'Profile', 'id' => '', 'type' => '', 'after' => '']);

			self::assertNull($criteria->objectId);
			self::assertSame([], $criteria->types);
			self::assertNull($criteria->after);
		}

		public function testTypesAreLowercasedAndDeduplicated(): void {
			$criteria = $this->factory()->fromQuery(['entity' => 'Profile', 'type' => 'Insert,update,INSERT']);

			self::assertSame(['insert', 'update'], $criteria->types);
		}

		public function testMessageNamesTheValidEntities(): void {
			$this->expectException(UnprocessableEntityHttpException::class);
			$this->expectExceptionMessage('Valeurs possibles : Document, Profile, Tag');

			$this->factory()->fromQuery(['entity' => 'Nothing']);
		}
	}
