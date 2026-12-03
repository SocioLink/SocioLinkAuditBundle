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
	 * Creation Date: 03/12/2026 20:40
	 *
	 * Description: Non-régression 1.0.1 : une application qui ne déclare pas api_platform.mapping.paths garde ses ressources
	 *              (chemins par défaut d'API Platform) une fois le bundle installé.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Functional;

	/**
	 * En 1.0.0, le bundle ajoutait son dossier à api_platform.mapping.paths : la liste n'était plus vide et API Platform
	 * abandonnait ses chemins par défaut (src/ApiResource, src/Entity du projet). Toutes les ressources de l'application
	 * disparaissaient.
	 */
	final class ApplicationResourcesTest extends AuditTestCase {
		protected static string $variant = 'app_resources';

		public function testApplicationAndBundleResourcesAreBothRouted(): void {
			$paths = array_map(static fn($route): string => $route->getPath(), iterator_to_array(self::getContainer()->get('router')->getRouteCollection()));

			self::assertContains('/api/pings/{id}', $paths, 'ressource de l\'application (chemin par défaut)');
			self::assertContains('/api/audits', $paths, 'ressource du bundle');
		}
	}
