# API

Une API JSON permet à des outils externes de lire les données de gestion-compte sans passer par la base de données.
Elle est préfixée par `/api/v1`.

## Authentification

L'API n'accepte qu'un jeton OAuth2 (`Authorization: Bearer <jeton>`), jamais le cookie de session. Sans jeton valide,
la réponse est `401`, au format du serveur OAuth2 (`{"error": "<code>", "error_description": "<texte>"}`) et non à celui
des autres erreurs.

Les droits sont ceux de l'utilisateur auquel le jeton est lié : un jeton d'un compte sans le rôle demandé par la route
obtient `403`, avec le code `forbidden`.

Un jeton lié à aucun membre (grant `client_credentials`) n'ouvre rien : il est refusé comme un jeton absent (`401`, et non
`403`). Un outil agit pour un membre, avec le grant `password` ou `authorization_code`.

Le serveur OAuth2 est `league/oauth2-server-bundle` ; ses adresses sont `POST /oauth/v2/token` (jeton) et `GET /oauth/v2/auth`
(page d'autorisation). Le jeton est un JWT signé (clés `OAUTH_PRIVATE_KEY` / `OAUTH_PUBLIC_KEY`, voir « Installation »
ci-dessous) ; la réponse du serveur rappelle les portées accordées (`scope`).

Le rôle ne suffit pas : le jeton doit aussi porter la **portée** de la route, demandée par l'outil quand il obtient le
jeton (paramètre `scope`, plusieurs portées séparées par des espaces). Chaque section indique la sienne. Sans elle, la
réponse est `403` `forbidden`.

L'espace membres sert aussi de serveur OAuth2 à d'autres services (wiki, messagerie...), qui reçoivent un jeton de portée
`oauth_login` à chaque connexion d'un membre : un tel jeton n'ouvre aucune route de cette API, quels que soient les rôles
du membre.

Un client OAuth n'obtient que les portées qui lui ont été attribuées (Administration, « Gestion des clients (Oauth) »,
champ « Portées autorisées »). Un client sans liste n'a que `oauth_login` : c'est le cas de tous les clients créés avant
cette API. Créez un client propre à chaque outil qui lit l'API, et ne lui attribuez que les portées dont il a besoin.
Le consentement d'un membre porte sur le client, pas sur la portée : c'est cette liste, et elle seule, qui empêche un
service déjà autorisé à connecter un membre de demander ensuite la portée d'une API.

Une demande de jeton pour une portée que le client n'a pas est refusée (`400`, `invalid_scope`), quel que soit le grant.
Sur la page d'autorisation (`/oauth/v2/auth`), le refus est renvoyé au client : le membre est redirigé vers l'URI de retour
du client avec `error=invalid_scope` et le `state` de la demande (dans la query). Si l'URI de retour n'est pas une de celles du client, il n'y a pas de redirection (`401`, `invalid_client`).
Une demande sans `scope` (grants `password` et `client_credentials`) reçoit les portées du client.

Le grant `password` est limité : 5 demandes par minute pour un même identifiant depuis une même adresse, et 60 par
minute pour une adresse. Au-delà, le serveur répond `429` (`too_many_requests`) avec un en-tête `Retry-After` en
secondes ; les autres grants ne sont pas comptés. L'adresse est celle que Symfony lit : derrière un proxy, il faut
déclarer son réseau dans `TRUSTED_PROXIES`, sinon tous les appels partagent l'adresse du proxy. Le grant
`implicit` n'est pas proposé (un client qui l'avait ne peut plus s'en servir).

Le secret d'un client n'est stocké que haché : l'administration l'affiche une seule fois, à la création du client.

### Installation du serveur OAuth2

Les clés qui signent les jetons ne sont pas dans le dépôt. Générez-les une fois par instance, sans les commiter
(`config/jwt/*.pem` est ignoré par git) :

```
php bin/console league:oauth2-server:generate-keypair --skip-if-exists
```

