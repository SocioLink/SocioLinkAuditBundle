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
	 * Creation Date: 03/12/2026 18:03
	 *
	 * Description: Passe de compilation : choix du fournisseur d'auteur, retrait de l'abonné console et de la visionneuse
	 *              d'auditor-bundle.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\DependencyInjection\Compiler;

	use DH\AuditorBundle\Controller\ViewerController;
	use DH\AuditorBundle\Event\ConsoleEventSubscriber;
	use LogicException;
	use SocioLink\AuditBundle\Actor\DefaultAuditActorProvider;
	use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
	use Symfony\Component\DependencyInjection\ContainerBuilder;
	use Symfony\Component\DependencyInjection\Reference;

	/**
	 * Passe de compilation du bundle :
	 *   1. choisit le fournisseur d'auteur : le service désigné par `actor_provider`, sinon l'unique service qui implémente
	 *      AuditActorProviderInterface, sinon celui par défaut ;
	 *   2. retire l'abonné console d'auditor-bundle, qui remplacerait l'auteur par le NOM de la commande en ligne de commande
	 *      alors que le bundle y enregistre l'auteur système (`system_actor`).
	 */
	final class AuditWiringPass implements CompilerPassInterface {
		/** Étiquette posée par l'autoconfiguration sur les implémentations d'AuditActorProviderInterface */
		public const string TAG = 'sociolink_audit.actor_provider';

		/** Alias du fournisseur d'auteur retenu */
		public const string PROVIDER_ALIAS = 'sociolink_audit.actor_provider';

		/**
		 * @param ContainerBuilder $container Conteneur en cours de compilation
		 *
		 * @throws LogicException si plusieurs fournisseurs d'auteur existent sans que `actor_provider` n'en désigne un
		 */
		public function process(ContainerBuilder $container): void {
			$explicit = $container->getParameter('sociolink_audit.actor_provider_id');
			$tagged = array_keys($container->findTaggedServiceIds(self::TAG));
			/* Le fournisseur par défaut porte la même interface : il ne compte pas comme un choix de l'application */
			$tagged = array_values(array_filter($tagged, static fn(string $id): bool => $id !== DefaultAuditActorProvider::class));

			if (is_string($explicit) && $explicit !== '') {
				$chosen = $explicit;
			} elseif (count($tagged) > 1) {
				throw new LogicException(sprintf('Plusieurs services implémentent AuditActorProviderInterface (%s) : désignez le bon avec sociolink_audit.actor_provider.', implode(', ', $tagged)));
			} else {
				$chosen = $tagged[0] ?? DefaultAuditActorProvider::class;
			}

			$container->setAlias(self::PROVIDER_ALIAS, $chosen);

			if ($container->hasDefinition(ConsoleEventSubscriber::class)) {
				$container->removeDefinition(ConsoleEventSubscriber::class);
			}

			/* La visionneuse HTML d'auditor-bundle exige Twig : sans Twig (API pure), son contrôleur ferait échouer la compilation, et ses routes n'ont pas leur place dans une API */
			if (!$container->hasDefinition('twig') && $container->hasDefinition(ViewerController::class)) {
				$container->removeDefinition(ViewerController::class);
			}
		}
	}
