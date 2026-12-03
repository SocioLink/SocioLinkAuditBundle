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
	 * Description: Fournisseur de sécurité d'auditor : adresse IP de l'auteur déclaré par l'application et pare-feu de la requête.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Actor;

	use DH\Auditor\Security\SecurityProviderInterface;
	use Symfony\Bundle\SecurityBundle\Security\FirewallConfig;
	use Symfony\Bundle\SecurityBundle\Security\FirewallMap;
	use Symfony\Component\HttpFoundation\RequestStack;

	/**
	 * Branchement de `dh_auditor.security_provider` : l'adresse IP vient de l'auteur déclaré par l'application (et non de
	 * l'IP brute de la requête, que la passerelle peut masquer), le pare-feu de la requête en cours.
	 */
	final readonly class AuditSecurityProvider implements SecurityProviderInterface {
		/**
		 * @param ActorResolver $resolver     Auteur de l'écriture en cours
		 * @param RequestStack  $requestStack Requête en cours
		 * @param FirewallMap   $firewallMap  Pare-feux de l'application
		 */
		public function __construct(private ActorResolver $resolver, private RequestStack $requestStack, private FirewallMap $firewallMap) {}

		/**
		 * @return array{0: string|null, 1: string|null} Adresse IP et nom du pare-feu
		 */
		public function __invoke(): array {
			$request = $this->requestStack->getCurrentRequest();
			$config = $request === null ? null : $this->firewallMap->getFirewallConfig($request);

			return [$this->resolver->resolve()?->ip, $config instanceof FirewallConfig ? $config->getName() : null];
		}
	}