Avant de la lancer, renseignez dans l'environnement (`.env`) `OAUTH_PRIVATE_KEY` et `OAUTH_PUBLIC_KEY` (où écrire les clés, par
défaut `config/jwt/private.pem` et `config/jwt/public.pem`), `OAUTH_PASSPHRASE` (la phrase secrète de la clé privée, vide pour
une clé sans phrase) et `OAUTH_ENCRYPTION_KEY` (une chaîne secrète, par exemple `openssl rand -hex 32`, qui chiffre les codes
d'autorisation et les jetons de rafraîchissement). Le serveur ne démarre pas sans ces clés : un environnement de
développement neuf doit lancer la commande une fois. Perdre la clé privée ou changer la clé de chiffrement invalide les jetons déjà émis.

À la mise à jour depuis l'ancien serveur (FOSOAuthServerBundle), la migration reprend les clients (identifiant, secret
haché, URI de retour, grants, portées, service) mais pas les jetons déjà émis : chaque outil et chaque membre se
reconnecte une fois. Le grant « extensions » n'existe plus (un client
qui n'avait que lui est désactivé), et le grant `token` (devenu `implicit`) n'est plus proposé.

## Format

* Les dates sont au format ISO 8601, avec le fuseau horaire (`2031-03-10T09:00:00+01:00`). En entrée, les fractions de
  seconde (`2031-03-10T09:00:00.123Z`) sont acceptées.
* Les erreurs ont la forme `{"error": {"code": "<code>", "message": "<texte>"}}`. Le code est stable, le message est
  destiné au développeur. Les erreurs communes à toutes les routes : `403` `forbidden` (rôle manquant), `404` `not_found`
  (aucune route ne correspond au chemin, par exemple un identifiant mal formé), `405` `method_not_allowed` (méthode HTTP
  non acceptée par la route). Deux exceptions : le `401` (voir ci-dessus) et une erreur inattendue (`500`), dont le corps
  n'est pas garanti.
