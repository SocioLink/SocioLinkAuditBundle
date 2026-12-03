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
	 * Description: Tests des champs sensibles : absents de toutes les natures, masqués à la lecture, liste par entité.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Document;
	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Profile;

	/**
	 * Données sensibles : jamais exposées dans les différences, masquées à la lecture (la colonne brute reste intacte).
	 */
	final class SensitiveFieldsTest extends AuditTestCase {
		public function testGlobalSensitiveFieldsAreAbsentFromEveryNature(): void {
			$profile = $this->writeAs(['X-Test-Author' => 'a'], function ($em): Profile {
				$profile = new Profile('Régie A');
				$profile->setPassword('hunter2');
				$profile->setApiToken('tok_123');
				$profile->setSettings(['theme' => 'dark', 'token' => 'nested-secret']);
				$em->persist($profile);
				$em->flush();

				return $profile;
			});
			$this->writeAs(['X-Test-Author' => 'a'], function ($em) use ($profile): void {
				$profile->setPassword('hunter3');
				$profile->setApiToken('tok_456');
				$em->flush();
			});
			$this->writeAs(['X-Test-Author' => 'a'], function ($em) use ($profile): void {
				$em->remove($profile);
				$em->flush();
			});

			$result = $this->get('/api/audits', query: ['entity' => 'Profile', 'id' => (string)$profile->getId()]);
			$json = (string)json_encode($result['body']);

			self::assertCount(3, $result['body']);
			foreach (['hunter2', 'hunter3', 'tok_123', 'tok_456', 'nested-secret'] as $secret) {
				self::assertStringNotContainsString($secret, $json);
			}
			foreach ($result['body'] as $entry) {
				self::assertArrayNotHasKey('password', $entry['diffs']);
				self::assertArrayNotHasKey('apiToken', $entry['diffs']);
			}
			/* Les champs ordinaires restent visibles, y compris dans un champ JSON dont seule la clé sensible est retirée */
			$insert = $result['body'][2]['diffs'];
			self::assertSame('Régie A', $insert['displayName']['new']);
			self::assertSame(['old' => null, 'new' => 'dark'], $insert['settings']['theme']);
			self::assertArrayNotHasKey('token', $insert['settings']);
		}

		public function testMaskingHappensOnReadNotOnWrite(): void {
			$this->writeAs(['X-Test-Author' => 'a'], function ($em): void {
				$profile = new Profile('Régie A');
				$profile->setPassword('hunter2');
				$em->persist($profile);
				$em->flush();
			});

			self::assertStringContainsString('hunter2', $this->rawDiffs('profile_audit', 1));
			self::assertStringNotContainsString('hunter2', (string)json_encode($this->get('/api/audits/Profile-1')['body']));
		}

		public function testPerEntityFieldsAreMaskedOnThatEntityOnly(): void {
			$this->writeAs(['X-Test-Author' => 'a'], function ($em): void {
				$document = new Document('Contrat');
				$document->setInternalNote('confidentiel');
				$em->persist($document);
				$em->flush();
			});

			$result = $this->get('/api/audits/Document-1');

			self::assertSame('Contrat', $result['body']['diffs']['title']['new']);
			self::assertArrayNotHasKey('internalNote', $result['body']['diffs']);
			self::assertStringNotContainsString('confidentiel', (string)json_encode($result['body']));
		}
	}
