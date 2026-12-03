# SocioLink\AuditBundle

Expose en **lecture seule**, par API Platform, l'historique que
[damienharper/auditor](https://github.com/DamienHarper/auditor) enregistre : qui a modifié quoi, quand, avec quelle clé d'API,
et les valeurs avant/après de chaque champ.

Il sert les APIs SocioLink (Profile, Fleet, Property, Business) sans qu'aucune ne recopie de code d'audit : chacune installe le
bundle, dit QUI écrit (une classe à écrire) et obtient les routes `/audits`.

> **Licence.** Ce dépôt est public afin d'être distribué via Packagist, mais il n'est **pas** open source : aucun droit
> d'utilisation, de modification ou de redistribution n'est accordé en dehors des projets explicitement autorisés par
> l'auteur. Voir [LICENSE](LICENSE).

## Ce que fait le bundle

- **Ressource `AuditEntry`**, REST seulement (aucune opération GraphQL), en lecture seule, avec un provider dédié.
- **Catalogue calculé** des entités auditées : lu dans la configuration du provider Doctrine d'auditor (attribut
  `#[Auditable]`), sans liste à tenir. La clé publique est le nom court de la classe (`Profile`, `Document`).
- **Auteur enregistré explicitement** : l'application implémente `AuditActorProviderInterface` ; le bundle branche dessus
  `user_provider`, `security_provider` et `extra_data_provider` de `dh_auditor`.
- **Sécurité** par une expression réglable (par défaut `ROLE_SOCIOLINK_ADMIN` ou `ROLE_AUDIT_READ`).
- **Données sensibles** (mots de passe, jetons, secrets…) jamais exposées dans les différences.
- **Documentation OpenAPI en français** : résumé et description de chaque opération, de chaque paramètre et de chaque champ,
  erreurs possibles.

## Prérequis

|                | Minimum                                                            |
|----------------|--------------------------------------------------------------------|
| PHP            | 8.5                                                                |
| Symfony        | 8.0 (testé en 8.2)                                                 |
| API Platform   | 5.0 (`api-platform/symfony` ; `use_symfony_listeners` indifférent) |
| auditor-bundle | `damienharper/auditor-bundle` ^7.2                                 |
| Doctrine       | ORM 3.5, DBAL 4 (testé sur SQLite et PostgreSQL 18) |

Toutes les tables d'audit doivent se trouver sur **une seule connexion** (une requête `UNION ALL` les parcourt) : sinon le
catalogue refuse de se construire avec un message explicite.

## Installation

```bash
composer require sociolink/audit-bundle
```

```php
// config/bundles.php (si Flex ne l'a pas fait)
return [
    // …
    SocioLink\AuditBundle\SocioLinkAuditBundle::class => ['all' => true],
];
```

API Platform découvre seul la ressource du bundle (dossier `src/ApiResource` de chaque bundle) : le bundle ne touche pas à
`api_platform.mapping.paths`, et l'application garde ses chemins par défaut. Le bundle règle `user_provider`,
`security_provider` et `extra_data_provider` de `dh_auditor` : **aucune autre configuration n'est nécessaire** pour qu'il
fonctionne. Les routes d'API Platform sont déjà importées par l'application (`resource: .`, `type: api_platform`).

Le bundle retire aussi du conteneur :

