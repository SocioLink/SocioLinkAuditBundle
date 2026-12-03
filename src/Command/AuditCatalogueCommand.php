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
	 * Creation Date: 03/12/2026 18:04
	 *
	 * Description: Commande sociolink:audit:catalogue : affiche le catalogue calculé et signale les doublons de nom court.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Command;

	use SocioLink\AuditBundle\Catalogue\AuditCatalogue;
	use SocioLink\AuditBundle\Catalogue\AuditCatalogueException;
	use Symfony\Component\Console\Attribute\AsCommand;
	use Symfony\Component\Console\Command\Command;
	use Symfony\Component\Console\Style\SymfonyStyle;

	/**
	 * Affiche le catalogue calculé des entités dont l'historique est lisible par l'API. Sert aussi de contrôle de déploiement :
	 * elle échoue (code 1, message explicite) si deux entités auditées portent le même nom court, ce que l'API ne ferait
	 * apparaître qu'à la première requête.
	 */
	#[AsCommand(name: 'sociolink:audit:catalogue', description: 'Liste les entités dont l\'historique est lisible par l\'API d\'audit')]
	final class AuditCatalogueCommand extends Command {
		/** @param AuditCatalogue $catalogue Catalogue calculé */
		public function __construct(private readonly AuditCatalogue $catalogue) {
			parent::__construct();
		}

		/**
		 * Affiche clé publique, classe et table d'audit de chaque entité, ou l'erreur du catalogue.
		 */
		public function __invoke(SymfonyStyle $io): int {
			try {
				$entities = $this->catalogue->entities();
			} catch (AuditCatalogueException $exception) {
				$io->error($exception->getMessage());

				return Command::FAILURE;
			}

			$io->table(['Clé (paramètre entity)', 'Classe', 'Table d\'audit'], array_map(static fn($entity): array => [$entity->key, $entity->class, $entity->table], array_values($entities)));

			return Command::SUCCESS;
		}
	}
