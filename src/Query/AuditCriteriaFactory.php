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
	 * Creation Date: 03/12/2026 18:01
	 *
	 * Description: Validation des paramètres de requête (entité, identifiants, nature, dates, pagination) : toute erreur devient un
	 *              422 qui nomme le paramètre.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\Query;

	use DateTimeImmutable;
	use DateTimeZone;
	use Exception;
	use SocioLink\AuditBundle\Catalogue\AuditCatalogue;
	use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
	use Symfony\Component\Uid\Uuid;

	/**
	 * Valide les paramètres de requête et produit des critères sûrs. Toute valeur invalide est refusée par un 422 (problème
	 * RFC 7807 d'API Platform) qui nomme le paramètre fautif ; les erreurs sont cumulées pour que le client les corrige d'un coup.
	 *
	 * Les règles sont portées ici, dans une classe testée, plutôt que par un `Assert\Callback` : elles sont réutilisables et
	 * ne dépendent d'aucune entité.
	 */
	final readonly class AuditCriteriaFactory {
		/** Natures d'écriture enregistrées par auditor */
		public const array TYPES = ['insert', 'update', 'remove', 'associate', 'dissociate'];

		/** Clé publique d'une entité : nom court de classe PHP */
		public const string KEY_PATTERN = '/^[A-Za-z][A-Za-z0-9_]*$/';

		/** Empreinte de transaction d'auditor : sha1 en hexadécimal */
		public const string HASH_PATTERN = '/^[0-9a-f]{40}$/';

		/** Date ISO 8601 : jour seul, ou jour et heure avec fraction et décalage facultatifs */
		private const string DATE_PATTERN = '/^\d{4}-\d{2}-\d{2}(?:T\d{2}:\d{2}(?::\d{2}(?:\.\d{1,6})?)?(?:Z|[+-]\d{2}:\d{2})?)?$/';

		/** Longueur maximale d'un identifiant (colonnes `object_id` et `blame_id` d'auditor : 255) */
		private const int MAX_ID_LENGTH = 255;

		/** @param AuditCatalogue $catalogue Entités lisibles */
		public function __construct(private AuditCatalogue $catalogue) {}

		/**
		 * Critères de la recherche `GET /audits` (historique d'un objet, d'une entité ou d'un auteur).
		 *
		 * @param array<string, mixed> $query Paramètres de la requête
		 *
		 * @throws UnprocessableEntityHttpException si un paramètre est invalide ou si ni `entity` ni `author` n'est donné
		 */
		public function fromQuery(array $query): AuditCriteria {
			$errors = [];

			$entityKey = $this->text($query, 'entity', $errors);
			$entity = null;
			if ($entityKey !== null) {
				if (preg_match(self::KEY_PATTERN, $entityKey) !== 1 || ($entity = $this->catalogue->find($entityKey)) === null) {
					$errors[] = sprintf('entity : « %s » n\'est pas une entité auditée consultable. Valeurs possibles : %s.', $entityKey, implode(', ', $this->catalogue->keys()));
				}
			}

			$objectId = $this->identifier($query, 'id', $errors);
			if ($objectId !== null && $entityKey === null) {
				$errors[] = 'id : le paramètre entity est obligatoire pour désigner un objet.';
			}

			$author = $this->identifier($query, 'author', $errors);
			if ($entityKey === null && ($query['author'] ?? '') === '' && ($query['entity'] ?? '') === '') {
				$errors[] = 'Au moins un des paramètres entity ou author est obligatoire.';
			}

			$types = $this->types($query, $errors);
			$after = $this->date($query, 'after', false, $errors);
			$before = $this->date($query, 'before', true, $errors);
			if ($after !== null && $before !== null && $after > $before) {
				$errors[] = 'after : la borne de début doit précéder la borne de fin (before).';
			}

			$this->assertNoErrors($errors);

			return new AuditCriteria($entity, $objectId, $author, null, $types, $after, $before);
		}

		/**
		 * Critères de la lecture d'une transaction (`GET /audits/transactions/{hash}`).
		 *
		 * @throws UnprocessableEntityHttpException si l'empreinte n'a pas 40 caractères hexadécimaux
		 */
		public function fromTransaction(string $hash): AuditCriteria {
			$hash = strtolower($hash);

			if (preg_match(self::HASH_PATTERN, $hash) !== 1) {
				throw new UnprocessableEntityHttpException('hash : l\'empreinte de transaction n\'est pas valide (40 caractères hexadécimaux attendus).');
			}

			return new AuditCriteria(transactionHash: $hash);
		}

		/**
		 * Valide un paramètre de pagination (`page`, `itemsPerPage`) : entier strictement positif.
		 *
		 * @param array<string, mixed> $query Paramètres de la requête
		 *
		 * @throws UnprocessableEntityHttpException si la valeur n'est pas un entier positif
		 */
		public function assertPagination(array $query): void {
			$errors = [];

			foreach (['page', 'itemsPerPage'] as $name) {
				$value = $this->text($query, $name, $errors);

				if ($value !== null && (preg_match('/^[1-9]\d{0,8}$/', $value) !== 1)) {
					$errors[] = sprintf('%s : un entier supérieur ou égal à 1 est attendu.', $name);
				}
			}

			$this->assertNoErrors($errors);
		}

		/**
		 * Lit un paramètre texte : absent ou vide = null ; une liste ou un objet (`entity[]=…`) est refusé.
		 *
		 * @param array<string, mixed> $query
		 * @param list<string>         $errors
		 */
		private function text(array $query, string $name, array &$errors): ?string {
			$value = $query[$name] ?? null;

			if ($value === null || $value === '') {
				return null;
			}

			if (!is_string($value)) {
				$errors[] = sprintf('%s : une valeur simple est attendue.', $name);

				return null;
			}

			return trim($value);
		}

		/**
		 * Lit un identifiant (objet ou auteur) : non vide, 255 caractères au plus, sans caractère de contrôle. Un UUID est
		 * ramené à sa forme canonique (minuscules, RFC 4122), celle qu'auditor enregistre.
		 *
		 * @param array<string, mixed> $query
		 * @param list<string>         $errors
		 */
		private function identifier(array $query, string $name, array &$errors): ?string {
			$value = $this->text($query, $name, $errors);

			if ($value === null || $value === '') {
				return null;
			}

			if (mb_strlen($value) > self::MAX_ID_LENGTH || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
				$errors[] = sprintf('%s : identifiant invalide (255 caractères au plus, sans caractère de contrôle).', $name);

				return null;
			}

			return Uuid::isValid($value) ? Uuid::fromString($value)->toRfc4122() : $value;
		}

		/**
		 * Lit le filtre de nature : une ou plusieurs valeurs séparées par des virgules, toutes parmi TYPES.
		 *
		 * @param array<string, mixed> $query
		 * @param list<string>         $errors
		 *
		 * @return list<string>
		 */
		private function types(array $query, array &$errors): array {
			$value = $this->text($query, 'type', $errors);

			if ($value === null) {
				return [];
			}

			$types = array_values(array_unique(array_filter(array_map('trim', explode(',', strtolower($value))), static fn(string $type): bool => $type !== '')));
			$unknown = array_diff($types, self::TYPES);

			if ($unknown !== [] || $types === []) {
				$errors[] = sprintf('type : « %s » est invalide. Valeurs possibles : %s (séparées par des virgules).', $value, implode(', ', self::TYPES));

				return [];
			}

			return $types;
		}

		/**
		 * Lit une borne de période. Sans décalage, la date est en UTC ; un jour seul vaut le début du jour pour `after` et la
		 * fin du jour pour `before`.
		 *
		 * @param array<string, mixed> $query
		 * @param list<string>         $errors
		 */
		private function date(array $query, string $name, bool $endOfDay, array &$errors): ?DateTimeImmutable {
			$value = $this->text($query, $name, $errors);

			if ($value === null) {
				return null;
			}

			/* Le « + » d'un décalage devient une espace dans une URL non encodée : on le rétablit avant d'analyser */
			$value = (string)preg_replace('/(T\d{2}:\d{2}(?::\d{2}(?:\.\d{1,6})?)?) (\d{2}:\d{2})$/', '$1+$2', $value);

			if (preg_match(self::DATE_PATTERN, $value) !== 1) {
				$errors[] = sprintf('%s : « %s » n\'est pas une date ISO 8601 (ex. 2026-12-01 ou 2026-12-01T08:30:00Z).', $name, $value);

				return null;
			}

			try {
				$date = new DateTimeImmutable($value, new DateTimeZone('UTC'));
			} catch (Exception) {
				$errors[] = sprintf('%s : « %s » n\'est pas une date valide.', $name, $value);

				return null;
			}

			/* Une date impossible (2026-02-31) est « corrigée » par PHP en un autre jour : on la refuse plutôt que la décaler */
			if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $day) === 1 && !checkdate((int)$day[2], (int)$day[3], (int)$day[1])) {
				$errors[] = sprintf('%s : « %s » n\'est pas une date valide.', $name, $value);

				return null;
			}

			if (!str_contains($value, 'T')) {
				return $endOfDay ? $date->setTime(23, 59, 59, 999999) : $date;
			}

			return $date;
		}

		/**
		 * @param list<string> $errors
		 *
		 * @throws UnprocessableEntityHttpException s'il y a au moins une erreur
		 */
		private function assertNoErrors(array $errors): void {
			if ($errors !== []) {
				throw new UnprocessableEntityHttpException(implode(' ', $errors));
			}
		}
	}
