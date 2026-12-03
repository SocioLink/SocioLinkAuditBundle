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
	 * Creation Date: 03/12/2026 18:00
	 *
	 * Description: Auteur d'une écriture auditée (identifiant, nom, clé d'API, application, adresse IP), valeur immuable déclarée
	 *              par l'application.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Actor;

	/**
	 * Auteur d'une écriture auditée, tel que l'application le déclare : qui a modifié, avec quelle clé d'API, depuis quelle
	 * application et quelle adresse IP. Valeur immuable ; toute information inconnue reste à null.
	 */
	final readonly class AuditActor {
		/**
		 * @param string|null $id          Identifiant de l'auteur (UUID de profil dans SocioLink) ; null si l'écriture n'a pas d'auteur
		 * @param string|null $username    Nom lisible de l'auteur, quand l'application en a un
		 * @param string|null $apikey      Référence de la clé d'API utilisée (jamais le secret de la clé)
		 * @param string|null $application Application d'origine de l'écriture
		 * @param string|null $ip          Adresse IP de l'appelant
		 */
		public function __construct(
			public ?string $id,
			public ?string $username = null,
			public ?string $apikey = null,
			public ?string $application = null,
			public ?string $ip = null,
		) {}
	}
