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
	 * Description: Textes OpenAPI en français de la ressource AuditEntry : opérations, paramètres, champs et erreurs.
	 */

	declare(strict_types=1);

	namespace SocioLink\AuditBundle\OpenApi;

	/**
	 * Textes de la documentation OpenAPI de la ressource AuditEntry (en français) : résumé et description de chaque opération,
	 * de chaque paramètre et de chaque champ, et erreurs possibles. Regroupés ici pour que le contrat d'API se relise d'un seul
	 * coup d'œil et que les attributs de la ressource restent lisibles.
	 */
	final class AuditEntryOpenApi {
		/* ── Ressource ─── */


		public const string RESOURCE_DESC = 'Historique des modifications (audits techniques), en lecture seule. Une entrée décrit une écriture sur un objet suivi : création (insert), modification (update), suppression (remove), association (associate) ou dissociation (dissociate) d\'une relation, avec son auteur, sa date et les valeurs avant/après de chaque champ. Les champs sensibles (mots de passe, jetons, secrets) n\'y figurent jamais. Réservé aux rôles autorisés par la configuration du bundle (403 sinon). REST seulement : aucune opération GraphQL.';

		public const string OK_ENTRY = 'L\'entrée d\'historique demandée.';

		public const string OK_LIST = 'Page d\'entrées d\'historique, du plus récent au plus ancien.';

		public const string OK_TRANSACTION = 'Page des entrées de la transaction, du plus récent au plus ancien.';

		public const string PARAM_PAGE = 'Numéro de la page, à partir de 1. Une valeur qui n\'est pas un entier supérieur ou égal à 1 est refusée (422) ; une page au-delà de la dernière est vide.';

		public const string PARAM_ITEMS_PER_PAGE = 'Nombre d\'entrées par page, de 1 jusqu\'au maximum réglé par sociolink_audit.max_items_per_page (150 par défaut) ; au-delà, la taille est ramenée au maximum. 15 par défaut (réglage d\'API Platform). Zéro ou une valeur non entière est refusé (422).';

		/* ── Erreurs communes (reprises par chaque opération) ─── */

		public const string ERR_401 = 'Appelant non authentifié : jeton absent, invalide ou expiré.';

		public const string ERR_403 = 'Accès refusé : le rôle requis pour lire les audits manque.';

		public const string ERR_404_ENTRY = 'Entrée d\'audit introuvable (numéro inexistant ou entité hors du catalogue).';

		public const string ERR_404_TRANSACTION = 'Aucune entrée d\'audit pour cette transaction.';

		public const string ERR_422 = 'Paramètre invalide (entité inconnue, identifiant ou date mal formé, nature inconnue, période incohérente, ni entity ni author fourni, pagination non entière). Le champ « detail » nomme chaque paramètre fautif.';

		public const string ERR_422_ID = 'Identifiant d\'entrée ou empreinte de transaction mal formé.';

		private const string ACCESS = 'Accès réservé aux rôles définis par le réglage `sociolink_audit.security` (par défaut ROLE_SOCIOLINK_ADMIN ou ROLE_AUDIT_READ). ';

		private const string ORDER = 'Résultats du plus récent au plus ancien, paginés (`page`, `itemsPerPage` ; 15 par défaut selon API Platform, maximum réglable par `sociolink_audit.max_items_per_page`, 150 par défaut). ';

		/* ── Opérations ─── */

		public const string GET_SUMMARY = 'Lit une entrée d\'audit';

		public const string GET_DESC = 'Renvoie une entrée d\'historique par son identifiant public « Entité-numéro » (ex. `Profile-42`) : le nom court de l\'entité, un tiret, puis le numéro de la ligne dans sa table d\'audit. L\'identifiant est stable et sans ambiguïté entre les tables. ' . self::ACCESS . 'Erreurs : **401** non authentifié ; **403** rôle manquant ; **404** entrée introuvable ; **422** identifiant mal formé.';

		public const string LIST_SUMMARY = 'Recherche dans l\'historique';

		public const string LIST_DESC = 'Liste des entrées d\'historique selon les critères : l\'historique d\'un objet (`entity` + `id`), de toute une entité (`entity` seul) ou toutes les modifications d\'un auteur, toutes entités confondues (`author`). Au moins `entity` ou `author` est obligatoire. Les filtres `type`, `after` et `before` se combinent avec les autres. ' . self::ORDER . self::ACCESS . 'Erreurs : **401** non authentifié ; **403** rôle manquant ; **422** paramètre invalide.';

		public const string TRANSACTION_SUMMARY = 'Liste les entrées d\'une transaction';

		public const string TRANSACTION_DESC = 'Toutes les entrées écrites par une même transaction (un même enregistrement en base), quelle que soit l\'entité, paginées. L\'empreinte (`hash`) est celle du champ `transactionHash` d\'une entrée. ' . self::ORDER . self::ACCESS . 'Erreurs : **401** non authentifié ; **403** rôle manquant ; **404** aucune entrée pour cette empreinte ; **422** empreinte mal formée (40 caractères hexadécimaux attendus).';

		/* ── Paramètres de recherche ─── */

		public const string PARAM_ENTITY = 'Entité auditée : son nom court, tel qu\'il figure dans le champ `entity` (ex. `Profile`). Sensible à la casse. Une entité inconnue ou exclue est refusée (422). Obligatoire sans `author`.';

		public const string PARAM_ID = 'Identifiant de l\'objet audité (UUID dans SocioLink, ex. `0198c2f4-6d1e-7a3b-8c52-4f6a1b2c3d4e`). Nécessite `entity`.';

		public const string PARAM_AUTHOR = 'Identifiant de l\'auteur des modifications (UUID du profil dans SocioLink). Toutes les entités sont parcourues sauf si `entity` est donné. Obligatoire sans `entity`.';

		public const string PARAM_TYPE = 'Nature de l\'écriture : `insert`, `update`, `remove`, `associate` ou `dissociate`. Plusieurs valeurs se séparent par des virgules (ex. `insert,remove`).';

		public const string PARAM_AFTER = 'Borne de début de période, incluse. Date ISO 8601 : `2026-12-01` (début du jour) ou `2026-12-01T08:30:00Z`. Sans décalage horaire, l\'heure est en UTC ; encodez le « + » d\'un décalage en `%2B`.';

		public const string PARAM_BEFORE = 'Borne de fin de période, incluse. Date ISO 8601 : `2026-12-31` (fin du jour) ou `2026-12-31T23:59:59Z`. Sans décalage horaire, l\'heure est en UTC ; encodez le « + » d\'un décalage en `%2B`.';

		/* ── Champs de la ressource ─── */

		public const string FIELD_ID = 'Identifiant public de l\'entrée : « nom court de l\'entité, tiret, numéro de la ligne d\'audit » (ex. `Profile-42`). Unique et stable entre toutes les tables d\'audit.';

		public const string FIELD_ENTITY = 'Entité auditée : nom court de la classe (ex. `Profile`), clé du catalogue d\'audit.';

		public const string FIELD_OBJECT_ID = 'Identifiant de l\'objet modifié (UUID dans SocioLink).';

		public const string FIELD_TYPE = 'Nature de l\'écriture : création, modification, suppression, association ou dissociation.';

		public const string FIELD_DIFFS = 'Différences par champ. Pour insert, update et remove : `{ "champ": { "old": avant, "new": après } }`, `old` valant null à la création et `new` à la suppression ; un champ JSON imbriqué garde sa structure. Pour associate et dissociate : `source` et `target` (objets liés : identifiant, classe, libellé, table), `is_owning_side` et `table`. Les champs sensibles (mot de passe, jeton, secret…) n\'apparaissent jamais.';

		public const string FIELD_TRANSACTION_HASH = 'Empreinte de la transaction : toutes les entrées d\'un même enregistrement en base la partagent ; elle sert à lire la transaction entière.';

		public const string FIELD_AUTHOR = 'Identifiant de l\'auteur de la modification (UUID du profil dans SocioLink) ; null pour une écriture sans auteur. Un traitement système (commande, tâche planifiée) porte l\'auteur système du réglage `system_actor`.';

		public const string FIELD_APIKEY = 'Référence de la clé d\'API utilisée pour l\'écriture (jamais son secret) ; null si inconnue.';

		public const string FIELD_APPLICATION = 'Application d\'origine de l\'écriture ; null si inconnue.';

		public const string FIELD_IP = 'Adresse IP de l\'appelant ; null pour un traitement système.';

		public const string FIELD_CREATED_AT = 'Date et heure de la modification (ISO 8601).';
	}