- l'abonné console d'auditor-bundle (il remplacerait l'auteur par le **nom de la commande** en ligne de commande, alors que le
  bundle y enregistre l'auteur système) ;
- le contrôleur de la visionneuse HTML d'auditor-bundle quand Twig n'est pas installé (API pure) : ce retrait remplace celui
  que l'application faisait dans son `Kernel`.

## Configuration

`config/packages/sociolink_audit.yaml` : toutes les clés sont facultatives.

```yaml
sociolink_audit:
    # Expression de sécurité API Platform exigée pour lire les audits (403 sinon, 401 sans jeton).
    security: "is_granted('ROLE_SOCIOLINK_ADMIN') or is_granted('ROLE_AUDIT_READ')"

    # Préfixe des routes, ajouté APRÈS celui d'API Platform. Vide : /api/audits.
    # '/internal' : /api/internal/audits.
    route_prefix: ''

    # Entités dont l'historique n'est pas exposé : nom court (Profile) ou classe complète (App\Entity\Profile).
    excluded_entities: []

    # Champs jamais exposés dans les différences (masqués à la lecture).
    ignored_fields:
        # Toutes entités : nom exact OU fin de nom, sans tenir compte de la casse ni des séparateurs.
        # Renseigner cette liste REMPLACE la liste par défaut ci-dessous.
        global: [password, plainPassword, token, secret, apikey, accessToken, refreshToken, privateKey, passphrase, clientSecret]
        # Champs supplémentaires d'une entité (nom court), nom exact.
        entities:
            Profile: [socialSecurityNumber]

    # Auteur enregistré hors requête HTTP (commande, tâche planifiée, worker).
    system_actor: system

    # Taille maximale d'une page (?itemsPerPage=…).
    max_items_per_page: 150

    # Service qui implémente AuditActorProviderInterface. Sans valeur : l'unique implémentation de l'application
    # (reconnue par autoconfiguration), à défaut le fournisseur par défaut.
    actor_provider: null
```

Le nombre d'éléments par défaut (15) reste celui d'API Platform (`defaults.pagination_items_per_page`).

### Catalogue des entités

La clé d'une entité est le **nom court de sa classe**. Le catalogue est calculé à la première utilisation (jamais au
démarrage) à partir des entités que le provider Doctrine d'auditor audite, moins `excluded_entities`.

Deux entités auditées de même nom court (`App\Entity\Profile` et `App\Legacy\Profile`) sont **une erreur explicite** (la clé
serait ambiguë) : excluez l'une d'elles par son nom de classe complet. La commande suivante affiche le catalogue et échoue
avec le message d'erreur s'il y a un doublon, ce qui permet de le détecter au déploiement plutôt qu'à la première requête :

```bash
bin/console sociolink:audit:catalogue
```

## Dire QUI écrit : `AuditActorProviderInterface`

```php
interface AuditActorProviderInterface {
    /** @return AuditActor|null null : la requête n'a pas d'auteur identifiable (entrée d'audit sans auteur) */
    public function actor(): ?AuditActor;
}

final readonly class AuditActor {
    public function __construct(
        public ?string $id,            // identifiant de l'auteur (UUID de profil)
        public ?string $username = null,
        public ?string $apikey = null, // référence de la clé d'API (jamais son secret)
        public ?string $application = null,
        public ?string $ip = null,
    ) {}
}
```

Une classe qui implémente l'interface est reconnue automatiquement (autoconfiguration). Si plusieurs l'implémentent, désignez
la bonne par `sociolink_audit.actor_provider`.

Où va chaque information :

| Donnée        | Stockée dans                         | Lue dans la réponse |
|---------------|--------------------------------------|---------------------|
| `id`          | `blame_id` (auditor)                 | `author`            |
| `username`    | `blame_user` (auditor)               | -                   |
| `ip`          | `ip` (auditor, `security_provider`)  | `ip`                |
| `apikey`      | `extra_data` (`extra_data_provider`) | `apikey`            |
| `application` | `extra_data` (`extra_data_provider`) | `application`       |

### Hors requête HTTP

Le fournisseur de l'application n'est interrogé que **pendant une requête**. En ligne de commande (fixtures, tâches
planifiées, workers), le bundle enregistre l'auteur `system_actor` (nom d'utilisateur `system:<commande>`) sans rien demander à
l'application. Une requête sans auteur identifiable (`actor()` renvoie `null`) est enregistrée **sans auteur**.

### Fournisseur par défaut

Sans fournisseur d'application : `id` = `getUserIdentifier()` de l'utilisateur Symfony authentifié, `ip` = IP du client de la
requête.

## Routes