* Les listes sont paginées : `page` (1 par défaut) et `limit` (100 par défaut, 500 au maximum). La réponse contient
  `items`, `page`, `limit` et `total` (le nombre d'éléments de toute la sélection, pas seulement de la page).

## Créneaux

Rôle requis : `ROLE_SHIFT_MANAGER`. Portée du jeton : `api_shifts_read`.

### `GET /api/v1/shifts`

Les créneaux qui chevauchent une période, triés par date de début.

| Paramètre | Obligatoire | Description |
|---|---|---|
| `from`, `to` | oui | Bornes de la période, en date (`2031-03-10`) ou date-heure (`2031-03-10T09:00:00`, avec ou sans fuseau). Une date seule vaut minuit ; pour `to`, elle inclut la journée entière. Un créneau qui se termine exactement à `from`, ou commence exactement à `to`, n'est pas retourné. La période ne peut pas dépasser 31 jours. |
| `status` | non | `all` (défaut), `free` (créneaux sans bénéficiaire) ou `booked` |
| `job` | non | Identifiant d'un poste |
| `beneficiary` | non | Identifiant d'un bénéficiaire |
| `page`, `limit` | non | Pagination |

Exemple de réponse :

```json
{
  "items": [
    {
      "id": 8512,
      "start": "2031-03-10T09:00:00+01:00",
      "end": "2031-03-10T12:00:00+01:00",
      "job": {"id": 3, "name": "Caisse"},
      "formation": null,
      "shifter": {
        "id": 16,
        "memberNumber": 1234,
        "firstname": "Camille",
        "lastname": "DURAND"
      },
      "bookedAt": "2031-03-01T18:02:11+01:00",
      "wasCarriedOut": false,
      "locked": false,
      "fixed": false
    }
  ],
  "page": 1,
  "limit": 100,
  "total": 1
}
```

`shifter` et `bookedAt` valent `null` pour un créneau libre. Les coordonnées (email, téléphone, adresse) ne sont pas
exposées.

Erreurs `400` : `invalid_period` (dates absentes, invalides ou `from` ≥ `to`), `range_too_large` (plus de 31 jours),
`invalid_parameter` (`status`, `job`, `beneficiary`, `page` ou `limit` incorrect).

### `GET /api/v1/shifts/{id}`

Un créneau, au même format que ci-dessus. `{id}` est un entier positif de dix chiffres au plus.

`404` avec le code `shift_not_found` si aucun créneau ne porte cet identifiant. Un identifiant qui n'a pas ce format ne
correspond à aucune route : la réponse est le `404` `not_found` commun.

## Temps des membres

Rôle requis : `ROLE_USER_VIEWER` (celui des gestionnaires de créneaux, `ROLE_SHIFT_MANAGER`, ne suffit pas : le
temps d'un membre est une donnée plus sensible que les créneaux). Portée du jeton : `api_time_logs_read`.

### `GET /api/v1/memberships/{memberNumber}/time-logs`

L'historique du compteur de temps d'un membre, du plus ancien au plus récent : chaque ligne est un événement qui a fait
bouger le compteur (créneau validé, fin de cycle, épargne...). Le membre est désigné par son **numéro d'adhérent** (celui
de la carte), pas par son identifiant interne.

| Paramètre | Obligatoire | Description |
|---|---|---|
| `from`, `to` | non | Bornes sur la date de création. `from` est inclus et `to` exclu. Une date seule vaut minuit ; pour `to`, elle inclut la journée entière. |
| `type` | non | Un ou plusieurs types (`type=1` ou `type=1,10`), voir ci-dessous. Sans ce paramètre, tous les types. |
| `page`, `limit` | non | Pagination |

Exemple de réponse :

```json
{
  "items": [
    {
      "id": 4521,
      "createdAt": "2031-03-10T12:35:00+01:00",
      "time": 180,
      "type": 1,
      "description": "Créneau validé",
      "shiftId": 8512
    }
  ],
  "page": 1,
  "limit": 100,
  "total": 1
}
```

`time` est une durée en minutes, signée : positive quand le membre gagne du temps, négative quand il en perd. `shiftId`
vaut `null` quand la ligne ne concerne pas un créneau.

Types (`TimeLog::TYPE_*`) :

| `type` | Sens |
|---|---|
| 0 | Ajustement manuel (la `description` est libre) |
| 1 | Créneau validé |
| 10 | Créneau invalidé |
| 2 | Début de cycle |
| 3 | Début de cycle, compte gelé |
| 4 | Début de cycle, inscription expirée |
| 6 | Début de cycle, compte exempté de créneau |
| 7 | Début de cycle, compteur de temps incrémenté grâce au compteur épargne |
| 5 | Régulation du bénévolat facultatif |
| 20 | Compteur épargne incrémenté ou décrémenté (il s'agit du compteur d'épargne, pas du compteur de temps) |
| 21 | Créneau libéré, compteur de temps incrémenté grâce au compteur épargne |

Erreurs : `404` `membership_not_found` (aucun membre avec ce numéro), `400` `invalid_period` (`from` ou `to` invalide,
ou `from` ≥ `to`), `400` `invalid_parameter` (`type`, `page` ou `limit` incorrect).

## Adhésions

Rôle requis : `ROLE_USER_VIEWER`. Portée du jeton : `api_memberships_read`.

### `GET /api/v1/memberships`

La situation des adhésions sous forme de chiffres, pour des statistiques d'ensemble. Triées par numéro d'adhérent. Aucune
donnée personnelle (nom, email, téléphone, adresse) n'est donnée.

| Paramètre | Obligatoire | Description |
|---|---|---|
| `status` | non | `active` (défaut : adhésions non retirées), `withdrawn` (retirées), `frozen` (non retirées et gelées) ou `all` |
| `page`, `limit` | non | Pagination |

Exemple de réponse :

```json
{
  "items": [
    {
      "memberNumber": 1234,
      "withdrawn": false,
      "frozen": false,
      "shiftTimeCount": -120,
      "firstShiftDate": "2025-02-03",
      "lastRegistrationDate": "2026-03-10T00:00:00+01:00",
      "beneficiariesCount": 2
    }
  ],
  "page": 1,
  "limit": 100,
  "total": 1
}
```

* `shiftTimeCount` est le compteur de temps, en minutes : la somme des lignes du journal de temps, sauf celles du
  compteur d'épargne (type 20). C'est le même chiffre que celui de l'application. Il est négatif quand le membre est en
  retard sur ses créneaux.
* `firstShiftDate` vaut `null` tant que le membre n'a pas réservé de créneau, et `lastRegistrationDate` s'il n'a aucune
  inscription.
* `beneficiariesCount` est le nombre de bénéficiaires de l'adhésion.

Erreur `400` `invalid_parameter` : `status`, `page` ou `limit` incorrect.

### `GET /api/v1/memberships/participation`

Pour les statistiques de participation : les minutes de créneaux (avec un inscrit) de chaque
adhésion non retirée qui a une date de premier créneau. Rôle `ROLE_USER_VIEWER`, portée `api_memberships_read`, paginé
(`page`, `limit`). Aucune donnée personnelle : ni nom, ni email, ni téléphone.

```json
{"items": [{
  "memberNumber": 1234,
  "frozen": false,
  "previous": {"state": "counted", "minutes": 180},
  "current": {"doneMinutes": 60, "plannedMinutes": 120}
}], "page": 1, "limit": 100, "total": 1}
```

- `previous.state` : `none` (pas encore de cycle précédent), `frozen` (cycle précédent gelé : rien
  n'était attendu) ou `counted` (`minutes` : créneaux de ce cycle).
- `current` : minutes des créneaux déjà passés (`doneMinutes`) et à venir (`plannedMinutes`) dans le
  cycle en cours.

### `GET /api/v1/memberships/{memberNumber}`

Rôle requis : `ROLE_USER_VIEWER`, portée `api_memberships_read`. Une adhésion : les champs de la liste ci-dessus, plus les prénoms et noms de ses
bénéficiaires (le principal en premier) et les bornes de ses cycles précédent et courant.

```json
{
  "memberNumber": 1234,
  "withdrawn": false,
  "frozen": false,
  "shiftTimeCount": -120,
  "firstShiftDate": "2025-02-03",
  "lastRegistrationDate": "2026-03-10T00:00:00+01:00",
  "beneficiariesCount": 1,
  "beneficiaries": [{"id": 16, "firstname": "Camille", "lastname": "DURAND"}],
  "cycles": {
    "previous": {"start": "2026-11-16T00:00:00+01:00", "end": "2026-12-13T23:59:59+01:00"},
    "current": {"start": "2026-12-14T00:00:00+01:00", "end": "2027-01-10T23:59:59+01:00"}
  },
  "exemptions": [{"start": "2026-12-01", "end": "2027-02-28"}]
}
```

`exemptions` : les exemptions de créneaux de l'adhésion qui se terminent au plus tôt le premier jour du cycle précédent
(ou aujourd'hui quand `cycles` est `null`), par date de début. Dates incluses, sans le motif (texte libre, parfois privé).

`cycles` vaut `null` quand les cycles ne peuvent pas être connus : cycles propres à chaque adhésion (voir
`GET /api/v1/config/cycle`) pour une adhésion qui n'a pas encore de première date de créneau. Erreur `404`
`membership_not_found`.

## Bénéficiaires

### `GET /api/v1/beneficiaries?search=`

Rôle requis : `ROLE_USER_VIEWER`, portée `api_beneficiaries_read`. Recherche pour une saisie semi-automatique, parmi les bénéficiaires des adhésions non
retirées. `search` est obligatoire (au moins 2 caractères) : chaque mot doit être le début du prénom, du nom ou du
numéro d'adhérent, dans n'importe quel ordre, sans tenir compte des majuscules. Triés par nom, prénom. Pagination
`page` / `limit`.

Si `search` est le scan d'un badge (13 chiffres, avec un EAN-13 valide ; si le lecteur perd le 0 de tête, c'est au
client de le remettre), la réponse contient le bénéficiaire de ce badge, s'il est activé (au plus un résultat).

```json
{"items": [{"id": 16, "firstname": "Camille", "lastname": "DURAND", "memberNumber": 1234}], "page": 1, "limit": 100, "total": 1}
```

Erreur `400` `invalid_parameter` : `search` absent ou trop court, `page` ou `limit` incorrect.

### `GET /api/v1/beneficiaries/contacts?ids=`

Rôle requis : `ROLE_USER_VIEWER`, portée `api_beneficiaries_read`. Coordonnées de bénéficiaires, par identifiant (`ids` : de 1 à 200 identifiants séparés
par des virgules). Les identifiants inconnus sont ignorés. Ce sont des données personnelles : un outil qui les affiche doit
les masquer tant que l'utilisateur ne les demande pas.

```json
{"items": [{"id": 16, "email": "camille@example.org", "phone": "0612345678"}]}
```

`email` et `phone` valent `null` s'ils ne sont pas renseignés. Erreur `400` `invalid_parameter` : `ids` absent, mal formé ou trop long.

## Configuration

### `GET /api/v1/config/cycle`

Rôle requis : `ROLE_USER` (tout utilisateur), portée `api_config_read`. Les réglages qu'il faut pour lire les compteurs de temps comme le fait
l'application.

```json
{"cycleType": "abcd", "cycleDays": 28, "dueDurationByCycle": 180, "minShiftDuration": 90}
```

* `cycleType` : `abcd` (cycles de quatre semaines alignés sur les semaines A à D, les mêmes pour tous) ou une autre
  valeur (le cycle de chaque adhésion commence à sa première date de créneau).
* `cycleDays` : nombre de jours d'un cycle.
* `dueDurationByCycle` : minutes dues par cycle.
* `minShiftDuration` : durée, en minutes, du plus court des créneaux.

### `POST /api/v1/shifts/{id}/validate`

Rôle requis : `ROLE_SHIFT_MANAGER`, portée `api_shifts_write`. Enregistre que la personne inscrite au créneau était là ou non.

Corps JSON : `{"wasCarriedOut": true}` (vrai : présente ; faux : absente). Une absence peut toujours être enregistrée : gestion-compte ne distingue pas « absent » de « pas encore pointé » (les deux valent `wasCarriedOut: false`). Les écritures du journal de temps qui en
résultent sont celles de l'application (elles dépendent de la configuration de la coopérative, par exemple du lecteur
de cartes).

Réponse `200` : le créneau. Erreurs : `404` `shift_not_found`, `409` `no_shifter` (personne n'est inscrit),
`already_validated` (la présence est déjà validée), `422` `invalid_body`.

## Utilisateur du jeton

### `GET /api/v1/me`

Rôle requis : `ROLE_USER` (tout utilisateur), portée `api_me_read`. Dit à qui appartient le jeton : un outil qui connecte un membre avec le
grant `password` appelle cette route pour savoir qui il est et ce qu'il a le droit de faire. Seules les coordonnées de
l'utilisateur du jeton sont données.

```json
{
  "userId": 7,
  "username": "camille",
  "email": "camille@example.org",
  "roles": ["ROLE_USER"],
  "beneficiary": {"id": 16, "firstname": "Camille", "lastname": "DURAND"},
  "membership": {"memberNumber": 1234, "withdrawn": false, "frozen": false}
}
```

`beneficiary` et `membership` valent `null` pour un compte sans adhésion.
