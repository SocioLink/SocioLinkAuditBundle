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
	 * Creation Date: 03/12/2026 18:02
	 *
	 * Description: Détection des champs sensibles jamais exposés : liste globale (nom exact ou fin de nom) et liste par entité.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Sanitizer;

	/**
	 * Décide si un champ ne doit jamais apparaître dans les différences exposées (mots de passe, jetons, secrets…).
	 *
	 * Les noms sont comparés sans tenir compte de la casse ni des séparateurs : `plainPassword`, `plain_password` et
	 * `PLAIN-PASSWORD` sont le même champ. Deux listes :
	 *   - la liste GLOBALE s'applique à toutes les entités, par nom exact OU par fin de nom (`resetToken` est masqué par
	 *     `token`) : mieux vaut masquer un champ de trop qu'en laisser passer un ;
	 *   - la liste PAR ENTITÉ (clé = nom court) ne s'applique qu'à cette entité, par nom exact.
	 * Le masquage se fait à la lecture : la colonne `diffs` garde ce qu'auditor a écrit, l'API ne l'expose jamais.
	 */
	final readonly class SensitiveFieldFilter {
		/** Liste globale par défaut (réglage `ignored_fields.global`) */
		public const array DEFAULT_GLOBAL = ['password', 'plainPassword', 'token', 'secret', 'apikey', 'accessToken', 'refreshToken', 'privateKey', 'passphrase', 'clientSecret'];

		/** @var list<string> Noms globaux normalisés */
		private array $global;

		/** @var array<string, list<string>> Noms normalisés par entité */
		private array $entities;

		/**
		 * @param list<string>                $global   Champs masqués pour toutes les entités
		 * @param array<string, list<string>> $entities Champs masqués par entité (clé = nom court)
		 */
		public function __construct(array $global = self::DEFAULT_GLOBAL, array $entities = []) {
			$this->global = array_values(array_unique(array_filter(array_map(self::normalize(...), $global), static fn(string $name): bool => $name !== '')));
			$this->entities = array_map(
				static fn(array $fields): array => array_values(array_unique(array_filter(array_map(self::normalize(...), $fields), static fn(string $name): bool => $name !== ''))),
				$entities,
			);
		}

		/**
		 * Le champ est-il sensible pour cette entité ?
		 *
		 * @param string $entityKey Clé publique de l'entité (nom court)
		 * @param string $field     Nom du champ, tel qu'enregistré dans les différences
		 */
		public function isSensitive(string $entityKey, string $field): bool {
			$name = self::normalize($field);

			if ($name === '') {
				return false;
			}

			if (in_array($name, $this->entities[$entityKey] ?? [], true)) {
				return true;
			}

			foreach ($this->global as $sensitive) {
				if ($name === $sensitive || str_ends_with($name, $sensitive)) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Ramène un nom de champ à sa forme comparable : minuscules, lettres et chiffres seulement.
		 */
		private static function normalize(string $field): string {
			return strtolower((string)preg_replace('/[^A-Za-z0-9]+/', '', $field));
		}
	}
