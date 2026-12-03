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
	 * Description: Détermine l'auteur de l'écriture en cours : celui de l'application pendant une requête HTTP, l'auteur système
	 *              (system_actor) hors requête.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Actor;

	use Symfony\Component\Console\ConsoleEvents;
	use Symfony\Component\Console\Event\ConsoleCommandEvent;
	use Symfony\Component\Console\Event\ConsoleTerminateEvent;
	use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
	use Symfony\Component\HttpFoundation\RequestStack;

	/**
	 * Détermine l'auteur de l'écriture en cours : pendant une requête HTTP, celui que déclare l'application
	 * (AuditActorProviderInterface) ; hors requête (commande, worker), l'auteur système réglé par `system_actor`.
	 *
	 * Non `readonly` : il retient le nom de la commande en cours pour le rendre lisible dans le nom d'auteur système.
	 */
	final class ActorResolver {
		/** Nom de la commande console en cours, null hors commande */
		private ?string $command = null;

		/**
		 * @param AuditActorProviderInterface $provider     Fournisseur d'auteur de l'application (ou celui par défaut)
		 * @param RequestStack                $requestStack Requête en cours
		 * @param string                      $systemActor  Identifiant de l'auteur système (réglage `system_actor`)
		 */
		public function __construct(
			private readonly AuditActorProviderInterface $provider,
			private readonly RequestStack $requestStack,
			private readonly string $systemActor,
		) {}

		/**
		 * Auteur courant ; null si l'application déclare une requête sans auteur.
		 */
		public function resolve(): ?AuditActor {
			/* Pourquoi la requête et non PHP_SAPI : un worker ou une commande lancée par PHPUnit n'a pas de requête, une requête
			   traitée dans un test CLI en a une ; la requête est le vrai critère « l'application sait qui appelle ». */
			if ($this->requestStack->getCurrentRequest() === null) {
				return new AuditActor(id: $this->systemActor, username: $this->command === null ? 'system' : 'system:' . $this->command);
			}

			return $this->provider->actor();
		}

		/**
		 * Retient la commande qui démarre.
		 */
		#[AsEventListener(event: ConsoleEvents::COMMAND)]
		public function onCommand(ConsoleCommandEvent $event): void {
			$this->command = $event->getCommand()?->getName();
		}

		/**
		 * Oublie la commande qui se termine.
		 */
		#[AsEventListener(event: ConsoleEvents::TERMINATE)]
		public function onTerminate(ConsoleTerminateEvent $event): void {
			$this->command = null;
		}
	}