Préfixe d'API Platform + `route_prefix` (vide par défaut). Toutes en `GET`, toutes soumises à l'expression `security`.

| Route                                  | Rôle                                                     |
|----------------------------------------|----------------------------------------------------------|
| `GET /audits?entity=Profile&id={uuid}` | Historique d'un objet                                    |
| `GET /audits?entity=Profile`           | Dernières modifications de toute une entité              |
| `GET /audits?author={uuid}`            | Modifications d'un auteur, **toutes entités confondues** |
| `GET /audits/{id}`                     | Une entrée, par son identifiant public (`Profile-42`)    |
| `GET /audits/transactions/{hash}`      | Toutes les entrées d'une même transaction                |

### Paramètres de `GET /audits`

| Paramètre      | Description                                                                                                 |
|----------------|-------------------------------------------------------------------------------------------------------------|
| `entity`       | Nom court de l'entité (sensible à la casse). Obligatoire sans `author`.                                     |
| `id`           | Identifiant de l'objet audité (un UUID est normalisé en minuscules). Nécessite `entity`.                    |
| `author`       | Identifiant de l'auteur (un UUID est normalisé). Obligatoire sans `entity` ; combinable avec `entity`.      |
| `type`         | `insert`, `update`, `remove`, `associate`, `dissociate` ; plusieurs valeurs séparées par des virgules.      |
| `after`        | Début de période, **inclus**. `2026-12-01` (début du jour) ou `2026-12-01T08:30:00Z`. Sans décalage : UTC.  |
| `before`       | Fin de période, **incluse**. `2026-12-31` (fin du jour) ou `2026-12-31T23:59:59Z`.                          |
| `page`         | Numéro de page, à partir de 1.                                                                              |
| `itemsPerPage` | Entrées par page : 15 par défaut, `max_items_per_page` au plus (150 par défaut).                            |

Encodez le `+` d'un décalage horaire en `%2B` dans une URL (`2026-12-01T09:00:00%2B01:00`). Un `+` non encodé, reçu comme une
espace, est tout de même compris.

Les résultats sont triés **du plus récent au plus ancien** (à date égale : nom d'entité croissant, puis numéro décroissant :
l'ordre reste stable d'une page à l'autre). `GET /audits/transactions/{hash}` est aussi paginé (une transaction peut toucher
beaucoup de lignes).

### Identifiant public d'une entrée

`<Entité>-<numéro de la ligne d'audit>`, par exemple `Profile-42` ou `Document-7`. Le numéro est celui de la colonne `id` de la
table `*_audit` de l'entité ; deux tables ont chacune leur ligne n° 1, le préfixe d'entité lève l'ambiguïté. Le tiret ne peut
pas figurer dans un nom court de classe PHP : la coupure est sans équivoque. L'identifiant est stable (les lignes d'audit ne
sont jamais renumérotées).

### Erreurs

