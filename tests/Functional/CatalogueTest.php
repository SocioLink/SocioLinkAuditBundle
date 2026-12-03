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
	 * Description: Tests du catalogue calculé depuis auditor : noms courts, exclusions, commande de listage.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	use SocioLink\AuditBundle\Catalogue\AuditCatalogue;
	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Document;
	use SocioLink\AuditBundle\Tests\Fixtures\Entity\Profile;
	use Symfony\Bundle\FrameworkBundle\Console\Application;
	use Symfony\Component\Console\Tester\CommandTester;

	/**
	 * Catalogue calculé depuis la configuration d'auditor : clés = noms courts, exclusions appliquées.
	 */
	final class CatalogueTest extends AuditTestCase {
		public function testCatalogueIsComputedFromAuditorWithShortNames(): void {
			$catalogue = self::getContainer()->get(AuditCatalogue::class);

			/* Journal est audité mais exclu par la configuration du noyau de test */
			self::assertSame(['Document', 'Profile', 'Tag'], $catalogue->keys());
			self::assertSame(Profile::class, $catalogue->find('Profile')?->class);
			self::assertSame(Document::class, $catalogue->find('Document')?->class);
			self::assertSame('profile_audit', $catalogue->find('Profile')?->table);
			self::assertNull($catalogue->find('Journal'));
			self::assertNull($catalogue->find('profile'), 'la clé est sensible à la casse');
		}

		public function testCommandListsTheCatalogue(): void {
			$application = new Application(self::$kernel);
			$tester = new CommandTester($application->find('sociolink:audit:catalogue'));

			$tester->execute([]);

			self::assertSame(0, $tester->getStatusCode());
			$output = $tester->getDisplay();
			self::assertStringContainsString('Profile', $output);
			self::assertStringContainsString('profile_audit', $output);
			self::assertStringNotContainsString('Journal', $output);
		}
	}
