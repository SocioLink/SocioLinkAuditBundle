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
	 * Description: Ressource d'une application de test, rangée à l'emplacement par défaut d'API Platform (src/ApiResource du
	 *              projet) : le bundle ne doit pas empêcher sa découverte.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Fixtures\App\src\ApiResource;

	use ApiPlatform\Metadata\Get;
	use ApiPlatform\Metadata\ApiResource;

	/**
	 * Ressource minimale : seule sa route compte.
	 */
	#[ApiResource(operations: [new Get(uriTemplate: '/pings/{id}')])]
	final class Ping {
		/** Identifiant */
		public string $id = '';
	}
