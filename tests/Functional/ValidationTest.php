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
	 * Description: Tests des paramètres invalides : 422 problem+json qui nomme chaque paramètre fautif.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	/**
	 * Paramètres invalides : 422 avec un problème RFC 7807 qui nomme chaque paramètre fautif.
	 */
	final class ValidationTest extends AuditTestCase {
		/** @return iterable<string, array{array<string, string|list<string>>, string}> */
		public static function invalid(): iterable {
			yield 'entité inconnue' => [['entity' => 'Nothing'], 'entity'];
			yield 'entité exclue' => [['entity' => 'Journal'], 'entity'];
			yield 'casse de l\'entité' => [['entity' => 'profile'], 'entity'];
			yield 'entité injectée' => [['entity' => 'Profile; DROP TABLE profile'], 'entity'];
			yield 'entité en liste' => [['entity' => ['Profile']], 'entity'];
			yield 'id sans entité' => [['id' => '0198c2f4-6d1e-7a3b-8c52-4f6a1b2c3d4e', 'author' => 'x'], 'id'];
			yield 'id trop long' => [['entity' => 'Profile', 'id' => str_repeat('a', 256)], 'id'];
			yield 'ni entité ni auteur' => [['type' => 'insert'], 'entity ou author'];
			yield 'aucun paramètre' => [[], 'entity ou author'];
			yield 'nature inconnue' => [['entity' => 'Profile', 'type' => 'delete'], 'type'];
			yield 'nature mêlée' => [['entity' => 'Profile', 'type' => 'insert,delete'], 'type'];
			yield 'date illisible' => [['entity' => 'Profile', 'after' => 'hier'], 'after'];
			yield 'date impossible' => [['entity' => 'Profile', 'before' => '2026-02-31'], 'before'];
			yield 'mois impossible' => [['entity' => 'Profile', 'after' => '2026-13-01'], 'after'];
			yield 'période inversée' => [['entity' => 'Profile', 'after' => '2026-12-31', 'before' => '2026-01-01'], 'after'];
		}

		/** @param array<string, string|list<string>> $query */
		#[\PHPUnit\Framework\Attributes\DataProvider('invalid')]
		public function testInvalidParametersAre422(array $query, string $named): void {
			$result = $this->get('/api/audits', query: $query);

			self::assertSame(422, $result['status'], json_encode($result['body']));
			self::assertStringContainsString($named, (string)json_encode($result['body'], JSON_UNESCAPED_UNICODE));
		}

		public function testErrorsAreCumulated(): void {
			$result = $this->get('/api/audits', query: ['entity' => 'Nothing', 'type' => 'x', 'after' => 'y']);

			$text = (string)json_encode($result['body'], JSON_UNESCAPED_UNICODE);
			self::assertSame(422, $result['status']);
			foreach (['entity', 'type', 'after'] as $name) {
				self::assertStringContainsString($name, $text);
			}
		}

		public function testErrorIsProblemJson(): void {
			$result = $this->get('/api/audits', query: ['entity' => 'Nothing']);

			self::assertStringContainsString('application/problem+json', (string)$result['headers']['content-type'][0]);
			self::assertStringContainsString('Valeurs possibles', (string)json_encode($result['body'], JSON_UNESCAPED_UNICODE));
		}

		public function testValidDatesWithTheRawPlusSignAreAccepted(): void {
			$this->createProfile();

			/* Un « + » non encodé arrive comme une espace : accepté plutôt que refusé */
			self::assertSame(200, $this->get('/api/audits', query: ['entity' => 'Profile', 'after' => '2026-01-01T00:00:00 01:00'])['status']);
		}
	}
