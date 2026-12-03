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
	 * Description: Contrat que l'application implémente pour déclarer l'auteur des écritures auditées (UUID de profil, clé d'API,
	 *              application, IP).
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Actor;

	/**
	 * Contrat que l'application implémente pour dire QUI écrit. Le bundle branche dessus l'enregistrement de l'auteur par
	 * damienharper/auditor (identifiant, adresse IP, clé d'API, application). Une classe qui l'implémente est reconnue
	 * automatiquement (autoconfiguration) ; sinon, l'option `sociolink_audit.actor_provider` désigne le service.
	 *
	 * Il n'est appelé que pendant une requête HTTP : hors requête (ligne de commande, worker), le bundle enregistre l'auteur
	 * système `system_actor` sans interroger l'application.
	 */
	interface AuditActorProviderInterface {
		/**
		 * Renvoie l'auteur de l'écriture en cours.
		 *
		 * @return AuditActor|null null si la requête n'a pas d'auteur identifiable (l'entrée d'audit est alors sans auteur)
		 */
		public function actor(): ?AuditActor;
	}
