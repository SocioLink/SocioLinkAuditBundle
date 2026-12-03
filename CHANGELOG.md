# Changelog

Toutes les modifications notables de ce bundle sont consignées dans ce fichier.

Le format suit [Keep a Changelog 1.1.0](https://keepachangelog.com/fr/1.1.0/) et le projet respecte le
[versionnage sémantique 2.0.0](https://semver.org/lang/fr/).
Les ruptures de compatibilité sont signalées par **⚠ Rupture**.

## [Non publié]

## [1.0.1] — 2026-12-03

### Corrigé

- **Ressources de l'application conservées** : le bundle n'ajoute plus son dossier à `api_platform.mapping.paths`. Une
  liste non vide faisait abandonner à API Platform ses chemins par défaut (`src/ApiResource`, `src/Entity` du projet) :
  toutes les ressources d'une application qui ne déclarait pas ces chemins disparaissaient. API Platform découvre seul la
  ressource du bundle. Test de non-régression : `ApplicationResourcesTest`.

## [1.0.0] — 2026-12-04

Première version. Suite de tests passée sur SQLite et sur PostgreSQL 18 (`AUDIT_TEST_DATABASE_URL`).

### Ajouté

- Ressource API Platform `AuditEntry`, REST seulement et en lecture seule, avec son provider :
  - `GET /audits?entity=…&id=…` : historique d'un objet ; `GET /audits?entity=…` : d'une entité ;
  - `GET /audits?author=…` : modifications d'un auteur, toutes entités confondues (requête `UNION ALL` unique : tri, décompte
    et pagination corrects sur l'ensemble) ;
  - `GET /audits/{id}` : une entrée, par un identifiant public `<Entité>-<numéro>` stable et sans ambiguïté entre tables ;
  - `GET /audits/transactions/{hash}` : toutes les entrées d'une transaction (paginées).
  - Filtres `type` (insert, update, remove, associate, dissociate), `after` et `before` (ISO 8601) ; paramètres validés (422
    qui nomme chaque paramètre fautif) ; 404 pour une entrée ou une transaction inconnue.
  - Pagination par page (`page`, `itemsPerPage`), maximum réglable (150), tri du plus récent au plus ancien.
- Catalogue des entités calculé depuis la configuration du provider Doctrine d'auditor : clé = nom court de la classe, doublon
  refusé par une erreur explicite, exclusions par `excluded_entities`. Commande `sociolink:audit:catalogue`.
- `AuditActorProviderInterface` : l'application déclare l'auteur (identifiant, clé d'API, application, IP). Le bundle branche
  `user_provider`, `security_provider` et `extra_data_provider` de `dh_auditor`. Fournisseur par défaut (utilisateur Symfony et
  IP de la requête) ; hors requête, auteur système réglable (`system_actor`).
- Champs sensibles jamais exposés (liste globale par défaut et liste par entité), masqués à la lecture ; différences
  normalisées en `{old, new}`.
- Sécurité par une expression réglable (`ROLE_SOCIOLINK_ADMIN` ou `ROLE_AUDIT_READ` par défaut), évaluée avant toute lecture.
- Configuration `sociolink_audit` : `security`, `route_prefix`, `excluded_entities`, `ignored_fields`, `system_actor`,
  `max_items_per_page`, `actor_provider`.
- Documentation OpenAPI en français : résumé et description de chaque opération, de chaque paramètre et de chaque champ, erreurs
  possibles.
- Retrait automatique de l'abonné console et, sans Twig, du contrôleur de la visionneuse d'auditor-bundle.

[Non publié]: https://github.com/SocioLink/SocioLinkAuditBundle/compare/v1.0.0...main
[1.0.0]: https://github.com/SocioLink/SocioLinkAuditBundle/releases/tag/v1.0.0