Réponses `application/problem+json` (RFC 7807 d'API Platform) :

| Code | Cas                                                                                                                    |
|------|------------------------------------------------------------------------------------------------------------------------|
| 401  | Appelant non authentifié.                                                                                              |
| 403  | Rôle manquant. Contrôlé **avant** toute lecture : un non-autorisé ne peut pas distinguer un 403 d'un 404 ou d'un 422.  |
| 404  | `GET /audits/{id}` : entrée inexistante ou entité absente du catalogue ; `GET …/transactions/{hash}` : aucune entrée.  |
| 422  | Paramètre invalide (voir ci-dessous).                                                                                  |

Un 422 est rendu pour : entité inconnue ou exclue (la liste des valeurs possibles est dans le message), `id` sans `entity`, ni
`entity` ni `author`, nature inconnue, date illisible ou impossible (`2026-02-31`), `after` après `before`, `page` ou
`itemsPerPage` non entiers (ou nuls), identifiant d'entrée ou empreinte de transaction mal formés. Le champ `detail` nomme
**chaque** paramètre fautif.

Une entité inconnue dans `?entity=` est un **422** (le client a mal formé sa demande) ; une entité inconnue dans `/audits/{id}`
est un **404** (l'entrée n'existe pas).

## Exemples de réponses

Historique d'un objet (`Accept: application/ld+json`) :

```json
{
  "@context": "/api/contexts/AuditEntry",
  "@id": "/api/audits",
  "@type": "Collection",
  "totalItems": 2,
  "member": [
    {
      "@id": "/api/audits/Profile-2",
      "@type": "AuditEntry",
      "id": "Profile-2",
      "entity": "Profile",
      "objectId": "0198c2f4-6d1e-7a3b-8c52-4f6a1b2c3d4e",
      "type": "update",
      "diffs": { "displayName": { "old": "Régie A", "new": "Régie B" } },
      "transactionHash": "a94a8fe5ccb19ba61c4c0873d391e987982fbbd3",
      "author": "e5d46200-3cca-44ca-9e47-104564e0d075",
      "apikey": "key_8f3a2c",
      "application": "sociolink-web",
      "ip": "203.0.113.7",
      "createdAt": "2026-12-01T08:30:00+00:00"
    },
    {
      "@id": "/api/audits/Profile-1",
      "@type": "AuditEntry",
      "id": "Profile-1",
      "entity": "Profile",
      "objectId": "0198c2f4-6d1e-7a3b-8c52-4f6a1b2c3d4e",
      "type": "insert",
      "diffs": {
        "displayName": { "old": null, "new": "Régie A" },
        "id": { "old": null, "new": "0198c2f4-6d1e-7a3b-8c52-4f6a1b2c3d4e" }
      },
      "transactionHash": "0152949814738770f6ebcd59066d1a59ec6c7509",
      "author": "e5d46200-3cca-44ca-9e47-104564e0d075",
      "apikey": "key_8f3a2c",
      "application": "sociolink-web",
      "ip": "203.0.113.7",
      "createdAt": "2026-12-01T08:00:00+00:00"
    }
  ]
}
```

Les champs sans valeur restent présents à `null` (le contrat de la réponse ne change pas selon les données).

### Forme des `diffs`

- **insert, update, remove** : `{ "champ": { "old": avant, "new": après } }`, les deux clés toujours présentes (`old` vaut
  `null` à la création, `new` à la suppression). Un champ JSON garde sa structure imbriquée, chaque feuille étant
  `{old, new}`. Pour `remove`, l'objet supprimé est décrit par ses valeurs d'avant (`id`, `class`, `label`, `table`).
- **associate, dissociate** : `source` et `target` (objets liés : identifiant, classe, libellé, table), `is_owning_side` et
  `table`.

### Erreur 422

```json
{
  "title": "An error occurred",
  "detail": "entity : « Nope » n'est pas une entité auditée consultable. Valeurs possibles : Document, Profile, Tag. after : « x » n'est pas une date ISO 8601 (ex. 2026-12-01 ou 2026-12-01T08:30:00Z).",
  "status": 422,
  "type": "/errors/422"
}
```

## Données sensibles

Les champs sensibles n'apparaissent **jamais** dans `diffs`, quelle que soit la nature de l'entrée (insertion, modification,
suppression) et à n'importe quelle profondeur d'un champ JSON.

- Liste **globale** (`ignored_fields.global`) : `password`, `plainPassword`, `token`, `secret`, `apikey`, `accessToken`,
  `refreshToken`, `privateKey`, `passphrase`, `clientSecret`. Les noms sont comparés **sans casse ni séparateurs**
  (`plain_password` = `plainPassword`) et par **nom exact ou fin de nom** : `resetToken` est masqué par `token`, `apiKey` par
  `apikey`. Le choix est volontairement large : mieux vaut masquer un champ de trop qu'en laisser passer un. Un champ comme
  `tokenType` n'est pas touché.
- Liste **par entité** (`ignored_fields.entities`) : noms exacts, pour cette entité seule.
- Le masquage se fait **à la lecture** : la colonne `diffs` garde ce qu'auditor a écrit, l'API ne l'expose jamais. Pour qu'une
  valeur ne soit même pas écrite en base, marquez la propriété `#[Ignore]` (attribut d'auditor) ou listez-la dans
  `dh_auditor.providers.doctrine.ignored_columns`.
- L'entrée reste visible quand le seul champ modifié est sensible : `diffs` est alors vide (on sait qu'une modification a eu
  lieu, sans en connaître la valeur).

## Brancher le bundle dans l'API Profile

1. Installer le bundle et l'activer dans `config/bundles.php`.
2. Écrire le fournisseur d'auteur à partir de `Caller` (UUID de l'auteur = `Caller::author()`) :

