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
	 * Description: Fournisseur de données complémentaires d'auditor : range la clé d'API et l'application dans la colonne
	 *              extra_data de chaque entrée.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Actor;

	/**
	 * Branchement de `dh_auditor.extra_data_provider` : range la référence de la clé d'API et l'application d'origine dans la
	 * colonne `extra_data` de chaque entrée d'audit (auditor n'a pas de colonne dédiée).
	 */
	final readonly class AuditExtraDataProvider {
		/** Clé de `extra_data` qui porte la référence de la clé d'API */
		public const string APIKEY = 'apikey';

		/** Clé de `extra_data` qui porte l'application d'origine */
		public const string APPLICATION = 'application';

		/** @param ActorResolver $resolver Auteur de l'écriture en cours */
		public function __construct(private ActorResolver $resolver) {}

		/**
		 * @return array<string, string>|null null quand il n'y a rien à ajouter (la colonne reste vide)
		 */
		public function __invoke(): ?array {
			$actor = $this->resolver->resolve();
			$extra = array_filter([self::APIKEY => $actor?->apikey, self::APPLICATION => $actor?->application], static fn(?string $value): bool => $value !== null && $value !== '');

			return $extra === [] ? null : $extra;
		}
	}
