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
	 * Creation Date: 03/12/2026 18:05
	 *
	 * Description: Fournisseur d'auteur de l'application de test : lit l'auteur, la clé d'API, l'application et l'IP dans les
	 *              en-têtes X-Test-*.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Tests\Fixtures;

	use SocioLink\AuditBundle\Actor\AuditActor;
	use SocioLink\AuditBundle\Actor\AuditActorProviderInterface;
	use Symfony\Component\HttpFoundation\RequestStack;

	/**
	 * Fournisseur d'auteur de l'« application » de test : lit l'auteur, la clé d'API et l'application dans les en-têtes
	 * X-Test-* de la requête en cours, comme Profile les lit dans ceux de SocioLink Developer.
	 */
	final readonly class TestActorProvider implements AuditActorProviderInterface {
		public function __construct(private RequestStack $requestStack) {}

		public function actor(): ?AuditActor {
			$request = $this->requestStack->getCurrentRequest();
			$author = $request?->headers->get('X-Test-Author');

			if ($request === null || $author === null) {
				return null;
			}

			return new AuditActor($author, 'tester', $request->headers->get('X-Test-Apikey'), $request->headers->get('X-Test-Application'), $request->headers->get('X-Test-Ip'));
		}
	}
