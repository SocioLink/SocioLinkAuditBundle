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
	 * Creation Date: 03/12/2026 18:01
	 *
	 * Description: Une entité du catalogue : clé publique, classe Doctrine et table d'audit.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Catalogue;

	/**
	 * Une entité auditée telle que l'API l'expose : sa clé publique (nom court de la classe), sa classe et la table d'audit
	 * où auditor enregistre son historique.
	 */
	final readonly class AuditedEntity {
		/**
		 * @param string       $key   Clé publique : nom court de la classe (« Profile »), sans espace de noms
		 * @param class-string $class Classe Doctrine auditée
		 * @param string       $table Nom de la table d'audit, déjà cité pour la plateforme (calculé par auditor)
		 */
		public function __construct(public string $key, public string $class, public string $table) {}
	}
