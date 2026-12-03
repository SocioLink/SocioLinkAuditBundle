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
	 * Description: Fournisseur d'auteur par défaut : identifiant de l'utilisateur Symfony authentifié et adresse IP de la requête.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Actor;

	use Symfony\Component\HttpFoundation\RequestStack;
	use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

	/**
	 * Fournisseur d'auteur par défaut, utilisé quand l'application n'en fournit pas : l'identifiant de l'utilisateur
	 * Symfony authentifié et l'adresse IP de la requête.
	 */
	final readonly class DefaultAuditActorProvider implements AuditActorProviderInterface {
		/**
		 * @param TokenStorageInterface $tokenStorage Jeton de l'utilisateur authentifié
		 * @param RequestStack          $requestStack Requête en cours (adresse IP)
		 */
		public function __construct(private TokenStorageInterface $tokenStorage, private RequestStack $requestStack) {}

		/**
		 * Auteur = utilisateur du jeton (getUserIdentifier), adresse = IP du client. Sans utilisateur, seule l'IP est conservée.
		 */
		public function actor(): AuditActor {
			$id = $this->tokenStorage->getToken()?->getUser()->getUserIdentifier();

			return new AuditActor(
				id: $id,
				username: $id,
				ip: $this->requestStack->getCurrentRequest()?->getClientIp(),
			);
		}
	}
