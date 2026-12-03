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
	 * Description: Tests du fournisseur d'auteur par défaut : utilisateur Symfony et IP de la requête.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	use SocioLink\AuditBundle\Actor\DefaultAuditActorProvider;
	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Profile;
	use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
	use Symfony\Component\Security\Core\User\InMemoryUser;

	/**
	 * Sans fournisseur d'application : l'identifiant de l'utilisateur Symfony et l'IP de la requête.
	 */
	final class DefaultActorTest extends AuditTestCase {
		protected static string $variant = 'default_actor';

		public function testDefaultProviderIsUsed(): void {
			self::assertInstanceOf(DefaultAuditActorProvider::class, self::getContainer()->get('sociolink_audit.actor_provider'));
		}

		public function testUserIdentifierAndRequestIpAreRecorded(): void {
			$tokens = self::getContainer()->get('security.token_storage');
			$user = new InMemoryUser('marie@example.test', null, ['ROLE_USER']);
			$tokens->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));

			$this->writeAs([], function ($em): void {
				$em->persist(new Profile('Régie A'));
				$em->flush();
			}, ['REMOTE_ADDR' => '198.51.100.4']);
			$tokens->setToken(null);

			$entry = $this->get('/api/audits/Profile-1')['body'];

			self::assertSame('marie@example.test', $entry['author']);
			self::assertSame('198.51.100.4', $entry['ip']);
		}

		public function testRequestWithoutUserKeepsOnlyTheIp(): void {
			$this->writeAs([], function ($em): void {
				$em->persist(new Profile('Régie A'));
				$em->flush();
			}, ['REMOTE_ADDR' => '198.51.100.4']);

			$entry = $this->get('/api/audits/Profile-1')['body'];

			self::assertNull($entry['author']);
			self::assertSame('198.51.100.4', $entry['ip']);
		}
	}
