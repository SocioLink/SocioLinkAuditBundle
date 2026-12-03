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
	 * Description: Fournisseur d'utilisateur d'auditor : transmet l'identifiant et le nom de l'auteur déclarés par l'application.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Actor;

	use DH\Auditor\User\User;
	use DH\Auditor\User\UserInterface;
	use DH\Auditor\User\UserProviderInterface;

	/**
	 * Branchement de `dh_auditor.user_provider` : transmet à auditor l'identifiant et le nom de l'auteur déclarés par
	 * l'application (ou l'auteur système hors requête).
	 */
	final readonly class AuditUserProvider implements UserProviderInterface {
		/** @param ActorResolver $resolver Auteur de l'écriture en cours */
		public function __construct(private ActorResolver $resolver) {}

		/**
		 * Renvoie l'auteur au format d'auditor, ou null quand l'écriture n'a pas d'auteur.
		 */
		public function __invoke(): ?UserInterface {
			$actor = $this->resolver->resolve();

			if ($actor === null || $actor->id === null) {
				return null;
			}

			return new User($actor->id, $actor->username);
		}
	}