```php
namespace App\Security;

use SocioLink\AuditBundle\Actor\AuditActor;
use SocioLink\AuditBundle\Actor\AuditActorProviderInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

final readonly class AuditActorProvider implements AuditActorProviderInterface {
    public function __construct(private Security $security, private RequestStack $requestStack) {}

    public function actor(): ?AuditActor {
        $caller = $this->security->getUser();

        if (!$caller instanceof Caller) {
            return null;
        }

        return new AuditActor(
            id: $caller->author()->toRfc4122(),
            apikey: $caller->apikey,
            application: $caller->application,
            ip: $this->requestStack->getCurrentRequest()?->getClientIp(),
        );
    }
}
```

3. `config/packages/sociolink_audit.yaml` :

```yaml
sociolink_audit:
    system_actor: 'e5d46200-3cca-44ca-9e47-104564e0d075'   # AuthorProvider::SYSTEM_PROFILE
```

4. `config/packages/dh_auditor.yaml` : ne désignez ni `user_provider` ni `security_provider` (le bundle s'en charge) ;
   `viewer: false` peut rester.
5. `src/Kernel.php` : le retrait de `ViewerController` reste nécessaire tant que Twig est installé (Profile l'installe pour
   ses PDF) ; le bundle ne le fait que sans Twig.

Rien ne change dans les entités : elles restent marquées `#[Auditable]`. Le maximum de pagination est fixé par le bundle sur ses
opérations (`max_items_per_page`), indépendamment du `pagination_maximum_items_per_page` global d'API Platform.

## Choix de conception

- **Une requête, toutes les tables.** `GET /audits?author=…` parcourt toutes les tables d'audit. Le lecteur construit un
  `UNION ALL` des tables concernées pour trier, compter et paginer correctement l'ensemble (lire table par table ne peut ni
  trier ni paginer globalement). Deux temps : l'`UNION` ne porte que (entité, numéro, date), puis les lignes complètes de la
  page sont relues par numéros. Tous les critères sont des paramètres liés.
- **Une sécurité évaluée par API Platform.** L'expression `security` est posée sur chaque opération par un décorateur des
  métadonnées d'API Platform, avec le préfixe de route et le maximum de pagination. API Platform l'évalue avant le provider.
- **Pas d'`Assert\Callback`.** La validation des paramètres est dans `AuditCriteriaFactory`, testée.

## Qualité

```bash
composer check      # PHPStan (niveau 6) puis PHPUnit
composer analyse
composer test
```

Les tests utilisent un noyau complet (FrameworkBundle, SecurityBundle, Doctrine ORM sur SQLite en mémoire, auditor-bundle,
API Platform) et passent chaque route HTTP, avec quatre variantes de configuration (application, fournisseur par défaut,
préfixe et sécurité personnalisés, API Platform sans `use_symfony_listeners`).

Pour rejouer la suite sur PostgreSQL, la base des APIs, donner une base de test vide (son schéma est recréé à chaque test) :

```powershell
$env:AUDIT_TEST_DATABASE_URL = 'postgresql://<utilisateur>:<mot de passe>@127.0.0.1:5436/sociolink_audit_bundle_test?serverVersion=18&charset=utf8'
composer test
```

## Versions

Versionnage sémantique ; voir le [CHANGELOG](CHANGELOG.md).
