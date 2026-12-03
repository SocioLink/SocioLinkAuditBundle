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
	 * Description: Normalisation des différences (forme old/new complète) et retrait des champs sensibles, y compris dans les
	 *              champs JSON imbriqués.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Sanitizer;

	/**
	 * Met les différences enregistrées par auditor sous une forme unique et sûre : champs sensibles retirés, et pour
	 * insert / update / remove, chaque feuille écrite `{ "old": avant, "new": après }` avec les deux clés toujours présentes
	 * (auditor omet la clé absente : pas d'ancienne valeur à la création, pas de nouvelle à la suppression).
	 *
	 * Les associations (associate, dissociate) décrivent deux objets liés et non des champs : leur structure est gardée telle
	 * quelle, seuls les champs sensibles éventuels sont retirés.
	 */
	final readonly class DiffNormalizer {
		/** Natures d'écriture dont les différences décrivent des champs */
		private const array FIELD_TYPES = ['insert', 'update', 'remove'];

		/** @param SensitiveFieldFilter $filter Champs à ne jamais exposer */
		public function __construct(private SensitiveFieldFilter $filter) {}

		/**
		 * @param string               $entityKey Clé publique de l'entité (sert aux champs sensibles propres à l'entité)
		 * @param string               $type      Nature de l'écriture
		 * @param array<string, mixed> $diffs     Différences brutes (Entry::getDiffs())
		 *
		 * @return array<string, mixed> Différences normalisées, sans champ sensible
		 */
		public function normalize(string $entityKey, string $type, array $diffs): array {
			$fields = in_array($type, self::FIELD_TYPES, true);
			$result = [];

			foreach ($diffs as $field => $value) {
				if ($this->filter->isSensitive($entityKey, (string)$field)) {
					continue;
				}

				if (!$fields) {
					$result[$field] = $value;

					continue;
				}

				/* Suppression : auditor n'enregistre qu'un descriptif de l'objet (valeurs d'avant) */
				$result[$field] = $type === 'remove' ? ['old' => $value, 'new' => null] : $this->node($entityKey, $value);
			}

			return $result;
		}

		/**
		 * Normalise un nœud : une feuille `{old, new}` reçoit ses deux clés, un champ JSON imbriqué est parcouru.
		 *
		 * @return array<string, mixed>
		 */
		private function node(string $entityKey, mixed $value): array {
			if (!is_array($value)) {
				return ['old' => null, 'new' => $value];
			}

			/* Feuille : uniquement « old » et/ou « new » */
			if ($value !== [] && array_diff(array_keys($value), ['old', 'new']) === []) {
				return ['old' => $value['old'] ?? null, 'new' => $value['new'] ?? null];
			}

			$result = [];
			foreach ($value as $key => $child) {
				if ($this->filter->isSensitive($entityKey, (string)$key)) {
					continue;
				}

				$result[$key] = $this->node($entityKey, $child);
			}

			return $result;
		}
	}
