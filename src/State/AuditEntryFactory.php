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
	 * Description: Conversion d'une ligne d'audit en ressource AuditEntry (identifiant public, différences masquées, auteur, clé
	 *              d'API, application).
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\State;

	use SocioLink\AuditBundle\Actor\AuditExtraDataProvider;
	use SocioLink\AuditBundle\ApiResource\AuditEntry;
	use SocioLink\AuditBundle\Reader\AuditRecord;
	use SocioLink\AuditBundle\Sanitizer\DiffNormalizer;

	/**
	 * Convertit une ligne d'audit en ressource API : identifiant public, différences normalisées sans champ sensible, auteur,
	 * clé d'API et application lus dans `extra_data`.
	 */
	final readonly class AuditEntryFactory {
		/** @param DiffNormalizer $normalizer Normalisation et masquage des différences */
		public function __construct(private DiffNormalizer $normalizer) {}

		/**
		 * @param AuditRecord $record Ligne d'audit et entité d'origine
		 */
		public function create(AuditRecord $record): AuditEntry {
			$entry = $record->entry;
			$extra = $entry->extraData ?? [];
			$author = $entry->userId === null ? null : (string)$entry->userId;

			return new AuditEntry(
				id: $record->entity->key . '-' . $entry->id,
				entity: $record->entity->key,
				objectId: $entry->objectId,
				type: $entry->type,
				diffs: $this->normalizer->normalize($record->entity->key, $entry->type, $entry->getDiffs()),
				transactionHash: $entry->transactionHash,
				author: $author === '' ? null : $author,
				apikey: self::text($extra[AuditExtraDataProvider::APIKEY] ?? null),
				application: self::text($extra[AuditExtraDataProvider::APPLICATION] ?? null),
				ip: $entry->ip,
				createdAt: $entry->createdAt,
			);
		}

		/**
		 * Valeur d'`extra_data` en texte, ou null si absente ou vide.
		 */
		private static function text(mixed $value): ?string {
			return is_string($value) && $value !== '' ? $value : null;
		}
	}
