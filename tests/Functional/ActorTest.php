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
	 * Description: Tests de l'auteur enregistré : fournisseur de l'application, auteur système hors requête, absence d'auteur,
	 *              branchement d'auditor.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Profile;

	/**
	 * Auteur enregistré explicitement : fournisseur de l'application, auteur système hors requête, absence d'auteur.
	 */
	final class ActorTest extends AuditTestCase {
		public function testAuthorApikeyApplicationAndIpComeFromTheApplicationProvider(): void {
			$profile = $this->writeAs(
				['X-Test-Author' => '0198c2f4-6d1e-7a3b-8c52-4f6a1b2c3d4e', 'X-Test-Apikey' => 'key_8f3a2c', 'X-Test-Application' => 'sociolink-web', 'X-Test-Ip' => '203.0.113.7'],
				function ($em): Profile {
					$profile = new Profile('Régie A');
					$em->persist($profile);
					$em->flush();

					return $profile;
				},
			);

			$entry = $this->get('/api/audits', query: ['entity' => 'Profile', 'id' => (string)$profile->getId()])['body'][0];

			self::assertSame('0198c2f4-6d1e-7a3b-8c52-4f6a1b2c3d4e', $entry['author']);
			self::assertSame('key_8f3a2c', $entry['apikey']);
			self::assertSame('sociolink-web', $entry['application']);
			self::assertSame('203.0.113.7', $entry['ip']);
			self::assertNotNull($entry['createdAt']);
		}

		public function testWithoutExtraInformationTheFieldsAreNull(): void {
			$this->createProfile();

			$entry = $this->get('/api/audits/Profile-1')['body'];

			self::assertNull($entry['apikey']);
			self::assertNull($entry['application']);
			self::assertNull($entry['ip']);
		}

		public function testRequestWithoutAuthorIsRecordedWithoutAuthor(): void {
			$this->writeAs([], function ($em): void {
				$em->persist(new Profile('Anonyme'));
				$em->flush();
			});

			self::assertNull($this->get('/api/audits/Profile-1')['body']['author']);
		}

		public function testCommandLineWritesAreAttributedToTheSystemActor(): void {
			/* Aucune requête empilée : comme une commande ou une tâche planifiée */
			$em = $this->em();
			$em->persist(new Profile('Donnée initiale'));
			$em->flush();

			$entry = $this->get('/api/audits/Profile-1')['body'];

			self::assertSame('system', $entry['author']);
			self::assertNull($entry['ip']);
			self::assertNull($entry['apikey']);
		}

		public function testApplicationProviderIsTheOneWiredIntoAuditor(): void {
			$configuration = self::getContainer()->get(\DH\Auditor\Configuration::class);

			self::assertInstanceOf(\SocioLink\AuditBundle\Actor\AuditUserProvider::class, $configuration->getUserProvider());
			self::assertInstanceOf(\SocioLink\AuditBundle\Actor\AuditSecurityProvider::class, $configuration->getSecurityProvider());
			self::assertInstanceOf(\SocioLink\AuditBundle\Actor\AuditExtraDataProvider::class, $configuration->getExtraDataProvider());
			self::assertInstanceOf(\SocioLink\AuditBundle\Tests\Fixtures\TestActorProvider::class, self::getContainer()->get('sociolink_audit.actor_provider'));
		}

		public function testConsoleSubscriberOfAuditorBundleIsRemoved(): void {
			/* Sinon il remplacerait l'auteur système par le nom de la commande */
			self::assertFalse(self::getContainer()->has(\DH\AuditorBundle\Event\ConsoleEventSubscriber::class));
		}
	}
