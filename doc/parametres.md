# Paramètres de configuration

Cette page décrit, variable par variable, ce que fait chaque réglage de l'application : où il est lu, les valeurs acceptées, ce qui se passe s'il est absent, et surtout ce qu'il change réellement dans l'application (pages, mails, règles de réservation, contrôles d'accès).

## Où sont les réglages

Il n'y a plus de fichier `parameters.yml` : depuis Symfony 4, les réglages sont des **variables d'environnement**.

- Le fichier [`.env.dist`](../.env.dist) est le modèle, versionné et commenté. On le copie en `.env` (non versionné) et on y met les valeurs de l'instance. Un fichier `.env.local` ou une vraie variable d'environnement du système (Docker, php-fpm, serveur web) prend le pas sur `.env` : l'ordre exact est donné dans la partie 1.
- [`config/services.yaml`](../config/services.yaml), section `parameters:`, lit ces variables et en fait des paramètres du conteneur de services (`%env(bool:NOM)%`, `%env(default:nom_default:int:NOM)%`…). Les paramètres sont ensuite injectés dans les services par nom d'argument (section `bind:`) ou exposés à Twig (`config/packages/twig.yaml`).
- Quelques variables sont lues directement par `config/packages/*.yaml` (sécurité, OAuth2, OIDC, sessions, journaux), sans passer par `services.yaml`.
- Avec la pile Docker de production, l'application est configurée par un fichier `app.env` (un `.env` Symfony) ; les variables de la pile elle-même (domaine, base de données, version) sont dans `.docker/prod/.env`. Voir la partie 1.

Pour reporter les valeurs d'une très ancienne installation (`parameters.yml`), voir [maj-v2.0.md](maj-v2.0.md).

## Comment lire les fiches

Chaque variable a une fiche avec les mêmes rubriques :

- **Rôle** : ce que règle la variable, en une phrase ;
- **Type et valeurs** : le format attendu, l'unité (minutes, heures, jours…), et ce qui se passe avec une valeur invalide ;
- **Si absente** : la variable est obligatoire (l'application échoue) ou elle a une valeur par défaut (laquelle, et où elle est définie) ;
- **Effets** : ce qui change précisément dans l'application, avec les fichiers du code concernés ;
- **À savoir** : les pièges, les interactions avec d'autres variables, ce qu'il faut faire après un changement.

Les références de la forme `fichier:ligne` renvoient au code au moment de la rédaction ; les numéros de ligne bougent avec le code.

Cette documentation a été établie en lisant le code, sans exécuter l'application pour chaque réglage. Quand un comportement n'a pas pu être confirmé, la fiche le dit (« non vérifié »).

## Les quatre parties

1. **Infrastructure, sécurité et pile Docker de production** : environnement, secret de l'application, base de données, courrier, sessions, contrôle d'adresse IP du lieu, journaux, serveur OAuth2, pile Docker.
2. **Marque, mails, adhésion et intégrations** : adresses d'expédition, identité du site, durée d'adhésion, HelloAsso, Igloohome, bénéficiaires, icônes des membres, boîtier à clés.
3. **Créneaux, cycles, badges et ouverture du magasin** : types de cycle, temps dû, réservation, volant/fixe, badges, épargne de temps, en-tête ouvert/fermé.
4. **Affichage du profil et de l'administration, connexion OIDC (Keycloak)**.

## Index des variables

**Partie 1 — Infrastructure, sécurité et pile Docker de production**

[`Étapes réelles`](#tapes-relles) · [`Résumé de priorité (du plus fort au plus faible)`](#rsum-de-priorit-du-plus-fort-au-plus-faible) · [`En production Docker`](#en-production-docker) · [`Syntaxe des fichiers `.env` (rappels utiles)`](#syntaxe-des-fichiers-env-rappels-utiles) · [`SYMFONY_ENV`](#symfony_env) · [`PHP_USER`](#php_user) · [`PHP_IDE_CONFIG`](#php_ide_config) · [`PHP_MEMORY_LIMIT`](#php_memory_limit) · [`PHP_SERVICE_NAME`](#php_service_name) · [`APP_ENV`](#app_env) · [`APP_DEBUG`](#app_debug) · [`APP_SECRET`](#app_secret) · [`TRUSTED_PROXIES`](#trusted_proxies) · [`TRUSTED_HOSTS`](#trusted_hosts) · [`DATABASE_URL`](#database_url) · [`DATABASE_TEST_HOST`](#database_test_host) · [`MAILER_DSN`](#mailer_dsn) · [`MAIL_QUEUE_ENABLED`](#mail_queue_enabled) · [`SUPER_ADMIN_USERNAME`](#super_admin_username) · [`SUPER_ADMIN_INITIAL_PASSWORD`](#super_admin_initial_password) · [`ROUTER_REQUEST_CONTEXT_HOST`](#router_request_context_host) · [`ROUTER_REQUEST_CONTEXT_SCHEME`](#router_request_context_scheme) · [`ROUTER_REQUEST_CONTEXT_BASE_URL`](#router_request_context_base_url) · [`REMEMBER_ME_LIFETIME`](#remember_me_lifetime) · [`SESSION_COOKIE_LIFETIME`](#session_cookie_lifetime) · [`SESSION_GC_MAXLIFETIME`](#session_gc_maxlifetime) · [`ENABLE_PLACE_LOCAL_IP_ADDRESS_CHECK`](#enable_place_local_ip_address_check) · [`PLACE_LOCAL_IP_ADDRESS`](#place_local_ip_address) · [`Architecture réelle (`config/packages/*/monolog.yaml`)`](#architecture-relle-configpackagesmonologyaml) · [`LOGGING_MATTERMOST_ENABLED`](#logging_mattermost_enabled) · [`LOGGING_MATTERMOST_LEVEL`](#logging_mattermost_level) · [`LOGGING_MATTERMOST_URL`](#logging_mattermost_url) · [`LOGGING_MATTERMOST_CHANNEL`](#logging_mattermost_channel) · [`LOGGING_STDOUT_ENABLED`](#logging_stdout_enabled) · [`LOGGING_STDOUT_LEVEL`](#logging_stdout_level) · [`OAUTH_PRIVATE_KEY`](#oauth_private_key) · [`OAUTH_PUBLIC_KEY`](#oauth_public_key) · [`OAUTH_PASSPHRASE`](#oauth_passphrase) · [`OAUTH_ENCRYPTION_KEY`](#oauth_encryption_key) · [`APP_VERSION`](#app_version) · [`APP_IMAGE, WEB_IMAGE`](#app_image-web_image) · [`SITE_ADDRESS`](#site_address) · [`HTTP_PUBLISH, HTTPS_PUBLISH`](#http_publish-https_publish) · [`CADDY_TRUSTED_PROXIES`](#caddy_trusted_proxies) · [`MARIADB_DATABASE, MARIADB_USER, MARIADB_PASSWORD, MARIADB_ROOT_PASSWORD`](#mariadb_database-mariadb_user-mariadb_password-mariadb_root_password) · [`APP_ENV_FILE`](#app_env_file) · [`OAUTH_KEYS_DIR`](#oauth_keys_dir) · [`BACKUP_DIR`](#backup_dir) · [`TZ`](#tz) · [`FPM_MAX_CHILDREN`](#fpm_max_children) · [`PHP_MEMORY_LIMIT (pile Docker)`](#php_memory_limit-pile-docker) · [`Variables imposées par l'image ou le compose (non modifiables par `app.env`)`](#variables-imposes-par-limage-ou-le-compose-non-modifiables-par-appenv) · [`oauth_scopes`](#oauth_scopes) · [`github_repo_url`](#github_repo_url) · [`github_current_release`](#github_current_release) · [`locale`](#locale) · [`images_tmp_dir`](#images_tmp_dir)

**Partie 2 — Marque, mails, adhésion et intégrations**

[`TRANSACTIONAL_MAILER_USER`](#transactional_mailer_user) · [`TRANSACTIONAL_MAILER_USER_NAME`](#transactional_mailer_user_name) · [`EMAILS_BASE_DOMAIN`](#emails_base_domain) · [`EMAILS_{CONTACT,MEMBER,SHIFT,FORMATION,ADMIN,NOREPLY}_{NAME,ADDRESS} et `emails.sendable``](#emails_contactmembershiftformationadminnoreply_nameaddress-et-emailssendable) · [`SEND_EMAIL_COPY_TO_ADMIN_FOR_BOOKED_SHIFT`](#send_email_copy_to_admin_for_booked_shift) · [`SITE_NAME`](#site_name) · [`PROJECT_NAME`](#project_name) · [`PROJECT_URL`](#project_url) · [`PROJECT_URL_DISPLAY`](#project_url_display) · [`MAIN_COLOR`](#main_color) · [`LOCAL_CURRENCY_NAME`](#local_currency_name) · [`REGISTRATION_DURATION`](#registration_duration) · [`REGISTRATION_EVERY_CIVIL_YEAR`](#registration_every_civil_year) · [`REGISTRATION_MANUAL_ENABLED`](#registration_manual_enabled) · [`ADDRESS_REQUIRED_FOR_MEMBERSHIP`](#address_required_for_membership) · [`DISPLAY_ADDRESS_FIELD`](#display_address_field) · [`PHONE_REQUIRED_FOR_MEMBERSHIP`](#phone_required_for_membership) · [`HELLOASSO_REGISTRATION_CAMPAIGN_URL`](#helloasso_registration_campaign_url) · [`HELLOASSO_CAMPAIGN_SLUG`](#helloasso_campaign_slug) · [`HELLOASSO_CLIENT_ID et HELLOASSO_CLIENT_SECRET`](#helloasso_client_id-et-helloasso_client_secret) · [`HELLOASSO_ORGANIZATION_SLUG`](#helloasso_organization_slug) · [`HELLOASSO_API_BASE_URL`](#helloasso_api_base_url) · [`HELLOASSO_API_AUTH_URL`](#helloasso_api_auth_url) · [`IGLOOHOME_CLIENT_ID et IGLOOHOME_CLIENT_SECRET`](#igloohome_client_id-et-igloohome_client_secret) · [`IGLOOHOME_API_AUTH_URL`](#igloohome_api_auth_url) · [`IGLOOHOME_API_DEVICE`](#igloohome_api_device) · [`MAXIMUM_NB_OF_BENEFICIARIES_IN_MEMBERSHIP`](#maximum_nb_of_beneficiaries_in_membership) · [`BENEFICIARY_MAIN_ICON`](#beneficiary_main_icon) · [`BENEFICIARY_NEW_ICON`](#beneficiary_new_icon) · [`BENEFICIARY_NEW_MIN_MONTHS et BENEFICIARY_NEW_MIN_SHIFTS`](#beneficiary_new_min_months-et-beneficiary_new_min_shifts) · [`BENEFICIARY_FLYING_ICON`](#beneficiary_flying_icon) · [`USER_ACCOUNT_NOT_ENABLED_MATERIAL_ICON, USER_ACCOUNT_ENABLED_ICON et USER_ACCOUNT_ENABLED_MATERIAL_ICON`](#user_account_not_enabled_material_icon-user_account_enabled_icon-et-user_account_enabled_material_icon) · [`Icônes et couleurs d'état d'un membre : MEMBER_{WITHDRAWN,FROZEN,EXEMPTED,REGISTRATION_MISSING}_{ICON,MATERIAL_ICON,BACKGROUND_COLOR}, MEMBER_FLYING_ICON, MEMBER_FLYING_MATERIAL_ICON`](#icnes-et-couleurs-dtat-dun-membre--member_withdrawnfrozenexemptedregistration_missing_iconmaterial_iconbackground_color-member_flying_icon-member_flying_material_icon) · [`CODE_GENERATION_ENABLED`](#code_generation_enabled) · [`DISPLAY_KEYS_SHOP`](#display_keys_shop) · [`WIKI_KEYS_URL`](#wiki_keys_url) · [`NEW_USERS_START_AS_BEGINNER`](#new_users_start_as_beginner)

**Partie 3 — Créneaux, cycles, badges et ouverture du magasin**

[`CYCLE_TYPE`](#cycle_type) · [`CYCLE_DURATION`](#cycle_duration) · [`WEEK_CYCLE_REFERENCE_MONDAY`](#week_cycle_reference_monday) · [`DUE_DURATION_BY_CYCLE`](#due_duration_by_cycle) · [`MIN_SHIFT_DURATION`](#min_shift_duration) · [`MAX_TIME_AT_END_OF_SHIFT`](#max_time_at_end_of_shift) · [`TIME_AFTER_WHICH_MEMBERS_ARE_LATE_WITH_SHIFTS`](#time_after_which_members_are_late_with_shifts) · [`ALLOW_EXTRA_SHIFTS`](#allow_extra_shifts) · [`MAX_TIME_IN_ADVANCE_TO_BOOK_EXTRA_SHIFTS`](#max_time_in_advance_to_book_extra_shifts) · [`FORBID_SHIFT_OVERLAP_TIME`](#forbid_shift_overlap_time) · [`DISPLAY_NAME_SHIFTERS`](#display_name_shifters) · [`RESERVE_NEW_SHIFT_TO_PRIOR_SHIFTER`](#reserve_new_shift_to_prior_shifter) · [`RESERVE_NEW_SHIFT_TO_PRIOR_SHIFTER_DELAY`](#reserve_new_shift_to_prior_shifter_delay) · [`USE_FLY_AND_FIXED`](#use_fly_and_fixed) · [`FLY_AND_FIXED_ENTITY_FLYING`](#fly_and_fixed_entity_flying) · [`FLY_AND_FIXED_ALLOW_FIXED_SHIFT_FREE`](#fly_and_fixed_allow_fixed_shift_free) · [`USE_CARD_READER_TO_VALIDATE_SHIFTS`](#use_card_reader_to_validate_shifts) · [`CARD_READER_SHIFT_VALIDATION_ADVANCE_MINUTES`](#card_reader_shift_validation_advance_minutes) · [`SWIPE_CARD_LOGGING`](#swipe_card_logging) · [`SWIPE_CARD_LOGGING_ANONYMOUS`](#swipe_card_logging_anonymous) · [`SWIPE_CARD_SECRET`](#swipe_card_secret) · [`DISPLAY_SWIPE_CARDS_SETTINGS`](#display_swipe_cards_settings) · [`USE_TIME_LOG_SAVING`](#use_time_log_saving) · [`TIME_LOG_SAVING_SHIFT_FREE_MIN_TIME_IN_ADVANCE_DAYS`](#time_log_saving_shift_free_min_time_in_advance_days) · [`TIME_LOG_SAVING_SHIFT_FREE_ALLOW_ONLY_IF_ENOUGH_SAVING`](#time_log_saving_shift_free_allow_only_if_enough_saving) · [`FORBID_OWN_SHIFT_BOOK_ADMIN`](#forbid_own_shift_book_admin) · [`FORBID_OWN_SHIFT_FREE_ADMIN`](#forbid_own_shift_free_admin) · [`FORBID_OWN_SHIFT_VALIDATE_ADMIN`](#forbid_own_shift_validate_admin) · [`FORBID_OWN_TIMELOG_NEW_ADMIN`](#forbid_own_timelog_new_admin) · [`MAX_EVENT_PROXY_PER_MEMBER`](#max_event_proxy_per_member) · [`DISPLAY_OPENING_HOUR_OPEN_CLOSED_HEADER`](#display_opening_hour_open_closed_header) · [`OPENING_HOUR_OPEN_CLOSED_HEADER_OPEN_MESSAGE`](#opening_hour_open_closed_header_open_message) · [`OPENING_HOUR_OPEN_CLOSED_HEADER_CLOSED_MESSAGE`](#opening_hour_open_closed_header_closed_message) · [`OPENING_HOUR_USE_SHIFTS_IN_OPEN_CLOSED_HEADER`](#opening_hour_use_shifts_in_open_closed_header)

**Partie 4 — Affichage du profil et de l'administration, connexion OIDC (Keycloak)**

[`DISPLAY_GAUGE`](#display_gauge) · [`PROFILE_DISPLAY_TASK_LIST`](#profile_display_task_list) · [`PROFILE_DISPLAY_TIME_LOG`](#profile_display_time_log) · [`PROFILE_DISPLAY_SHIFT_FREE_LOG`](#profile_display_shift_free_log) · [`PROFILE_DISPLAY_PERIOD_POSITION_FREE_LOG`](#profile_display_period_position_free_log) · [`DISPLAY_FREEZE_ACCOUNT`](#display_freeze_account) · [`DISPLAY_FREEZE_ACCOUNT_FALSE_MESSAGE`](#display_freeze_account_false_message) · [`MAX_NB_OF_PAST_CYCLES_TO_DISPLAY`](#max_nb_of_past_cycles_to_display) · [`ADMIN_MEMBER_DISPLAY_SHIFT_FREE_LOG`](#admin_member_display_shift_free_log) · [`ADMIN_MEMBER_DISPLAY_PERIOD_POSITION_FREE_LOG`](#admin_member_display_period_position_free_log) · [`Vue d'ensemble`](#vue-densemble) · [`Variables de connexion et de comportement général`](#variables-de-connexion-et-de-comportement-gnral) · [`OIDC_ENABLE`](#oidc_enable) · [`OIDC_PROFILE_CUSTOM_MESSAGE`](#oidc_profile_custom_message) · [`OIDC_NO_ACCOUNT_MESSAGE`](#oidc_no_account_message) · [`OIDC_ISSUER`](#oidc_issuer) · [`OIDC_REALM`](#oidc_realm) · [`OIDC_CLIENT_ID`](#oidc_client_id) · [`OIDC_CLIENT_SECRET`](#oidc_client_secret) · [`OIDC_KEYCLOAK_VERSION`](#oidc_keycloak_version) · [`OIDC_ROLES_CLAIM`](#oidc_roles_claim) · [`OIDC_USER_ATTRIBUTE_* (famille)`](#oidc_user_attribute_-famille) · [`OIDC_USER_ATTRIBUTE_FIRSTNAME`](#oidc_user_attribute_firstname) · [`OIDC_USER_ATTRIBUTE_LASTNAME`](#oidc_user_attribute_lastname) · [`OIDC_USER_ATTRIBUTE_MEMBER_NUMBER`](#oidc_user_attribute_member_number) · [`OIDC_USER_ATTRIBUTE_EMAIL`](#oidc_user_attribute_email) · [`OIDC_USER_ATTRIBUTE_PHONE`](#oidc_user_attribute_phone) · [`OIDC_USER_ATTRIBUTE_FLYING`](#oidc_user_attribute_flying) · [`OIDC_USER_ATTRIBUTE_ADDRESS_STREET1`](#oidc_user_attribute_address_street1) · [`OIDC_USER_ATTRIBUTE_ADDRESS_STREET2`](#oidc_user_attribute_address_street2) · [`OIDC_USER_ATTRIBUTE_ADDRESS_ZIPCODE`](#oidc_user_attribute_address_zipcode) · [`OIDC_USER_ATTRIBUTE_ADDRESS_CITY`](#oidc_user_attribute_address_city) · [`OIDC_USER_ATTRIBUTE_CO_MEMBER_NUMBER`](#oidc_user_attribute_co_member_number) · [`OIDC_ROLE_* (famille)`](#oidc_role_-famille) · [`OIDC_ROLE_USER`](#oidc_role_user) · [`OIDC_ROLE_ADMIN_PANEL`](#oidc_role_admin_panel) · [`OIDC_ROLE_USER_VIEWER`](#oidc_role_user_viewer) · [`OIDC_ROLE_USER_MANAGER`](#oidc_role_user_manager) · [`OIDC_ROLE_SHIFT_MANAGER`](#oidc_role_shift_manager) · [`OIDC_ROLE_FINANCE_MANAGER`](#oidc_role_finance_manager) · [`OIDC_ROLE_PROCESS_MANAGER`](#oidc_role_process_manager) · [`OIDC_ROLE_ADMIN`](#oidc_role_admin) · [`OIDC_ROLE_SUPER_ADMIN`](#oidc_role_super_admin) · [`OIDC_ROLE_OAUTH_LOGIN`](#oidc_role_oauth_login) · [`OIDC_FORMATIONS_CLAIM`](#oidc_formations_claim) · [`OIDC_FORMATIONS_MAP`](#oidc_formations_map) · [`OIDC_COMMISSIONS_CLAIM`](#oidc_commissions_claim) · [`OIDC_COMMISSIONS_MAP`](#oidc_commissions_map)


## Partie 1 — Infrastructure, sécurité et pile Docker de production


Ce document décrit, variable par variable, ce que fait réellement chaque réglage de l'infrastructure et de la sécurité. Il a été établi en lisant le code (`config/`, `src/`, `public/`, `bin/`, `.docker/`, `Makefile`, `dploy.sh`) et les sources des composants Symfony installés dans `vendor/`. Quand un point n'a pas pu être confirmé par une exécution, il est marqué « non vérifié ».

Rappel : il n'y a plus de `parameters.yml`. Les réglages sont des variables d'environnement, lues par `config/services.yaml` (section `parameters:`) et par `config/packages/*.yaml`. Les valeurs modèles sont dans `.env.dist` (application) et `.docker/prod/.env.dist` (pile Docker).

### Comment les fichiers .env sont chargés

Quatre points d'entrée démarrent l'application : le contrôleur frontal web `public/index.php`, la console `bin/console`, les tests (`tests/bootstrap.php`) et le script `tests/console-application.php`. Tous passent par `config/bootstrap.php`, qui charge la configuration.

#### Étapes réelles

1. **`bin/console` avant le chargement** : l'option `--env=xxx` (ou `-e`) écrit `APP_ENV` comme variable d'environnement réelle (`putenv`, `$_SERVER`, `$_ENV`). `--no-debug` écrit `APP_DEBUG=0`. Ces valeurs ont donc priorité sur tous les fichiers.
2. **`config/bootstrap.php`** :
   - Si un fichier `.env.local.php` existe (produit par `composer dump-env prod`) et qu'il renvoie un tableau dont `APP_ENV` est absent ou égal à l'`APP_ENV` réel, ce tableau est utilisé tel quel et **aucun fichier `.env*` n'est lu**. Ce fichier n'est ni dans le dépôt (il est ignoré par git) ni créé par les procédures de la documentation ou du `Makefile`.
   - Sinon, `Dotenv::loadEnv('.env')` charge les fichiers dans cet ordre, le suivant écrasant le précédent **pour les variables venant de fichiers** :
     1. `.env` (si ce fichier n'existe pas mais que `.env.dist` existe, c'est `.env.dist` qui est lu à sa place : valeurs de développement) ;
     2. si `APP_ENV` n'est toujours pas défini à ce stade, il prend la valeur `dev` ;
     3. `.env.local`, **sauf si `APP_ENV=test`** ;
     4. `.env.$APP_ENV` (par exemple `.env.test`) ;
     5. `.env.$APP_ENV.local` (par exemple `.env.test.local`).

     (Si `APP_ENV=local`, la lecture s'arrête après `.env.local`.)
   - **Les variables d'environnement réelles gagnent toujours sur tous les fichiers** : une variable déjà présente dans l'environnement du processus (Docker `environment:` ou `ENV`, `export`, `fastcgi_param`, `env[...]` de php-fpm, bloc `<php><env>` de `phpunit.xml.dist`) n'est jamais écrasée par un fichier `.env`. Vérifié dans `vendor/symfony/dotenv/Dotenv.php` (`populate()` et `loadEnv()` avec `$overrideExistingVars = false`).
   - Ensuite : `APP_ENV` vide devient `dev` ; `APP_DEBUG` absent vaut `1` sauf si `APP_ENV=prod` (alors `0`) ; sa valeur est normalisée en `'1'` ou `'0'` : un entier non nul ou une chaîne reconnue comme vraie (`1`, `true`, `on`, `yes`) donne `1`, tout le reste donne `0`.
3. **`public/index.php`** : `setlocale(LC_TIME, "fr_FR.UTF8")` (en dur), puis chargement de `config/bootstrap.php`, puis `Debug::enable()` si `APP_DEBUG` est vrai, puis `TRUSTED_PROXIES` et `TRUSTED_HOSTS` lus dans `$_SERVER` (donc aussi bien depuis l'environnement réel que depuis un fichier `.env`), puis démarrage du noyau avec `APP_ENV` et `APP_DEBUG`.
4. **`bin/console`** : même chargement ; `Debug::enable()` si `APP_DEBUG` ; **ne lit pas `TRUSTED_PROXIES` ni `TRUSTED_HOSTS`** (sans objet en ligne de commande).
5. **`tests/bootstrap.php`** : exécute `config/bootstrap.php`. `phpunit.xml.dist` pose `APP_ENV=test` et un `APP_SECRET` fixe comme variables réelles (non forcées) : ils gagnent donc sur `.env.test`. Les fichiers lus sont `.env`, puis `.env.test`, puis `.env.test.local` (jamais `.env.local`). Conséquence : toute variable définie dans `.env` (le fichier de développement) mais absente de `.env.test` **reste visible dans les tests**. Le fichier génère aussi une paire de clés OAuth2 de test dans `var/oauth-test/`.

#### Résumé de priorité (du plus fort au plus faible)

| Rang | Source | Remarque |
|---|---|---|
| 1 | Variables d'environnement réelles du processus | `--env`/`--no-debug` de `bin/console`, `ENV` du Dockerfile, `environment:` de compose, `export`, bloc `<env>` de PHPUnit |
| 2 | `.env.$APP_ENV.local` | par exemple `.env.test.local` |
| 3 | `.env.$APP_ENV` | par exemple `.env.test`, `.env.prod` |
| 4 | `.env.local` | ignoré en `APP_ENV=test` |
| 5 | `.env` (ou `.env.dist` à défaut) | base |

Exception : si `.env.local.php` existe, c'est lui seul qui compte (en plus de l'environnement réel).

#### En production Docker

- Le fichier `app.env` de l'hôte est monté en lecture seule sur `/var/www/app/.env` (`APP_ENV_FILE`). Le `.dockerignore` exclut tout fichier `.env` de l'image, mais `.env.dist`, `.env.test` et `.env.oidc.test` y sont (ils sont versionnés). `.env.local`, `.env.prod` et `.env.local.php` n'existent pas dans l'image.
- Le `Dockerfile` impose `APP_ENV=prod` et `APP_DEBUG=0` en variables réelles : ce qui est écrit dans `app.env` pour ces deux noms est ignoré. `FPM_MAX_CHILDREN=10` y est aussi défini par défaut.
- `php-fpm.conf` met `clear_env = no` : sans cela, php-fpm viderait l'environnement des processus PHP et `APP_ENV`, `TRUSTED_PROXIES` ou toute variable de compose n'arriveraient pas à PHP.
- Le script d'entrée refuse de démarrer si `/var/www/app/.env` n'est pas un fichier lisible, car sinon le noyau retomberait sans bruit sur `.env.dist` (valeurs de développement, dont `APP_SECRET` public).

#### Syntaxe des fichiers `.env` (rappels utiles)

- Une valeur entre apostrophes est littérale. Entre guillemets, `$NOM` est remplacé et les séquences d'échappement sont interprétées : un mot de passe contenant `$` doit être entre apostrophes.
- Une valeur avec espaces doit être entre guillemets ou apostrophes. Un `#` précédé d'un espace commence un commentaire.
- Un mot de passe placé dans `DATABASE_URL` doit être encodé comme dans une URL (la documentation Docker recommande des mots de passe hexadécimaux).

---

### Types lus par Symfony : booléens, entiers, valeurs vides

Ces règles viennent de `vendor/symfony/dependency-injection/EnvVarProcessor.php` et s'appliquent à toutes les variables lues avec `%env(bool:...)%`, `%env(int:...)%` ou `%env(default:...)%`.

- **Booléen (`bool:`)** : vrai pour `1`, `true`, `on`, `yes` (insensible à la casse) et pour tout nombre non nul (`2`, `0.5`). **Faux pour tout le reste** : `0`, `false`, `off`, `no`, la chaîne vide, mais aussi `oui`, `vrai`, `TRUE ` avec espace, une faute de frappe… Aucune erreur n'est levée pour une valeur inattendue : elle vaut simplement faux.
- **Entier (`int:`)** : un nombre entier (ou décimal intégral) est accepté. Une valeur non numérique lève `Non-numeric env var "NOM" cannot be cast to int.` au moment où le paramètre est lu (au premier usage dans une requête, pas au démarrage). La chaîne vide est numériquement fausse : `filter_var('')` échoue, donc l'erreur est la même.
- **Variable absente sans valeur par défaut** (`%env(NOM)%` simple) : `Environment variable not found: "NOM".` à l'instant où le paramètre ou le service concerné est utilisé. Comme les valeurs sont résolues à l'exécution (voir plus bas), l'application peut démarrer et ne planter que sur la page ou le service qui consomme la variable.
- **`%env(default:param_default:bool:NOM)%`** : si la variable est **absente**, la valeur du paramètre `param_default` s'applique. Si elle est **définie mais vide**, la règle de `default:` est « vide ou nul donne le défaut », mais comme le `bool:` interne renvoie déjà `false` (qui n'est ni vide ni nul), **une variable booléenne vide donne `false` et non le défaut** (lecture du code, non vérifié par exécution).
- **`%env(default::NOM)%`** (défaut vide) : absente ou vide donne `null`.
- **Ordre de recherche d'une variable** : `$_ENV`, puis `$_SERVER`, puis `getenv()`.

Les valeurs ne sont pas figées dans le cache du conteneur : j'ai vérifié dans le conteneur compilé de développement (`var/cache/dev/Container*/`) que `SESSION_GC_MAXLIFETIME`, `REMEMBER_ME_LIFETIME`, `MAIL_QUEUE_ENABLED`, `LOGGING_STDOUT_ENABLED`, `LOGGING_STDOUT_LEVEL`, `OAUTH_*`, `ROUTER_REQUEST_CONTEXT_HOST` sont lues par des appels `getEnv(...)` à l'exécution.

---

### Que faire après un changement (cache, php-fpm, conteneurs)

| Ce qui change | Effet | Action |
|---|---|---|
| Une variable de `.env` / `app.env` / `.env.local` | Lue à **chaque requête et chaque commande** (le chargement de `config/bootstrap.php` se refait à chaque démarrage de PHP, aucune mise en cache) ; les valeurs ne sont pas figées dans le conteneur de services | **Ni `cache:clear` ni redémarrage de php-fpm** pour les variables de ce document. Exception : la présence d'un `.env.local.php` (alors le régénérer avec `composer dump-env prod`) |
| Une variable d'environnement **réelle** (compose `environment:`, `ENV` du Dockerfile, `export`) : `APP_ENV`, `APP_DEBUG`, `TZ`, `FPM_MAX_CHILDREN`, tout ce que vous passez à compose | Un processus ne voit que l'environnement reçu à sa création | Recréer le conteneur : `docker compose up -d` (pas `restart`, qui ne relit pas `.env` de la pile) ; hors Docker, redémarrer php-fpm |
| Le fichier `app.env` monté dans Docker | Lu à chaque requête, mais c'est un montage d'un fichier unique : certains éditeurs remplacent le fichier par un nouveau (autre inode) et le conteneur peut continuer à voir l'ancien contenu (comportement général de Docker, non vérifié ici) | En cas de doute : `docker compose up -d --force-recreate php cron` |
| Les paramètres statiques de `config/services.yaml` (`oauth_scopes`, `github_repo_url`, `github_current_release`, `locale`, `images_tmp_dir`, valeurs `*_default`) et tout `config/packages/*.yaml` | Compilés dans le conteneur de services | `php bin/console cache:clear` (en production le cache n'est pas recalculé tout seul car `APP_DEBUG=0`). Dans la pile Docker, l'image est remplacée et le script d'entrée lance `cache:warmup` à chaque démarrage de conteneur |
| Le code PHP, les gabarits Twig | `opcache.validate_timestamps = 0` dans `.docker/prod/php.ini` : PHP ne regarde plus la date des fichiers ; le cache Twig n'est pas régénéré hors debug | Dans Docker : nouvelle image + recréation. Hors Docker avec ce `php.ini` : `cache:clear` puis redémarrage de php-fpm |
| `php.ini`, `.docker/prod/php.ini`, `.docker/prod/php-fpm.conf` | Lus au démarrage de php-fpm | Redémarrer php-fpm (Docker : ces fichiers sont dans l'image, donc nouvelle image) |
| La crontab (`.docker/prod/crontab`) | Copiée dans l'image, lue par supercronic au démarrage | Nouvelle image, recréation du conteneur `cron` |
| `APP_ENV` | Chaque environnement a son cache (`var/cache/<env>`), ses sessions (`var/sessions/<env>`) et son fichier de journal (`var/log/<env>.log`) | Le premier démarrage reconstruit le cache (le dossier doit être inscriptible par l'utilisateur PHP). **Les membres connectés sont déconnectés** (autre dossier de sessions) |
| `APP_DEBUG` | Le nom de classe du conteneur compilé contient le drapeau debug : un cache séparé est construit | Rien à faire, mais le premier appel est lent |
| Variables de la pile Docker (`.docker/prod/.env`) | Lues par `docker compose` au moment de `up` | `docker compose up -d` |
| Variables `MARIADB_*` | Utilisées uniquement à la **première** initialisation d'un volume de base vide | Voir l'entrée `MARIADB_*` |

Pour les tests : `make cache-clear` vide le cache de l'environnement `test` (`php bin/console cache:clear --env=test`).

---

### Variables héritées et d'outillage

#### SYMFONY_ENV

- **Rôle** : héritage de Symfony 2/3 (nom de l'environnement). Dans l'application actuelle, **aucun code ne la lit**. Seul `dploy.sh` y touche.
- **Type et valeurs** : texte libre (`dev`, `prod`, `test`). Aucune validation.
- **Si absente** : sans conséquence pour l'application. `dploy.sh` l'affiche dans un message puis la force à `prod` pour la durée du script.
- **Effets** : `dploy.sh:64-65` écrit `composer install (${SYMFONY_ENV})` puis fait `export SYMFONY_ENV=prod` avant `composer install --no-dev`. Les scripts Symfony Flex (`cache:clear` après `composer install`) choisissent leur environnement avec `APP_ENV`, pas avec `SYMFONY_ENV`. Elle est aussi écrite dans `.env.test` et `.env.oidc.test` sans effet.
- **À savoir** : changer cette variable ne change **pas** l'environnement de l'application. C'est `APP_ENV` qui compte. Elle peut être supprimée de `.env.dist` sans conséquence (voir Constats).

#### PHP_USER

- **Rôle** : nom de l'utilisateur système qui exécute `composer install` et les commandes de console lors d'un déploiement sans Docker avec `dploy.sh`.
- **Type et valeurs** : nom d'utilisateur Unix (`www-data` dans `.env.dist`).
- **Si absente** : l'application n'en a pas besoin. `dploy.sh` fait `sudo -E -u ""` et échoue.
- **Effets** : uniquement `dploy.sh:33` (affichage), `:66` (`sudo -E -u "${PHP_USER}" composer install --no-dev --optimize-autoloader`) et `:69`. Aucun usage dans `src/`, `config/`, `public/`, `bin/`, ni dans la pile Docker de production.
- **À savoir** : `dploy.sh` lit `.env` avec le shell (`set -a; . .env`), ce qui exporte **toutes** les variables du `.env` (dont `APP_ENV` et `APP_SECRET`) dans l'environnement de `composer` et de la console. Voir Constats pour `dploy.sh`.

#### PHP_IDE_CONFIG

- **Rôle** : convention de PhpStorm : `serverName=<nom du serveur>` indique à l'IDE quel « serveur » de débogage Xdebug utiliser pour les correspondances de chemins.
- **Type et valeurs** : chaîne `serverName=...`.
- **Si absente** : sans effet pour l'application ; le débogage distant peut demander une configuration manuelle dans l'IDE.
- **Effets** : l'application ne la lit pas. Elle ne sert que si elle fait partie de l'**environnement réel** du processus PHP. `docker-compose.nginx_xdebug.yml.dist:43` fait `env_file: .env`, donc le conteneur PHP la reçoit. `docker-compose.symfony_server.yml.dist` n'a pas de `env_file` : dans ce cas la valeur écrite dans `.env` n'arrive que dans `$_SERVER` de PHP (Dotenv n'appelle pas `putenv`), et Xdebug ne la voit pas (non vérifié par exécution).
- **À savoir** : sans importance en production. Absente de la pile Docker de production.

#### PHP_MEMORY_LIMIT

Ce nom désigne **deux réglages différents**, ce qui prête à confusion.

**Dans `.env` / `.env.dist` de l'application**

- **Rôle** : aucun. Valeur `512M` présente dans `.env.dist`, `.env.test` et `.env.oidc.test`.
- **Type et valeurs** : taille PHP (`512M`).
- **Si absente** : aucun effet.
- **Effets** : **aucun code ne la lit** (recherche dans `src/`, `config/`, `public/`, `bin/`, `.docker/`, `dploy.sh`, `Makefile`). La limite de mémoire de PHP vient du `php.ini` : `php.ini` à la racine du dépôt (`memory_limit = 512M`, copié dans l'image par `COPY php.ini` du Dockerfile). Le `php.ini` de production (`.docker/prod/php.ini`) ne la redéfinit pas.
- **À savoir** : la modifier dans `.env` ne change rien.

**Dans la pile Docker (`.docker/prod/.env`)** : voir [PHP_MEMORY_LIMIT (pile Docker)](#php_memory_limit-pile-docker).

#### PHP_SERVICE_NAME

- **Rôle** : nom du service systemd de php-fpm à redémarrer à la fin d'un déploiement sans Docker.
- **Type et valeurs** : nom d'unité systemd (`php8.3-fpm` dans `.env.dist`).
- **Si absente** : `systemctl restart ""` échoue dans `dploy.sh`. Aucun effet sur l'application.
- **Effets** : `dploy.sh:34` (affichage) et `:72` (`systemctl restart "${PHP_SERVICE_NAME}"`). Rien d'autre.
- **À savoir** : mettre le nom réellement installé sur le serveur (`php8.3-fpm` sur Debian/Ubuntu). La valeur de `.env.dist` est cohérente avec PHP 8.3. Inutilisée par la pile Docker.

---

### Noyau Symfony

#### APP_ENV

- **Rôle** : choisit l'environnement du noyau Symfony : `dev`, `test` ou `prod`.
- **Type et valeurs** : chaîne. Valeurs prévues : `dev`, `test`, `prod`. `local` a un sens particulier pour Dotenv (arrêt de la lecture des fichiers après `.env.local`). Une autre valeur est acceptée par le noyau mais ne trouve aucun dossier `config/packages/<env>` : seule la configuration commune s'applique (pas de journalisation spécifique, par exemple).
- **Si absente** : vaut `dev` (`config/bootstrap.php:21`, et `Dotenv::loadEnv`). Un `APP_ENV` oublié sur un serveur de production lance donc l'application **en mode développement**.
- **Effets** :
  - Dossiers de travail séparés : `var/cache/<env>`, `var/sessions/<env>` (`config/packages/framework.yaml:15`), `var/log/<env>.log`.
  - Bundles activés selon `config/bundles.php` : le bundle de barre de débogage (`WebProfilerBundle`) est actif en `dev` et `test` ; `DAMADoctrineTestBundle` seulement en `test`.
  - Configuration chargée depuis `config/packages/<env>/*.yaml` : en `prod`, cache Doctrine (métadonnées, requêtes, résultats) activé, `auto_generate_proxy_classes: false` (`config/packages/prod/doctrine.yaml`) et journalisation `fingers_crossed` + Mattermost (`config/packages/prod/monolog.yaml`) ; en `dev`/`test`, journal complet en fichier et sur la sortie standard selon `LOGGING_STDOUT_*` ; en `test`, hachage de mot de passe à coût 4, limiteurs de tentatives en mémoire, cookie de session sans domaine, paire de clés OAuth de test.
  - Routes `config/routes/dev/` (pages d'erreur de test et profileur) en `dev` seulement.
  - `.env.<APP_ENV>` et `.env.<APP_ENV>.local` sont lus (voir section de chargement).
  - Valeur par défaut de `APP_DEBUG` (`0` en `prod`, `1` sinon).
- **À savoir** : en production Docker, `APP_ENV=prod` est imposé par l'image. La valeur de `.env.dist` est `dev` : c'est un modèle de développement. Hors Docker, mettre `APP_ENV=prod` explicitement. Changer d'environnement déconnecte les membres (dossier de sessions différent).

#### APP_DEBUG

- **Rôle** : active le mode débogage du noyau Symfony.
- **Type et valeurs** : tout ce que `config/bootstrap.php:23` reconnaît : un entier non nul ou `1`, `true`, `on`, `yes` donne `1` ; toute autre chose donne `0`. Absent de `.env.dist`.
- **Si absente** : `1` si `APP_ENV` est différent de `prod`, `0` si `APP_ENV=prod`.
- **Effets** :
  - `public/index.php:11` et `bin/console:33` : `umask(0000)` et `Debug::enable()` (affichage des erreurs, gestionnaire d'erreurs de développement).
  - Pages d'erreur détaillées avec trace de l'exception au lieu de la page d'erreur générique.
  - `twig.debug` et **`twig.strict_variables` = debug** (`config/packages/twig.yaml:3-4`) : en debug, une variable inconnue dans un gabarit lève une exception ; en production, elle est silencieusement vide.
  - Le conteneur de services et les gabarits sont recompilés automatiquement quand un fichier change ; en `APP_DEBUG=0`, ce n'est plus le cas (voir « Que faire après un changement »).
  - Active la barre de débogage et le profileur en `dev`/`test` (`web_profiler`).
  - Option `--no-debug` de la console = `APP_DEBUG=0`.
- **À savoir** : ne **jamais** laisser `APP_DEBUG=1` sur un serveur public : les pages d'erreur exposent le code, les chemins et parfois des valeurs de configuration. En Docker de production, `APP_DEBUG=0` est imposé par l'image (`.docker/Dockerfile`, `ENV`). `.env.dist` ne la définit pas.

#### APP_SECRET

- **Rôle** : secret de l'application (`framework.secret`, paramètre `kernel.secret`) qui sert à signer certains jetons et cookies.
- **Type et valeurs** : chaîne longue aléatoire (par exemple `openssl rand -hex 32`). Aucune longueur minimale n'est vérifiée.
- **Si absente** : l'application plante avec `Environment variable not found: "APP_SECRET".` au premier usage du secret (formulaire de connexion avec limite de tentatives, cookie « se souvenir de moi », jeton de modification d'adhésion). Non vérifié par exécution.
- **Effets** (usages trouvés) :
  - `config/packages/framework.yaml:3` : `framework.secret`.
  - `config/packages/security.yaml:51` : signature du cookie « se souvenir de moi » du pare-feu `main` (`remember_me.secret`).
  - `config/services.yaml:295` (`App\Security\MembershipEditToken`) : jeton `?token=` HMAC-SHA256 qui autorise un utilisateur ayant ouvert une adhésion via `/member/edit` à la modifier (`src/Security/MembershipEditToken.php`). Le jeton lie l'adhésion, l'utilisateur, la date du jour et une clé de session.
  - `config/services.yaml:597` : sel de hachage des clés du limiteur de tentatives de connexion (`DefaultLoginRateLimiter`). Changer le secret remet les compteurs à zéro.
- **À savoir** :
  - **Valeur de `.env.dist`** : `ThisTokenIsNotSoSecretChangeIt`. Elle est publique. Si elle est conservée en production, n'importe qui peut forger un cookie « se souvenir de moi » valide, **à condition de connaître l'identifiant et le hachage du mot de passe du membre visé** (la signature porte sur ces éléments) ; c'est plus difficile à exploiter que le seul secret, mais le secret est la seule barrière restante dans ce cas. Il permet aussi de calculer les jetons de modification d'adhésion si la clé de session est connue. À changer absolument à chaque déploiement.
  - **Changer `APP_SECRET` invalide** : les cookies « se souvenir de moi » existants (les membres doivent se reconnecter) et les jetons de modification d'adhésion émis (valables un jour de toute façon). **Il n'invalide pas les sessions** (fichiers PHP côté serveur, sans signature par ce secret) ni les jetons OAuth2 (clés `OAUTH_*`).
  - Le secret des tests est fixé par `phpunit.xml.dist` et `.env.test`.
  - Ne pas le confondre avec `SWIPE_CARD_SECRET` ni `OAUTH_ENCRYPTION_KEY`, qui sont indépendants.

#### TRUSTED_PROXIES

- **Rôle** : liste des réseaux de proxys inverses (nginx, Caddy, équilibreur) dont l'application croit les en-têtes `X-Forwarded-*`. C'est ce qui lui permet de connaître la vraie adresse IP du visiteur et de savoir si la connexion d'origine était en HTTPS.
- **Type et valeurs** : liste d'adresses IP ou de réseaux CIDR séparés par des virgules (`127.0.0.0/8,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16`). Sont aussi acceptés les mots `REMOTE_ADDR` (l'adresse de l'émetteur direct) et `private_ranges` ou `PRIVATE_SUBNETS` (tous les réseaux privés) : `Request::setTrustedProxies` les traduit (vérifié dans `vendor/symfony/http-foundation/Request.php`). Pas d'espaces autour des virgules (la chaîne est coupée par `explode(',')` sans nettoyage, `public/index.php:18`). Une valeur invalide n'est pas détectée au démarrage : le proxy n'est simplement jamais reconnu.
- **Si absente** (cas de `.env.dist`, où elle est commentée) : aucun proxy n'est de confiance. L'adresse IP du visiteur est celle de l'émetteur direct de la connexion TCP (`REMOTE_ADDR`).
- **Effets** (`public/index.php:17-19`, uniquement le contrôleur frontal web) : `Request::setTrustedProxies(..., HEADER_X_FORWARDED_FOR | HEADER_X_FORWARDED_PORT | HEADER_X_FORWARDED_PROTO)`. Ni `X-Forwarded-Host` ni `X-Forwarded-Prefix` ne sont acceptés. Conséquences :
  - `Request::getClientIp()` renvoie l'adresse de `X-Forwarded-For` quand la connexion arrive d'un proxy de confiance. Cette adresse est utilisée par : le contrôle de l'adresse du lieu (`src/Helper/PlaceIP.php:28`, voir `ENABLE_PLACE_LOCAL_IP_ADDRESS_CHECK`), le limiteur de tentatives du jeton OAuth2 (`src/EventListener/OAuthTokenThrottleListener.php:43`) et le limiteur de connexion du formulaire (`login_throttling`, `DefaultLoginRateLimiter`).
  - `X-Forwarded-Proto` détermine si la requête est considérée comme sécurisée (HTTPS), donc les URL absolues générées dans les pages et les cookies marqués « secure » (`cookie_secure` vaut `auto` par défaut).
- **À savoir** :
  - **Derrière un proxy sans `TRUSTED_PROXIES`**, tous les visiteurs ont l'adresse du proxy : le contrôle d'adresse du lieu est faussé (ou ouvert à tous, ou fermé à tous), et les limiteurs de tentatives comptent tout le monde ensemble (le formulaire de connexion plafonne à 25 échecs par minute et par adresse : un seul abus peut bloquer tout le monde ; le jeton OAuth2 à 60 par minute). La documentation (`doc/api.md`) le signale.
  - **Avec `TRUSTED_PROXIES` trop large** (par exemple un réseau où un visiteur peut se trouver), un visiteur peut fabriquer `X-Forwarded-For` et se faire passer pour une adresse du lieu. Le proxy doit **remplacer** `X-Forwarded-For` (`proxy_set_header X-Forwarded-For $remote_addr;`) et non l'ajouter, comme le décrit `doc/install.serveur.docker.md`.
  - Pile Docker : Caddy est directement exposé (pas de proxy devant) : laisser vide. Derrière un nginx de l'hôte : `TRUSTED_PROXIES=172.16.0.0/12,192.168.0.0/16,10.0.0.0/8` **et** `CADDY_TRUSTED_PROXIES=private_ranges` (deux couches indépendantes). La façon exacte dont Caddy transmet l'adresse à php-fpm n'a pas été vérifiée.
  - Variante prévue par Symfony : la clé `framework.trusted_proxies` prend par défaut `SYMFONY_TRUSTED_PROXIES` (et `SYMFONY_TRUSTED_HEADERS`, `SYMFONY_TRUSTED_HOSTS`), mais n'est effective que si `trusted_headers` est aussi défini. Ces variables ne sont définies nulle part dans le dépôt. Non vérifié par exécution.

#### TRUSTED_HOSTS

- **Rôle** : restreint les noms d'hôte (en-tête `Host`) que l'application accepte, contre les attaques par en-tête `Host` falsifié (liens de réinitialisation de mot de passe empoisonnés, par exemple).
- **Type et valeurs** : **une seule** expression régulière PHP, sans délimiteurs, par exemple `^(localhost|example\.com)$` (`public/index.php:21-23` : `Request::setTrustedHosts([$trustedHosts])`). La comparaison est insensible à la casse. Dans le fichier `.env`, la mettre entre apostrophes pour que `\.` et `$` restent littéraux.
- **Si absente** (commentée dans `.env.dist`) : aucun contrôle ; tout nom d'hôte est accepté. `config/packages/framework.yaml:6` déclare `trusted_hosts: ~`, qui ne change rien.
- **Effets** : une requête dont le `Host` ne correspond pas reçoit une réponse 400 (`SuspiciousOperationException: Untrusted Host`). Uniquement le contrôleur frontal web (pas la console).
- **À savoir** :
  - Une expression trop stricte coupe l'accès par d'autres noms (adresse IP, nom interne du proxy). Une expression non ancrée (`example\.com` sans `^...$`) laisse passer `example.com.attaquant.net`.
  - Avec la pile Docker, le nom de domaine est aussi la valeur de `SITE_ADDRESS` et de `ROUTER_REQUEST_CONTEXT_HOST` : les trois doivent rester cohérents.
  - Ne contrôle pas l'`Host` vu par le proxy en amont : à doubler côté proxy si besoin.

---

### Base de données

#### DATABASE_URL

- **Rôle** : adresse de connexion à la base MariaDB/MySQL de l'application (Doctrine).
- **Type et valeurs** : URL `mysql://utilisateur:motdepasse@hôte:port/base?serverVersion=<version>&charset=utf8mb4`. Le mot de passe doit être encodé comme dans une URL (pas de `/`, `+`, `=`, `@`, `:` bruts). `serverVersion` doit correspondre au vrai serveur (`10.11.19-MariaDB` pour l'image MariaDB 10.11.19 de la pile) : Doctrine n'interroge pas le serveur pour la deviner (`config/packages/doctrine.yaml:4`, pilote forcé à `pdo_mysql`, jeu de caractères `utf8mb4`, interclassement `utf8mb4_unicode_ci`).
- **Si absente** : obligatoire. `Environment variable not found: "DATABASE_URL".` à la première connexion à la base (les commandes qui ne touchent pas la base, comme `cache:warmup`, peuvent fonctionner : `.docker/prod/entrypoint.sh` le dit).
- **Effets** : toute lecture ou écriture de données ; migrations (`doctrine:migrations:migrate`) ; commandes planifiées. Le filtre de schéma (`doctrine.yaml:11`) ignore les vues `view_*` et les anciennes tables OAuth (`client`, `access_token`, `refresh_token`, `auth_code`, `users_clients`).
- **À savoir** :
  - **Valeur de `.env.dist`** : `mysql://root:secret@database:3306/symfony?...`. C'est le compte `root` avec le mot de passe `secret`, conçu pour le Compose de développement. **En production, jamais `root` ni `secret`** : utiliser l'utilisateur et le mot de passe de `MARIADB_USER` / `MARIADB_PASSWORD`, hôte `database` (Docker) comme dans `doc/install.serveur.docker.md`.
  - `.env.test` utilise `127.0.0.1:3306/symfony`, et `.env.test.local` (créé par `make .env.test.local`) `database:3306/symfony`. Il n'y a **pas de suffixe `_test`** sur le nom de base (`config/packages/test/doctrine.yaml` ne définit pas `dbname_suffix`) : les tests et le développement partagent la base `symfony` si les deux visent le même serveur. `make db-reset` fait `doctrine:database:drop --force` avec `--env=test` : bien vérifier ce que vise `DATABASE_URL` dans l'environnement de test (variable réelle comprise, qui l'emporte sur `.env.test.local`) avant de lancer cette cible.
  - Dans la CI, `DATABASE_URL` est fixée dans `.github/workflows/ci.yaml`.

#### DATABASE_TEST_HOST

- **Rôle** : aucun. Présente pour désigner l'hôte de la base de test.
- **Type et valeurs** : nom d'hôte ou IP (`127.0.0.1` dans `.env.dist`).
- **Si absente** : aucun effet.
- **Effets** : **aucun code ne la lit** (recherche dans `src/`, `config/`, `tests/`, `.github/`, `Makefile`, `phpunit.xml.dist`, `.docker/`). Elle est seulement écrite dans `.env`, `.env.dist`.
- **À savoir** : trompeuse : la modifier ne redirige pas les tests. L'hôte de la base de test se règle dans `DATABASE_URL` (`.env.test`, `.env.test.local`). Variable morte, à supprimer (voir Constats).

---

### Courrier

#### MAILER_DSN

- **Rôle** : adresse du serveur d'envoi des e-mails (composant Symfony Mailer).
- **Type et valeurs** : DSN Symfony. Exemples : `smtp://utilisateur:motdepasse@smtp.example.org:587` ; `smtp://mailcatcher:1025` (développement, boîte à lettres factice) ; `null://null` (les messages sont jetés, utilisé par les tests via `.env.test`) ; `sendmail://default` fonctionne hors conteneur seulement. Les caractères spéciaux du mot de passe doivent être encodés comme dans une URL. Un schéma inconnu ou un DSN mal formé lève une exception Mailer au premier envoi (message exact non vérifié).
- **Si absente** : obligatoire, `Environment variable not found: "MAILER_DSN".` au premier envoi (`config/packages/mailer.yaml:3`).
- **Effets** : tous les e-mails de l'application, envoyés de façon synchrone (aucun bus de messages n'est configuré) : réinitialisation de mot de passe, rappels et annulations de créneaux, notifications d'adhésion, alertes de créneaux, e-mails écrits par un administrateur (voir `MAIL_QUEUE_ENABLED`), échec de génération de code de boîtier, etc. Les adresses d'expédition viennent des variables `EMAILS_*` (hors de ce document).
- **À savoir** :
  - **Valeur de `.env.dist`** : `smtp://mailcatcher:1025`. Elle ne mène à rien en production : le serveur de courrier réel doit être indiqué. `localhost` désigne le conteneur lui-même dans Docker.
  - **Pour une répétition de migration ou un environnement de recette fonctionnant sur une copie des vraies données**, mettre `MAILER_DSN=null://null` : sinon les vrais membres reçoivent les e-mails (`doc/migration.baremetal-docker.md`).
  - Le commentaire de `.env.dist` (« mailer replaces swiftmailer in Symfony 4.3 ») est obsolète (voir Constats).

#### MAIL_QUEUE_ENABLED

- **Rôle** : autorise l'envoi **en arrière-plan** des e-mails écrits depuis la page « Envoyer un mail » : la page répond tout de suite et la tâche planifiée envoie ensuite.
- **Type et valeurs** : booléen (voir règles ci-dessus). `1` ou `true` actif ; `0` ou `false` désactivé.
- **Si absente** : vaut `true` (`config/services.yaml:101-102`). Défini vide : `false` (voir plus haut, non vérifié par exécution). `.env.test` met `0`, `.env.dist` met `1`.
- **Effets** : lue par `App\Mail\MailQueueStatus` (`config/services.yaml:513`, `src/Mail/MailQueueStatus.php`) et consultée par `src/Controller/MailController.php:159` (page d'envoi) via `shouldQueue()`. Les e-mails sont mis en attente dans l'historique des courriers (état « en attente ») puis envoyés par la commande `app:mail:send-pending` (`src/Command/SendPendingMailsCommand.php`).
- **À savoir** :
  - **Mettre `1` ne suffit pas** : la file n'est utilisée **que si la commande `app:mail:send-pending` a tourné il y a moins de 5 minutes** (`MailQueueStatus::MAX_AGE = 300`). Chaque exécution écrit son heure dans la table `mail_queue_run`. Sans tâche planifiée, ou si la table n'existe pas encore (migration non jouée), les e-mails partent pendant la requête, comme avant : aucun courrier ne reste bloqué.
  - La tâche planifiée est dans `.docker/prod/crontab` (`* * * * * php bin/console app:mail:send-pending`). Hors Docker, il faut ajouter cette ligne à la crontab système (`doc/install.serveur.md:154`).
  - Ne s'applique qu'à la page « Envoyer un mail » ; les autres envois (réinitialisation de mot de passe, rappels) restent synchrones.
  - Passer à `0` alors que des courriers attendent : ils restent en attente jusqu'au prochain passage de la commande (la migration `Version20261211120000_email_log_queue` le rappelle pour un retour arrière).

---

### Super administrateur

#### SUPER_ADMIN_USERNAME

- **Rôle** : identifiant de connexion du super administrateur créé à l'installation, et identifiant que l'application utilise pour retrouver ce compte ensuite.
- **Type et valeurs** : texte (`admin` dans `.env.dist`).
- **Si absente** : obligatoire (`Environment variable not found: "SUPER_ADMIN_USERNAME".` quand la commande ou le paramètre est lu).
- **Effets** :
  - `src/Command/InstallSuperAdminCommand.php:60` : nom d'utilisateur du compte créé par `php bin/console app:user:install_super_admin` (rôle `ROLE_SUPER_ADMIN`, activé, adresse e-mail prise dans `EMAILS_ADMIN_ADDRESS`).
  - `src/Command/UpdateIgloohomeCodeCommand.php:84` : la commande de génération du code de boîtier Igloohome cherche l'utilisateur de ce nom et l'enregistre comme « registrar » du nouveau code. S'il n'existe pas, le code est enregistré **sans auteur** (la colonne `registrar_id` accepte `NULL`), sans erreur.
- **À savoir** : modifier cette variable après l'installation ne renomme pas le compte existant ; seul le lien avec la commande Igloohome est concerné.

#### SUPER_ADMIN_INITIAL_PASSWORD

- **Rôle** : mot de passe initial du super administrateur, utilisé une seule fois par la commande d'installation.
- **Type et valeurs** : texte. La commande **refuse** (code retour 2, `Set SUPER_ADMIN_INITIAL_PASSWORD to a password of your own first: nothing created.`) les valeurs, comparées sans casse et sans espaces de bord : vide, `<change-me>`, `password`, `changeme`, `admin` (`InstallSuperAdminCommand::REFUSED_PASSWORDS`). Aucune autre règle (longueur, complexité) n'est vérifiée.
- **Si absente** : obligatoire (erreur de variable introuvable à l'exécution de la commande).
- **Effets** : uniquement `php bin/console app:user:install_super_admin` : crée le compte **seulement s'il n'existe aucun utilisateur ayant `ROLE_SUPER_ADMIN`** (code retour 1 sinon). La page web `/user/install_admin` ne crée plus de super administrateur : elle renvoie vers la commande (`src/Controller/UserController.php`).
- **À savoir** :
  - Le placeholder de `.env.dist` (`<change-me>`) est volontairement refusé. En revanche **`.env.test` utilise `password`** : c'est la raison pour laquelle les tests ne passent pas par cette commande.
  - Rien dans le code n'oblige à changer le mot de passe à la première connexion (la sortie de la commande le demande seulement).
  - Une fois le compte créé, la valeur n'est plus lue ; la retirer du fichier `.env` en production est possible et recommandé. Elle est présente en clair dans `app.env` tant qu'on ne l'enlève pas.

---

### Contexte du routeur

#### ROUTER_REQUEST_CONTEXT_HOST

- **Rôle** : nom d'hôte public de l'application. Sert à fabriquer des liens absolus quand il n'y a pas de requête web (commandes planifiées, envois d'e-mails de la file) et à fixer le domaine du cookie de session.
- **Type et valeurs** : nom d'hôte seul, sans schéma ni port ni chemin (`membres.macoop.fr`).
- **Si absente** : obligatoire (deux usages : `config/services.yaml:172`, `config/packages/framework.yaml:13`). Erreur de variable introuvable.
- **Effets** :
  - Paramètre `router.request_context.host` (`config/services.yaml:172`) : hôte des URL générées par le routeur **hors requête** (en console), par exemple les liens dans les e-mails de rappel envoyés par les tâches planifiées. Pendant une requête web, le routeur utilise l'hôte réel de la requête.
  - `framework.session.cookie_domain` (`config/packages/framework.yaml:13`) : **domaine du cookie de session `USERSSID`**.
- **À savoir** :
  - **Si l'hôte réel d'accès ne correspond pas à cette valeur, la connexion échoue** : le navigateur refuse un cookie dont le domaine n'est pas celui de la page (le visiteur est renvoyé au formulaire de connexion sans message clair). Après un changement de nom de domaine, mettre à jour cette variable.
  - En `APP_ENV=test`, le domaine du cookie est supprimé (`config/packages/test/framework.yaml`), pour que Cypress fonctionne sous n'importe quel nom d'hôte.
  - Doit rester cohérente avec `SITE_ADDRESS` (Caddy) et, si défini, `TRUSTED_HOSTS`.

#### ROUTER_REQUEST_CONTEXT_SCHEME

- **Rôle prévu** : schéma (`https`/`http`) des liens générés hors requête.
- **Type et valeurs** : `http` ou `https` (`https` dans `.env.dist`, `http` dans `.env.test`).
- **Si absente** : aucun effet.
- **Effets** : **aucune lecture dans le code ni dans `config/services.yaml`** : seul `ROUTER_REQUEST_CONTEXT_HOST` et `ROUTER_REQUEST_CONTEXT_BASE_URL` alimentent des paramètres. Le paramètre `router.request_context.scheme` garde la valeur par défaut de FrameworkBundle, `http` (vérifié dans le conteneur compilé : `'router.request_context.scheme' => 'http'`, et dans `vendor/symfony/framework-bundle/Resources/config/routing.php:48`).
- **À savoir** : conséquence probable (non vérifiée par exécution) : **les liens absolus générés par les commandes (cron) et par la file d'envoi sont en `http://`** même si `ROUTER_REQUEST_CONTEXT_SCHEME=https`. Pendant une requête web, le schéma est celui de la requête réelle. Pour que la variable ait un effet, il faudrait ajouter `router.request_context.scheme: '%env(ROUTER_REQUEST_CONTEXT_SCHEME)%'` dans `config/services.yaml`. Voir Constats.

#### ROUTER_REQUEST_CONTEXT_BASE_URL

- **Rôle** : préfixe de chemin quand l'application est servie dans un sous-dossier (`/membres`).
- **Type et valeurs** : chaîne vide (cas normal) ou chemin commençant par `/` sans `/` final.
- **Si absente** : obligatoire (variable introuvable à l'usage) ; la valeur vide de `.env.dist` convient pour une installation à la racine.
- **Effets** : paramètre `router.request_context.base_url` (`config/services.yaml:173`) : préfixe des URL générées hors requête. Pendant une requête web, le chemin de base est celui du serveur web.
- **À savoir** : ne modifie pas le routage des requêtes entrantes ; le serveur web doit déjà servir l'application sous ce préfixe. Les procédures d'installation fournies (Caddy, nginx) servent à la racine : laisser vide.

---

### Sessions et « se souvenir de moi »

Configuration commune : cookie de session nommé `USERSSID`, sessions en fichiers PHP (`session.handler.native_file`) dans `var/sessions/<env>/` (volume `sessions` en Docker, pour que les mises à jour ne déconnectent personne). `cookie_secure` vaut `auto` (cookie sécurisé si la requête est vue comme HTTPS : voir `TRUSTED_PROXIES`), `cookie_httponly` vrai et `cookie_samesite` `lax` (valeurs par défaut de Symfony ; non surchargées dans `config/packages/framework.yaml`).

#### REMEMBER_ME_LIFETIME

- **Rôle** : durée de la connexion mémorisée quand le membre coche « se souvenir de moi » sur le formulaire de connexion.
- **Type et valeurs** : entier, en secondes. Valeur non numérique : `Non-numeric env var "REMEMBER_ME_LIFETIME" cannot be cast to int.`
- **Si absente** : `2592000` (30 jours), défini par `env(REMEMBER_ME_LIFETIME)` dans `config/services.yaml`. Absente de `.env.dist` (ligne commentée).
- **Effets** : `config/packages/security.yaml:52` (`remember_me.lifetime`). Le cookie `REMEMBERME` est posé seulement si la case `_remember_me` est cochée (`templates/bundles/FOSUserBundle/Security/login_content.html.twig:35`) ; `always_remember_me` n'est pas activé. Il est signé avec `APP_SECRET` (gestionnaire à signature : l'expiration, l'identifiant et le hachage du mot de passe de l'utilisateur sont couverts).
- **À savoir** : une durée longue augmente le risque en cas de vol d'un poste partagé. Changer le mot de passe d'un membre invalide son cookie (la signature en dépend). Changer `APP_SECRET` invalide tous les cookies.

#### SESSION_COOKIE_LIFETIME

- **Rôle** : durée de vie du **cookie** de session côté navigateur.
- **Type et valeurs** : entier en secondes ; `0` signifie « jusqu'à la fermeture du navigateur ».
- **Si absente** : `0` (`config/services.yaml`, `env(SESSION_COOKIE_LIFETIME)`).
- **Effets** : `framework.session.cookie_lifetime` (`config/packages/framework.yaml:11`).
- **À savoir** : cette durée n'est pas la limite côté serveur : voir `SESSION_GC_MAXLIFETIME`. Une valeur supérieure à `SESSION_GC_MAXLIFETIME` n'a pas d'utilité, la session côté serveur ayant disparu avant le cookie.

#### SESSION_GC_MAXLIFETIME

- **Rôle** : durée d'inactivité après laquelle le fichier de session côté serveur peut être supprimé : c'est la durée de connexion sans « se souvenir de moi ».
- **Type et valeurs** : entier en secondes.
- **Si absente** : `3600` (1 heure).
- **Effets** : `framework.session.gc_maxlifetime` (`config/packages/framework.yaml:12`), c'est-à-dire `session.gc_maxlifetime` de PHP. Le nettoyage des fichiers est **probabiliste** (ramasse-miettes de PHP, déclenché sur une fraction des requêtes) : une session expirée peut survivre un peu plus longtemps. Sans « se souvenir de moi », un membre inactif plus longtemps que cette durée est déconnecté.
- **À savoir** : `.env.dist` annonce 3600 par défaut : exact. Allonger cette durée augmente le temps pendant lequel un poste laissé ouvert reste connecté. Une session ne se prolonge que par l'activité.

---

### Contrôle de l'adresse IP du lieu

Ces deux variables restreignent certaines actions aux appareils situés **dans le magasin** (réseau local). Elles servent de preuve de présence physique.

#### ENABLE_PLACE_LOCAL_IP_ADDRESS_CHECK

- **Rôle** : active ou désactive le contrôle de l'adresse IP du visiteur contre la liste `PLACE_LOCAL_IP_ADDRESS`.
- **Type et valeurs** : booléen.
- **Si absente** : obligatoire (`config/services.yaml:59`, `%env(bool:...)%` sans défaut) : erreur de variable introuvable dès qu'un droit protégé est évalué.
- **Effets** : `src/Helper/PlaceIP.php::isLocationOk()` renvoie `true` **seulement si** le contrôle est actif **et** que l'adresse correspond à la liste. **Contrôle désactivé : la fonction renvoie `false` pour tout le monde** : ce n'est pas « tout est permis », c'est « personne n'est présent au magasin ». Elle est appelée par :
  - `src/Security/UserVoter.php:59` : accès **anonyme** à la page du lecteur de badges `/card_reader` (utilisateur non connecté) ; un membre connecté y accède sans contrôle d'adresse ;
  - `UserVoter.php:90` et `:132` : droits `access_tools` et `create` sur un utilisateur, et `canEdit` (utilisé par les droits `edit`, `freeze`, `close`, `role_add`, `role_remove` sur un compte utilisateur) : un membre ordinaire ne peut modifier son propre compte **que s'il est au magasin**. Les administrateurs, super administrateurs et gestionnaires d'utilisateurs en sont dispensés (ils sont acceptés avant ce test, sauf avec OIDC activé où `UserVoter` refuse tout hors lecteur de badges) ;
  - `src/Security/MembershipVoter.php:108` : `access_tools`, `create` et ajout de bénéficiaire (`beneficiary_add`) ; l'édition d'une adhésion (`canEdit`) ne dépend pas de l'adresse ;
  - `src/Security/CodeVoter.php:115` : un membre ordinaire ne peut changer le code du boîtier à clés que depuis le magasin (les administrateurs sont dispensés).

  Le droit `card_reader` d'un utilisateur connecté est accordé sans test d'adresse (`UserVoter.php:85`).
- **À savoir** :
  - **`.env.dist` met `true`**, valeur sûre. Mettre `false` ne supprime pas la protection, il la rend inaccessible : le lecteur de badges devient inutilisable en anonyme et les actions « sur place » deviennent impossibles aux non-administrateurs.
  - Voir `TRUSTED_PROXIES` : l'adresse comparée est celle que Symfony déduit de la requête. Derrière un proxy mal déclaré, la comparaison porte sur l'adresse du proxy.
  - Avec Docker « rootless », l'application ne voit pas l'adresse réelle des visiteurs (doc d'installation).

#### PLACE_LOCAL_IP_ADDRESS

- **Rôle** : liste des adresses IP considérées comme « dans le magasin ».
- **Type et valeurs** : liste de **préfixes** de texte séparés par des virgules, sans espaces (`127.0.0.1,192.168.0.`). La comparaison est un simple `str_starts_with(adresse_du_visiteur, entrée)` (`src/Helper/PlaceIP.php:31`), **pas une comparaison de réseau CIDR** : `192.168.1.` accepte `192.168.1.0` à `192.168.1.255`, mais `192.168.1` accepte aussi `192.168.100.5`, et `127.0.0.1` accepte `127.0.0.10`. Les notations CIDR (`192.168.0.0/24`) ne fonctionnent pas. Les adresses IPv6 se comparent comme du texte.
- **Si absente** : obligatoire (`%env(PLACE_LOCAL_IP_ADDRESS)%`, `config/services.yaml:159`) : erreur de variable introuvable dès que le contrôle est évalué avec `ENABLE_PLACE_LOCAL_IP_ADDRESS_CHECK=true`.
- **Effets** : seul usage : `PlaceIP::isLocationOk()`, comme ci-dessus.
- **À savoir** :
  - **Valeur de `.env.dist`** : `'127.0.0.1,192.168.0.x'`. L'entrée `192.168.0.x` est un texte littéral qui ne correspond à **aucune adresse réelle** (le `x` n'est pas un joker) ; `127.0.0.1` ne correspond qu'à la machine locale. Conséquence : avec le fichier modèle tel quel, personne n'est « au magasin » depuis le réseau, sauf à tester depuis la machine elle-même. À remplacer par les vrais préfixes du réseau du magasin, **avec le point final** pour éviter les débordements (`192.168.0.`).
  - **Danger d'une valeur vide** : `explode(',', '')` donne `['']`, et `str_starts_with($ip, '')` est toujours vrai : **une valeur vide ou une virgule en trop (`192.168.0.,`) autorise toutes les adresses**. Lecture du code ; ne pas laisser d'entrée vide.
  - Une adresse publique (box du magasin) peut être listée si l'accès passe par Internet ; l'adresse vue est alors celle de la box, partagée par tous ceux qui y sont connectés.
  - Si `TRUSTED_PROXIES` est trop large, un visiteur peut fabriquer `X-Forwarded-For` et se faire passer pour une adresse listée.

---

### Journaux (LOGGING_*)

#### Architecture réelle (`config/packages/*/monolog.yaml`)

- **Production** (`config/packages/prod/monolog.yaml`) : le gestionnaire `main` est de type `fingers_crossed` avec `action_level: info`. Il **met en mémoire tous les messages de la requête (ou de la commande)** et ne les transmet que si l'un d'eux atteint le niveau `info` ou plus. Si aucun message de niveau `info` ou plus n'est émis, **rien n'est écrit nulle part**. Quand il est déclenché, il envoie l'ensemble du tampon (tous niveaux, `debug` compris) au groupe `grouped`, dont les trois membres filtrent chacun avec leur propre niveau :
  - `file` : `var/log/prod.log`, niveau fixe `warning` ;
  - `mattermost` : webhook de type Slack, niveau `LOGGING_MATTERMOST_LEVEL`, décoré par `ToggleableHandler` selon `LOGGING_MATTERMOST_ENABLED` (`config/packages/prod/services.yaml`) ;
  - `stdout` : flux `php://stdout`, niveau `LOGGING_STDOUT_LEVEL`, décoré par `ToggleableHandler` selon `LOGGING_STDOUT_ENABLED` (`config/services.yaml:549-554`).

  Un gestionnaire `console` indépendant écrit sur la sortie des commandes selon la verbosité demandée.
- **Développement et test** (`config/packages/dev/monolog.yaml`, `test/monolog.yaml`) : gestionnaires indépendants : `main` (fichier `var/log/<env>.log`, niveau `debug`, canal `event` exclu), `stdout` (selon `LOGGING_STDOUT_*`), `console`, et `server_log` en `dev`. **Le gestionnaire Mattermost n'existe pas en `dev`/`test`** (bloc commenté) : les variables `LOGGING_MATTERMOST_*` n'y servent à rien.
- `ToggleableHandler` (`src/Monolog/ToggleableHandler.php`) : si `enabled` est faux, il ne fait rien ; sinon il passe le message au gestionnaire réel.
- Dans la pile Docker, la sortie standard d'un processus php-fpm n'apparaît dans `docker compose logs php` que si le pool capture la sortie des processus ; c'est le réglage standard de l'image officielle `php:fpm` (`catch_workers_output = yes`), non vérifié ici. Pour la commande `cron`, la sortie standard apparaît dans `docker compose logs cron`.
- Le journal de fichier est dans le volume `logs` (`var/log`) de la pile Docker.

Niveaux acceptés (Monolog 3, `vendor/monolog/monolog/src/Monolog/Logger.php::toMonologLevel`) : `debug`, `info`, `notice`, `warning`, `error`, `critical`, `alert`, `emergency` (insensible à la casse), ou le nombre correspondant (100, 200, 250, 300, 400, 500, 550, 600). Un niveau inconnu lève `InvalidArgumentException: Level "xxx" is not defined…` quand le gestionnaire est créé, c'est-à-dire au premier message journalisé (non vérifié par exécution).

#### LOGGING_MATTERMOST_ENABLED

- **Rôle** : active l'envoi des messages de journal importants vers un canal Mattermost.
- **Type et valeurs** : booléen.
- **Si absente** : obligatoire (`config/services.yaml:96`, `%env(bool:...)%`), erreur de variable introuvable à la création du journal en `prod`.
- **Effets** : en `prod` uniquement, active ou coupe le gestionnaire `mattermost` (`config/packages/prod/services.yaml`). En `dev`/`test`, aucun effet (pas de gestionnaire Mattermost).
- **À savoir** : désactivé par défaut (`false`). Même désactivé, la variable `LOGGING_MATTERMOST_URL` doit être définie pour que le gestionnaire (désactivé) puisse être construit (non vérifié par exécution). Distinct des notifications Mattermost applicatives (alertes de créneaux : URL passée en argument de commande), qui ne dépendent pas de ces variables.

#### LOGGING_MATTERMOST_LEVEL

- **Rôle** : niveau minimal des messages envoyés à Mattermost.
- **Type et valeurs** : nom de niveau Monolog (voir plus haut).
- **Si absente** : obligatoire (`config/services.yaml:97`).
- **Effets** : `level: '%logging.mattermost.level%'` (`config/packages/prod/monolog.yaml:31`). Valeur `.env.dist` : `critical`.
- **À savoir** : le message n'atteint ce gestionnaire que si la requête a déclenché `fingers_crossed` (au moins un message `info` ou plus). Un niveau bas (`warning`) peut saturer le canal à chaque page d'erreur.

#### LOGGING_MATTERMOST_URL

- **Rôle** : adresse du webhook entrant Mattermost.
- **Type et valeurs** : URL complète du webhook (`https://mattermost.example.org/hooks/xxxxxxxx`).
- **Si absente** : obligatoire (`config/services.yaml:98`).
- **Effets** : `webhook_url` du gestionnaire de type `slackwebhook` (`config/packages/prod/monolog.yaml:24`). Le message part en HTTP vers cette URL.
- **À savoir** : **`.env.dist` met `http://mattermost.yourcoop.local`** (placeholder, pas un webhook valide, et en HTTP sans chiffrement). L'URL du webhook est un secret : quiconque la connaît peut poster dans le canal. Si le serveur est injoignable, le comportement de Monolog (erreur ou silence) n'a pas été vérifié.

#### LOGGING_MATTERMOST_CHANNEL

- **Rôle** : canal de destination du message.
- **Type et valeurs** : nom de canal (`elefan` dans `.env.dist`), sans `#`.
- **Si absente** : obligatoire (`config/services.yaml:95`).
- **Effets** : `channel` du gestionnaire (`config/packages/prod/monolog.yaml:25`), avec un expéditeur nommé `Monolog` et des pièces jointes courtes (`use_short_attachment`).
- **À savoir** : certains webhooks Mattermost ignorent le canal demandé et postent dans celui qui est fixé à la création du webhook. La ligne `use_attachment: true,` de la configuration contient une virgule de trop : la valeur est la chaîne `true,` (traitée comme vraie) ; sans conséquence visible mais incorrecte.

#### LOGGING_STDOUT_ENABLED

- **Rôle** : envoie le journal sur la sortie standard du processus (utile pour `docker logs`).
- **Type et valeurs** : booléen.
- **Si absente** : obligatoire (`config/services.yaml:99`).
- **Effets** : active ou coupe, dans **tous** les environnements, le gestionnaire `stdout` (`config/services.yaml:549-554`). Valeur `.env.dist` : `false`.
- **À savoir** : en production, activer cette sortie ne change pas ce qui est journalisé : elle reçoit les mêmes messages que le fichier, filtrés par `LOGGING_STDOUT_LEVEL`, après déclenchement de `fingers_crossed`. En développement, elle double le fichier `var/log/dev.log`.

#### LOGGING_STDOUT_LEVEL

- **Rôle** : niveau minimal des messages écrits sur la sortie standard.
- **Type et valeurs** : nom de niveau Monolog.
- **Si absente** : obligatoire (`config/services.yaml:100`).
- **Effets** : `level: '%logging.stdout.level%'` dans `prod`, `dev` et `test`. Valeur `.env.dist` : `debug`.
- **À savoir** : en production, `debug` envoie tout le tampon (requêtes SQL, détails internes) à la sortie du conteneur à chaque erreur (donc potentiellement des données personnelles dans `docker logs`). `warning` ou `error` est plus prudent. Sans effet si `LOGGING_STDOUT_ENABLED` est faux.

---

### Serveur OAuth2 (OAUTH_*)

Le serveur OAuth2 (`league/oauth2-server-bundle`, `config/packages/league_oauth2_server.yaml`) délivre les jetons aux outils de la coopérative et aux services « connectés avec l'espace membre ». Les jetons d'accès sont des **JWT signés avec la clé privée** ; le serveur les vérifie avec la clé publique. Les codes d'autorisation et jetons de rafraîchissement sont **chiffrés** avec `OAUTH_ENCRYPTION_KEY` et enregistrés en base. Durées (valeurs par défaut du bundle, non surchargées) : jeton d'accès 1 h, jeton de rafraîchissement 1 mois, code d'autorisation 10 min.

#### OAUTH_PRIVATE_KEY

- **Rôle** : chemin du fichier de la clé privée RSA qui signe les jetons d'accès.
- **Type et valeurs** : chemin de fichier, `%kernel.project_dir%` est résolu (`%env(resolve:OAUTH_PRIVATE_KEY)%`). Valeur `.env.dist` : `%kernel.project_dir%/config/jwt/private.pem`. Le fichier doit être une clé PEM valide, avec des droits parmi `400`, `440`, `600`, `640`, `660` (la bibliothèque refuse les autres : `vendor/league/oauth2-server/src/CryptKey.php:83`).
- **Si absente** : obligatoire. Fichier absent ou illisible : exception au premier usage d'un point d'accès OAuth2 ou d'un appel à l'API (non vérifié par exécution).
- **Effets** : signature des jetons d'accès émis par `/oauth/v2/token` et `/oauth/v2/auth`. Les clés ne sont pas dans le dépôt (`config/jwt/*.pem` est ignoré par git). Pile Docker : dossier `oauth-keys/` de l'hôte monté en lecture seule sur `config/jwt` (`OAUTH_KEYS_DIR`). Génération : `php bin/console league:oauth2-server:generate-keypair --skip-if-exists` ou `openssl genrsa -out private.pem 4096` (guide Docker).
- **À savoir** :
  - **Sécurité** : celui qui détient la clé privée peut fabriquer un jeton valide avec n'importe quelle portée (`api_memberships_read`, `api_shifts_write`…) pour n'importe quel identifiant d'utilisateur, donc lire les données des membres et agir sur les créneaux. La protéger comme un mot de passe d'administrateur (droits `640` ou `600`, hors de git, sauvegardée avec `app.env`).
  - La remplacer invalide **tous** les jetons d'accès : chaque outil et chaque membre doit se reconnecter. Les refresh tokens ne suffisent pas car ils produisent un jeton signé par la nouvelle clé (le rafraîchissement continue de marcher tant que `OAUTH_ENCRYPTION_KEY` n'a pas changé).
  - En `APP_ENV=test`, la clé vient de `var/oauth-test/` (créée par `tests/bootstrap.php`), jamais de cette variable.

#### OAUTH_PUBLIC_KEY

- **Rôle** : chemin de la clé publique correspondante, qui vérifie les signatures.
- **Type et valeurs** : chemin de fichier (`%kernel.project_dir%/config/jwt/public.pem`).
- **Si absente** : obligatoire (`resource_server.public_key`).
- **Effets** : vérification de chaque appel `/api/*` avec jeton « bearer » et de la validité des jetons au point d'accès OAuth2.
- **À savoir** : doit être la clé publique **de la même paire** que la privée. Une clé publique qui ne correspond pas rend toutes les requêtes API refusées (401). Sans caractère secret (c'est la partie publique), mais à ne pas remplacer par celle d'une autre instance.

#### OAUTH_PASSPHRASE

- **Rôle** : phrase secrète qui protège la clé privée, le cas échéant.
- **Type et valeurs** : texte, ou vide pour une clé sans phrase secrète.
- **Si absente** : équivaut à vide : `%env(default::OAUTH_PASSPHRASE)%` donne `null` quand la variable est absente ou vide (`config/packages/league_oauth2_server.yaml:4`).
- **Effets** : déverrouillage de la clé privée lors de la signature ; utilisée aussi par `league:oauth2-server:generate-keypair` pour chiffrer la clé qu'il crée.
- **À savoir** : une phrase secrète fausse rend la signature impossible (erreur au premier jeton). La procédure Docker de la documentation crée une clé sans phrase secrète : laisser vide. Une phrase secrète ajoute une protection si le fichier de clé fuit seul, mais la phrase est alors à stocker dans `app.env`, souvent au même endroit.

#### OAUTH_ENCRYPTION_KEY

- **Rôle** : clé symétrique qui chiffre les codes d'autorisation et les jetons de rafraîchissement.
- **Type et valeurs** : texte libre (type `plain`, valeur par défaut du bundle) ; la documentation conseille `openssl rand -hex 32`.
- **Si absente** : obligatoire (`encryption_key: '%env(resolve:OAUTH_ENCRYPTION_KEY)%'`), erreur de variable introuvable à l'usage.
- **Effets** : `authorization_server.encryption_key`. Les jetons de rafraîchissement et codes d'autorisation sont des blocs chiffrés avec cette clé ; le serveur vérifie en plus leur identifiant en base.
- **À savoir** :
  - **Valeur de `.env.dist`** : `change-me`, publique. À remplacer avant la production. Le risque est moindre que pour la clé privée (un jeton de rafraîchissement forgé doit aussi contenir un identifiant existant en base, que l'on ne peut pas deviner), mais une clé connue affaiblit le chiffrement des codes. Ce dernier point reste à vérifier dans le détail du bundle (non vérifié).
  - Changer cette clé **révoque** les jetons de rafraîchissement et les codes d'autorisation en cours (les outils doivent redemander un jeton avec identifiant et mot de passe ou secret du client). **Les jetons d'accès déjà émis restent valables** jusqu'à leur expiration (1 h), puisqu'ils dépendent de la paire de clés.

---

### Pile Docker de production

Source : `.docker/prod/.env.dist` (variables de la pile, lues par `docker compose` dans `.docker/prod/.env`), `compose.yaml`, `entrypoint.sh`, `Caddyfile`, `php.ini`, `php-fpm.conf`, `crontab`. L'application elle-même se configure dans `app.env` (voir plus haut). Architecture : Caddy (`web`, TLS) -> php-fpm (`php`) -> MariaDB (`database`), plus un exécutant de tâches planifiées (`cron`, supercronic).

Rappel : dans une pile compose, **l'environnement du shell l'emporte sur le fichier `.env`**.

#### APP_VERSION

- **Rôle** : version de l'application à déployer (étiquette des images Docker).
- **Type et valeurs** : numéro de version sans le `v` (`1.48.0`).
- **Si absente** : obligatoire : `docker compose` s'arrête avec `set APP_VERSION in .env` (`compose.yaml`, `${APP_VERSION:?...}`).
- **Effets** : choisit les images `ghcr.io/elefan-grenoble/gestion-compte:<APP_VERSION>` (services `php` et `cron`) et `...-web:<APP_VERSION>` (service `web`). Les préfixes d'image se changent par `APP_IMAGE` et `WEB_IMAGE`.
- **À savoir** : mise à jour = changer cette valeur, tirer les images, arrêter `web` et `cron`, migrer, relancer (procédure de `doc/install.serveur.docker.md`). Le retour arrière se fait avec l'ancienne valeur, mais pas les migrations de base.

#### APP_IMAGE, WEB_IMAGE

- **Rôle** : nom de l'image de l'application (php et cron) et de l'image web, pour utiliser un fork ou un registre privé.
- **Type et valeurs** : nom d'image sans étiquette (`ghcr.io/elefan-grenoble/gestion-compte` par défaut).
- **Si absente** : défauts du `compose.yaml`.
- **Effets** : `compose.yaml` seulement. Si l'image n'est pas disponible, la section `build` du fichier permet de la construire localement.
- **À savoir** : **absentes de `.docker/prod/.env.dist`** : lues par `compose.yaml` mais non documentées dans le modèle.

#### SITE_ADDRESS

- **Rôle** : adresse servie par Caddy.
- **Type et valeurs** : nom de domaine (`membres.example.org`), ou `:80` pour servir en HTTP simple derrière un proxy qui gère le TLS.
- **Si absente** : obligatoire (`${SITE_ADDRESS:?...}`).
- **Effets** : transmise au conteneur `web` ; `Caddyfile` : `{$SITE_ADDRESS} { ... }`. Avec un nom de domaine, Caddy obtient et renouvelle seul le certificat TLS (Let's Encrypt) : le DNS doit pointer vers le serveur et les ports 80 et 443 doivent être joignables. Les certificats sont conservés dans le volume `caddy_data`. Avec `:80` : pas de TLS.
- **À savoir** : doit correspondre à `ROUTER_REQUEST_CONTEXT_HOST` de `app.env` (domaine public réel, même derrière un proxy en `:80`). Un domaine qui ne pointe pas encore vers le serveur provoque des échecs d'émission de certificat.

#### HTTP_PUBLISH, HTTPS_PUBLISH

- **Rôle** : ports de l'hôte vers lesquels sont publiés les ports 80 et 443 du conteneur `web`.
- **Type et valeurs** : `port` ou `adresse:port` (`80`, `127.0.0.1:8080`). Défauts `80` et `443`. `HTTPS_PUBLISH` publie aussi le port UDP (HTTP/3).
- **Si absente** : `80` et `443` (`${HTTP_PUBLISH:-80}`).
- **Effets** : section `ports` du service `web`.
- **À savoir** : **Docker ouvre lui-même les ports qu'il publie, en contournant le pare-feu de l'hôte (`ufw`).** Pour ne rien exposer publiquement (stack derrière un nginx de l'hôte), mettre `127.0.0.1:8080` et `127.0.0.1:8443`.

#### CADDY_TRUSTED_PROXIES

- **Rôle** : proxys dont Caddy croit l'en-tête `X-Forwarded-For` pour déterminer l'adresse du visiteur.
- **Type et valeurs** : réseaux CIDR séparés par des espaces, ou `private_ranges`.
- **Si absente** : `127.0.0.1/32` (défaut posé à la fois dans `compose.yaml` et dans le `Caddyfile`, `{$CADDY_TRUSTED_PROXIES:127.0.0.1/32}`) : aucun proxy réel de confiance, l'adresse du visiteur est celle de la connexion TCP.
- **Effets** : `servers { trusted_proxies static ... }` du `Caddyfile`. Concerne le journal de Caddy et ce que Caddy transmet à php-fpm (détail non vérifié).
- **À savoir** : à renseigner (`private_ranges`) **seulement** quand un autre proxy (nginx de l'hôte) est devant Caddy, **en même temps que `TRUSTED_PROXIES` dans `app.env`** (deux couches). Trop large, un visiteur du réseau privé pourrait fabriquer son adresse et franchir `ENABLE_PLACE_LOCAL_IP_ADDRESS_CHECK`.

#### MARIADB_DATABASE, MARIADB_USER, MARIADB_PASSWORD, MARIADB_ROOT_PASSWORD

- **Rôle** : nom de la base, utilisateur applicatif, son mot de passe, et mot de passe `root` du conteneur MariaDB.
- **Type et valeurs** : texte. Le mot de passe applicatif est repris tel quel dans `DATABASE_URL` : pas de `/`, `+`, `=`, `@`, `:` (utiliser `openssl rand -hex 24`).
- **Si absente** : obligatoires, les quatre (`${MARIADB_...:?set ... in .env}`).
- **Effets** : variables d'environnement officielles de l'image MariaDB, utilisées **à la création initiale** du volume `db_data` (base et utilisateur créés avec les droits sur cette base). Les ports de la base ne sont pas publiés : le réseau `db` est interne, accessible uniquement par `php` et `cron`.
- **À savoir** : **les modifier après la première initialisation n'a aucun effet** sur la base existante : le mot de passe ne change pas. Il faut le modifier avec `ALTER USER` dans MariaDB **et** dans `DATABASE_URL`. `MARIADB_AUTO_UPGRADE=1` est fixé par le compose (mise à niveau des tables système après une mise à jour mineure). Le serveur est démarré avec `utf8mb4` / `utf8mb4_unicode_ci`.

#### APP_ENV_FILE

- **Rôle** : chemin, sur l'hôte, du fichier de configuration de l'application (`app.env`).
- **Type et valeurs** : chemin de fichier (défaut `./app.env`).
- **Si absente** : `./app.env`, à côté de `compose.yaml`.
- **Effets** : monté en lecture seule sur `/var/www/app/.env` des conteneurs `php` et `cron`. `entrypoint.sh` vérifie qu'il s'agit d'un fichier lisible (Docker crée un répertoire à sa place si le fichier n'existe pas) et refuse de démarrer sinon, avec le message `/var/www/app/.env is missing, not a file or not readable...`.
- **À savoir** : le fichier doit être lisible par le groupe `www-data` (identifiant 33) : `chown root:33` et `chmod 640`. Tout processus du groupe `www-data` de l'hôte peut le lire : il contient `APP_SECRET`, le mot de passe de la base, le mot de passe SMTP.

#### OAUTH_KEYS_DIR

- **Rôle** : dossier de l'hôte qui contient `private.pem` et `public.pem` du serveur OAuth2.
- **Type et valeurs** : chemin de dossier (défaut `./oauth-keys`).
- **Si absente** : `./oauth-keys`.
- **Effets** : monté en lecture seule sur `/var/www/app/config/jwt` (`php` et `cron`), ce qui correspond aux chemins par défaut `OAUTH_PRIVATE_KEY` / `OAUTH_PUBLIC_KEY`.
- **À savoir** : **absente de `.docker/prod/.env.dist`** (mentionnée dans `doc/install.serveur.docker.md`). Sauvegarder avec `app.env`.

#### BACKUP_DIR

- **Rôle** : dossier de l'hôte où sont écrites les sauvegardes de la base.
- **Type et valeurs** : chemin de dossier (défaut `./backups`).
- **Si absente** : `./backups`.
- **Effets** : monté sur `/backups` du conteneur `database`. **Rien n'écrit automatiquement dans ce dossier** : ni la crontab applicative ni le compose ne lancent de sauvegarde ; c'est la commande manuelle de la documentation (`mysqldump` dans le conteneur) qui y écrit, à planifier sur l'hôte.
- **À savoir** : le dossier contient les données personnelles des membres : droits `700`, lisible par `root` seulement. Le créer à la main (sinon Docker le crée avec `root`).

#### TZ

- **Rôle** : fuseau horaire des conteneurs `php`, `cron` et `database`.
- **Type et valeurs** : nom de fuseau (`Europe/Paris`).
- **Si absente** : `Europe/Paris` (compose `${TZ:-Europe/Paris}`) ; l'image fixe aussi `TZ=Europe/Paris`.
- **Effets** : fuseau de la crontab (supercronic planifie à l'heure du conteneur : « 5h55 » veut dire 5h55 dans ce fuseau) et de l'horloge de MariaDB. Le conteneur `web` ne la reçoit pas.
- **À savoir** : aucun code de l'application (`src/`, `config/`, `public/`) ne fixe le fuseau de PHP (`date_default_timezone_set`, `date.timezone`) ; le `php.ini` de production ne le fixe pas non plus. PHP ne lit pas la variable `TZ` : d'après son comportement documenté, ses dates seraient donc en **UTC** tandis que la crontab tourne en heure de Paris. Non vérifié par exécution (PHP n'est pas installé sur la machine de cette analyse). À contrôler avant de s'appuyer sur des heures locales (créneaux, rappels).

#### FPM_MAX_CHILDREN

- **Rôle** : nombre maximal de processus PHP simultanés dans php-fpm, donc de requêtes traitées en parallèle.
- **Type et valeurs** : entier supérieur ou égal à 1.
- **Si absente** : `10` (compose `${FPM_MAX_CHILDREN:-10}` ; et `ENV FPM_MAX_CHILDREN=10` dans le Dockerfile).
- **Effets** : `php-fpm.conf` : `pm.max_children = ${FPM_MAX_CHILDREN}`. Gestionnaire `ondemand` : les processus naissent à la demande, sont arrêtés après 60 s d'inactivité et recyclés après 500 requêtes. Transmise aux conteneurs `php` et `cron` (sans effet pour `cron`).
- **À savoir** : une valeur invalide (vide, `0`, texte) empêche php-fpm de démarrer (non vérifié par exécution). Chaque processus peut utiliser jusqu'à `memory_limit` (512M, `php.ini`) : 10 processus peuvent théoriquement dépasser 2 Go, la limite du conteneur (voir ci-dessous). À augmenter avec la mémoire. Changement = recréer le conteneur.

#### PHP_MEMORY_LIMIT (pile Docker)

- **Rôle** : plafond de **mémoire du conteneur `php`**, pas la `memory_limit` de PHP.
- **Type et valeurs** : taille Docker (`2G`, `1500M`).
- **Si absente** : `2G` (`${PHP_MEMORY_LIMIT:-2G}`).
- **Effets** : `deploy.resources.limits.memory` du service `php` seulement (pas de `cron`). Au-delà, le noyau tue le processus (OOM), et php-fpm perd un processus fils ou le conteneur est relancé.
- **À savoir** : sans rapport avec la `memory_limit` de PHP (512M par requête, `php.ini` de l'image). Le même nom existe, sans effet, dans `.env.dist` de l'application. À régler avec `FPM_MAX_CHILDREN` : `FPM_MAX_CHILDREN × 512M` est une borne haute théorique de la consommation.

#### Variables imposées par l'image ou le compose (non modifiables par `app.env`)

- `APP_ENV=prod` et `APP_DEBUG=0` : `ENV` du Dockerfile (cible `prod`). Écrites dans `app.env`, elles sont ignorées.
- `clear_env = no` (`php-fpm.conf`) : expose l'environnement du conteneur à PHP.
- Durcissement : `cap_drop: ALL` et `no-new-privileges` ; `php.ini` de production : `display_errors = Off`, `expose_php = Off`, `opcache.validate_timestamps = 0`, limites d'envoi (`post_max_size = 32M`, `upload_max_filesize = 24M`, `max_file_uploads = 5`), et les mêmes en `php_admin_value` dans `php-fpm.conf` (non modifiables par l'application). Le `Caddyfile` limite le corps des requêtes à 32 Mo (à garder aligné), pose `nosniff`, `Referrer-Policy`, retire l'en-tête `Server`, sert `/uploads/*` avec `Content-Security-Policy: sandbox` et n'envoie à PHP que `index.php`.

---

### Paramètres qui ne viennent pas de l'environnement

Ces cinq paramètres sont écrits **en dur** dans `config/services.yaml` : ils ne se règlent pas par `.env`. Les modifier demande de changer le fichier et de vider le cache (`cache:clear`) ou de reconstruire l'image.

#### oauth_scopes

- **Rôle** : liste des portées (« scopes ») que le serveur OAuth2 sait délivrer.
- **Type et valeurs** : liste de textes. Actuel : `oauth_login`, `api_shifts_read`, `api_shifts_write`, `api_time_logs_read`, `api_memberships_read`, `api_beneficiaries_read`, `api_config_read`, `api_me_read`.
- **Si absente** : sans objet (paramètre défini dans le fichier).
- **Effets** : `config/services.yaml:5` ; lu par `league_oauth2_server.yaml` (`scopes.available`) et par `App\Form\ClientType` (cases à cocher « Portées autorisées » du formulaire de création de client, `config/services.yaml:357`). Chaque portée donne le rôle Symfony `ROLE_<PORTÉE EN MAJUSCULES>` (`role_prefix: ROLE_`), contrôlé par les attributs `#[IsGranted('ROLE_API_...')]` des contrôleurs `Api*Controller`. `oauth_login` donne `ROLE_OAUTH_LOGIN` (accès `/api/oauth/`). La portée par défaut d'une demande sans portée est `oauth_login`, et une demande de jeton sans portée reçoit celles de son client (`OAuthDefaultScopeListener`).
- **À savoir** : ajouter un nom ici ne crée aucune route : il faut aussi un contrôleur protégé par le rôle correspondant. Un client ne reçoit jamais plus que les portées cochées sur sa fiche (`Client::getAllowedScopes()`). Retirer une portée utilisée par des clients existants : le comportement vis-à-vis de leurs enregistrements n'a pas été vérifié.

#### github_repo_url

- **Rôle** : dépôt GitHub du projet, au format `organisation/dépôt`.
- **Type et valeurs** : texte (`elefan-grenoble/gestion-compte`).
- **Si absente** : sans objet.
- **Effets** : variable globale Twig (`config/packages/twig.yaml:13`) utilisée dans `templates/default/about.html.twig` : liens vers le dépôt et les versions, **et appel JavaScript depuis le navigateur du membre** à `https://api.github.com/repos/<valeur>/tags` pour afficher « Dernière version disponible ».
- **À savoir** : pour un fork, changer cette valeur (liens et dernière version). Le navigateur du membre contacte GitHub à chaque ouverture de la page « À propos » (limite de requêtes anonymes de l'API GitHub).

#### github_current_release

- **Rôle** : numéro de version affiché comme « Version actuelle de l'application ».
- **Type et valeurs** : texte (`v1.45.7`), repéré par le marqueur `# x-release-please-version`.
- **Si absente** : sans objet.
- **Effets** : variable globale Twig (`twig.yaml:14`), affichée dans `templates/default/about.html.twig:37`.
- **À savoir** : la valeur du dépôt est `v1.45.7`, alors que `.release-please-manifest.json` indique `1.47.2` : **le numéro affiché est obsolète**. Le marqueur existe, mais `release-please-config.json` désigne comme fichier à mettre à jour `app/config/config.yml` (chemin de l'ancienne version, qui n'existe plus) au lieu de `config/services.yaml` : la mise à jour automatique ne se produit donc pas. Voir Constats.

#### locale

- **Rôle** : langue et localisation par défaut.
- **Type et valeurs** : identifiant de locale (`fr_FR.UTF8`).
- **Si absente** : sans objet.
- **Effets** : `framework.default_locale` et repli du traducteur (`config/packages/framework.yaml:2,5`) ; `setlocale(LC_TIME, <locale>)` dans trois classes : `EmailingEventListener`, `MattermostEventListener` (constructeurs) et `AmbassadorShiftTimeLogCommand`. `public/index.php:7` appelle aussi `setlocale(LC_TIME, "fr_FR.UTF8")` en dur, indépendamment de ce paramètre.
- **À savoir** : le nom `fr_FR.UTF8` est un nom de locale système plutôt qu'un identifiant de locale Symfony ; il fonctionne parce que le traducteur retombe sur la langue `fr`. La locale système `fr_FR.UTF-8` doit être installée (c'est le cas dans l'image Docker : `locales-all` et `locale-gen`) ; si elle manque, `setlocale()` échoue sans erreur. Le formatage des dates françaises par l'application passe par `src/Helper/FrenchDate.php`, qui ne dépend pas de la locale système.

#### images_tmp_dir

- **Rôle prévu** : dossier temporaire pour des images.
- **Type et valeurs** : chemin (`%kernel.project_dir%/web/tmp`).
- **Si absente** : sans objet.
- **Effets** : exposé comme variable globale Twig (`config/packages/twig.yaml:21`), **mais aucun gabarit ni code ne l'utilise** (recherche dans `templates/`, `src/`, `assets/`). Le dossier `web/tmp` n'existe pas (le dossier `web/` ne contient que `.htaccess`).
- **À savoir** : paramètre mort, héritage d'une ancienne version. Le modifier ne change rien.

---


## Partie 2 — Marque, mails, adhésion et intégrations

### Notions communes à ce groupe

Ces règles s'appliquent à toutes les variables ci-dessous. Elles viennent de la façon dont `config/services.yaml` (section `parameters:`, lignes 3 à 193) lit l'environnement.

- **Variable absente ou vide.** Une variable lue par `'%env(NOM)%'` sans valeur de repli est obligatoire : si elle n'est définie nulle part (`.env`, `.env.local`, variable système), Symfony lève `Environment variable not found: "NOM".` quand le paramètre est résolu. Une variable définie mais vide (`NOM=`) est acceptée et vaut la chaîne vide. Je n'ai pas lancé l'application : le moment exact de l'erreur (démarrage du conteneur ou première page qui utilise le paramètre) n'est pas vérifié par exécution. Seule exception : les variables `env(NOM)` déclarées en bas de `services.yaml` (lignes 87 à 90), qui ne sont pas dans ce groupe.
- **Booléens (`%env(bool:NOM)%`).** Le traitement est celui de `vendor/symfony/dependency-injection/EnvVarProcessor.php:274-277`. Sont vrais : `true`, `1`, `on`, `yes` (casse indifférente) et tout nombre non nul (`2`, `0.5`). Sont faux : `false`, `0`, `off`, `no`, la chaîne vide et toute autre chaîne (`oui`, `vrai`, `non`, `n` donnent faux, sans erreur). Une faute de frappe sur un booléen est donc silencieusement lue comme « faux ».
- **Booléens avec repli (`%env(default:xxx_default:bool:NOM)%`).** Le préfixe `default:` traite une variable non définie ET une variable vide comme « absente » (`EnvVarProcessor.php:134-155`) et prend alors la valeur du paramètre `xxx_default` défini juste en dessous dans `services.yaml`. Écrire `NOM=` (vide) équivaut donc à ne pas écrire la ligne.
- **Valeur nulle (`%env(default::NOM)%`).** Avec un nom de repli vide, une variable absente ou vide donne `null` (et non la chaîne vide). C'est le cas de toutes les variables HelloAsso et Igloohome.
- **Entiers (`%env(int:NOM)%`).** Une valeur non numérique lève `Non-numeric env var "NOM" cannot be cast to int.` (`EnvVarProcessor.php:280-285`).
- **Fichiers `.env`.** Symfony charge `.env`, puis `.env.local`, puis `.env.<APP_ENV>` ; `.env.dist` n'est qu'un modèle à copier, jamais lu par l'application. Les variables système l'emportent sur les fichiers.
- **Prise en compte d'un changement.** Les valeurs `%env()%` sont résolues à l'exécution, mais en production le conteneur et les gabarits Twig compilés sont en cache : après un changement de `.env`, vider le cache (`bin/console cache:clear --env=prod`) et recharger PHP-FPM par précaution. Non vérifié par exécution.

---

### 1. Expéditeurs et mails

Tous les mails sortent par le service Symfony Mailer configuré par `MAILER_DSN` (`config/packages/mailer.yaml`, hors de ce groupe). Les variables de cette section ne changent que l'adresse et le nom d'expéditeur affichés, jamais le serveur d'envoi. Chaque mail est décoré par `App\Mail\RecordingMailer` (`config/services.yaml:499-502`) et inscrit dans l'historique des mails, avec son expéditeur.

#### TRANSACTIONAL_MAILER_USER

- **Rôle** : adresse « support » de l'application, utilisée comme expéditeur de deux mails automatiques et comme adresse de contact affichée sur la page d'erreur.
- **Type et valeurs** : une adresse e-mail. Aucune validation : une valeur sans `@` n'est pas rejetée au démarrage, l'erreur survient à l'envoi du mail concerné (message du composant Mime sur une adresse invalide ; non vérifié par exécution).
- **Si absente** : obligatoire (`'%env(TRANSACTIONAL_MAILER_USER)%'`, `services.yaml:183`). `.env.dist:33` met `contact@yourcoop.local`.
- **Effets** :
  - Paramètre `transactional_mailer_user`, exposé à Twig sous le nom `support_email` (`config/packages/twig.yaml:20`) : la page d'erreur `src/Resources/TwigBundle/views/Exception/error.html.twig:12` affiche « envoyer un courriel à … » avec un lien `mailto:` vers cette adresse et le code d'erreur dans l'objet.
  - Expéditeur (adresse seule, sans nom) du mail `emails/registration.html.twig` « [ESPACE MEMBRES] Adhésion helloasso bien reçue ! », envoyé à une première adhésion payée sur HelloAsso (`src/EventListener/EmailingEventListener.php:222`).
  - Expéditeur (adresse seule) du mail « [ESPACE MEMBRES] Un message de … » qu'un membre envoie aux coéquipiers de son créneau (`src/Controller/ShiftController.php:635`, gabarit `emails/coshifter_message.html.twig`) ; le `replyTo` est l'adresse du membre, les destinataires sont en copie cachée.
  - Alimente aussi `fos_user.from_email.address` (`config/packages/fos_user.yaml:8`), mais le mailer de FOSUserBundle est remplacé par `App\Service\MailerService` (`fos_user.yaml:6`), qui n'utilise pas cette valeur : les mails d'inscription et de mot de passe oublié partent de `EMAILS_MEMBER_*`.
  - Une liaison `$transactionalMailerUser` existe dans `services.yaml:216` mais aucune classe ne déclare cet argument : elle est inutilisée.
- **À savoir** : le nom d'affichage de l'expéditeur de ces deux mails n'est PAS `TRANSACTIONAL_MAILER_USER_NAME` (voir ci-dessous) : ils partent avec l'adresse nue. Le mail de première adhésion HelloAsso part de cette adresse alors que celui de ré-adhésion part de `EMAILS_MEMBER_*` (`EmailingEventListener.php:211-226`) : deux adhésions HelloAsso, deux expéditeurs différents.

#### TRANSACTIONAL_MAILER_USER_NAME

- **Rôle** : nom d'affichage associé à `TRANSACTIONAL_MAILER_USER`.
- **Type et valeurs** : texte libre.
- **Si absente** : obligatoire (`services.yaml:184`). `.env.dist:34` : `'espace membre'`.
- **Effets** : n'est lu que par `config/packages/fos_user.yaml:9` (`fos_user.from_email.sender_name`). Comme le mailer FOS est remplacé par `MailerService`, aucun mail de l'application ne l'utilise (recherche dans `src/`, `templates/`, `config/` : aucune autre occurrence).
- **À savoir** : changer cette variable n'a aujourd'hui aucun effet visible (voir « Constats »).

#### EMAILS_BASE_DOMAIN

- **Rôle** : nom de domaine des adresses « temporaires » `membres+<nombre>@<domaine>` que l'application reconnaît comme « e-mail inconnu ».
- **Type et valeurs** : un nom de domaine sans `@` (exemple `yourcoop.local`). Il est inséré dans une expression régulière après `preg_quote` (`src/Service/MailerService.php:75`), donc les points sont lus littéralement.
- **Si absente** : obligatoire (`services.yaml:36`). `.env.dist:37` : `yourcoop.local`.
- **Effets** : `MailerService::isTemporaryEmail()` (`MailerService.php:54-60`) vaut vrai si l'adresse contient `membres+` suivi d'un ou plusieurs chiffres, puis `@` et ce domaine (sans tenir compte de la casse, motif non ancré). Les usages :
  - fiche bénéficiaire (`templates/beneficiary/_partial/beneficiary_card.html.twig:8` et `:35`) : pour un compte non activé à adresse temporaire, le bouton « Activer le compte » est remplacé par « n'a pas renseigné son email, son compte ne peut pas être activé » ; le bouton « écrire à » est caché ;
  - page de confirmation de bénéficiaire (`templates/beneficiary/confirm.html.twig:49` et `:102`) : message « on ne connaît pas l'adresse courriel » et invitation à saisir une vraie adresse ;
  - `MembershipController::setEmailAction` (`src/Controller/MembershipController.php:421`, route publique `/member/{id}/set_email`) : le changement d'adresse n'est accepté que si l'ancienne adresse est temporaire et la nouvelle valide ;
  - export CSV des e-mails (`MembershipController.php:1025`) : les adresses temporaires sont exclues.
- **À savoir** :
  - Le code de l'application ne fabrique nulle part d'adresse `membres+N@…` (aucune occurrence dans `src/`, `templates/`, `assets/js/` en dehors de cette détection) : ces adresses viennent des données (saisie manuelle, import). Origine précise non vérifiée.
  - La partie locale `membres+` est codée en dur : elle ne suit pas `EMAILS_MEMBER_ADDRESS` ; seul le domaine est configurable.
  - Si on change ce domaine, les adresses temporaires déjà en base avec l'ancien domaine ne sont plus reconnues : elles redeviennent de « vraies » adresses (boutons d'activation proposés, présence dans l'export).

#### EMAILS_{CONTACT,MEMBER,SHIFT,FORMATION,ADMIN,NOREPLY}_{NAME,ADDRESS} et `emails.sendable`

Six identités d'expéditeur. Chacune est un paramètre tableau `emails.<id>` = `{address, from_name}` (`services.yaml:32-51`). Toutes les douze variables sont obligatoires (aucun repli) ; `.env.dist:40-51` fournit les valeurs d'exemple. Les noms sont du texte libre (mettre des guillemets s'ils contiennent des espaces), les adresses sont des adresses e-mail non validées au démarrage.

| Identité | Variables | Mails automatiques qui partent depuis elle | Autres usages |
|---|---|---|---|
| member | `EMAILS_MEMBER_NAME`, `EMAILS_MEMBER_ADDRESS` | Inscription/confirmation de compte (`emails/welcome.html.twig`) et mot de passe oublié (`emails/forgot.html.twig`) via `MailerService` (`src/Service/MailerService.php:92`, `:120`) ; pré-adhésion « Bienvenue à …, tu te présentes ? » (`needInfo`) et sa relance (`needInfoRecall`) ; « X a été ajouté à ton compte » (`new_beneficiary`) ; ré-adhésion HelloAsso reçue (`reregistration`) ; paiement HelloAsso trop tôt (`too_early_registration`) ; paiement HelloAsso sans compte correspondant, « mais qui es-tu ? » (`helloasso_wrong_email`, `src/EventListener/HelloassoEventListener.php:56`) ; procurations aux assemblées (`proxy_owner`, `proxy_giver`) (`EmailingEventListener.php:630`, `:654`) | `emails.sendable` |
| shift | `EMAILS_SHIFT_NAME`, `EMAILS_SHIFT_ADDRESS` | Créneau réservé à reprendre (`shift_reserved`) ; confirmation de réservation (`shift_booked_confirmation`) ; copie « BOOKING » à l'équipe (`shift_booked_archive`, voir `SEND_EMAIL_COPY_TO_ADMIN_FOR_BOOKED_SHIFT`) ; créneau libéré (`shift_freed`) ; rappel de créneau (`shift_reminder`) ; créneau supprimé (`shift_deleted`) ; alertes de créneaux non pourvus (`shift_alerts_default`) ; début et mi-cycle (`cycle_start`, `cycle_half`) ; nouveau code du boîtier à clés (`code_new`) (`EmailingEventListener.php` lignes 301 à 694) ; commandes `app:shift:send_late_shifters` (`src/Command/AmbassadorShiftTimeLogCommand.php:91`), `app:code:update_igloohome` en cas d'échec (`UpdateIgloohomeCodeCommand.php:65`) et `app:code:verify_change` (`VerifyCodeChangeCommand.php:110`) | `emails.sendable` ; destinataire de la copie « BOOKING » (champ `to`) |
| admin | `EMAILS_ADMIN_NAME`, `EMAILS_ADMIN_ADDRESS` | aucun mail automatique | `emails.sendable` ; adresse e-mail du compte créé par `app:user:install_super_admin` (`src/Command/InstallSuperAdminCommand.php:58`), une seule fois à l'installation |
| contact | `EMAILS_CONTACT_NAME`, `EMAILS_CONTACT_ADDRESS` | aucun | `emails.sendable` seulement |
| formation | `EMAILS_FORMATION_NAME`, `EMAILS_FORMATION_ADDRESS` | aucun | `emails.sendable` seulement |
| noreply | `EMAILS_NOREPLY_NAME`, `EMAILS_NOREPLY_ADDRESS` | aucun | `emails.sendable` seulement |

- **Rôle** : définir, pour chaque service de la coopérative, l'adresse et le nom sous lesquels l'application écrit ; les identités `contact`, `formation`, `noreply` (et `admin`, `member`, `shift`) sont aussi les expéditeurs que les administrateurs peuvent choisir à la main.
- **Type et valeurs** : `*_NAME` texte libre ; `*_ADDRESS` adresse e-mail. Une adresse invalide n'est pas détectée au démarrage ; elle fait échouer l'envoi des mails qui l'utilisent (non vérifié par exécution).
- **Si absente** : obligatoire pour les douze variables (`'%env(EMAILS_…)%'`, `services.yaml:32-51`).
- **Effets** :
  - **`emails.sendable`** (`services.yaml:52-58`) est la liste fixe `contact, member, shift, formation, admin, noreply` : les six identités sont toujours proposées, il n'existe pas de réglage pour en retirer une. `MailerService::getAllowedEmails()` (`MailerService.php:62-71`) en tire un tableau `"Nom <adresse>" => adresse`.
  - **Formulaire d'envoi de mails** (page « Envoyer un mail », `src/Controller/MailController.php:248`, champ « Depuis », liste déroulante) : les six identités sont proposées sous la forme `Nom <adresse>`. À l'envoi (`MailController.php:161-166`), l'adresse choisie doit figurer dans la liste, sinon le message « cet email n'est pas autorisé ! » s'affiche et rien n'est envoyé ; le nom affiché au destinataire est le texte avant le `<`.
  - **Commande `app:user:mass_mail`** (`src/Command/SendMassMailCommand.php:61-77`) : son argument `from` est l'une de ces adresses ; sinon « cet expéditeur n'est pas autorisé ! » et code de sortie 2.
- **À savoir** :
  - Les identités `contact`, `formation` et `noreply` ne servent à rien d'autre qu'à être proposées dans le formulaire d'envoi : changer leur adresse ou leur nom n'affecte aucun mail automatique.
  - Si deux identités partagent la même adresse avec des noms différents, les deux lignes sont proposées, mais `array_search` (`MailController.php:163`) retrouve toujours le nom de la première : le destinataire voit le nom de la première identité.
  - Le formulaire d'envoi marque le champ « Depuis » comme non obligatoire (`MailController.php:245-248`) : une valeur vide est refusée avec le même message d'erreur.
  - Aucune vérification SPF/DKIM : l'adresse d'expéditeur doit être autorisée par le serveur désigné par `MAILER_DSN`, sinon les mails sont rejetés ou classés indésirables.
  - La modification s'applique immédiatement aux nouveaux mails ; l'historique des mails déjà envoyés garde l'ancien expéditeur.

#### SEND_EMAIL_COPY_TO_ADMIN_FOR_BOOKED_SHIFT

- **Rôle** : active ou coupe la copie interne envoyée à chaque réservation de créneau.
- **Type et valeurs** : booléen (règles « Notions communes »).
- **Si absente** : valeur par défaut **vrai** (`services.yaml:83-84`, `send_email_copy_to_admin_for_booked_shift_default: true`). Une valeur vide équivaut à absente (donc vrai). Dans `.env.dist:55` la ligne est commentée : `# SEND_EMAIL_COPY_TO_ADMIN_FOR_BOOKED_SHIFT=false` ; il faut la décommenter pour couper la copie.
- **Effets** : à chaque événement `shift.booked`, `EmailingEventListener::onShiftBooked()` (`EmailingEventListener.php:322-374`) envoie d'abord, dans tous les cas, un mail de confirmation « [ESPACE MEMBRES] Réservation de ton créneau confirmée » au bénéficiaire (expéditeur `EMAILS_SHIFT_*`, gabarit `emails/shift_booked_confirmation.html.twig`). Si le réglage est vrai, il envoie ensuite « [ESPACE MEMBRES] BOOKING » (gabarit `emails/shift_booked_archive.html.twig`) **de** `EMAILS_SHIFT_ADDRESS` **à** `EMAILS_SHIFT_ADDRESS`, avec `replyTo` = adresse du bénéficiaire. Ce mail part pour toutes les réservations, y compris celles faites par un administrateur (l'écouteur ne regarde pas l'indicateur `fromAdmin` de l'événement).
- **À savoir** : la « copie à l'admin » est en réalité envoyée à l'adresse `shift`, pas à `EMAILS_ADMIN_ADDRESS`. Couper ce réglage ne supprime pas le mail de confirmation du membre. Pour que la copie soit utile, la boîte `EMAILS_SHIFT_ADDRESS` doit exister.

---

### 2. Identité du site

Ces six variables sont exposées à Twig comme variables globales (`config/packages/twig.yaml:6-12`) : elles sont disponibles dans tous les gabarits sans passer par les contrôleurs.

#### SITE_NAME

- **Rôle** : nom complet de l'application, affiché dans le bandeau et le titre des pages.
- **Type et valeurs** : texte libre (échappé par Twig).
- **Si absente** : obligatoire (`services.yaml:174`) ; les globales Twig sont chargées à chaque page web, une absence provoque donc l'erreur « Environment variable not found: "SITE_NAME" » (moment exact non vérifié). `.env.dist:75` : `"Espace membre @ MyLocalCoop"`.
- **Effets** : titre de l'onglet (`<title>`) de `templates/layoutlight.html.twig:6` et de la quasi-totalité des pages (`{% block title %}… - {{ site_name }}`, une centaine de gabarits dont `templates/admin/index.html.twig:3`, `templates/member/show.html.twig:3`) ; texte du bandeau supérieur en écran large (`templates/_partial/header.html.twig:28`) ; titre de la feuille d'émargement (`templates/admin/event/signatures.html.twig:313`).
- **À savoir** : en écran étroit (tablette et mobile), le bandeau affiche `PROJECT_NAME` à la place (`header.html.twig:31`).

#### PROJECT_NAME

- **Rôle** : nom court de la coopérative, inséré dans des phrases, des objets de mails et le bandeau mobile.
- **Type et valeurs** : texte libre.
- **Si absente** : obligatoire (`services.yaml:164`). `.env.dist:76` : `"My Local Coop"`.
- **Effets** :
  - objets de mails : « Bienvenue à {nom} » (confirmation de compte, `MailerService.php:83`), « Bienvenue à {nom}, tu te présentes ? » et « …, souhaites-tu te présenter ? » (`EmailingEventListener.php:82`, `:120`), « {prénom} a été ajouté à ton compte {nom} » (`:162`) ;
  - corps de mails : `emails/needInfo`, `needInfoRecall`, `shift_reminder`, `helloasso_wrong_email` ;
  - pages : accueil du membre connecté « Bienvenue sur ton espace personnel à {nom} » (`templates/default/index.html.twig:21`, `:113`), accueil anonyme (`default/index_anon.html.twig:4`), lecteur de carte (`card_reader/check.html.twig:83`), `user/self_register.html.twig:10`, `:16`, `user/helloasso_resolve_orphan.html.twig:6` ;
  - bandeau en écran étroit (`header.html.twig:31`).
- **À savoir** : les mails déjà envoyés ne changent pas ; les objets sont composés au moment de l'envoi.

#### PROJECT_URL

- **Rôle** : adresse du site public de la coopérative (distinct de l'application).
- **Type et valeurs** : URL complète avec schéma (`https://…`). Pas de validation ; elle est mise telle quelle dans l'attribut `href`.
- **Si absente** : obligatoire (`services.yaml:165`). `.env.dist:77` : `https://yourcoop.local/`.
- **Effets** : cible du lien affiché en pied de page (`templates/_partial/footer.html.twig:10`). Rien d'autre.
- **À savoir** : sans schéma (`yourcoop.local`), le navigateur traite le lien comme relatif à l'application.

#### PROJECT_URL_DISPLAY

- **Rôle** : texte visible du lien du pied de page.
- **Type et valeurs** : texte libre (en général le domaine sans schéma).
- **Si absente** : obligatoire (`services.yaml:166`). `.env.dist:78` : `yourcoop.local`.
- **Effets** : libellé du lien vers `PROJECT_URL` (`footer.html.twig:10`).
- **À savoir** : aucun lien automatique avec `PROJECT_URL` : les deux doivent être mis à jour ensemble.

#### MAIN_COLOR

- **Rôle** : couleur principale de l'interface.
- **Type et valeurs** : une couleur CSS valide (`#51CAE9`, `rgb(…)`, nom de couleur). Aucune validation : la valeur est écrite telle quelle dans du CSS ; une valeur invalide est ignorée par le navigateur (la couleur retombe sur celle de la feuille de style Materialize ; non vérifié visuellement).
- **Si absente** : obligatoire (`services.yaml:103`). `.env.dist:79` : `#51CAE9`. Attention : dans un fichier `.env`, un `#` précédé d'une espace commence un commentaire ; écrire `MAIN_COLOR=#51CAE9` sans espace, ou entourer la valeur de guillemets (comportement de Symfony Dotenv, non vérifié par exécution).
- **Effets** : `templates/_partial/style_config.html.twig:2-16` (inclus par `layout.html.twig:12` et `layoutlight.html.twig:9`) injecte la couleur comme fond des boutons (`.btn`, `.btn-small`, `.btn-large`, y compris au survol), couleur de bordure des encadrés d'accueil (`.homebox`), classes `.main-color` (fond) et `.main-color-text` (texte, utilisées par exemple pour le badge « principal » de `beneficiary/_partial/info.html.twig:8`) ; fond du bandeau et du pied de page (`header.html.twig:25`, `footer.html.twig:1`, `card_reader/index.html.twig:4`) ; texte coloré dans `templates/admin/user/list.html.twig:380` et `templates/ambassador/phone/list.html.twig:233`.
- **À savoir** : cette couleur n'est pas utilisée dans les mails (aucune occurrence dans `templates/emails/`).

#### LOCAL_CURRENCY_NAME

- **Rôle** : nom de la monnaie locale, proposé comme mode de paiement d'une adhésion.
- **Type et valeurs** : texte libre.
- **Si absente** : obligatoire (`services.yaml:94`). `.env.dist:80` : `"monnaie locale"`.
- **Effets** :
  - **Formulaires de saisie d'une adhésion** : libellé de l'option « {nom} » dans la liste « Mode de règlement » (`src/Form/RegistrationType.php:77`, `:103` ; `src/Form/AnonymousBeneficiaryType.php:66`). La valeur enregistrée en base est la constante `Registration::TYPE_LOCAL` (3), pas le texte : changer le nom ne modifie pas les adhésions existantes.
  - **Affichage** : `AppExtension::payment_mode()` et `payment_mode_devise()` (`src/Twig/Extension/AppExtension.php:317`, `:351`) affichent ce nom pour toute adhésion de mode `TYPE_LOCAL`, ainsi que `templates/member/_partial/recorded_registrations.html.twig:16`.
  - **Contenus dynamiques** : la variable Twig `{{ local_currency_name }}` est utilisable dans le texte du message de ré-adhésion de l'accueil (contenu dynamique `REREGISTRATION_MESSAGE`, valeur par défaut dans `src/Controller/DefaultController.php:46`).
- **À savoir** : l'ancien nom est affiché partout rétroactivement, car seul le code du mode est stocké.

---

### 3. Adhésion

#### REGISTRATION_DURATION

- **Rôle** : durée de validité d'une adhésion à partir de sa date (mode « glissant », c'est-à-dire quand `REGISTRATION_EVERY_CIVIL_YEAR` est faux) ; sert aussi de fenêtre de référence dans plusieurs autres calculs.
- **Type et valeurs** : expression de durée relative au format PHP, la même qui sert à `DateInterval::createFromDateString()` et `DateTime::modify()` : `1 year`, `12 months`, `52 weeks`, `365 days`, `1 year 6 months`. Le format ISO 8601 (`P1Y`) n'est PAS accepté. Elle est utilisée de deux manières : `createFromDateString($valeur)` puis `add()` (`MembershipService.php:119`, `CloseMembershipCommand.php:51`) et `modify('-' . $valeur)` / `modify('+' . $valeur)` (autres usages ci-dessous). Une valeur invalide (par exemple `1 an`) est en PHP 8.3 un avertissement suivi d'une valeur `false` : le calcul qui suit échoue (erreur de type sur `add(false)`, ou date inchangée avec `modify`). Comportement exact non vérifié par exécution (PHP absent de cet environnement).
- **Si absente** : obligatoire, sans valeur par défaut (`'%env(REGISTRATION_DURATION)%'`, `services.yaml:167`). `.env.dist:83` : `'1 year'`. Une valeur vide ne déclenche pas d'erreur de variable manquante mais donne des calculs faux (même cause que pour une valeur invalide).
- **Effets** :
  - **Date d'expiration d'une adhésion** (`MembershipService::getExpire()`, `src/Service/MembershipService.php:107-130`), mode glissant : `date de la dernière adhésion + durée − 1 jour`, à 23:59:59. Sans aucune adhésion : hier, donc expirée. Cette fonction pilote : le statut « à jour » (`isUptodate`, filtre Twig `uptodate`), la possibilité de réserver un créneau (`BookingController.php:124`, `BeneficiaryService.php:122`), l'hébergement d'un bénéficiaire (`BeneficiaryCanHostValidator.php:40`), l'icône et la couleur « adhésion manquante », le message de ré-adhésion de l'accueil (`DefaultController.php:95-104`), la date proposée par défaut à une nouvelle adhésion (`MembershipController.php:132`, `:218`), l'avertissement « l'adhésion précédente est encore valable à cette date » (`MembershipController.php:244`), et le calcul de la date de début de la ré-adhésion HelloAsso (`HelloassoEventListener.php:116`).
  - **Fenêtre de vote aux assemblées** (`EventController.php:157-160`, `:305`, `:415` ; `AdminEventController.php:399` ; `templates/admin/event/_partial/card_action.html.twig:40`) : un membre ne peut voter ou recevoir une procuration que si sa dernière adhésion date d'au plus `date limite de l'événement − durée`. La feuille d'émargement (`admin_event_signatures`) applique le même filtre.
  - **Journal de temps** (`src/EventListener/TimeLogEventListener.php:240-243`) : en fin de cycle, si la date du cycle dépasse `dernière adhésion + durée + CYCLE_DURATION`, un « journal d'adhésion expirée » est créé au lieu du journal de début de cycle habituel.
  - **Commandes** : `app:member:close` (`CloseMembershipCommand.php:51`), `app:user:mass_mail` (`SendMassMailCommand.php:104`, ne cible que les membres dont la dernière adhésion est plus récente que « maintenant − durée − tolérance »), `app:beneficiary:randomise` (`RandomSortMembersCommand.php:81`).
  - Exposé à Twig sous `registration_duration` (`twig.yaml:18`).
- **À savoir** :
  - **Changer la valeur change immédiatement le statut de tous les membres** : la base ne stocke que la date de chaque adhésion (table `registration`, colonnes `date`, `amount`, `mode`…), jamais une date d'expiration. Passer de `1 year` à `6 months` rend « expirés » les membres dont la dernière adhésion a entre 6 et 12 mois, sans modifier une seule ligne en base ; revenir en arrière rétablit la situation.
  - La ré-adhésion n'est proposée que dans les 28 derniers jours avant l'expiration (durée codée en dur dans `MembershipService::canRegister()`, ligne 95-102, `+28 days`).
  - En mode civil (`REGISTRATION_EVERY_CIVIL_YEAR` vrai), cette durée n'est plus utilisée pour l'expiration mais reste utilisée par les trois autres usages (vote, journal de temps, listes des commandes) : ne pas l'ignorer ni la laisser incohérente (garder `1 year`).
  - Avec une durée en mois, une adhésion enregistrée un 29, 30 ou 31 peut tomber sur le mois suivant (`+1 month` depuis le 31 janvier donne début mars) : prévoir de légers décalages.

#### REGISTRATION_EVERY_CIVIL_YEAR

- **Rôle** : bascule de l'expiration « 12 mois glissants » à « jusqu'au 31 décembre de l'année de l'adhésion ».
- **Type et valeurs** : booléen.
- **Si absente** : obligatoire (`'%env(bool:REGISTRATION_EVERY_CIVIL_YEAR)%'`, `services.yaml:168`) ; vide donne faux. `.env.dist:84` : `false`.
- **Effets** :
  - `MembershipService::getExpire()` (`MembershipService.php:109-113`) : l'adhésion expire le 31 décembre à 23:59:59 de l'année de la dernière adhésion (sans adhésion : 31 décembre de l'an dernier, donc expirée). Une adhésion prise le 20 décembre ne vaut que 11 jours.
  - `CloseMembershipCommand` (`app:member:close`, lignes 44-49) : calcule la date limite comme « 31 décembre de l'année (maintenant − 1 an − délai) » au lieu de « maintenant − durée − 1 jour − délai ».
  - Liste « Relances ré-adhésions » (`src/Controller/AmbassadorController.php:107-110`, route `ambassador_lateregistration_list`) : le filtre porte sur les adhésions antérieures au 31 décembre de l'an dernier au lieu d'il y a un an (`'last day of December last year'` contre `'last year'`).
- **À savoir** :
  - Comme la durée glissante, la ré-adhésion devient possible 28 jours avant l'expiration, donc à partir du 4 décembre ; une ré-adhésion enregistrée à ce moment-là a une date de début au lendemain de l'expiration (1er janvier, `MembershipController.php:132-134`).
  - Comme pour la durée, la bascule est rétroactive sur toutes les adhésions existantes.
  - Voir `REGISTRATION_DURATION` pour les usages qui continuent à dépendre de la durée en mode civil (vote aux assemblées, journal de temps, listes des commandes).

#### REGISTRATION_MANUAL_ENABLED

- **Rôle** : affiche ou cache le bouton « Nouvelle adhésion » de la page d'outils de l'accueil des adhésions.
- **Type et valeurs** : booléen.
- **Si absente** : obligatoire (`'%env(bool:REGISTRATION_MANUAL_ENABLED)%'` lu directement dans `config/packages/twig.yaml:19`, il n'existe pas de paramètre `registration_manual_enabled` dans `services.yaml`). `.env.dist:85` : `true`.
- **Effets** : dans `templates/default/tools/office_tools.html.twig:20`, le bouton vert « Nouvelle adhésion » (route `member_new`) n'est affiché que si la valeur est vraie. Les boutons « Nouvelle adhésion réunion info », « Editer un adhérent », « Suivre les pré-adhésions » et les relances restent visibles.
- **À savoir** : le réglage est purement visuel. La route `/member/new` reste accessible (elle est publique dans `config/packages/security.yaml`, avec un code de pré-adhésion) et rien dans le contrôleur ne contrôle cette variable (aucune autre occurrence dans `src/`). Ne pas le prendre pour un verrou de sécurité.

#### ADDRESS_REQUIRED_FOR_MEMBERSHIP

- **Rôle** : rend l'adresse postale obligatoire à l'inscription d'un bénéficiaire.
- **Type et valeurs** : booléen.
- **Si absente** : valeur par défaut **faux** (`services.yaml:6-7`) ; vide équivaut à absent. `.env.dist:88` : `false`.
- **Effets** : injecté dans `App\Form\BeneficiaryType` et `BeneficiaryWithoutUserType` (`services.yaml:567-583`). `src/Form/BeneficiaryType.php:61-63` : si le réglage est vrai (ou si `DISPLAY_ADDRESS_FIELD` est vrai), le bloc adresse est ajouté au formulaire avec `required` égal à ce réglage. Les contraintes de `src/Entity/Address.php` (rue non vide, code postal numérique de 4 à 10 chiffres, ville non vide) s'appliquent dès qu'une adresse est saisie ; la validation est déclenchée par `#[Assert\Valid]` sur `Beneficiary::$address`. Les formulaires concernés : création et modification d'un bénéficiaire et d'un adhérent (`BeneficiaryController`, `MembershipController`, formulaires `MemberType`, `MembershipType`, `UserWithBeneficiaryType` pour le profil).
- **À savoir** : voir l'interaction avec `DISPLAY_ADDRESS_FIELD`. La contrainte ne porte que sur les formulaires : les adhésions déjà saisies sans adresse ne sont pas modifiées, mais leur prochaine modification dans l'interface exigera l'adresse. Les imports et l'authentification OpenID Connect ne passent pas par ce réglage (l'adresse issue d'OIDC n'est enregistrée que si rue, ville et code postal sont tous présents, `KeycloakAuthenticator.php:299-322`).

#### DISPLAY_ADDRESS_FIELD

- **Rôle** : affiche le champ adresse dans les formulaires et sur les fiches des bénéficiaires, même quand l'adresse est facultative.
- **Type et valeurs** : booléen.
- **Si absente** : valeur par défaut **faux** (`services.yaml:23-24`) ; vide équivaut à absent. `.env.dist:91` : `false`.
- **Effets** :
  - **Formulaires** (`BeneficiaryType.php:61-63`) : le bloc adresse existe si `ADDRESS_REQUIRED_FOR_MEMBERSHIP` OU `DISPLAY_ADDRESS_FIELD` est vrai ; il est obligatoire seulement si `ADDRESS_REQUIRED_FOR_MEMBERSHIP` est vrai.
  - **Adresse facultative** (`BeneficiaryType.php:128-137`, uniquement quand `DISPLAY_ADDRESS_FIELD` est vrai et `ADDRESS_REQUIRED_FOR_MEMBERSHIP` faux) : une adresse laissée entièrement vide est remplacée par « pas d'adresse » (`setAddress(null)`) ; une adresse partiellement remplie est refusée par la validation.
  - **Fiche** (`templates/beneficiary/_partial/info.html.twig:50`, via la globale Twig `display_address_field`, `twig.yaml:56`) : la rue, le complément, le code postal et la ville sont affichés sous l'e-mail dans la carte du bénéficiaire (page du profil et fiche adhérent) si la valeur est vraie et qu'une adresse existe.
- **À savoir** : cette globale Twig ne lit QUE `DISPLAY_ADDRESS_FIELD`. Avec `ADDRESS_REQUIRED_FOR_MEMBERSHIP=true` et `DISPLAY_ADDRESS_FIELD=false`, le formulaire demande l'adresse mais la fiche ne l'affiche pas. Pour ne rien demander ni afficher, mettre les deux à faux. Le commentaire de `.env.dist:89-90` décrit bien le comportement des formulaires mais ne mentionne pas ce cas de la fiche.

#### PHONE_REQUIRED_FOR_MEMBERSHIP

- **Rôle** : rend le téléphone obligatoire lors de la création d'un bénéficiaire.
- **Type et valeurs** : booléen.
- **Si absente** : valeur par défaut **vrai** (`services.yaml:157-158`) ; vide équivaut à absent, donc vrai. Pour rendre le téléphone facultatif il faut écrire explicitement `false`. `.env.dist:93` : `true`.
- **Effets** : `BeneficiaryType.php:66-76` : à l'ouverture du formulaire, si le réglage est vrai ET que le bénéficiaire est nouveau (pas d'identifiant en base), le champ « Téléphone » devient obligatoire avec le message « Le téléphone du bénéficiaire est requis ». Le champ reste facultatif (`required => false`, ligne 57) dans les autres cas. Concerne les formulaires de nouvelle adhésion et d'ajout d'un bénéficiaire.
- **À savoir** : l'édition d'un bénéficiaire existant n'exige pas le téléphone (volontaire, commenté dans le code), donc un téléphone vide enregistré avant l'activation du réglage reste possible. Le formulaire de pré-adhésion rapide (`AnonymousBeneficiaryType`) n'est pas concerné (aucune lecture de ce paramètre dans ce fichier).

---

### 4. Intégration HelloAsso

HelloAsso est la plateforme de paiement en ligne des adhésions. L'application l'utilise de deux façons : (1) une **notification** (webhook) que HelloAsso envoie à `POST /helloassoNotify` à chaque paiement ; (2) l'**API HelloAsso** appelée par l'application pour relire un paiement, parcourir les campagnes et rattraper les paiements manqués. Tout passe par `App\Providers\Helloasso\HelloassoClient` (`config/services.yaml:238-242` pour les liaisons) ; l'authentification est de type OAuth2 « client credentials » : `ClientCredentialOauthAuthenticator` échange `HELLOASSO_CLIENT_ID` et `HELLOASSO_CLIENT_SECRET` contre un jeton à `HELLOASSO_API_AUTH_URL` ; ce jeton est conservé dans un cache fichier du serveur (`CacheOauthAuthenticatorDecorator`, clé = identifiant client, durée de vie du jeton ou 600 s à défaut).

**Flux complet d'un paiement d'adhésion**

1. Le membre clique sur le lien d'adhésion (`HELLOASSO_REGISTRATION_CAMPAIGN_URL`, page `user/self_register`) et paie sur le site HelloAsso.
2. HelloAsso envoie une notification à `/helloassoNotify` (route publique : `config/packages/security.yaml`, règle `^/helloassoNotify$` en `PUBLIC_ACCESS`).
3. `DefaultController::helloassoNotify` (`src/Controller/DefaultController.php:204-261`) :
   - lit le corps JSON ; s'il n'est pas un objet JSON avec `eventType` (chaîne) et `data` (tableau), répond **422** avec le message d'erreur ;
   - si ce n'est pas `eventType = Payment` avec `data.state = Authorized`, répond **200** « Successfully handled, but not validated payment. » sans rien enregistrer ;
   - si `HELLOASSO_CAMPAIGN_SLUG` est renseigné et que la notification indique un autre `data.order.formSlug`, répond **200** « not a membership payment » (simple pré-filtre pour économiser un appel API : la notification n'est pas authentifiée) ;
   - si `HelloassoClient::isConfigured()` est faux (identifiant client, secret ou URL d'authentification vides), répond **503** « HelloAsso is not configured on this instance. » ;
   - exige un identifiant de paiement entier (ou chaîne de chiffres) dans `data.id`, sinon **422** ; il est collé dans le chemin de l'API, d'où cette vérification ;
   - **relit le paiement depuis l'API HelloAsso** (`GET payments/{id}`) : la signature des notifications n'étant pas disponible hors partenaires, le contenu de la notification n'est jamais cru, seule la réponse de l'API compte ; si l'API échoue (erreur client HTTP), répond **500** avec le message ;
   - si `HELLOASSO_CAMPAIGN_SLUG` est renseigné et que `order.formSlug` du paiement relu est différent, répond **200** « not a membership payment » (vérification qui fait foi) ;
   - sinon enregistre le paiement (`HelloassoPaymentHandler::savePayments`, qui ignore un paiement déjà en base) et répond **201** « Successfully handled. » (même si le paiement existait déjà).
4. Pour chaque nouveau paiement, l'événement `helloasso.payment_after_save` est émis (`HelloassoEventListener::onPaymentAfterSave`, `src/EventListener/HelloassoEventListener.php:46-80`) :
   - l'adresse du payeur (mise en minuscules) est cherchée parmi les utilisateurs ; si aucun compte ne correspond, un mail « Merci {prénom}, mais qui es-tu ? » part de `EMAILS_MEMBER_*` avec un lien qui permet au membre connecté de rattacher le paiement à son compte (`helloasso_resolve_orphan`) ; le paiement reste « orphelin » (visible en rouge dans l'administration) ;
   - sinon, si la ré-adhésion n'est pas encore possible (plus de 28 jours avant l'expiration, `MembershipService::canRegister`), l'événement « trop tôt » envoie le mail « Oups ! il est trop tôt pour ré-adhérer » (`too_early_registration`, depuis `EMAILS_MEMBER_*`) et aucune adhésion n'est créée ;
   - sinon une adhésion (`Registration`, mode HelloAsso) est créée : si l'ancienne adhésion n'a pas expiré à la date du paiement, la nouvelle commence le lendemain de son expiration, sinon à la date du paiement ; un compte fermé est rouvert ; puis le mail de confirmation part (voir `TRANSACTIONAL_MAILER_USER` pour la première adhésion, `EMAILS_MEMBER_*` pour une ré-adhésion).
5. **Rattrapage** : la commande `app:member:update_payments --delay='1 month'` (`src/Command/UpdateHelloAssoPaymentsCommand.php`) liste auprès de l'API les paiements autorisés du formulaire de type `Membership` dont le slug est `HELLOASSO_CAMPAIGN_SLUG`, depuis la date « maintenant − délai », et enregistre ceux qui manquent (déclenchant les mêmes événements). La commande `app:helloasso:payment` (`HelloassoPaymentCommand.php`) liste les paiements orphelins (`--list_orphan`) ou relance l'événement après enregistrement sur un paiement donné.

**Pages d'administration** (préfixe `/helloasso`, rôle `ROLE_FINANCE_MANAGER`, boutons sur la page d'administration sous « Finances », cachés si OpenID Connect est activé : `templates/admin/index.html.twig:138-151`, et routes refusées en mode OIDC par `OidcFirewallListener.php:51`) :
- `/helloasso/payments` « Paiements helloasso » : liste des paiements enregistrés (50 par page), avec le lien manuel vers un adhérent pour les orphelins (`/payment/{id}/edit`) et la suppression ; cette page ne contacte pas l'API.
- `/helloasso/browser` « Campagnes helloasso » : appelle l'API (`organizations/{slug}/forms`) pour lister les formulaires ; `/helloasso/browser/{type}/{slug}` affiche les paiements autorisés d'un formulaire avec un bouton d'import manuel (`/manualPaimentAdd/{id}`, qui relit le paiement dans l'API et l'enregistre, sans filtre sur `HELLOASSO_CAMPAIGN_SLUG`).
- En cas d'échec d'appel client (erreur HTTP), « Connexion à helloasso impossible » (navigateur) ou « Impossible de récupérer les informations depuis helloasso » (import manuel).

#### HELLOASSO_REGISTRATION_CAMPAIGN_URL

- **Rôle** : adresse de la page publique HelloAsso où un membre paie son adhésion ou sa ré-adhésion.
- **Type et valeurs** : URL complète. Aucune validation.
- **Si absente** : valeur `null` (`'%env(default::HELLOASSO_REGISTRATION_CAMPAIGN_URL)%'`, `services.yaml:70`) : le lien est rendu vide. `.env.dist:95` fournit une adresse d'exemple (`…/my-local-coop/adhesions/re-adhesion`) à remplacer.
- **Effets** : exposée à Twig (`twig.yaml:15`). Page de ré-adhésion `templates/user/self_register.html.twig:9` et `:13` : lien et bouton « OK, j'adhère sur helloasso.com » (page atteinte via `UserController::selfRegistrationAction`, `src/Controller/UserController.php:265-278`, accessible seulement si `canRegister` est vrai). Aussi comparée, dans `templates/admin/helloasso/payments.html.twig:32`, à l'adresse de la campagne de chaque paiement pour colorer son nom en vert (même adresse) ou rouge (autre).
- **À savoir** : cette variable n'a aucun effet sur le filtrage des notifications (c'est `HELLOASSO_CAMPAIGN_SLUG` qui filtre). Si l'URL laissée à l'exemple ne correspond à aucune campagne réelle, les membres sont envoyés vers une page inexistante. La comparaison de couleur de la page des paiements ne fonctionne pas aujourd'hui (voir « Constats »).

#### HELLOASSO_CAMPAIGN_SLUG

- **Rôle** : identifiant (« slug ») du formulaire d'adhésion HelloAsso ; sert à distinguer les paiements d'adhésion des autres paiements de l'organisation (dons, précommandes…).
- **Type et valeurs** : le slug tel qu'il figure dans l'adresse HelloAsso du formulaire (minuscules et tirets).
- **Si absente** : `null` (`services.yaml:71`) ; `.env.dist:96` le laisse vide. Conséquences :
  - webhook : plus aucun filtre, **tous** les paiements autorisés de **tous** les formulaires de l'organisation sont enregistrés comme adhésions (si un compte correspond à l'e-mail du payeur) ;
  - commande `app:member:update_payments` : elle déclare `string $formSlug` et reçoit `null` : elle échoue avec une erreur de type (non vérifié par exécution).
- **Effets** : voir le flux, étapes 3 et 5 (`DefaultController.php:219-244`, `UpdateHelloAssoPaymentsCommand.php:52`).
- **À savoir** : le filtre du webhook compare le slug de façon stricte (même casse). L'import manuel depuis la page « Campagnes helloasso » ignore ce filtre, ce qui permet d'enregistrer volontairement un paiement d'un autre formulaire.

#### HELLOASSO_CLIENT_ID et HELLOASSO_CLIENT_SECRET

- **Rôle** : identifiants OAuth2 de l'application créée dans l'espace API de HelloAsso ; permettent d'obtenir le jeton d'accès.
- **Type et valeurs** : chaînes fournies par HelloAsso (le secret est confidentiel : ne jamais le versionner).
- **Si absente** : `null` (`services.yaml:72-73`) ; `.env.dist:97-98` les laisse vides. `isConfigured()` (`HelloassoClient.php:39-42`) vaut alors faux. Le webhook répond 503. Les autres usages (pages « Campagnes helloasso », import manuel, commande de rattrapage) ne testent pas `isConfigured()` : le client PHP reçoit des `null` à la place de chaînes et plante avec une erreur de type, soit une page d'erreur 500 (non vérifié par exécution).
- **Effets** : demande de jeton à chaque appel d'API non couvert par le cache.
- **À savoir** : le jeton est mis en cache sous la clé = identifiant client (cache fichier du serveur) : après un changement de secret sans changement d'identifiant, l'ancien jeton reste utilisé jusqu'à sa péremption (au plus la durée du jeton, 600 s par défaut), sauf à vider ce cache.

#### HELLOASSO_ORGANIZATION_SLUG

- **Rôle** : identifiant de l'association dans l'API HelloAsso (partie `organizations/{slug}` des appels).
- **Type et valeurs** : slug de l'organisation (visible dans l'adresse de la page HelloAsso de l'association).
- **Si absente** : `null` (`services.yaml:74`), `.env.dist:99` le laisse vide. Les appels qui l'utilisent (liste des formulaires, paiements d'un formulaire, détails d'un formulaire, `HelloassoClient.php:60-103`) construisent alors des adresses `organizations//forms…` qui échouent. Il n'est pas utilisé pour relire un paiement par numéro (`payments/{id}`), donc le webhook fonctionne sans lui. `isConfigured()` ne le teste pas.
- **Effets** : pages « Campagnes helloasso » et commande de rattrapage uniquement.
- **À savoir** : le webhook peut fonctionner alors que les pages d'administration et la commande échouent.

#### HELLOASSO_API_BASE_URL

- **Rôle** : racine de l'API HelloAsso.
- **Type et valeurs** : URL se terminant par `/` (valeur d'exemple `https://api.helloasso.com/v5/`). La barre finale est nécessaire : les chemins `organizations/…` et `payments/…` sont relatifs (Guzzle `base_uri`) et, sans barre finale, le dernier segment `v5` serait remplacé.
- **Si absente** : `null` (`services.yaml:75`), `.env.dist:100` fournit la valeur de production. Pas de repli vers la valeur de production : un `.env` sans cette ligne casse tous les appels API.
- **Effets** : tous les appels du `HelloassoClient`. Utile pour pointer vers le bac à sable de HelloAsso lors de tests.
- **À savoir** : `isConfigured()` ne la teste pas.

#### HELLOASSO_API_AUTH_URL

- **Rôle** : adresse d'obtention du jeton OAuth2.
- **Type et valeurs** : URL complète (`https://api.helloasso.com/oauth2/token`).
- **Si absente** : `null` (`services.yaml:76`), `.env.dist:101` fournit la valeur de production. Elle fait partie des trois conditions d'`isConfigured()` : si elle est vide, le webhook répond 503.
- **Effets** : cible de la demande de jeton (`ClientCredentialOauthAuthenticator`).
- **À savoir** : à changer avec `HELLOASSO_API_BASE_URL` pour utiliser le bac à sable.

---

### 5. Intégration Igloohome (boîtier à clés)

L'intégration sert à une seule chose : générer automatiquement un nouveau code à durée limitée sur une serrure Igloohome et l'enregistrer comme code actif du « boîtier à clés ». Elle n'est pas appelée depuis une page web, uniquement par la commande `app:code:update_igloohome <start> <end> <destinataires>` (`src/Command/UpdateIgloohomeCodeCommand.php`), prévue pour être lancée par la crontab. `start` et `end` sont des dates ISO 8601.

Déroulement : la commande demande un jeton OAuth2 à `IGLOOHOME_API_AUTH_URL` avec `IGLOOHOME_CLIENT_ID` et `IGLOOHOME_CLIENT_SECRET`, appelle `POST algopin/hourly` relatif à `IGLOOHOME_API_DEVICE` (corps : `variance` 1, `startDate`, `endDate`, `accessName` = date de début), lit le code (`pin`) dans la réponse, enregistre un nouveau `Code` (ouvert, enregistré au nom du super administrateur `SUPER_ADMIN_USERNAME`) et ferme tous les anciens codes ouverts. En cas d'erreur HTTP du client, un mail « [ESPACE MEMBRES] Echec de création du code du boitier » part de `EMAILS_SHIFT_*` vers les destinataires de la ligne de commande, et la commande rend le code 1. Les quatre variables ont les mêmes caractéristiques : lues avec `default::` (repli `null`, `services.yaml:78-81`), non testées au démarrage, et vides dans `.env.dist:104-107` pour les identifiants.

#### IGLOOHOME_CLIENT_ID et IGLOOHOME_CLIENT_SECRET

- **Rôle** : identifiants OAuth2 de l'application Igloohome (client credentials).
- **Type et valeurs** : chaînes fournies par Igloohome ; le secret est confidentiel.
- **Si absente** : `null`. Contrairement à HelloAsso, il n'y a pas de méthode `isConfigured()` : la commande appelle directement le client, qui transmet `null` à une méthode typée `string` et plante avec une erreur de type (non vérifié par exécution). Cette erreur n'est pas une erreur HTTP : le mail d'alerte n'est pas envoyé. Si vous n'utilisez pas Igloohome, ne planifiez simplement pas la commande.
- **Effets** : demande du jeton OAuth2 (mis en cache fichier, clé = identifiant client, 600 s par défaut, `CacheOauthAuthenticatorDecorator.php`).
- **À savoir** : la page d'administration du boîtier à clés ne dépend pas de ces variables (voir `CODE_GENERATION_ENABLED`).

#### IGLOOHOME_API_AUTH_URL

- **Rôle** : adresse du serveur d'authentification Igloohome.
- **Type et valeurs** : URL (`https://auth.igloohome.co/oauth2/token` dans `.env.dist:106`).
- **Si absente** : `null`, voir ci-dessus (erreur de type).
- **Effets** : cible de la demande de jeton.
- **À savoir** : pas de repli vers la valeur officielle si la ligne manque.

#### IGLOOHOME_API_DEVICE

- **Rôle** : adresse de l'API de la serrure concernée ; elle contient l'identifiant de l'appareil.
- **Type et valeurs** : URL se terminant par `/` : `https://api.igloodeveloper.co/igloohome/devices/{identifiant_de_la_serrure}/` (`.env.dist:107`). Remplacer le texte `{your_device_id}` par l'identifiant réel. La barre finale est indispensable : le chemin `algopin/hourly` est ajouté en relatif (`base_uri` de Guzzle) ; sans elle, le dernier segment (l'identifiant) serait remplacé et l'appel partirait vers une mauvaise adresse.
- **Si absente** : `null`. Aucun contrôle : si la valeur d'exemple n'est pas modifiée, l'API répond une erreur HTTP et le mail d'alerte part.
- **Effets** : `base_uri` de l'appel qui génère le code.
- **À savoir** : l'identifiant de l'appareil est dans la variable, il n'y a pas de variable séparée.

---

### 6. Bénéficiaires par adhésion et icônes

#### MAXIMUM_NB_OF_BENEFICIARIES_IN_MEMBERSHIP

- **Rôle** : nombre maximal de bénéficiaires (personnes rattachées) par compte adhérent.
- **Type et valeurs** : entier positif. Lu sans conversion (`'%env(MAXIMUM_NB_OF_BENEFICIARIES_IN_MEMBERSHIP)%'`, `services.yaml:108`) : c'est une chaîne (`'2'`) ; PHP la compare à des nombres sans erreur ; une valeur non numérique n'est pas rejetée au démarrage et donne des comparaisons fausses (non vérifié).
- **Si absente** : obligatoire. `.env.dist:170` : `2`.
- **Effets** :
  - **Ajout d'un bénéficiaire** : bouton « Ajouter un bénéficiaire » de la fiche adhérent affiché seulement tant que le nombre est inférieur (`templates/member/show.html.twig:33`) ; contrôle dans `MembershipController.php:325` ; message « Maximum N beneficiaires enregistrés » (`:335`).
  - **Rattachement d'un bénéficiaire à un compte existant** (pré-adhésion avec « ajout à une adhésion existante ») : validateur `BeneficiaryCanHostValidator.php:46` : « Ce compte accueille déjà le nombre maximum de bénéficiaires ».
  - **Fusion de deux comptes** (`/member/join`, `MembershipController.php:927-931`) : trois refus selon que le compte source, le compte de destination ou leur somme dépasse le maximum ; le maximum est rappelé sur la page (`templates/admin/member/join.html.twig:14`).
  - **Interface** : si la valeur est égale à 1, l'interface masque tout ce qui parle de plusieurs bénéficiaires : le badge « principal » des fiches (`beneficiary/_partial/info.html.twig:7`), le filtre « nb de bénéficiaires » de la recherche de membres (`SearchUserFormHelper.php:81`, `:593`), la colonne correspondante de la liste des membres (`templates/admin/user/list.html.twig:58`), l'option « ajouter un second bénéficiaire » et le bloc « Ajout à une adhésion existante » du formulaire d'adhésion rapide (`templates/user/_partial/user_quick_form.html.twig:55`, `:109`), des colonnes des feuilles d'émargement et des procurations.
- **À savoir** :
  - Une valeur supérieure à 2 ne suffit pas pour le formulaire d'adhésion rapide, qui n'ajoute qu'un « second » bénéficiaire (variable JS `max_b`, `user_quick_form.html.twig:61`) et le filtre `beneficiary_count` ne propose que les choix 1 et 2 (commentaire TODO dans `SearchUserFormHelper.php:85`).
  - Baisser la valeur ne retire personne : les comptes qui dépassent restent tels quels, seuls les ajouts sont bloqués.
  - Le contrôle de `MembershipController.php:325` utilise `<=` : à ce stade le bénéficiaire n'est pas encore compté, mais le test autorise donc un bénéficiaire de plus que le maximum si le bouton de la fiche est contourné (voir « Constats »).

#### BENEFICIARY_MAIN_ICON

- **Rôle** : symbole du bénéficiaire principal d'un compte.
- **Type et valeurs** : texte court (caractère Unicode, emoji, ou texte). Non échappé de façon particulière : Twig l'échappe comme tout texte.
- **Si absente** : obligatoire (`services.yaml:12`). `.env.dist:187` : `⚐`.
- **Effets** : badge « {icône} principal » à côté du nom sur la carte d'un bénéficiaire (`templates/beneficiary/_partial/info.html.twig:8`), affiché seulement si le bénéficiaire est le principal ET que `MAXIMUM_NB_OF_BENEFICIARIES_IN_MEMBERSHIP` est supérieur à 1.
- **À savoir** : aucun autre usage (recherche dans `src/` et `templates/`).

#### BENEFICIARY_NEW_ICON

- **Rôle** : symbole des « nouveaux » bénéficiaires.
- **Type et valeurs** : texte court.
- **Si absente** : obligatoire (`services.yaml:13`). `.env.dist:188` : `★`.
- **Effets** : mention « Nouveau {icône} » sur les créneaux (et postes types) réservés aux nouveaux et sur les bénéficiaires nouveaux, dans : fiche bénéficiaire (badge « {icône} nouveau », `info.html.twig:23`), fenêtres de réservation de créneaux (`templates/booking/_partial/modal.html.twig`, `bucket_modal.html.twig`), versions administration (`templates/admin/booking/…`, `admin/periodposition/_partial/edit_collapsible.html.twig`), lecteur de carte (`card_reader/_partial/bucket_card.html.twig`), semaine type (`period/_partial/position_shifter_display.html.twig:12`), fiches de créneau (`user/_partial/shift_card_header.html.twig:18`, `period_position_card.html.twig:19`) ; et libellé « Nouveau {icône} » dans le champ formation d'un créneau type (`src/Form/FormationOrNewType.php:116`, argument `$newIcon` configuré dans `services.yaml:563-565`).
- **À savoir** : le texte stocké en base pour un créneau « réservé aux nouveaux » est un indicateur (case), pas l'icône : changer l'icône ne casse rien.

#### BENEFICIARY_NEW_MIN_MONTHS et BENEFICIARY_NEW_MIN_SHIFTS

- **Rôle** : critères qui font sortir un bénéficiaire du statut « nouveau ».
- **Type et valeurs** : entiers. Lus par `%env(default:…_default:int:…)%` : vide ou absent donne la valeur par défaut ; une valeur non numérique lève `Non-numeric env var … cannot be cast to int.`
- **Si absente** : valeur par défaut **3** pour chacune (`services.yaml:14-17`). `.env.dist:190-191` : `3` et `3`.
- **Effets** : `BeneficiaryService::isNew()` (`src/Service/BeneficiaryService.php:62-68`) appelle `Beneficiary::isNew()` (`src/Entity/Beneficiary.php:703-723`). Un bénéficiaire est **nouveau tant que l'une OU l'autre** des deux conditions n'est pas remplie : il sort du statut seulement quand il a, EN MÊME TEMPS, au moins `BENEFICIARY_NEW_MIN_MONTHS` mois d'ancienneté ET au moins `BENEFICIARY_NEW_MIN_SHIFTS` créneaux effectués. Le commentaire de `.env.dist:189` (« BOTH conditions ») est exact. Détail du calcul :
  - ancienneté : date de création du bénéficiaire + N mois (avec repli au dernier jour du mois si le jour n'existe pas : 30 novembre + 3 mois = 28 février) ; tant que cette date est dans le futur, il est nouveau ;
  - créneaux effectués : si `USE_CARD_READER_TO_VALIDATE_SHIFTS` est vrai, seuls les créneaux validés au lecteur de carte comptent ; sinon, les créneaux déjà terminés ;
  - `BENEFICIARY_NEW_MIN_SHIFTS` à 0 (ou moins) supprime la condition de créneaux : seule l'ancienneté compte ; `BENEFICIARY_NEW_MIN_MONTHS` à 0 supprime la condition d'ancienneté.
  - Ce statut commande : (a) les créneaux et postes types « réservés aux nouveaux » : un bénéficiaire non nouveau ne peut pas s'y inscrire (`ShiftService.php:238`, `AdminPeriodController.php:287`, `ShiftController.php:223`) et la génération des créneaux n'y affecte que des nouveaux (`ShiftGenerateCommand.php:203`) ; (b) le badge « nouveau » de la fiche (`info.html.twig:22`).
- **À savoir** : le statut est calculé à la volée, rétroactivement : modifier ces valeurs change le statut de tout le monde immédiatement. Les créneaux déjà réservés par un bénéficiaire qui cesse ou redevient « nouveau » ne sont pas modifiés.

#### BENEFICIARY_FLYING_ICON

- **Rôle** : symbole de l'équipe volante au niveau du bénéficiaire.
- **Type et valeurs** : texte court.
- **Si absente** : obligatoire (`services.yaml:11`). `.env.dist:192` : `✈`.
- **Effets** : n'apparaît que si `USE_FLY_AND_FIXED` est vrai (autre groupe) : badge « {icône} Equipe volante » (`info.html.twig:13`, seulement si `FLY_AND_FIXED_ENTITY_FLYING` vaut `Beneficiary`), légende de la semaine type (`templates/admin/period/index.html.twig:208`, `:210`), icône dans les noms entre crochets (`BeneficiaryService::getStatusIcon`, ligne 113), libellé « {icône} volant » du filtre de recherche (`SearchUserFormHelper.php:222`).
- **À savoir** : si `FLY_AND_FIXED_ENTITY_FLYING` vaut `Membership`, c'est `MEMBER_FLYING_ICON` qui est utilisé.

#### USER_ACCOUNT_NOT_ENABLED_MATERIAL_ICON, USER_ACCOUNT_ENABLED_ICON et USER_ACCOUNT_ENABLED_MATERIAL_ICON

- **Rôle** : symboles de l'état « compte utilisateur activé / pas encore activé » (un compte est activé quand le membre a choisi son mot de passe).
- **Type et valeurs** : `*_MATERIAL_ICON` : un nom d'icône de la police **Material Icons** (ligature, par exemple `phonelink_off`), rendu dans `<i class="material-icons">nom</i>` ; un nom inconnu s'affiche comme du texte brut. `USER_ACCOUNT_ENABLED_ICON` : texte court (caractère Unicode).
- **Si absente** : obligatoire (`services.yaml:188-190`). `.env.dist:165-167` : `phonelink_off`, `☑`, `devices`.
- **Effets** :
  - `USER_ACCOUNT_NOT_ENABLED_MATERIAL_ICON` : icône « Compte pas encore activé » dans `templates/admin/member/_partial/status_icons.html.twig:13` (fiche adhérent, liste des membres, profil, relances téléphoniques) et au lecteur de carte (`templates/card_reader/check.html.twig:125`).
  - `USER_ACCOUNT_ENABLED_MATERIAL_ICON` : icône du bouton « Activer le compte de {prénom} » (envoi du lien de connexion) de la carte du bénéficiaire (`templates/beneficiary/_partial/beneficiary_card.html.twig:16`).
  - `USER_ACCOUNT_ENABLED_ICON` : seulement le libellé « {icône} activé » du champ « activé / Non activé » du formulaire de recherche de membres (`src/Service/SearchUserFormHelper.php:56`).
- **À savoir** : la variable `USER_ACCOUNT_ENABLED_ICON` n'est pas exposée à Twig (absente de `twig.yaml`).

#### Icônes et couleurs d'état d'un membre : MEMBER_{WITHDRAWN,FROZEN,EXEMPTED,REGISTRATION_MISSING}_{ICON,MATERIAL_ICON,BACKGROUND_COLOR}, MEMBER_FLYING_ICON, MEMBER_FLYING_MATERIAL_ICON

Quatre états de compte (fermé, gelé, exempté de créneaux, adhésion manquante) ont chacun trois variables, plus l'état « volant » qui n'en a que deux. Toutes sont obligatoires (`services.yaml:109-122`) et exposées à Twig (`twig.yaml:32-52`). Les trois familles :
- **Noms exacts des 14 variables** : `MEMBER_WITHDRAWN_ICON`, `MEMBER_WITHDRAWN_MATERIAL_ICON`, `MEMBER_WITHDRAWN_BACKGROUND_COLOR`, `MEMBER_FROZEN_ICON`, `MEMBER_FROZEN_MATERIAL_ICON`, `MEMBER_FROZEN_BACKGROUND_COLOR`, `MEMBER_EXEMPTED_ICON`, `MEMBER_EXEMPTED_MATERIAL_ICON`, `MEMBER_EXEMPTED_BACKGROUND_COLOR`, `MEMBER_REGISTRATION_MISSING_ICON`, `MEMBER_REGISTRATION_MISSING_MATERIAL_ICON`, `MEMBER_REGISTRATION_MISSING_BACKGROUND_COLOR`, `MEMBER_FLYING_ICON`, `MEMBER_FLYING_MATERIAL_ICON` ;
- `*_ICON` : texte court (caractère Unicode ou emoji), inséré dans les libellés, listes déroulantes, noms entre crochets et badges ;
- `*_MATERIAL_ICON` : nom d'icône Material Icons, inséré dans `<i class="material-icons">` pour les boutons et pastilles ;
- `*_BACKGROUND_COLOR` : couleur CSS (`rgba(255, 50, 0, 0.2)` etc.), utilisée comme couleur de fond de ligne ou de page ; pas de validation, une valeur invalide est ignorée du navigateur.

| État (condition) | Variables | Valeurs de `.env.dist` | Où |
|---|---|---|---|
| Fermé (`withdrawn`) | `MEMBER_WITHDRAWN_ICON`, `_MATERIAL_ICON`, `_BACKGROUND_COLOR` | `∅`, `block`, `rgba(255, 50, 0, 0.2)` | Icône : badge « fermé » (`info.html.twig:20`), filtre « fermé » du formulaire de recherche (`SearchUserFormHelper.php:46`), légende de la semaine type (`admin/period/index.html.twig:203`), noms entre crochets (`BeneficiaryService::getStatusIcon:105`). Material : icône « Compte fermé » (`status_icons.html.twig:2`), boutons « Fermer / Ré-ouvrir le compte » (`member/show.html.twig:276-289`), listes d'utilisateurs administrateurs et non-membres (`admin/user/admin_list.html.twig:31,33`, `non_member_list.html.twig:28`), lecteur de carte (`card_reader/check.html.twig:118`). Fond : lignes `tr.withdrawn` (`_partial/style_config.html.twig:17`), fond de la page d'un compte fermé (`member/show.html.twig:415`), fond du lecteur de carte pour un compte fermé OU non activé (`card_reader/check.html.twig:172`) |
| Gelé (`frozen`) | `MEMBER_FROZEN_*` | `❄️`, `ac_unit`, `rgba(0, 138, 255, 0.1)` | Icône : badge « gelé » (`info.html.twig:36`), filtre de recherche (`SearchUserFormHelper.php:64`), légende (`:204`), noms entre crochets. Material : « Compte gelé » (`status_icons.html.twig:7`), boutons de gel (`member/show.html.twig:186`, `member/_partial/frozen.html.twig`, `Profile/show_content.html.twig:74`), bandeau « Adhésion en pause » (`layout.html.twig:34`), lecteur de carte (`:104`). Fond : `tr.frozen`, page du membre, lecteur de carte |
| Exempté de créneaux | `MEMBER_EXEMPTED_*` | `☂`, `beach_access`, `rgb(0, 150, 136, 0.1)` | Icône : badge « exempté » (`info.html.twig:26`), filtre de recherche (`SearchUserFormHelper.php:74`), légende, noms entre crochets. Material : « Compte exempté » (`status_icons.html.twig:10`), boutons d'exemption (`member/_partial/exempted.html.twig`, `admin/index.html.twig:32`, `:83`, `admin/membershipshiftexemption/index.html.twig:64`). Fond : `tr.exempted`, page du membre, lecteur de carte |
| Adhésion manquante (`not uptodate`) | `MEMBER_REGISTRATION_MISSING_*` | `$`, `attach_money`, `rgb(0, 150, 136, 0.1)` | Icône : filtre « adhéré » (`SearchUserFormHelper.php:120`), légende (`admin/period/index.html.twig:206`), noms entre crochets (`getStatusIcon:127`). Material : « Compte en attente d'adhésion » (`status_icons.html.twig:4`, `card_reader/check.html.twig:130`). Fond : page du membre (`member/show.html.twig:427`) et lecteur de carte (`:184`) ; pas de classe `tr.…` pour cet état dans `style_config.html.twig` |
| Volant | `MEMBER_FLYING_ICON`, `MEMBER_FLYING_MATERIAL_ICON` | `✈`, `flightsmode` | Icône : seulement si `USE_FLY_AND_FIXED` est vrai et `FLY_AND_FIXED_ENTITY_FLYING = Membership` : noms entre crochets (`BeneficiaryService.php:115`) et filtre de recherche (`SearchUserFormHelper.php:222`). Material : pastille « Compte volant » (`status_icons.html.twig:16`) et bouton « Passer en fixe / volant » (`member/show.html.twig:147`) |

- **Ordre de priorité des couleurs de fond** : sur la page d'un membre (`member/show.html.twig:413-429`) et au lecteur de carte (`check.html.twig:165-187`), une seule couleur est appliquée, dans cet ordre : fermé, gelé, exempté, adhésion manquante (le lecteur de carte met d'abord un fond vert clair si des créneaux sont en cours de validation, et traite comme « fermé » un compte non activé). Les lignes de tableaux `tr.withdrawn`, `tr.frozen`, `tr.exempted` (`style_config.html.twig`) sont indépendantes.
- **Noms entre crochets** : `BeneficiaryService::getStatusIcon()` (`BeneficiaryService.php:101-134`) concatène, dans cet ordre, fermé, gelé, volant, exempté, adhésion manquante, sous la forme `[∅/❄️/…]` ; ce texte apparaît dans l'infobulle des postes de la semaine type (`period/_partial/position_shifter_display.html.twig:27`).
- **Si absente** : chacune est obligatoire, sans valeur par défaut ; une variable vide donne un affichage vide (icône absente, fond non coloré).
- **À savoir** : les valeurs `*_ICON` sont du texte brut inséré dans des listes déroulantes et des mots : privilégier un seul caractère. Les noms `*_MATERIAL_ICON` doivent exister dans la police Material Icons chargée par l'application (version de la police non vérifiée) : `flightsmode` est le nom d'une icône de la famille Material Symbols plus récente ; l'icône classique s'appelle `flight` (voir « Constats »). Dans `.env.dist`, la couleur de « exempté » et celle de « adhésion manquante » sont identiques.

---

### 7. Boîtier à clés et débutants

#### CODE_GENERATION_ENABLED

- **Rôle** : choisit entre deux modes du boîtier à clés : code **généré par l'application** (un membre « dépose les clés » et reçoit un nouveau code aléatoire) ou code **fixe saisi à la main** par l'administration.
- **Type et valeurs** : booléen.
- **Si absente** : obligatoire (`'%env(bool:CODE_GENERATION_ENABLED)%'`, `services.yaml:20`) ; vide donne faux. `.env.dist:214` : `true`. La liaison `$codeGenerationEnabled` de `services.yaml` n'est utilisée par aucune classe.
- **Effets** :
  - `CodeVoter` (`src/Security/CodeVoter.php:61`, `:83`) : la permission `generate` est refusée à tous, super administrateur compris, quand le réglage est faux.
  - Page d'administration, section « Boîtier clés » (affichée si `DISPLAY_KEYS_SHOP`, `templates/admin/index.html.twig:154-168`) : bouton « Déposer les clefs » (route `code_generate`) quand vrai, bouton « Définir un nouveau code » (route `code_edit`) quand faux.
  - Liste des codes (`templates/default/code/list.html.twig:16-21`) : bouton « Mettre à jour le code » si faux et droit `edit` ; bouton « Déposer un nouveau jeu de clefs » si le droit `generate` est accordé.
  - Accueil du membre : le bouton « Boîtier à clefs » de l'outil se réduit à « Voir code(s) » quand `generate` est refusé (`templates/default/code/home_dashboard.html.twig`).
  - Mode vrai : `CodeController::generateAction` crée un code de 4 chiffres tiré au hasard (`src/Controller/CodeController.php:185`, `rand(0, 9999)`), envoie le mail « Nouveau code boîtier clefs » (`emails/code_new.html.twig`, depuis `EMAILS_SHIFT_*`, au membre qui dépose) et la commande `app:code:verify_change` relance si le changement n'est pas confirmé. Mode faux : `CodeController::newAction` (`/codes/new`) enregistre un code saisi à la main avec option de fermer les anciens.
  - Indépendant de la commande Igloohome, qui crée des codes quel que soit le réglage.
- **À savoir** : seul le voter et l'interface suivent ce réglage. Le contrôleur `generateAction` ne vérifie pas la permission `generate` (il ne vérifie que `view` sur les codes existants), et `newAction` ne vérifie aucune permission au-delà de `ROLE_USER` : les adresses `/codes/generate` et `/codes/new` restent donc appelables directement dans l'autre mode (voir « Constats »).

#### DISPLAY_KEYS_SHOP

- **Rôle** : affiche ou cache les entrées « boîtier à clés / code » de l'interface.
- **Type et valeurs** : booléen.
- **Si absente** : obligatoire (`services.yaml:28`) ; vide donne faux. `.env.dist:215` : `true`.
- **Effets** : (a) page d'administration, section « Boîtier clés » entière réservée à `ROLE_ADMIN` (`templates/admin/index.html.twig:154`) ; (b) accueil du membre, encadré « Outils » (visible seulement pour un membre à jour de son adhésion) : `templates/default/index.html.twig:186-193` ; le bouton lui-même est dans `templates/default/code/home_dashboard.html.twig:1`.
- **À savoir** : réglage d'affichage seulement : les routes `/codes/` (liste, génération, saisie) restent accessibles par adresse directe et selon les permissions du `CodeVoter`.

#### WIKI_KEYS_URL

- **Rôle** : lien vers la procédure du wiki pour changer le code du boîtier, inséré dans le mail de nouveau code.
- **Type et valeurs** : URL complète (ou vide). Pas de validation.
- **Si absente** : obligatoire comme variable (`services.yaml:193`), mais vide acceptée et prévue (`.env.dist:216` : `WIKI_KEYS_URL=`).
- **Effets** : `EmailingEventListener::onCodeNew()` (`EmailingEventListener.php:699`) la transmet à `templates/emails/code_new.html.twig:10-13` : si non vide, le mail contient « Retrouve la procédure complète sur le wiki » avec ce lien ; sinon la phrase est omise. Concerne seulement le mode « code généré ».
- **À savoir** : aucun autre usage.

#### NEW_USERS_START_AS_BEGINNER

- **Rôle** : traite un bénéficiaire qui n'a encore effectué aucun créneau comme « débutant », avec deux restrictions.
- **Type et valeurs** : booléen.
- **Si absente** : obligatoire (`'%env(bool:NEW_USERS_START_AS_BEGINNER)%'`, `services.yaml:124`) ; vide donne faux. `.env.dist:125` : `true`.
- **Effets** : `ShiftService::isBeginner()` (`src/Service/ShiftService.php:350-357`) est vrai quand le réglage est vrai ET que le bénéficiaire n'a aucun créneau commencé dans le passé (`hasPreviousValidShifts`, ligne 360 : tout créneau réservé dont l'heure de début est passée compte, validé ou non). Conséquences :
  1. **Réservation** (`ShiftService.php:242`) : un débutant ne peut pas réserver un créneau dont aucun autre créneau n'est déjà réservé dans le même groupe horaire (`isShiftEmpty`) : le premier créneau doit se faire accompagné. Le créneau n'apparaît alors pas comme réservable.
  2. **Codes du boîtier à clés** (`CodeVoter.php:135`) : un débutant n'a pas le droit de voir les codes (même s'il a un créneau en cours).
- **À savoir** : les deux restrictions se lèvent dès qu'un créneau du bénéficiaire a commencé. Ne pas confondre avec le statut « nouveau » de `BENEFICIARY_NEW_MIN_*` (autres critères, autres usages). Le commentaire de `isBeginner()` parle de « shift completed » : le code teste en réalité un créneau commencé, pas validé.

---


## Partie 3 — Créneaux, cycles, badges et ouverture du magasin


Tout ce qui suit a été établi en lisant le code du dépôt (Symfony 7.4 / PHP 8.3). Les chemins sont donnés sous la forme `fichier:ligne`.

### Lire ces fiches : règles communes

- Les réglages sont des variables d'environnement (`.env`, `.env.local`, variables système, la dernière l'emporte), lues par `config/services.yaml` (section `parameters:`) puis, pour certaines, directement par `config/packages/twig.yaml`.
- Une variable sans valeur par défaut dans `services.yaml` est **obligatoire** : si elle est absente, Symfony lève `EnvNotFoundException : Environment variable not found: "NOM"` dès que le paramètre est lu (pour celles qui sont injectées dans Twig, c'est sur toute page qui rend un template). Je n'ai pas pu exécuter PHP ici : ce comportement vient de la lecture de `vendor/symfony/dependency-injection/EnvVarProcessor.php`.
- Une variable **présente mais vide** (`NOM=`) n'est pas la même chose qu'une variable absente :
  - `%env(NOM)%` simple : rend la chaîne vide `''`.
  - `%env(bool:NOM)%` : rend `false` pour `''`, pour toute valeur non reconnue et pour `0`. Sont vrais : `true`, `1`, `yes`, `on`, et tout nombre non nul. La valeur `abc` donne `false` sans erreur.
  - `%env(default::NOM)%` (fallback vide) : rend `null` si la variable est absente **ou vide**.
  - `%env(default:xxx_default:int:NOM)%` : variable absente, le défaut `xxx_default` est utilisé. Variable vide, Symfony lève `Non-numeric env var "NOM" cannot be cast to int` (l'exception du `int:` n'est pas rattrapée par `default:`). Lecture du code, non exécuté.
- Quand une valeur numérique n'est lue que par `%env(NOM)%` (sans `int:`), le code PHP reçoit une **chaîne** (`"180"`), pas un entier. PHP convertit sans problème en calcul, mais une valeur non numérique donne une `TypeError` (PHP 8) au moment du calcul, pas au démarrage.
- Les « durées » telles que `'28 days'` ou `'3 days'` sont des fragments passés tels quels à `DateTime::modify()` / `new DateTime()` (« +28 days », « 4 weeks », « 1 month »…). Une chaîne invalide donne un avertissement PHP et `false`, puis une erreur 500 à l'endroit où la durée est utilisée.
- Les paramètres sont lus au démarrage du conteneur : après un changement dans `.env`, vider le cache (`php bin/console cache:clear`, et redémarrer PHP-FPM / les workers si besoin).
- Les crons fournis (`.docker/prod/crontab`, fuseau du conteneur, `Europe/Paris` par défaut) :
  - 05:55 `app:shift:generate <J+27>` : génère les créneaux du jour J+27.
  - 05:55 `app:shift:free <J+21>` : libère les créneaux réservés au dernier titulaire pour le jour J+21.
  - 06:00 `app:shift:reminder <J+2>` : rappel mail 2 jours avant.
  - 06:05 `app:user:cycle_start` : débute le cycle des membres concernés (débit du temps dû).
  - 10:00 `app:shift:send_alerts <J+2> 1` : alertes de créneaux peu remplis.
  - Non planifiées par défaut : `app:user:cycle_half` (mail de mi-cycle), `app:shift:send_late_shifters` (rapport de retardataires), `app:shift:reconcile-week-cycle` (voir WEEK_CYCLE_REFERENCE_MONDAY).

---

### Cycles et temps dû

#### CYCLE_TYPE

- **Rôle** : choisit la façon dont les cycles de bénévolat sont découpés : `abcd` (cycle de 4 semaines identique pour tous, aligné sur les semaines A, B, C, D) ou tout autre valeur (le cycle de chaque membre démarre à la date de son premier créneau et dure `CYCLE_DURATION`).
- **Type et valeurs** : chaîne. Seule la valeur exacte `abcd` (minuscules) active le mode semaines ; n'importe quelle autre valeur (y compris vide) donne le mode « durée glissante ». `.env.dist` : `abcd`.
- **Si absente** : obligatoire (`services.yaml:22` et `config/packages/twig.yaml:17`, lus tous deux sans défaut) : erreur « Environment variable not found ». Vide : accepté, équivaut à « autre que abcd ».
- **Effets** :
  - Mode `abcd` :
    - Le cycle d'un membre commence le lundi de la semaine A et finit le dimanche de la semaine D. Durée fixée à 28 jours dans le code, `CYCLE_DURATION` est ignorée pour ce calcul (`src/Service/MembershipService.php:39`, `getStartOfCycle` `:152`).
    - Les postes des périodes (`PeriodPosition`) portent une lettre de semaine (formulaire « Cycle » à choix multiple A à D, `src/Controller/AdminPeriodController.php:214`, `src/Form/PeriodPositionType.php:29`).
    - `app:shift:generate` ne génère, pour un jour donné, que les postes dont la lettre est celle de ce jour (`src/Command/ShiftGenerateCommand.php:124`).
    - Les pages des périodes (`templates/period/*`, `templates/admin/period/*`), la grille de réservation (`booking/_partial/week_title.html.twig`) et la fiche membre affichent « Semaine A/B/C/D ».
    - `app:user:cycle_start` n'agit que le lundi des semaines A (`src/Repository/MembershipRepository.php:88`), `app:user:cycle_half` que le lundi des semaines C (`:120`).
    - Les dates d'exemption de créneaux (`MembershipShiftExemptionType`) doivent commencer un lundi de semaine A et finir un dimanche de semaine D (validateur `CycleBoundary`, `src/Validator/Constraints/CycleBoundaryValidator.php`).
    - L'API `GET /api/v1/config/cycle` renvoie `cycleType`, `cycleDays` (28), `dueDurationByCycle`, `minShiftDuration` (`src/Controller/ApiConfigController.php:34`).
  - Autre valeur :
    - Cycle de `CYCLE_DURATION` jours à partir de `firstShiftDate` du membre. Sans premier créneau, le « début de cycle » est simplement aujourd'hui.
    - Les postes sont créés sans lettre (`week_cycle` à `NULL`).
    - `app:user:cycle_start` sélectionne les membres dont le nombre de jours écoulés depuis `firstShiftDate` est un multiple de la durée du cycle (`MembershipRepository.php:93`) ; `cycle_half` ceux dont ce reste vaut la moitié du cycle.
    - `app:shift:reconcile-week-cycle` refuse de tourner (code retour 1).
- **À savoir** :
  - **Changer de type sur une installation existante est dangereux.** Les postes déjà créés gardent leur lettre (abcd) ou n'en ont pas (autre). Passer de `abcd` à autre chose : le filtre par lettre disparaît, **chaque poste de chaque semaine est généré toutes les semaines** (code lu, non testé). Passer à `abcd` : les postes sans lettre ne correspondent plus à aucune semaine et **ne génèrent plus rien** (`ShiftGenerateCommand.php:126`, `getWeekCycleLetter(...) != NULL`). Il faut recréer les postes avec leurs lettres.
  - Les compteurs de temps ne sont pas recalculés : les journaux de temps (`TimeLog`) existants restent tels quels.
  - Le lundi de départ du cycle abcd dépend de WEEK_CYCLE_REFERENCE_MONDAY (voir ci-dessous).
  - Le cycle « débute » grâce au cron `app:user:cycle_start` : si le cron saute un jour (lundi A en mode abcd, ou le jour exact en mode glissant), les membres concernés ne sont pas débités ce jour-là et rien ne rattrape (la commande accepte `--date=Y-m-d` pour rejouer un jour).
  - Quel que soit le type, `CYCLE_DURATION` reste lue ailleurs (voir cette variable).

#### CYCLE_DURATION

- **Rôle** : durée d'un cycle de bénévolat quand `CYCLE_TYPE` n'est pas `abcd`. Sert aussi de délai de grâce après la fin de l'adhésion, dans tous les modes.
- **Type et valeurs** : fragment de durée PHP relatif, avec le « + » ajouté par le code : `'28 days'`, `'4 weeks'`, `'1 month'`. Convertie en nombre de jours avec le calcul `2000-01-03 + durée` (`MembershipService::durationInDays`, `src/Service/MembershipService.php:48`) : `'1 month'` vaut donc 31 jours (janvier), pas 30. Mettre des guillemets simples dans `.env` à cause de l'espace. `.env.dist` : `'28 days'`.
- **Si absente** : obligatoire (`services.yaml:21`). Valeur invalide : `modify()` renvoie `false`, `diff(false)` lève une `TypeError` à la première page qui calcule un cycle. Vide : même erreur.
- **Effets** :
  - Mode glissant : longueur du cycle des membres : fin de cycle = début + (jours - 1) à 23:59:59 (`MembershipService.php:189`), cycles précédents/suivants avec `+/- jours * décalage`.
  - Mode glissant : détermine quels membres reçoivent le début de cycle (`app:user:cycle_start`) et le mi-cycle (`app:user:cycle_half`, moitié = `intdiv(jours, 2)`).
  - Tous les modes : `TimeLogEventListener::onMemberCycleEnd` (`src/EventListener/TimeLogEventListener.php:239-243`) calcule `fin d'adhésion = dernière adhésion + REGISTRATION_DURATION + CYCLE_DURATION` ; si la date du début de cycle dépasse ce moment, aucun temps n'est débité et un journal « Début de cycle (compte expiré) » à 0 est écrit. Donc en abcd, `CYCLE_DURATION` compte encore comme **délai de grâce** après l'expiration de l'adhésion.
- **À savoir** :
  - En mode `abcd`, ne pas la mettre à autre chose que quatre semaines (`'28 days'`), pour garder la même grâce que le cycle réel.
  - `ShiftGenerateCommand::lastCycleDate` code **en dur 28 jours** pour retrouver « le même créneau du cycle précédent » (`ShiftGenerateCommand.php:185-191`) : avec une durée de cycle différente de 28 jours, la réservation prioritaire au dernier titulaire regarde quand même 28 jours en arrière (voir Constats).
  - L'injection `$cycleDuration` déclarée dans `services.yaml:224` n'est reçue par aucun constructeur du code (liaison inutilisée).

#### WEEK_CYCLE_REFERENCE_MONDAY

- **Rôle** : (facultatif, mode `abcd`) fixe un lundi de semaine A à partir duquel les lettres A, B, C, D s'enchaînent sans rupture, même quand l'année compte 53 semaines ISO.
- **Type et valeurs** : date `Y-m-d` stricte, qui doit être un **lundi** (`'2026-12-28'`). Une valeur qui n'est pas une date valide au format exact `Y-m-d` ou qui n'est pas un lundi est **ignorée**, avec un avertissement dans les logs (`src/Service/WeekCycleService.php:38-45`) : le site continue avec la formule historique.
- **Si absente** : facultative. `services.yaml:191-192` : `%env(default:week_cycle_reference_monday_default:WEEK_CYCLE_REFERENCE_MONDAY)%` avec défaut `''`. Absente ou vide = formule historique partout. Dans `.env.dist` la ligne est commentée.
- **Effets** :
  - Calcul de la lettre (`WeekCycleService::getWeekCycleIndex`, `:62`) :
    - Sans valeur, ou pour une date antérieure au lundi de référence : `(numéro de semaine ISO - 1) % 4` (0=A, 1=B, 2=C, 3=D). Les années à 52 semaines ISO (multiple de 4) restent cohérentes ; sur une année à 53 semaines (2015, 2020, 2026, 2032…) la semaine 53 et la semaine 1 suivante sont toutes les deux A.
    - À partir du lundi de référence : `(nombre de semaines entières écoulées depuis ce lundi) % 4`, donc rupture impossible quelle que soit l'année.
  - Exemple avec `2026-12-28` : le 21/12/2026 (semaine ISO 52) = D, le 28/12/2026 (semaine ISO 53) = A, le 04/01/2027 (semaine ISO 1) = B (avec la formule historique ce serait A) ; puis C, D, A…
  - Tout ce qui dépend de la lettre utilise ce service : génération des créneaux, début et mi-cycle, début/fin de cycle d'un membre (`getMondayOfWeekA`), grilles d'affichage, validation des exemptions.
  - Commande associée : `php bin/console app:shift:reconcile-week-cycle [--force] [--no-mail] [--date=Y-m-d]` (`src/Command/ShiftReconcileWeekCycleCommand.php`). Sans `--force` : simulation (liste seulement). Avec `--force` : supprime les créneaux **à partir de maintenant** (ou de `--date`, jamais avant le lundi de référence) générés avec une lettre qui n'est plus celle de leur jour et que personne n'a réservé (ou que la génération a réservés pour leur titulaire fixe), puis relance `app:shift:generate` pour chaque jour touché. Les créneaux qu'un membre a réservés lui-même sont **gardés** et seulement listés (« à traiter à la main »). Sauf `--no-mail`, les titulaires fixes reçoivent le mail « Créneau supprimé ».
- **À savoir** :
  - Les créneaux sont générés à l'avance (27 jours avec le cron fourni) avec la lettre de leur semaine. Après avoir fixé la valeur : lancer la simulation, vérifier, puis `--force`. À faire **avant** que la date de bascule n'approche, sinon des membres ont déjà réservé.
  - « Ne plus changer la valeur ensuite » (commentaire de `.env.dist`) : la modifier change rétroactivement les lettres de toutes les dates postérieures, donc les débuts de cycle (débits de temps) et la correspondance postes/créneaux. Les `TimeLog` déjà écrits ne sont pas recalculés.
  - N'a aucun effet si `CYCLE_TYPE` n'est pas `abcd` (et la commande de réconciliation le refuse).
  - Elle n'a pas besoin d'être dans le futur : une date de référence passée est acceptée, ce qui peut déplacer les lettres des dates depuis ce lundi jusqu'à aujourd'hui (affichage de l'historique).

#### DUE_DURATION_BY_CYCLE

- **Rôle** : nombre de minutes de bénévolat dues par cycle et par membre (compte de membre, pas par bénéficiaire).
- **Type et valeurs** : entier en **minutes** (`180` = 3 h). `.env.dist` : `180`. Lu sans conversion : `"180"` (chaîne) ; `TimeLogService` le type en `int` (`src/Service/TimeLogService.php:20`), donc une valeur non numérique lève une `TypeError`. L'API le renvoie en `(int)`.
- **Si absente** : obligatoire (`services.yaml:32`, aussi dans `twig.yaml:16`).
- **Effets** (comment le « compteur de temps » fonctionne, à partir de `Membership::getShiftTimeCount`, `src/Entity/Membership.php:~678`) :
  - Le compteur d'un membre = somme de tous ses journaux de temps (`TimeLog`) sauf ceux de type « épargne ». Chaque créneau compté ajoute sa durée ; **à chaque début de cycle**, le cron `app:user:cycle_start` ajoute un journal « Début de cycle » de `-DUE_DURATION_BY_CYCLE` (`TimeLogService::initCycleBeginningTimeLog`, `:122`, déclenché par `TimeLogEventListener::onMemberCycleEnd`, `:232`), qui solde le cycle qui vient de finir. Ce débit n'est pas appliqué (journal à 0) si le compte est gelé, exempté de créneaux ou si l'adhésion a expiré depuis plus de `CYCLE_DURATION`.
  - Quand le créneau est compté : sans badge, au moment de la réservation, avec la date de début du créneau (`TimeLogEventListener::onShiftBooked`, `:80`) ; avec badge (USE_CARD_READER_TO_VALIDATE_SHIFTS), seulement à la validation par badge (heure de la validation).
  - Exemple, 180 / `28 days` : au début du cycle le compteur est 0 (tout est à jour). Le membre réserve 2 créneaux de 90 min : compteur affiché 180, « il reste 0 » (`ShiftService::remainingToBook = 180 - compteur à la fin du cycle`, `:69`). Au début du cycle suivant le journal -180 ramène à 0. S'il n'avait fait que 90 min : 90 - 180 = -90, message « Tu as du retard ». S'il en a fait 240 : 240 - 180 = 60, l'excédent est annulé (voir MAX_TIME_AT_END_OF_SHIFT).
  - Plafond de réservation : un bénéficiaire ne peut pas dépasser `DUE_DURATION_BY_CYCLE` minutes réservées sur un cycle, sauf rattrapage d'un retard (`ShiftService::canBookDuration`, `:157-181`) ou extras autorisés (ALLOW_EXTRA_SHIFTS). Un foyer de 2 bénéficiaires peut donc réserver jusqu'à 2 fois la valeur ; l'affichage de la jauge utilise `nombre de bénéficiaires x valeur` (`ShiftService::shiftTimeByCycle`, `:188`) mais le débit de début de cycle n'est appliqué qu'**une fois** par compte.
  - Mails : le mail « Début de ton cycle, réserve tes créneaux » part à chaque bénéficiaire si le compte n'est pas gelé, n'est pas tout neuf (premier créneau antérieur à la date) et que les créneaux réservés du cycle courant totalisent moins de la valeur (`src/EventListener/EmailingEventListener.php:547`). Le mail de mi-cycle (`:591`) suit la même règle (il n'est envoyé que si `app:user:cycle_half` est planifiée).
  - Affichages : jauge et messages de la page d'accueil du membre (`templates/booking/home_dashboard.html.twig`), avertissement « tu dépasseras les X h » dans la fenêtre de réservation (`booking/_partial/modal.html.twig:16-19`), message de l'écran du lecteur de badge (`card_reader/check.html.twig:76-96`, où le palier « vraiment trop en retard » est codé en dur à `-3 x DUE_DURATION_BY_CYCLE`).
  - API `GET /api/v1/config/cycle` (`dueDurationByCycle`).
- **À savoir** :
  - Changer la valeur n'est **pas rétroactif** : les journaux « Début de cycle » déjà écrits gardent l'ancien montant. Seuls les débits futurs et les règles de réservation changent.
  - Augmenter la valeur met tous les membres en retard au cycle suivant s'ils ne réservent pas davantage ; la diminuer produit un excédent annulé en fin de cycle.
  - Garder cohérent avec `MIN_SHIFT_DURATION` (voir cette variable).

#### MIN_SHIFT_DURATION

- **Rôle** : durée en minutes du plus court créneau, utilisée comme « plus petite réservation possible » pour décider si un membre a encore la place d'en réserver un.
- **Type et valeurs** : entier en minutes (`90`). `.env.dist` : `90`. Aucune validation (le code ne vérifie pas que les créneaux créés durent au moins cela).
- **Si absente** : obligatoire (`services.yaml:123`).
- **Effets** :
  - `ShiftService::canBookOnCycle` teste `canBookDuration(bénéficiaire, MIN_SHIFT_DURATION, cycle)` (`src/Service/ShiftService.php:83`) : tant qu'un bénéficiaire ne peut pas caser même un créneau de cette durée, il est considéré comme ne pouvant plus rien réserver sur ce cycle. Utilisé par `canBookSomething` (message rouge « ne peut plus réserver de créneau sur le cycle actuel », `booking/index.html.twig:30`), `getBeneficiariesWhoCanBook` (bouton « Réserver » grisé sur l'accueil, `home_dashboard.html.twig`) et le choix du bénéficiaire.
  - Dans la fenêtre de réservation, distingue « quota déjà atteint » (même `MIN_SHIFT_DURATION` ne passe pas) de « tu dépasseras en partie » (`booking/_partial/modal.html.twig:14`).
  - Exposé par l'API (`minShiftDuration`).
- **À savoir** :
  - Si elle est plus grande que le vrai plus petit créneau, des membres à quelques minutes du quota sont déclarés « complets » alors qu'ils pourraient réserver un créneau court. Si elle est plus petite, c'est l'inverse : le bouton reste actif mais la réservation d'un créneau plus long est refusée.
  - Exemple, 180 / 90 : un bénéficiaire qui a déjà 100 min réservées sur le cycle (aucun retard à rattraper) ne passe pas le test : 90 + 100 > 180.
  - Sans effet quand ALLOW_EXTRA_SHIFTS=true et MAX_TIME_IN_ADVANCE_TO_BOOK_EXTRA_SHIFTS est vide (`canBookDuration` renvoie `true` d'emblée).

#### MAX_TIME_AT_END_OF_SHIFT

- **Rôle** : (le nom dit « shift », il s'agit de la **fin de cycle**) nombre de minutes d'avance qu'un membre peut conserver dans son compteur à la fin d'un cycle ; au-delà, le surplus est annulé (ou versé dans l'épargne).
- **Type et valeurs** : entier en minutes (`0`). `.env.dist` : `0` (rien n'est reporté). Valeur lue en chaîne ; non numérique : `TypeError` au calcul de fin de cycle.
- **Si absente** : obligatoire (`services.yaml:106`).
- **Effets** (`TimeLogEventListener.php:313-377` et `:120`) :
  - À chaque début de cycle, après le débit de `DUE_DURATION_BY_CYCLE`, si le compteur est positif et dépasse la valeur : un journal « Régulation du bénévolat facultatif » retire l'excédent (`compteur - MAX_TIME_AT_END_OF_SHIFT`). Avec l'épargne activée, ce même excédent est ajouté au compteur épargne.
  - Exemple, 180 / MAX=0 : 400 min faites, débit -180, compteur 220, régulation -220, compteur final 0 (test `testCycleEndBurnsExtraWork…` dans `tests/Integration/TimeLogEventListenerTest.php:425-433`). Avec MAX=60 : régulation -160, compteur conservé 60 (test `:435-449`).
  - Avec l'épargne et le badge (`onShiftValidated`, `:114-131`), à chaque validation par badge : si `compteur - (DUE_DURATION_BY_CYCLE + MAX_TIME_AT_END_OF_SHIFT) > 0`, l'excédent passe tout de suite du compteur de temps vers l'épargne.
- **À savoir** : n'agit que sur un compteur **positif** ; un compteur négatif n'est pas touché (il est éventuellement comblé par l'épargne). Pas de plafond sur la valeur.

#### TIME_AFTER_WHICH_MEMBERS_ARE_LATE_WITH_SHIFTS

- **Rôle** : seuil de « retard grave » du compteur de temps ; au-delà d'ici, un membre est « en retard de créneaux » (ne peut plus voter ni recevoir une procuration, apparaît dans le rapport de retardataires).
- **Type et valeurs** : nombre d'**heures** (négatif pour un retard), multiplié par 60 dans le code pour comparer au compteur en minutes. `-9` = **moins 9 heures**, soit `-540` minutes. `.env.dist` : `-9` (= 3 cycles de 180 min d'un compte qui n'a rien fait). Valeur non numérique : `TypeError` ou comparaison faussée (valeur lue en chaîne).
- **Si absente** : obligatoire (`services.yaml:180`, aussi `twig.yaml:24`).
- **Effets** :
  - `app:shift:send_late_shifters [--emails=a@x,b@y] [--emailTemplate=CODE]` (`src/Command/AmbassadorShiftTimeLogCommand.php`) : sélectionne (`MembershipRepository::findLateShifters`, `:164`) les comptes non retirés, non gelés, numéro d'adhérent > 0, dont la somme des journaux hors épargne est **strictement inférieure** à `valeur x 60` ; envoie un mail récapitulatif aux adresses de `--emails` avec le contenu dynamique `SHIFT_LATE_ALERT_EMAIL` (sinon un gabarit par défaut). Sans `--emails` rien n'est envoyé (juste le décompte). Elle n'est pas planifiée dans le crontab fourni.
  - Événements (assemblées) : un membre dont le compteur à la date limite d'adhésion de l'événement est en dessous du seuil ne peut pas donner de procuration ni en recevoir : filtre de la recherche de mandataire (`src/Controller/EventController.php:344`, `compteur > seuil x 60`, avec le message « Certains bénéficiaires ne sont pas présents dans cette liste… »), texte « seuls les membres avec un compteur de créneaux supérieur à X… » (`templates/admin/event/_partial/card_action.html.twig:50`) et mention « VOTE IMPOSSIBLE » sur la feuille d'émargement (`templates/admin/event/signatures.html.twig:20`, `:115`, `:158`).
  - La propriété est aussi injectée dans `AmbassadorController` (`src/Controller/AmbassadorController.php:39`) mais n'y est jamais relue.
- **À savoir** :
  - Exemple, 180 min par cycle : un compte qui ne fait rien tombe à -180, -360, -540 ; il n'est « en retard » (`< -540`) qu'au 4e cycle (-720) ; à exactement -540 il ne l'est pas pour le rapport mais l'est pour la feuille d'émargement (`<=`). Les bornes ne sont pas homogènes : rapport et texte de la fiche `<`, émargement `<=`, filtre de procuration `>`.
  - Le message de `card_action.html.twig` affiche la valeur sans unité (c'est des heures).
  - Le compteur de cette comparaison est celui calculé **à la date** `maxDateOfLastRegistration` de l'événement, donc il peut inclure des créneaux réservés mais pas encore faits (hors mode badge).

---

### Réservation de créneaux

#### ALLOW_EXTRA_SHIFTS

- **Rôle** : autorise un membre à réserver des créneaux au-delà du temps dû sur son cycle (créneaux « bonus »).
- **Type et valeurs** : booléen (`true`/`false`). `.env.dist` : `true`.
- **Si absente** : obligatoire (`services.yaml:10`). Valeur non reconnue : `false`.
- **Effets** (`ShiftService.php:93-180`) :
  - `true` et `MAX_TIME_IN_ADVANCE_TO_BOOK_EXTRA_SHIFTS` vide : **plus aucune limite de réservation** : `canBookDuration` et `canBookExtraShift` renvoient `true` sans regarder le compteur ni le quota (un membre peut remplir tout le planning).
  - `true` et délai renseigné : la limite habituelle du cycle s'applique ; en plus, un créneau hors quota est réservable s'il commence avant la fin du jour J + délai (voir la variable suivante).
  - `false` : seul le quota du cycle (et le rattrapage d'un retard) permet de réserver.
  - Page d'accueil : avec `true`, le message « Tu peux encore effectuer des créneaux » remplace le décompte « encore X à effectuer » (`home_dashboard.html.twig:68-77`). `canBookSomething` renvoie toujours `true`, donc le bouton « Réserver » n'est jamais grisé pour cette raison.
- **À savoir** : n'agit pas sur la réservation faite par un administrateur (`shift_book_admin`) qui n'applique pas ces limites.

#### MAX_TIME_IN_ADVANCE_TO_BOOK_EXTRA_SHIFTS

- **Rôle** : limite jusqu'à quelle échéance un créneau « bonus » peut être réservé.
- **Type et valeurs** : fragment de durée PHP : `'3 days'`. `.env.dist` : `'3 days'`. Passé à `new \DateTime($valeur)` puis l'heure est forcée à 23:59:59 (`Shift::isBefore`, `src/Entity/Shift.php:471`) : `'3 days'` = « jusqu'à la fin du jour J + 3 ». Un créneau passé n'est jamais « avant ». Valeur invalide : `DateTime::__construct()` lève une `Exception` (erreur 500) à la réservation.
- **Si absente** : facultative : `%env(default::MAX_TIME_IN_ADVANCE_TO_BOOK_EXTRA_SHIFTS)%` donne `null` si la variable est absente **ou vide**. `null` avec `ALLOW_EXTRA_SHIFTS=true` = aucune limite (voir ci-dessus).
- **Effets** : n'a d'effet que si `ALLOW_EXTRA_SHIFTS=true`. Un créneau commençant plus tard que la limite n'est réservable que dans le quota du cycle.
- **À savoir** : si le créneau est de toute façon dans le quota du cycle, la limite n'intervient pas (`canBookDuration(...) or canBookExtraShift(...)`, `ShiftService.php:276`). Effet recherché : les créneaux proches de leur date peuvent être « libres de remplir », les lointains restent réservés au quota.

#### FORBID_SHIFT_OVERLAP_TIME

- **Rôle** : interdit à un bénéficiaire de réserver deux créneaux qui se chevauchent (au-delà d'une tolérance).
- **Type et valeurs** : entier en **minutes** (`30`). Une valeur **négative** désactive le contrôle (`if ($this->forbidShiftOverlapTime < 0) return true`, `ShiftService.php:133`). `0` : aucun chevauchement toléré. `.env.dist` : `30`.
- **Si absente** : obligatoire (`services.yaml:66`). Non numérique : comparaison faussée / erreur dans `DateInterval::createFromDateString`.
- **Effets** : `ShiftService::canBookShift` (utilisé par `isShiftBookable`) compare le créneau à réserver à chacun des créneaux déjà réservés par le bénéficiaire, après avoir rogné `valeur` minutes au début et à la fin du créneau existant. Un chevauchement d'au plus `valeur` minutes est donc accepté (créneaux qui s'enchaînent avec un petit recouvrement).
- **À savoir** :
  - Exemple, 30 : existant 10h-13h ; un créneau 12h30-15h30 est accepté, un créneau 12h-15h est refusé.
  - D'après la formule, un créneau **strictement contenu** dans un autre (ex. 11h-12h dans 10h-13h) n'est pas détecté (non testé en réel).
  - Ne s'applique pas à la réservation par un administrateur (voir `ShiftController::bookShiftAdminAction` : seules d'autres règles y sont testées).

#### DISPLAY_NAME_SHIFTERS

- **Rôle** : affiche, sur les pages de réservation, le prénom et l'initiale du nom des personnes déjà inscrites sur un créneau.
- **Type et valeurs** : booléen. `.env.dist` : `false`.
- **Si absente** : obligatoire (`services.yaml:29` et lue directement `twig.yaml:68`).
- **Effets** : à `true`, les requêtes chargent les inscrits (`findFrom/findFutures(..., $withShifters)`, `src/Repository/ShiftRepository.php:77`, `BookingController.php:163` et `:225`) et les gabarits `booking/_partial/{day,list,modal,bucket_modal,shift,disabled_shift}.html.twig` montrent « Prénom N. » (avec formation ou « Nouveau »). Un créneau réservé à un ancien titulaire (réservation prioritaire) affiche aussi son nom, et `bucket_modal` indique « réservé à #numéro Nom ».
- **À savoir** :
  - La route `booking/day/...` est `PUBLIC_ACCESS` (`config/packages/security.yaml`) : avec `true`, les noms sont visibles par un visiteur non connecté qui a accès à cette page. Protection de la vie privée à peser.
  - Les gabarits `booking/_partial/shift.html.twig:60` et `disabled_shift.html.twig:33` contiennent `shifter.lastShifter` (variable `shifter` non définie : probablement `shift.lastShifter` voulu) : voir Constats.

---

### Réservation prioritaire au dernier titulaire

Principe général : quand `app:shift:generate` crée un créneau, il regarde le créneau **identique du cycle précédent** (même poste, même horaire 28 jours plus tôt, voir `ShiftGenerateCommand.php:131-153`). Si quelqu'un l'a tenu, le nouveau créneau n'est pas libre : il est « réservé » à cette personne (`lastShifter`) et un mail lui propose de le reprendre. Pendant ce temps les autres membres ne peuvent pas le réserver (`ShiftService::isShiftBookable`, `:229`), il apparaît grisé ou semi-plein. Le créneau n'est **pas** réservé à son nom : il reste sans `shifter`.

La personne peut : cliquer J'accepte (le créneau lui est réservé : `ShiftController::acceptReservedShiftAction`, `:474`, ce qui compte le temps et envoie le mail de confirmation de réservation) ou Je refuse (`:506`, le créneau redevient libre). Sans réponse, c'est la commande `app:shift:free` qui libère (voir ci-dessous).

#### RESERVE_NEW_SHIFT_TO_PRIOR_SHIFTER

- **Rôle** : active la réservation prioritaire des nouveaux créneaux à leur dernier titulaire.
- **Type et valeurs** : booléen. `.env.dist` : `true`.
- **Si absente** : obligatoire (`services.yaml:169`).
- **Effets** :
  - À `true` : `app:shift:generate` marque chaque nouveau créneau (sauf ceux déjà pris par un titulaire fixe) avec `lastShifter` et déclenche, pour chacun, `ShiftReservedEvent` ; `EmailingEventListener::onShiftReserved` (`src/EventListener/EmailingEventListener.php:278`) envoie le mail « [ESPACE MEMBRES] Reprends ton créneau du … dans N jours » au dernier titulaire, depuis l'adresse des créneaux, avec les boutons J'accepte / Je refuse (`templates/emails/shift_reserved.html.twig`). Un mail par créneau (un membre qui avait 3 créneaux en reçoit 3).
  - À `false` : aucun créneau n'est pré-réservé, aucun mail ; `app:shift:free` refuse de tourner et affiche `reserve_new_shift_to_prior_shifter parameter must be true` (code retour 1) : à retirer du cron dans ce cas, sinon une erreur est rejouée tous les jours.
  - Le dernier titulaire reste « rattaché » à la date par `lastShifter` : sa suppression (retrait du bénéficiaire) libère ses réservations en cours (`src/EventListener/BeneficiaryRemovalListener.php:53`).
  - Un créneau « réservé aux nouveaux » n'est pré-réservé que si l'ancien titulaire est encore considéré comme nouveau (`canHold`, `ShiftGenerateCommand.php:201`).
  - Le mode volant/fixe a priorité : si `USE_FLY_AND_FIXED=true` et le poste a un titulaire fixe non exempté, c'est lui qui prend le créneau (réservé d'office, sans réservation prioritaire).
  - La même génération peut être lancée à la main depuis l'administration (Périodes puis « Générer des créneaux », `AdminPeriodController::generateShiftsForDateAction`, `:417`), avec les mêmes envois de mails.
- **À savoir** :
  - La règle ne vérifie pas que le dernier titulaire a **réellement fait** son créneau, ni qu'il n'est pas gelé ou exempté aujourd'hui : elle se contente du titulaire du créneau du cycle précédent (`ShiftGenerateCommand.php:142`).
  - L'activer ou la désactiver n'affecte pas les créneaux déjà générés : ceux qui ont déjà un `lastShifter` le gardent jusqu'à acceptation, refus ou libération par le cron (si on désactive la variable, `app:shift:free` ne les libère plus : il faut les libérer par une requête, ou réactiver la variable le temps de lancer la commande).

#### RESERVE_NEW_SHIFT_TO_PRIOR_SHIFTER_DELAY

- **Rôle** : nombre de jours de priorité **annoncé dans le mail** au dernier titulaire.
- **Type et valeurs** : nombre de jours (`7`), non converti, affiché tel quel. `.env.dist` : `7`. Le mot « jours » est dans le gabarit.
- **Si absente** : obligatoire (`services.yaml:170`) ; elle n'est lue que par `EmailingEventListener` (`:69`, `:306`).
- **Effets** : **uniquement le texte du mail** « Tu es prioritaire sur ce créneau pendant N jours, ensuite il deviendra disponible… » (`templates/emails/shift_reserved.html.twig:5`). **Elle ne pilote pas la libération réelle.**
- **À savoir** :
  - La libération réelle est faite par `php bin/console app:shift:free <Y-m-d>` (`src/Command/FreeReservedShiftsCommand.php`) : elle retire `lastShifter` de **tous les créneaux réservés du jour donné** (le jour du créneau, pas le jour de génération). Le crontab fourni la lance chaque jour avec `J+21` à 05:55 (`.docker/prod/crontab:9`), alors que la génération du même jour de créneau se fait à `J+27` : la priorité dure en pratique **6 jours** (génération 27 jours avant, libération 21 jours avant).
  - Avec `7` dans `.env` et les crons fournis, le mail dit 7 jours alors que la libération intervient au bout de 6. Pour que la valeur annoncée soit juste, faire correspondre : `delay = (jours de génération) - (jours de libération)`, par exemple `+27` et `+21` donnent 6. Cette cohérence doit être gérée à la main.
  - Un créneau libéré ne fait pas l'objet d'un mail : il redevient simplement réservable par tous.

---

### Mode volant / fixe

Le « fixe » est un membre qui tient toujours le même poste d'un cycle à l'autre ; le « volant » réserve librement. Les titulaires fixes sont enregistrés sur les postes des périodes (`PeriodPosition::shifter`, onglet « Créneaux fixes » ; `AdminPeriodController::bookPeriodPositionAction`, `:266`). La génération les place automatiquement sur les créneaux.

#### USE_FLY_AND_FIXED

- **Rôle** : active toute la gestion volant / fixe.
- **Type et valeurs** : booléen. `.env.dist` : `false`.
- **Si absente** : obligatoire (`services.yaml:186`).
- **Effets** :
  - `app:shift:generate` (`ShiftGenerateCommand.php:144-148`) : pour chaque poste ayant un titulaire fixe, non exempté à la date, et qui peut tenir le créneau (règle des nouveaux), le créneau est créé **déjà réservé** à ce titulaire : `fixe = true`, `booker` = le compte super administrateur, heure de réservation = maintenant. Aucune réservation prioritaire (mail) pour ce créneau.
  - Interface : pages des périodes (fixe/vacant, filtre « remplissage », boutons « Afficher les membres » et « formations », légende : `templates/period/*`, `templates/admin/period/index.html.twig`), formulaire d'inscription d'un membre par un administrateur avec un choix Volant / Fixe (`admin/booking/_partial/bucket_modal.html.twig:117-129`, `ShiftController` / `BookingController::createShiftBookAdminForm` `:649`), bloc « Créneaux fixes » de la fiche membre et de l'accueil, libellés « Réserver un créneau volant » et la mention fixe/volant sur les créneaux réservés.
  - Le choix « fixe » dans la réservation d'un membre n'existe pas : la modale de réservation n'offre que « volant (une seule fois) » (`booking/_partial/modal.html.twig:76-86`).
  - Statuts : un membre volant est signalé en alerte (`BeneficiaryService::hasWarningStatus`, `MembershipService::hasWarningStatus`) ; période « problématique » si un titulaire fixe est volant, gelé ou retiré (`PeriodService::hasWarningStatus`, `:45`).
  - Recherche : filtres « volant » (`SearchUserFormHelper.php:220`, `:532`), liste des bénéficiaires fixes sans poste (`AmbassadorController`).
  - Règle de libération : voir FLY_AND_FIXED_ALLOW_FIXED_SHIFT_FREE.
- **À savoir** :
  - À `false`, tout cela est masqué, mais les données (titulaires de postes, drapeau `fixe` des créneaux, `flying` des bénéficiaires et membres) restent en base ; le générateur ne pré-réserve plus aucun créneau.
  - **Le générateur ne déclenche pas `ShiftBookedEvent`** pour les créneaux fixes : aucun journal de temps n'est créé à ce moment, et aucun mail de confirmation. Sans badge, le temps de ces créneaux n'est donc pas compté par le mécanisme habituel (voir Constats, à vérifier).
  - Quand un titulaire fixe est exempté, le créneau est généré libre, pas réservé.

#### FLY_AND_FIXED_ENTITY_FLYING

- **Rôle** : dit si le statut « volant » est porté par le **bénéficiaire** (`Beneficiary::flying`) ou par le **compte membre** (`Membership::flying`).
- **Type et valeurs** : exactement `Beneficiary` ou `Membership` (majuscule initiale, sensible à la casse). `.env.dist` : `Beneficiary`. Toute autre valeur : aucun statut volant n'est géré (pas d'icône, pas de champ, pas de filtre), sans erreur.
- **Si absente** : obligatoire (`services.yaml:60`, `twig.yaml:71`).
- **Effets** (utile seulement si `USE_FLY_AND_FIXED=true`) :
  - `Beneficiary` : champ « Equipe volante » dans le formulaire du bénéficiaire (réservé aux rôles gestionnaire de membres / admin), icône `BENEFICIARY_FLYING_ICON`, filtres de recherche sur `b.flying`.
  - `Membership` : bouton « Passer en volant/fixe » sur la fiche membre (route `member_flying`, rôle gestionnaire de membres, `MembershipController::flyingAction`, `:475`), icône `MEMBER_FLYING_ICON`, filtres sur `m.flying`, alerte d'incohérence (« Ce membre est volant alors qu'il a N créneaux fixes » ou « fixe alors qu'il n'a aucun créneau fixe »), et la connexion OpenID : si l'attribut `flying` du bénéficiaire est vrai, le compte membre est aussi mis volant (`KeycloakAuthenticator.php:324`).
- **À savoir** : changer cette valeur ne convertit pas les données : les drapeaux de l'ancien niveau restent en base mais ne sont plus lus.

#### FLY_AND_FIXED_ALLOW_FIXED_SHIFT_FREE

- **Rôle** : autorise ou non un membre à annuler (« libérer ») lui-même un créneau fixe.
- **Type et valeurs** : booléen. `.env.dist` : `false`.
- **Si absente** : obligatoire (`services.yaml:61`, aussi `twig.yaml:72`).
- **Effets** : dans `ShiftService::canFreeShift` (`:287-318`), quand la demande ne vient pas d'un administrateur et que `USE_FLY_AND_FIXED=true` : si le créneau est fixe et que la variable vaut `false`, l'annulation est refusée avec le message « Impossible de libérer un créneau fixe. » Le bouton « Annuler » de l'accueil n'apparaît pas pour ces créneaux.
- **À savoir** : les administrateurs ne sont jamais bloqués. Libérer un créneau remet `fixe` à `false` et il redevient réservable par tous ; le poste de la période garde son titulaire fixe, donc le prochain cycle génère de nouveau un créneau fixe pour lui. Sans effet si `USE_FLY_AND_FIXED=false`.

---

### Validation par badge

Les badges portent un code (EAN-13). Un lecteur sur la page `/card_reader` envoie le code scanné en POST à `/card_reader/check` ; le code retire le chiffre de contrôle, retrouve le badge actif (`SwipeCard.enable`), puis le bénéficiaire.

#### USE_CARD_READER_TO_VALIDATE_SHIFTS

- **Rôle** : le temps d'un créneau n'est compté que si le membre a **badgé** (ou si un gestionnaire valide à la main), au lieu d'être compté dès la réservation.
- **Type et valeurs** : booléen. `.env.dist` : `false`.
- **Si absente** : obligatoire (`services.yaml:185`, `twig.yaml:69`).
- **Effets** :
  - `false` (par défaut) : un journal de temps est créé à la **réservation**, avec la date de début du créneau ; libérer le créneau supprime ce journal (`TimeLogEventListener::onShiftBooked`, `:80`, `onShiftFreed`, `:170`).
  - `true` : aucun journal à la réservation ; il est créé à la validation du créneau (`onShiftValidated`, `:98`, date = maintenant) ; une invalidation écrit un journal inverse (`onShiftInvalidated`, `:145`) ; libérer un créneau déjà validé ne supprime rien (voir épargne).
  - Interface : pastille verte/rouge « badgé » devant chaque inscrit sur l'écran d'administration et le lecteur (`templates/admin/booking/_partial/*`, `card_reader/_partial/bucket_card.html.twig:27`), bloc d'état de validation sur les fiches de créneaux (`user/_partial/shift_card*.html.twig`), boutons Valider / Invalider la participation pour les gestionnaires sur les créneaux passés ou en cours (`ShiftController::validateShiftAction`, `:407`), cadre d'information « épargne » dans la fenêtre « Je ne peux pas faire mon créneau ».
  - Statut « nouveau » d'un bénéficiaire : en mode badge, seuls les créneaux **validés** comptent pour `BENEFICIARY_NEW_MIN_SHIFTS` ; sans badge, ceux qui sont terminés (`BeneficiaryService::isNew`, `:62-68`, `Beneficiary::isNew`, `:703`).
- **À savoir** :
  - La page `/card_reader/check` (route publique) **valide les créneaux quoi que vaille cette variable** : le contrôleur ne la lit pas (`CardReaderController.php:66-129`). Si elle vaut `false`, le créneau est quand même marqué « fait » (`wasCarriedOut`) et `ShiftValidatedEvent` est émis, mais sans journal de temps (le listener ne fait rien dans ce mode).
  - Changer la valeur en cours de route mélange deux logiques dans les journaux : après passage à `true`, les créneaux déjà réservés mais pas encore validés n'ont aucun journal (il en existe pour ceux réservés avant, avec la date du créneau). Prévoir la bascule à un début de cycle et utiliser `app:user:fix_time_log` (crée les journaux manquants pour le cycle précédent et le courant) avec prudence.
  - Les administrateurs peuvent valider sans badge via les boutons ; `FORBID_OWN_SHIFT_VALIDATE_ADMIN` limite la validation de ses propres créneaux.

#### CARD_READER_SHIFT_VALIDATION_ADVANCE_MINUTES

- **Rôle** : combien de minutes **avant** le début d'un créneau un passage de badge le valide déjà.
- **Type et valeurs** : entier en minutes, 0 ou plus (un négatif est ramené à 0, `CardReaderController.php:41`). `.env.dist` : `15`.
- **Si absente** : facultative. `services.yaml:18-19` : défaut `15`. **Variable vide** : erreur « Non-numeric env var … cannot be cast to int » (voir règles communes). Ne pas la laisser vide : l'enlever ou mettre un nombre.
- **Effets** : à chaque passage de badge, sont validés tous les créneaux du bénéficiaire qui ne sont pas encore validés et qui vérifient `début < maintenant + N minutes` **et** `fin > maintenant` (`CardReaderController.php:94-95`, `ShiftRepository::findShiftsForBeneficiaries`, `:468-508`). Donc de N minutes avant le début jusqu'à la fin du créneau. Avec 15 : badger à 13h50 valide un créneau de 14h-17h.
- **À savoir** :
  - `0` : on ne peut valider qu'à partir du début exact.
  - Plusieurs créneaux qui se suivent : un seul passage valide tous ceux qui sont dans la fenêtre en même temps.
  - Sans effet quand le lecteur n'est pas utilisé.

#### SWIPE_CARD_LOGGING

- **Rôle** : enregistre chaque passage de badge dans la table `swipe_card_log`.
- **Type et valeurs** : booléen. `.env.dist` : `true`.
- **Si absente** : obligatoire (`services.yaml:178`).
- **Effets** : à `true`, `CardReaderController::checkAction` (`:116-121`) émet un `SwipeCardEvent` ; `SwipeCardEventListener::onSwipeCardScanned` (`src/EventListener/SwipeCardEventListener.php:31`) enregistre date, compteur du membre à ce moment, et le badge. À `false`, rien n'est écrit.
- **À savoir** : **aucune page ni export de l'application ne lit ces journaux** (aucun usage de `SwipeCardLog` hors écriture). Ils ne servent qu'à des requêtes directes en base ; ils croissent sans purge. L'anonymisation (`config/anonymization.yaml:193`) garde la colonne du badge.

#### SWIPE_CARD_LOGGING_ANONYMOUS

- **Rôle** : n'associe pas le passage de badge à la personne.
- **Type et valeurs** : booléen. `.env.dist` : `true`.
- **Si absente** : obligatoire (`services.yaml:179`).
- **Effets** : n'a d'effet que si `SWIPE_CARD_LOGGING=true`. À `true`, le journal est écrit avec `swipe_card_id = NULL` (date et compteur seulement : statistiques de fréquentation, pas de suivi des personnes). À `false`, le journal porte le badge, donc la personne.
- **À savoir** : le compteur de temps est stocké dans les deux cas ; avec un badge et un compteur on peut ré-identifier. Tout changement n'est valable que pour les passages futurs.

#### SWIPE_CARD_SECRET

- **Rôle** : clé de brouillage (chiffre de Vigenère) utilisée pour mettre dans des liens des valeurs qu'on ne veut pas voir en clair : codes de badges, adresses mail d'invitation, jetons de confirmation.
- **Type et valeurs** : chaîne quelconque non vide. `.env.dist` : `'SwipeSecretToEncryptNumberInUrl'` (**valeur publique d'exemple : à changer**). La clé est répétée pour couvrir la longueur du texte (`src/Helper/SwipeCard.php:15-24`). Une chaîne vide produit une erreur PHP (`str_pad` sans motif).
- **Si absente** : obligatoire (`services.yaml:177` ; le service `SwipeCard` reçoit `$swipeCardSecret`, `string`).
- **Effets** : ce n'est **pas** un secret qui protège le système de badges (les codes sont stockés en clair dans `swipe_card.code`). Il est utilisé pour :
  - l'adresse de l'image du badge `swipe_br` et les formulaires d'activation / désactivation / suppression d'un badge (`templates/swipeCard/_partial/*`, `SwipeCardController`) ;
  - les liens d'inscription « tu te présentes ? » et d'ajout de bénéficiaire envoyés par mail (`member_new`, `member_add_beneficiary`, `EmailingEventListener.php:90`, `:128`) ;
  - les liens de résolution d'un paiement HelloAsso orphelin (`HelloassoController`, `HelloassoEventListener.php:54`) ;
  - le lien de confirmation du changement de code du boîtier à clés (`code_change_done`, `EmailingEventListener.php:686`, `CodeController.php:261`, rappel de `VerifyCodeChangeCommand`), qui contient l'identifiant du compte et une date, valable un temps limité.
- **À savoir** :
  - **Changer la valeur invalide tous les liens déjà envoyés** (invitations d'adhésion, rappels de code, liens HelloAsso) : l'adresse décodée est alors du charabia. Les badges eux-mêmes ne sont pas touchés. À changer en dehors des heures de campagne d'invitations.
  - Chiffre de Vigenère = brouillage, pas une vraie protection : la clé se retrouve facilement à partir d'un clair connu. Ne jamais garder la valeur par défaut en production, car `code_change_done` (route publique) se fie au jeton pour se connecter brièvement comme le compte désigné : avec la clé connue on peut forger un jeton (voir Constats ; portée exacte de cette connexion non vérifiée).

#### DISPLAY_SWIPE_CARDS_SETTINGS

- **Rôle** : affiche ou masque, dans le profil d'un membre connecté, la rubrique « Badge(s) » (images, jumelage, activation).
- **Type et valeurs** : booléen. `.env.dist` : `true`.
- **Si absente** : obligatoire (`services.yaml:31`, aussi lue directement dans `twig.yaml:64`).
- **Effets** : à `false`, la section est supprimée de `templates/Profile/show_content.html.twig:87`. La fiche membre vue par un gestionnaire garde sa rubrique « Badges » (`templates/member/show.html.twig:129`, sans condition sur cette variable).
- **À savoir** : c'est purement visuel : les routes de jumelage (`/swipe_card/activate`, etc.) restent actives pour un membre connecté qui connaît l'adresse. Pour une coop sans badge, laisser `false` et `USE_CARD_READER_TO_VALIDATE_SHIFTS=false`.

---

### Épargne de temps

Idée : un membre qui travaille plus que dû accumule ce surplus dans un **compteur épargne** (type de journal 20, ignoré par le compteur de temps) ; ce capital peut ensuite remplacer du temps manquant (fin de cycle) ou compenser un créneau annulé.

#### USE_TIME_LOG_SAVING

- **Rôle** : active le compteur épargne.
- **Type et valeurs** : booléen. `.env.dist` : `false`.
- **Si absente** : obligatoire (`services.yaml:187`, `twig.yaml:30`).
- **Effets** :
  - Alimentation : à chaque début de cycle, l'excédent positif (`compteur - MAX_TIME_AT_END_OF_SHIFT`) est ajouté à l'épargne en plus d'être retiré du compteur de temps (`TimeLogEventListener::createCycleBeginningLog`, `:327-335`). En mode badge, l'excédent passe à l'épargne dès la validation (`:114-131`).
  - Utilisation au début de cycle : si le compteur est négatif après le débit et que l'épargne est positive, et si le membre n'a eu **aucun créneau raté** (`wasCarriedOut = 0`) ni **créneau annulé trop tard** (voir ci-dessous) sur le cycle précédent, le compteur est comblé avec `min(épargne, manque)` (journal « compteur incrémenté grâce au compteur épargne »). Sinon un journal de 0 explique pourquoi (« compteur épargne (N minutes) non utilisé car … »), `:340-371`.
  - Annulation d'un créneau avec badge : au moment de l'annulation (par le membre ou par un administrateur), si l'épargne couvre toute la durée du créneau (et que l'annulation n'est pas trop tardive), la durée est retirée de l'épargne et ajoutée au compteur de temps : le créneau est « comptabilisé » (`onShiftFreed`, `:170-203`). Un message le signale au membre.
  - Affichage : « Compteur épargne : X » sur l'accueil (`home_dashboard.html.twig:94-103`), encadré d'explication dans la fenêtre d'annulation, suppression d'un lot de créneaux : avec l'épargne active, la suppression d'un lot de créneaux réservés par un administrateur n'est plus bloquée mais ne libère pas les créneaux avant (donc n'utilise pas l'épargne, `admin/booking/_partial/bucket_modal.html.twig:205-250`).
- **À savoir** :
  - La partie « annulation avec épargne » ne fonctionne que si `USE_CARD_READER_TO_VALIDATE_SHIFTS=true` (la branche est dans le `if` du badge). Sans badge, l'épargne ne fait que se remplir et se vider à chaque début de cycle.
  - Activer la fonction ne reconstitue pas d'épargne passée ; le surplus des cycles déjà terminés a été effacé par la régulation.

#### TIME_LOG_SAVING_SHIFT_FREE_MIN_TIME_IN_ADVANCE_DAYS

- **Rôle** : délai minimal (en **jours**) avant un créneau pour pouvoir l'annuler avec le bénéfice de l'épargne ; en deçà, l'annulation d'un membre est refusée et celle d'un administrateur n'est pas compensée.
- **Type et valeurs** : nombre de jours entier (`2`), le code ajoute `' days'` (`ShiftService.php:327`). Vide ou `0` : règle désactivée. `.env.dist` : ligne commentée (non définie). Ne pas écrire `null` : la chaîne `null` est lue comme texte et rendrait `new DateTime('null days')` invalide (c'est ce que fait `.env.test`, sans conséquence tant que l'épargne est désactivée).
- **Si absente** : facultative : `%env(default::…)%` rend `null` quand la variable est absente **ou vide**. Le commentaire de `.env.dist` (« il faut ne pas définir la variable ») est dépassé : vide convient aussi.
- **Effets** (seulement si `USE_TIME_LOG_SAVING=true`) :
  - Membre : `ShiftService::canFreeShift` refuse l'annulation si le créneau commence avant la fin du jour J + N (`Shift::isBefore`, 23:59:59) : « Impossible de libérer un créneau si peu de temps en avance (minimum N jours). » (`:324-331`).
  - Administrateur : l'annulation reste possible ; si le créneau est dans le délai, il n'est pas comptabilisé par l'épargne (`TimeLogEventListener.php:188`) ; la fenêtre d'annulation le dit (`user/_partial/shift_card.html.twig:54`).
  - Fin de cycle : pour décider si l'épargne peut combler un retard, on compte les annulations du cycle précédent faites moins de N jours avant le créneau (`ShiftFreeLogRepository::getMemberShiftFreedCount`, `:76-99`, comparaison `s.start < createdAt + N jours`). **Quand la variable est vide, ce critère n'est pas appliqué : le code compte alors toutes les annulations du cycle précédent**, et une seule suffit à empêcher l'usage de l'épargne.
- **À savoir** : la règle du membre utilise « fin du jour J + N », celle de fin de cycle une comparaison exacte à la seconde : un créneau peut être refusé à l'annulation mais pas compté en fin de cycle (ou l'inverse) à la marge. Sans effet sans `USE_TIME_LOG_SAVING`.

#### TIME_LOG_SAVING_SHIFT_FREE_ALLOW_ONLY_IF_ENOUGH_SAVING

- **Rôle** : n'autorise l'annulation d'un créneau que si l'épargne du membre couvre sa durée.
- **Type et valeurs** : booléen. `.env.dist` : `false`.
- **Si absente** : obligatoire (`services.yaml:181`, `twig.yaml:75`).
- **Effets** : seulement avec `USE_TIME_LOG_SAVING=true`. À `true`, `canFreeShift` refuse l'annulation demandée par le **membre** : « Impossible de libérer le créneau car sa durée dépasse la capacité du compteur épargne du membre. » (`ShiftService.php:332-337`, durée en minutes comparée à `getSavingTimeCount()`). À `false`, l'annulation est permise ; si l'épargne ne suffit pas, le créneau n'est simplement pas comptabilisé et l'épargne n'est pas utilisée (message dans `booking/_partial/home_shift_card.html.twig:40-45`).
- **À savoir** : la règle du délai minimal s'ajoute (les deux refusent indépendamment). À `true`, un membre sans épargne ne peut plus annuler. Les deux règles d'épargne sont dans le bloc `if (!$from_admin)` de `canFreeShift` (`ShiftService.php:309-340`) : une annulation faite par un administrateur (`freeShiftAdminAction`) n'est jamais bloquée par elles.

---

### Garde-fous contre l'auto-gestion par les gestionnaires

Les gestionnaires de créneaux (`ROLE_SHIFT_MANAGER`) sont aussi des membres. Ces quatre options leur interdisent d'agir sur eux-mêmes. Les administrateurs (`ROLE_ADMIN`, donc aussi `ROLE_SUPER_ADMIN` par la hiérarchie des rôles) ne sont **jamais** concernés. « Soi-même » = le bénéficiaire principal du compte connecté pour les créneaux ; le compte membre pour les journaux de temps.

#### FORBID_OWN_SHIFT_BOOK_ADMIN

- **Rôle** : un gestionnaire ne peut pas s'inscrire lui-même à un créneau avec la fonction d'administration.
- **Type et valeurs** : booléen. `.env.dist` : `false`.
- **Si absente** : obligatoire (`services.yaml:62`).
- **Effets** : `ShiftController::bookShiftAdminAction` (`src/Controller/ShiftController.php:230`) répond « Vous ne pouvez pas réserver votre propre créneau. »
- **À savoir** : ne concerne pas la réservation normale (page « Réserver »), ni un bénéficiaire du même foyer (la comparaison porte sur le seul bénéficiaire du compte connecté).

#### FORBID_OWN_SHIFT_FREE_ADMIN

- **Rôle** : un gestionnaire ne peut pas annuler son propre créneau avec la fonction d'administration.
- **Type et valeurs** : booléen. `.env.dist` : `false`.
- **Si absente** : obligatoire (`services.yaml:63`).
- **Effets** : `ShiftController::freeShiftAdminAction` (`:336`) : « Vous ne pouvez pas annuler votre propre créneau. »
- **À savoir** : l'annulation via l'espace membre normal reste soumise aux règles de `canFreeShift`.

#### FORBID_OWN_SHIFT_VALIDATE_ADMIN

- **Rôle** : un gestionnaire ne peut ni valider ni invalider sa propre participation.
- **Type et valeurs** : booléen. `.env.dist` : `false`.
- **Si absente** : obligatoire (`services.yaml:64`).
- **Effets** : `ShiftController::validateShiftAction` (`:424`) : « Vous ne pouvez pas valider/invalider votre propre créneau. » Seul le passage de badge (ou un autre gestionnaire) peut alors valider.
- **À savoir** : n'empêche pas le gestionnaire de badger lui-même, c'est même le chemin normal.

#### FORBID_OWN_TIMELOG_NEW_ADMIN

- **Rôle** : un gestionnaire ne peut pas s'ajouter un journal de temps manuel.
- **Type et valeurs** : booléen. `.env.dist` : `false`.
- **Si absente** : obligatoire (`services.yaml:65`).
- **Effets** : `TimeLogController::newAction` (`src/Controller/TimeLogController.php:58`) : « Vous ne pouvez pas vous rajouter de log de temps. », redirection vers la fiche. Le contrôle porte sur le compte membre entier (un conjoint ou co-bénéficiaire du compte est donc aussi bloqué).
- **À savoir** : la suppression d'un journal est réservée au super administrateur dans tous les cas.

---

### Procurations aux événements

#### MAX_EVENT_PROXY_PER_MEMBER

- **Rôle** : nombre maximal de procurations qu'un même membre peut porter (recevoir) pour un événement (assemblée générale…).
- **Type et valeurs** : entier (`1`). `.env.dist` : `1`. Lu en chaîne.
- **Si absente** : obligatoire (`services.yaml:104`).
- **Effets** : trois contrôles dans `src/Controller/EventController.php` :
  - donner sa procuration à un membre (`:232`) : refus si ce membre ou un bénéficiaire de son compte en porte déjà au moins cette valeur ;
  - prendre une procuration (`:446`, `:448`) : « X accepte déjà N procuration. » ;
  - texte de la liste d'administration (`templates/admin/event/proxy/list.html.twig:22-26`), affiché seulement si la valeur est supérieure à 0.
- **À savoir** :
  - `0` : plus personne ne peut porter de procuration (chaque tentative est refusée, mais l'avertissement n'est plus affiché dans la liste d'administration).
  - La règle de « donner » compte les procurations de **tous les bénéficiaires du compte** du mandataire ; la règle de « prendre » (`:447`) ne compte que celles du bénéficiaire en question.
  - Elle ne remonte pas dans les procurations déjà enregistrées : baisser la valeur n'annule rien.

---

### En-tête « magasin ouvert / fermé »

Bandeau au-dessus de la barre de navigation de toutes les pages (`templates/_partial/header.html.twig:24`) et badge sur l'écran du lecteur de badge. Il ne s'affiche que s'il existe **au moins un type d'horaires d'ouverture actif** (`opening_hour_kind_service.hasEnabled`, `templates/admin/openinghour/_partial/open_closed_surheader.html.twig`). L'état est calculé par `OpeningHourService::getStatus` (`src/Service/OpeningHourService.php`) à partir des horaires d'ouverture, des jours de fermeture exceptionnelle, et éventuellement des créneaux.

#### DISPLAY_OPENING_HOUR_OPEN_CLOSED_HEADER

- **Rôle** : affiche ou masque le bandeau.
- **Type et valeurs** : booléen. `.env.dist` : `true`.
- **Si absente** : obligatoire (`services.yaml:30`, `twig.yaml:77`).
- **Effets** : à `false`, le bandeau de l'en-tête disparaît. Le badge de l'écran du lecteur de badge (`card_reader/index.html.twig:9`) ne dépend **pas** de cette variable.
- **À savoir** : le bandeau montre aussi « → ferme à 18h » / « ouvre demain à 9h » / « ouvre lundi à 9h » / « ouvre le 05/01 à 9h » (selon le jour, au plus 60 jours devant) et « (créneau vide) » si le magasin ferme plus tôt faute de monde sur le créneau suivant.

#### OPENING_HOUR_OPEN_CLOSED_HEADER_OPEN_MESSAGE

- **Rôle** : texte du bandeau (et du badge vert) quand le magasin est ouvert.
- **Type et valeurs** : texte libre, entre guillemets si espaces. `.env.dist` : `"Magasin ouvert"`. Échappé par Twig : le HTML n'est pas interprété. Vide : texte vide (le bandeau reste visible avec uniquement « → ferme à … »).
- **Si absente** : obligatoire (`services.yaml:126`).
- **Effets** : affiché tel quel dans `open_closed_surheader.html.twig:6` et `open_closed_badge.html.twig:3`.
- **À savoir** : le texte n'est pas traduit.

#### OPENING_HOUR_OPEN_CLOSED_HEADER_CLOSED_MESSAGE

- **Rôle** : texte quand le magasin est fermé.
- **Type et valeurs** : texte libre. `.env.dist` : `"Magasin fermé"`. Mêmes règles que le précédent.
- **Si absente** : obligatoire (`services.yaml:125`).
- **Effets** : affiché dans le bandeau rouge et le badge rouge (`open_closed_surheader.html.twig:6`, `open_closed_badge.html.twig:5`).
- **À savoir** : sert aussi quand aucun horaire n'est défini pour le moment.

#### OPENING_HOUR_USE_SHIFTS_IN_OPEN_CLOSED_HEADER

- **Rôle** : fait dépendre l'état « ouvert » de la présence de bénévoles inscrits sur les créneaux.
- **Type et valeurs** : booléen. `.env.dist` : `false`.
- **Si absente** : facultative : `services.yaml:90` définit `env(OPENING_HOUR_USE_SHIFTS_IN_OPEN_CLOSED_HEADER): 'false'`, donc faux par défaut.
- **Effets** (`OpeningHourService.php:138-165`, `getStatusFromShifts`) :
  - `false` : « ouvert » = les horaires d'ouverture le disent et aucune fermeture exceptionnelle ne couvre le moment.
  - `true` : « ouvert » = les horaires le disent **et** au moins une personne est inscrite sur un créneau de ce moment (`ShiftRepository::findStaffedBetween`, `:182` : créneaux ayant un titulaire, de métiers actifs), qu'elle ait badgé ou non ; un créneau vide ou hors horaires ne compte pas. Le bandeau annonce alors « ferme à X (créneau vide) » si le magasin ferme avant la fin des horaires parce que personne n'est inscrit sur le créneau suivant. La recherche de la prochaine ouverture/fermeture élargit la fenêtre (1, 3, 7, 30, 60 jours).
- **À savoir** : coût en requêtes plus élevé. Un magasin dont les créneaux ne sont pas remplis s'affichera fermé même pendant les heures d'ouverture. Les horaires d'ouverture et les fermetures exceptionnelles gardent le dernier mot (un créneau ne peut pas ouvrir hors horaires).

---

### Variables dont la lecture est indirecte (rappel)

- `MIN_SHIFT_DURATION`, `DUE_DURATION_BY_CYCLE`, `CYCLE_TYPE` sont exposées à des applications tierces (API en lecture) : `GET /api/v1/config/cycle`, portée OAuth `api_config_read`. Les changer modifie ce que voient ces clients.

---


## Partie 4 — Affichage du profil et de l'administration, connexion OIDC (Keycloak)


Ce document décrit 44 variables d'environnement : 10 réglages d'affichage et 34 réglages de la connexion OpenID Connect (OIDC) avec Keycloak.
Elles sont lues depuis `.env`, `.env.local` ou l'environnement système. `.env.dist` sert de modèle et `.env` n'est pas versionné.
Elles sont exposées par `config/services.yaml` (section `parameters:`), par `config/packages/twig.yaml` (variables globales Twig) et par `config/packages/knpu_oauth2_client.yaml`.

Conventions du document :
- « Booléen Symfony » : la variable est lue avec `%env(bool:NOM)%`. Les valeurs `true`, `1`, `on`, `yes` (casse indifférente) donnent vrai.
  Un entier ou un décimal non nul donne aussi vrai. Tout le reste donne faux : `false`, `0`, `off`, `no`, la chaîne vide et n'importe quel autre texte, par exemple `oui`.
  Une valeur invalide ne provoque donc jamais d'erreur : elle est lue comme faux.
- « Variable absente » : la variable n'est définie nulle part. Symfony lève alors « Environment variable not found: "NOM" » au moment où la valeur est résolue.
  Aucune variable de ce document n'a de valeur par défaut dans `config/services.yaml`.
  En pratique `.env` (ou l'environnement) doit toutes les définir. `.env.dist` les définit toutes.
- Les paramètres Twig sont résolus à la création de l'environnement Twig, donc dès la première page HTML rendue (non testé en exécution).
  Une variable absente qui sert à un paramètre Twig fait échouer pratiquement toutes les pages, même si la fonctionnalité concernée est désactivée.

---

### Affichage du profil du membre et de l'accueil

Ces réglages ne cachent que de l'affichage. Aucun ne protège une route : les pages ou actions restent accessibles par leur URL.

#### DISPLAY_GAUGE
- **Rôle** : affiche ou masque la jauge circulaire du temps de bénévolat sur l'accueil du membre.
- **Type et valeurs** : booléen Symfony. Valeur de `.env.dist` : `true`.
- **Si absente** : l'application plante (variable absente, paramètre `display_gauge`, global Twig). Vide : faux, jauge masquée.
- **Effets** :
  - `templates/booking/home_dashboard.html.twig:9` : le bloc `<canvas id="gauge">` n'est rendu que si `display_gauge` est vrai, et seulement si le compte n'est pas gelé (`not member.frozen`, ligne 8).
  - Ce gabarit est inclus par `templates/default/index.html.twig:57`, dans la case « Mon bénévolat », uniquement quand le membre est à jour de cotisation (`member | uptodate`).
  - La jauge affiche `member.shiftTimeCount / 60` heures, avec un minimum de `-3 x due_duration_hour` et un maximum de `(nombre de bénéficiaires x due_duration_by_cycle) / 60`.
  - Si faux, seul le dessin de la jauge disparaît. Le reste du bloc « Mon bénévolat » (prochains créneaux, etc.) reste affiché.
- **À savoir** : le gabarit est aussi appelé par `BookingController::homepageDashboardAction` (`src/Controller/BookingController.php:82`), qui rend le même fichier.

#### PROFILE_DISPLAY_TASK_LIST
- **Rôle** : affiche ou masque le bouton « Tâches en cours » sur l'accueil.
- **Type et valeurs** : booléen Symfony. `.env.dist` : `true`.
- **Si absente** : l'application plante. Vide : faux.
- **Effets** :
  - `templates/default/index.html.twig:122` : le bouton qui mène à la route `tasks_list` (`src/Controller/TaskController.php:36`) n'est rendu que si le paramètre est vrai.
  - Seul ce bouton disparaît. La route `/tasks/` reste accessible directement, aucun contrôle ne lit ce paramètre.
- **À savoir** : le nom « PROFILE » est trompeur, le bouton est sur la page d'accueil et non sur la page de profil.

#### PROFILE_DISPLAY_TIME_LOG
- **Rôle** : affiche ou masque l'onglet « Compteur de temps » de la page de profil du membre (« Gérer mon compte »).
- **Type et valeurs** : booléen Symfony. `.env.dist` : `true`.
- **Si absente** : l'application plante. Vide : faux.
- **Effets** :
  - `templates/Profile/show_content.html.twig:39` : le panneau repliable « Compteur de temps » (inclusion de `member/_partial/time_logs.html.twig`) n'apparaît que si le paramètre est vrai.
  - Ce gabarit est la page du profil (`templates/bundles/FOSUserBundle/Profile/show.html.twig:11`).
  - La vue d'administration d'un membre n'est pas concernée : aucune variable `ADMIN_MEMBER_*` ne masque le compteur de temps.
- **À savoir** : masquer le compteur ne supprime pas les données. L'administrateur continue de le voir sur la fiche membre.

#### PROFILE_DISPLAY_SHIFT_FREE_LOG
- **Rôle** : affiche ou masque l'historique des créneaux annulés sur le profil du membre.
- **Type et valeurs** : booléen Symfony. `.env.dist` : `true`.
- **Si absente** : l'application plante. Vide : faux.
- **Effets** :
  - `templates/Profile/show_content.html.twig:50` : le panneau « Historique des créneaux annulés » (`member/_partial/shift_free_logs.html.twig`, liste limitée à 500 px de haut avec défilement) n'apparaît que si le paramètre est vrai.
  - La version administrateur est commandée par `ADMIN_MEMBER_DISPLAY_SHIFT_FREE_LOG`.
- **À savoir** : l'historique est calculé par `MembershipService::getShiftFreeLogs` (`src/Service/MembershipService.php:251`), seulement quand le panneau est rendu.

#### PROFILE_DISPLAY_PERIOD_POSITION_FREE_LOG
- **Rôle** : affiche ou masque l'historique des postes fixes annulés sur le profil du membre.
- **Type et valeurs** : booléen Symfony. `.env.dist` : `true`.
- **Si absente** : l'application plante. Vide : faux.
- **Effets** :
  - `templates/Profile/show_content.html.twig:61` : le panneau « Historique des postes fixes annulés » n'apparaît que si `use_fly_and_fixed` ET `profile_display_period_position_free_log` sont vrais.
  - `use_fly_and_fixed` vient de `USE_FLY_AND_FIXED` (`config/services.yaml:186`). Sans le mode « volant et fixe », le panneau n'existe jamais, quelle que soit cette variable.
- **À savoir** : la version administrateur est commandée par `ADMIN_MEMBER_DISPLAY_PERIOD_POSITION_FREE_LOG`.

#### DISPLAY_FREEZE_ACCOUNT
- **Rôle** : autorise l'affichage du bloc de gel de compte (demande de gel / annulation) côté membre.
- **Type et valeurs** : booléen Symfony. `.env.dist` : `true`.
- **Si absente** : l'application plante. Vide : faux.
- **Effets** :
  - `templates/Profile/show_content.html.twig:77` : dans le panneau « Gel du compte » du profil, si vrai on rend `MembershipController::homepageFreezeAction` (gabarit `member/_partial/frozen.html.twig`, boutons « Geler mon compte » ou « Annuler le gel »).
    Si faux, le panneau reste présent mais affiche en rouge le texte de `DISPLAY_FREEZE_ACCOUNT_FALSE_MESSAGE`.
  - `templates/default/index.html.twig:103` : sur l'accueil, sous le bouton « Gérer mon compte » (affiché si le membre a au moins une adhésion), le bloc de gel n'est rendu que si le paramètre est vrai. Si faux, rien ne le remplace.
  - `templates/card_reader/check.html.twig:112` : sur l'écran du lecteur de badge, pour un compte gelé sans dégel programmé, la phrase « Rendez vous sur ton espace membre pour programmer le degel ! » n'est affichée que si le paramètre est vrai.
- **À savoir** :
  - Le réglage ne fait que masquer l'interface. Les routes `member_freeze_change` (POST `/{id}/freeze_change`), `member_freeze` et `member_unfreeze` (`src/Controller/MembershipController.php:524-574`) ne lisent pas ce paramètre.
    Elles dépendent seulement des droits (`freeze_change` pour son propre compte), et un membre qui poste directement l'URL avec un jeton CSRF valide peut toujours geler son compte.
    Vérifié : aucun `getParameter('display_freeze_account')` dans `src/`.
  - Avec `OIDC_ENABLE=true`, `freeze` et `freeze_change` d'un compte autre que le sien sont refusés par `MembershipVoter::canEdit`. Le membre garde `freeze_change` sur son propre compte (`MembershipVoter.php:107-110`).
  - Pour couper vraiment le gel, il faut aussi une règle côté serveur. Elle n'existe pas dans le code.

#### DISPLAY_FREEZE_ACCOUNT_FALSE_MESSAGE
- **Rôle** : texte affiché à la place du bloc de gel quand `DISPLAY_FREEZE_ACCOUNT` est faux.
- **Type et valeurs** : chaîne libre (pas de transformation `bool:`). `.env.dist` : `"Le gel de compte n'est pas autorisé."`
- **Si absente** : l'application plante. Vide : le panneau « Gel du compte » s'affiche avec un paragraphe rouge vide.
- **Effets** :
  - `templates/Profile/show_content.html.twig:81` : texte rendu avec `{{ ... }}` dans un `<p class="red-text">`, sans le filtre `raw`.
  - L'échappement Twig est donc actif : le HTML saisi serait affiché tel quel (balises visibles), il ne produit ni lien ni mise en forme.
  - Il n'est lu que sur la page profil. Il n'apparaît ni sur l'accueil ni sur le lecteur de badge.
- **À savoir** :
  - Contrairement aux messages OIDC (`|raw`), ce texte est échappé : ne pas y mettre de lien.
  - La valeur est lue même si `DISPLAY_FREEZE_ACCOUNT=true` (variable globale Twig), donc elle doit être définie dans tous les cas.

#### MAX_NB_OF_PAST_CYCLES_TO_DISPLAY
- **Rôle** : nombre de cycles passés dont les créneaux sont listés (« Mes créneaux passés » du membre, liste des créneaux de la fiche membre pour l'administrateur).
- **Type et valeurs** : entier, lu comme chaîne brute (`'%env(MAX_NB_OF_PAST_CYCLES_TO_DISPLAY)%'`, sans `int:`). `.env.dist` : `3`.
  Elle est multipliée par `-1` en PHP et dans Twig.
- **Si absente** : l'application plante. Vide ou non numérique : multiplication avec une chaîne non numérique, `TypeError` probable en PHP 8 (non vérifié).
- **Effets** :
  - `src/Controller/BookingController.php:94` (accueil, `homepageShiftsAction`) : `getStartOfCycle($member, -N)` donne le début de la plage de créneaux chargés.
    La plage va de N cycles avant le cycle courant jusqu'à la fin du cycle suivant (`getEndOfCycle($member, 1)`).
  - `src/Controller/MembershipController.php:165` (fiche membre d'administration) : même calcul.
  - `templates/booking/home_booked_shifts.html.twig:88` : la boucle `-1..(-1 * N)` génère un bloc « Cycle précédent (du ... au ...) » par cycle.
    Chaque bloc liste les créneaux effectués, ou « aucun » quand le cycle est vide.
  - La valeur est aussi un global Twig (`config/packages/twig.yaml:32`).
- **À savoir** :
  - Plus N est grand, plus la requête sur les créneaux est lourde, et la page d'accueil s'allonge de N blocs.
  - Lecture du code (non exécutée) : avec `N=0`, la boucle Twig `-1..0` couvre les cycles -1 et 0. Le cycle en cours serait alors affiché sous le titre « Cycle précédent ».
    Utiliser `1` au minimum.
  - Le cycle courant et le cycle suivant sont toujours chargés, quelle que soit la valeur.

---

### Affichage dans l'administration (fiche membre)

#### ADMIN_MEMBER_DISPLAY_SHIFT_FREE_LOG
- **Rôle** : affiche ou masque l'historique des créneaux annulés sur la fiche d'un membre dans l'administration.
- **Type et valeurs** : booléen Symfony. `.env.dist` : `true`.
- **Si absente** : l'application plante. Vide : faux.
- **Effets** :
  - `templates/member/show.html.twig:105` : le panneau `#shiftfreelogs` (« Historique des créneaux annulés », avec `from_admin: true`) n'est rendu que si le paramètre est vrai.
  - La page est vue par les rôles autorisés à consulter la fiche membre (au minimum `ROLE_USER_VIEWER`, voir `MembershipVoter::canView`).
- **À savoir** : indépendant de `PROFILE_DISPLAY_SHIFT_FREE_LOG` (vue du membre). On peut masquer l'un et garder l'autre.

#### ADMIN_MEMBER_DISPLAY_PERIOD_POSITION_FREE_LOG
- **Rôle** : affiche ou masque l'historique des postes fixes annulés sur la fiche membre d'administration.
- **Type et valeurs** : booléen Symfony. `.env.dist` : `true`.
- **Si absente** : l'application plante. Vide : faux.
- **Effets** :
  - `templates/member/show.html.twig:117` : le panneau `#periodpositionfreelogs` n'est rendu que si `use_fly_and_fixed` ET `admin_member_display_period_position_free_log` sont vrais.
- **À savoir** : sans `USE_FLY_AND_FIXED=true`, le panneau n'apparaît pas, quelle que soit cette variable.

---

### Comment fonctionne la connexion OIDC

#### Vue d'ensemble

L'application peut déléguer l'authentification à un serveur Keycloak. Elle utilise les bibliothèques `knpuniversity/oauth2-client-bundle` et `stevenmaguire/oauth2-keycloak`.
Le code se trouve dans `src/Security/KeycloakAuthenticator.php`, `src/Controller/OAuthController.php`, `src/EventListener/OidcFirewallListener.php` et `src/EventListener/OidcLogoutListener.php`.

**Deux niveaux sont à distinguer.**
1. Le « mode OIDC » : `OIDC_ENABLE=true`. L'interface bloque ou cache ce que Keycloak gère (mots de passe, édition du profil, adhésions, rôles).
2. L'authentificateur Keycloak lui-même. Il est toujours enregistré dans le pare-feu `main` (`config/packages/security.yaml`, `custom_authenticators`).
   Il s'active dès que la route `oauth_check` (`/oauth/callback`) est appelée, que `OIDC_ENABLE` soit vrai ou non.

**Routes** (`src/Controller/OAuthController.php`, publiques d'après `security.yaml`) :
- `/oauth/login` (`oauth_login`) : redirige vers la page de connexion Keycloak (`$client->redirect()`, aucun scope explicite).
  Les scopes par défaut du fournisseur sont `profile` et `email`, plus `openid` si `OIDC_KEYCLOAK_VERSION` est supérieure ou égale à 20.0.0.
  La route fonctionne même si `OIDC_ENABLE=false`.
- `/oauth/callback` (`oauth_check`) : adresse de retour de Keycloak (`redirect_route: oauth_check`).
  Cette URL absolue doit être déclarée comme URI de redirection valide du client Keycloak.
  Le corps du contrôleur est vide : tout se passe dans l'authentificateur.
- `/oauth/logout` (`oauth_logout`) : déconnexion, voir plus bas.

**Déroulement d'une connexion** :
1. Sur le site, l'anonyme clique « Se connecter » : lien vers `fos_user_security_login` (`/login`).
   Avec `OIDC_ENABLE=true`, l'écouteur `OidcFirewallListener` (événement `kernel.request`) remplace la réponse de l'adresse exacte `/login` par une redirection vers `/oauth/login`.
   Avec `/login?quelquechose` (adresse différente de `/login`), la redirection n'a pas lieu.
2. Keycloak authentifie la personne et revient sur `/oauth/callback?code=...&state=...`.
3. `KeycloakAuthenticator::supports()` répond vrai pour la route `oauth_check`. L'authentificateur échange le code contre un jeton (`fetchAccessToken`, vérifie `state`).
4. Il appelle ensuite le point d'accès `userinfo` de Keycloak (`fetchUserFromToken`). Toutes les données lues (`sub`, e-mail, groupes, `member_number`, etc.) viennent donc de la réponse `userinfo`.
   Ni le jeton d'accès ni le jeton d'identité ne sont décodés pour ces données.
   Les mappeurs de Keycloak doivent donc inclure les attributs et le claim des groupes dans la réponse `userinfo` (`.docker/keycloak/config/realm-export.localhost.json` : mappeurs `groups`, `member_number`, `co_member_number`).
5. `findOrCreateUser` cherche l'utilisateur, dans cet ordre :
   1. **Par identifiant Keycloak** : un bénéficiaire dont la colonne `openid` vaut le `sub` renvoyé par Keycloak. S'il existe : mise à jour complète des données (voir « Ce qui est synchronisé »), puis connexion.
   2. **Par adresse e-mail** : si l'e-mail est absent du `userinfo`, la connexion est refusée (`UserNotFoundException`, réponse HTTP 403 avec le message de l'exception).
      Sinon, recherche d'un `User` ayant exactement cette adresse. S'il existe, le bénéficiaire reçoit le `sub` Keycloak dans `openid`, ses données sont mises à jour, le compte est forcé « activé » (`setEnabled(true)`), puis connexion.
      C'est ainsi qu'un compte existant est rattaché au premier passage par Keycloak. Le rapprochement se fait par e-mail, jamais par numéro de membre.
      La comparaison de la casse dépend de l'interclassement de la base (non vérifié).
   3. **Création** : aucun des deux. Un nouveau `Beneficiary` avec un nouvel utilisateur est créé (événement `beneficiary.created`, `BeneficiaryInitializationSubscriber`, qui génère un nom d'utilisateur et un mot de passe aléatoire).
      Si le `userinfo` contient un numéro de co-membre qui correspond à un membre existant, il est rattaché à cette adhésion. Sinon une nouvelle adhésion est créée.
      Cette adhésion a pour numéro la valeur de `member_number`, un « enregistrement » de montant 0 et mode par défaut (`Registration::TYPE_DEFAULT`), `frozen=false`, `withdrawn=false`.
6. En cas de succès, redirection vers la route `homepage` (`onAuthenticationSuccess`).
   En cas d'échec d'authentification (`AuthenticationException`), la réponse est un texte brut HTTP 403.

**Ce qui est synchronisé à chaque connexion** (`updateBeneficiary`, appelée dans les trois cas ci-dessus) :
- Prénom, nom, téléphone, numéro de membre OIDC (colonne `openid_member_number`), « volant » (`flying`).
- Adresse postale : créée ou mise à jour si rue 1, ville et code postal sont tous présents. Sinon, l'adresse existante est supprimée.
- Adresse e-mail (`setEmail`, qui écrit l'e-mail de l'utilisateur).
- Rôles Symfony : remise à zéro puis recalcul depuis le claim des rôles.
- Formations : retirées toutes, puis ajoutées selon le claim et la carte des formations.
- Commissions : même mécanisme.
- Numéro d'adhésion (`Membership::memberNumber`) : réécrit avec `openid_member_number` (cas « déjà connu par `sub` » uniquement).
- Rattachement d'un co-membre (`updateCoMembership`).
- Le drapeau « volant » de l'adhésion est mis à vrai si le bénéficiaire est volant. Il n'est jamais remis à faux par ce code.

**Ce qui n'est écrit qu'à la création** :
- Le nom d'utilisateur et le mot de passe aléatoire (`BeneficiaryInitializationSubscriber`).
- La création de l'adhésion (`createMembership`), avec son enregistrement de montant 0.
- Le mot de passe local n'est jamais synchronisé : il n'a aucune valeur de connexion en mode OIDC.

**Comment les rôles du jeton deviennent des `ROLE_*`** (`KeycloakAuthenticator.php`, section « roles ») :
1. Le claim nommé par `OIDC_ROLES_CLAIM` est lu au premier niveau de la réponse `userinfo` : pas de notation pointée ici, contrairement aux attributs. Il est attendu comme une liste de chaînes. Absent : liste vide.
2. Les rôles de l'utilisateur sont d'abord remis à zéro (`setRoles([])`). Les rôles ajoutés à la main dans l'application disparaissent donc à chaque connexion.
3. Pour chaque chaîne du claim, la carte `oidc_roles_map` (construite avec les `OIDC_ROLE_*`) est parcourue. Pour chaque entrée dont la valeur est strictement égale à la chaîne, `ROLE_<clé>` est ajouté.
   Une même valeur Keycloak peut donc donner plusieurs rôles (c'est le cas dans `.env.dist` : un seul groupe `/infrastructure/informatique/elefan/admin` donne `ROLE_ADMIN_PANEL`, `ROLE_USER_VIEWER`, `ROLE_USER_MANAGER`, `ROLE_SHIFT_MANAGER`, `ROLE_FINANCE_MANAGER`, `ROLE_PROCESS_MANAGER` et `ROLE_ADMIN`).
4. La hiérarchie des rôles (`security.yaml`) complète : `ROLE_ADMIN` inclut `USER_MANAGER`, `FINANCE_MANAGER`, `SHIFT_MANAGER`, `PROCESS_MANAGER` ; `ROLE_SUPER_ADMIN` inclut `ROLE_ADMIN` ; `ROLE_OAUTH_LOGIN` inclut `ROLE_USER`.
5. `ROLE_USER` est toujours présent : `FOS\UserBundle\Model\User::getRoles()` l'ajoute systématiquement, et `addRole('ROLE_USER')` est ignoré. Voir `OIDC_ROLE_USER`.
- Un rôle absent du jeton à la connexion suivante est retiré : la remise à zéro le supprime. Ce n'est vrai qu'à la prochaine connexion : une session déjà ouverte garde ses rôles tant que l'utilisateur n'est pas rechargé.

**Comment les groupes deviennent des formations et des commissions** :
- `OIDC_FORMATIONS_CLAIM` (claim) et `OIDC_FORMATIONS_MAP` (JSON) pour les formations ; `OIDC_COMMISSIONS_CLAIM` et `OIDC_COMMISSIONS_MAP` pour les commissions.
- Toutes les formations du bénéficiaire sont retirées, puis, pour chaque groupe du claim qui correspond à une valeur de la carte, la `Formation` (ou la `Commission`) dont le `name` est égal à la clé de la carte est recherchée en base et ajoutée.
- Si le nom n'existe pas en base, l'entrée est ignorée silencieusement. L'application ne crée jamais de formation ni de commission.
- **Ce qui est retiré quand un groupe disparaît du jeton** : à la connexion suivante, la formation ou la commission correspondante est retirée, puisque tout est remis à zéro puis reconstruit.
  Cela concerne aussi les formations et commissions attribuées à la main dans l'application, y compris celles qui ne figurent pas dans la carte : elles sont supprimées à chaque connexion.

**Ce que change `OIDC_ENABLE=true`** :
- `OidcFirewallListener` : la page `/login` redirige vers `/oauth/login`. Les chemins suivants lèvent `AccessDeniedException` (« Sorry, you cannot use this tool with openId connector enabled ») s'ils commencent par : `/admin/importcsv`, `/profile/edit`, `/resetting/request`, `/member/office_tools`, `/member/new`, `/member/edit`, `/member/join`, `/ambassador/noregistration`, `/ambassador/lateregistration`, `/user/quick_new`, `/user/pre_users`, `/registrations`, `/helloasso`, `/services`, `/admin/clients`. Toute URL contenant `removeRole` est aussi bloquée.
- Les voteurs `MembershipVoter` et `UserVoter` n'autorisent plus aucune modification (voir `OIDC_ENABLE`).
- Les gabarits masquent boutons et panneaux (voir `OIDC_ENABLE`).
- Un message personnalisé remplace le bouton « Editer » du profil, et un autre remplace le lien « Créer mon compte » de la page d'accueil anonyme.
- `/oauth/logout` redirige vers Keycloak (voir « Déconnexion »).

**Ce que fait `OIDC_ENABLE=false`** :
- Aucun blocage d'URL, voteurs et gabarits normaux. Le formulaire de connexion classique est utilisé.
- `/oauth/logout` redirige simplement vers l'accueil.
- Les routes `/oauth/login` et `/oauth/callback` restent actives : elles sont accessibles et utiliseraient les variables OIDC. Ce n'est pas une désactivation complète, seulement un retrait de l'interface.
- Toutes les variables OIDC doivent quand même exister (voir « Si absente » de chaque variable).

**Le formulaire de connexion classique quand OIDC est actif** :
- Le pare-feu garde `form_login` comme point d'entrée (`entry_point: form_login`).
- `/login` est redirigé vers Keycloak (adresse exacte). Les adresses `/login_check` (réception du formulaire) et `/resetting/*` publiques ne sont pas bloquées de la même façon : `/resetting/request` est bloqué par l'écouteur, mais pas `/login_check`.
  Une requête POST directe sur `/login_check` avec un jeton CSRF valide et un mot de passe local pourrait donc encore authentifier un compte qui en a un (lecture du code, non testé).
  Les comptes créés par OIDC ont un mot de passe aléatoire inconnu de tous.
- Le « se souvenir de moi » (`remember_me`) reste configuré.

**Déconnexion** :
- `/logout` (pare-feu) : `OidcLogoutListener` (événement `LogoutEvent`) remplace toujours la réponse par une redirection vers `/oauth/logout`, que OIDC soit actif ou non.
- `OAuthController::logout` : si `oidc_enable` est vrai, redirection vers l'URL de déconnexion Keycloak construite par `getLogoutUrl(['redirect_uri' => <URL absolue de l'accueil>])`. Sinon, redirection vers l'accueil.
- La session Symfony est donc fermée d'abord, puis celle de Keycloak.
- Voir `OIDC_KEYCLOAK_VERSION` pour la conséquence du numéro de version sur ce paramètre `redirect_uri`.

#### Variables de connexion et de comportement général

#### OIDC_ENABLE
- **Rôle** : active le « mode OIDC » de l'interface : redirection de `/login`, blocages d'URL, interdiction de modification locale, masquage de boutons.
- **Type et valeurs** : booléen Symfony. `.env.dist` : `false`.
- **Si absente** : l'application plante (paramètre `oidc_enable` et global Twig). Vide : faux.
- **Effets** :
  - `src/EventListener/OidcFirewallListener.php` : redirection de `/login` et liste de chemins interdits (voir la vue d'ensemble). Chaque requête lit `oidc_enable`.
  - `src/Controller/OAuthController.php` (`logout`) : choix entre déconnexion Keycloak et simple retour à l'accueil.
  - `src/Security/MembershipVoter.php` : vrai interdit `canEdit` (donc les droits `edit`, `open`, `close`, `freeze`, `flying`, `role_add`, `role_remove`), même pour un administrateur.
    Le bloc qui donne tous les droits à `ROLE_SUPER_ADMIN`, `ROLE_ADMIN` et `ROLE_USER_MANAGER` (ligne 88) n'est exécuté que si OIDC est désactivé.
    Restent possibles en mode OIDC : réserver un créneau (`book`) et demander son propre gel (`freeze_change`) sur sa propre adhésion, et consulter pour un `ROLE_USER_VIEWER` (`canView`).
  - `src/Security/UserVoter.php:66` : en mode OIDC, après la vérification de la connexion, tout est refusé sauf `card_reader`, `access_tools`/`create` (selon l'adresse IP) et ce qui précède dans la méthode.
  - Gabarits : `templates/Profile/show_content.html.twig:20` (bouton « Editer » remplacé par `OIDC_PROFILE_CUSTOM_MESSAGE`) et `:28` (panneau « Adhésions » masqué) ; `templates/default/index_anon.html.twig:13` (lien « Créer mon compte » remplacé par `OIDC_NO_ACCOUNT_MESSAGE`) ;
    `templates/admin/index.html.twig:18, 36, 140, 188, 197, 204` (boutons « Adhésion / ré-adhésion », « Joindre deux comptes », « Gérer les Adhésions / Ré-adhésions » et paiements HelloAsso, « Importer des adhérents (CSV) », « Ajouter un admin », « Gérer les clients Oauth » et services) ;
    `templates/admin/user/admin_list.html.twig:46` (bouton « Enlever le rôle » masqué) ;
    `templates/member/_partial/roles.html.twig:9` (les boutons de rôle deviennent des boutons inertes qui indiquent « Vous n'avez pas les droits pour modifier ce rôle ») ;
    `templates/member/show.html.twig:338` (panneau « Actions super admin » masqué).
- **À savoir** :
  - Ne pas passer à `true` sans que Keycloak soit prêt : plus personne ne peut se connecter avec un mot de passe local via la page, et les administrateurs perdent la modification des fiches.
  - Passer de `false` à `true` ne modifie pas les comptes. Chaque compte est rattaché à son premier passage par Keycloak, par adresse e-mail (voir la vue d'ensemble).
  - Il reste des listes de rôles et de formations que l'application réécrit à chaque connexion : des rôles donnés à la main avant la bascule sont perdus à la première connexion OIDC.
  - Il ne désactive pas les routes `/oauth/login` et `/oauth/callback`.

#### OIDC_PROFILE_CUSTOM_MESSAGE
- **Rôle** : message affiché à la place du bouton « Editer » dans le panneau « Mes informations » du profil, en mode OIDC (en général : un lien vers l'outil où l'utilisateur modifie ses données).
- **Type et valeurs** : texte libre, HTML autorisé. `.env.dist` : `'vos informations personnelles sont éditables <a href="http://membres.yourcool.local:8080/"> ici </a>'`.
- **Si absente** : l'application plante (global Twig `oidc_profile_custom_message`), même avec `OIDC_ENABLE=false`. Vide : le panneau n'affiche rien après les informations.
- **Effets** : `templates/Profile/show_content.html.twig:22-23` : `{{ oidc_profile_custom_message | raw }}`, rendu uniquement si `oidc_enable` est vrai.
- **À savoir** :
  - Le filtre `raw` n'échappe pas le HTML : seul un administrateur du serveur doit pouvoir modifier cette variable.
  - Avec `OIDC_ENABLE=false`, le message n'est jamais affiché.
  - Dans un fichier `.env`, entourer la valeur d'apostrophes simples si elle contient des guillemets doubles, comme dans l'exemple.

#### OIDC_NO_ACCOUNT_MESSAGE
- **Rôle** : message affiché sur la page d'accueil anonyme à la place du lien « Créer mon compte », en mode OIDC.
- **Type et valeurs** : texte libre, HTML autorisé. `.env.dist` : `"Vous n\'avez pas de compte. Veuillez contacter le support."`
- **Si absente** : l'application plante (global Twig), même avec `OIDC_ENABLE=false`. Vide : le paragraphe ne contient qu'un point.
- **Effets** : `templates/default/index_anon.html.twig:22` : `{{ oidc_no_account_message | raw }}.` dans un paragraphe centré, uniquement si `oidc_enable` est vrai.
  Avec `OIDC_ENABLE=false` : « Pas encore d'identifiant ? Créer mon compte » est affiché à la place.
- **À savoir** :
  - Le gabarit ajoute lui-même un point final après le message : un message qui se termine par un point (c'est le cas de la valeur par défaut) affiche donc « .. ».
  - Dans `.env.dist` la valeur contient `\'` entre guillemets doubles. Le composant Dotenv de Symfony ne traite dans les guillemets doubles que quelques séquences (`\n`, `\r`, `\t`, `\f`, `\v`, `\"`, `\\`, `\$`) : la barre oblique inverse devrait donc rester visible dans le message (non vérifié en exécution).
  - Le `raw` n'échappe pas le HTML.

#### OIDC_ISSUER
- **Rôle** : adresse de base du serveur Keycloak (sans `/realms/...`).
- **Type et valeurs** : URL. `.env.dist` : `http://keycloak:8080/auth`. `.env.oidc.test` : `http://localhost:8080`.
- **Si absente** : variable absente : plantage de Twig (global `oidc_issuer`, non utilisé par les gabarits mais résolu) et de `knpu_oauth2_client` à l'appel de `/oauth/login` ou `/oauth/callback`. Vide : les URL générées deviennent `/realms/<realm>/protocol/...` (relatives), la connexion échoue.
- **Effets** :
  - `config/packages/knpu_oauth2_client.yaml` : `auth_server_url`.
  - Le fournisseur construit `<ISSUER>/realms/<REALM>/protocol/openid-connect/{auth,token,userinfo,logout}` (`vendor/stevenmaguire/oauth2-keycloak/src/Provider/Keycloak.php`).
  - Le navigateur est redirigé vers cette adresse : elle doit être joignable depuis le navigateur de l'utilisateur et depuis le serveur PHP (l'appel du jeton et de `userinfo` part du serveur).
- **À savoir** :
  - Keycloak 17 et plus récent ne place plus ses routes sous `/auth` (sauf option `--http-relative-path=/auth`). Pour Keycloak 16 et plus ancien, il faut ajouter `/auth` à la fin.
    L'exemple de `.env.dist` (`/auth` avec la version 26.3) et celui de `.env.oidc.test` (sans `/auth`) ne sont donc pas cohérents entre eux : choisir selon le serveur réel.
  - Pas de barre oblique finale (l'adresse est concaténée avec `/realms/`).
  - Le nom « issuer » n'est pas vérifié contre le champ `iss` d'un jeton : c'est seulement une URL de base.

#### OIDC_REALM
- **Rôle** : nom du « realm » Keycloak qui contient les utilisateurs et le client.
- **Type et valeurs** : chaîne. `.env.dist` : `elefan`.
- **Si absente** : l'application fonctionne tant qu'on n'appelle pas `/oauth/login`, `/oauth/callback` ni la déconnexion Keycloak : elle n'est lue que par `config/packages/knpu_oauth2_client.yaml` (`realm`), c'est-à-dire à la création du client OAuth. Alors : « Environment variable not found ». Non vérifié en exécution.
  Vide : URL du type `<ISSUER>/realms//protocol/...`, échec de connexion.
- **Effets** : insérée dans toutes les URL Keycloak (`/realms/<REALM>/protocol/openid-connect/...`).
- **À savoir** : sensible à la casse. Pas de lecture ailleurs dans le code.

#### OIDC_CLIENT_ID
- **Rôle** : identifiant du client (« client ID ») déclaré dans Keycloak pour cette application.
- **Type et valeurs** : chaîne. `.env.dist` : `elefan`.
- **Si absente** : plantage de Twig (global `oidc_client_id`, non utilisé dans les gabarits) et du client OAuth. Vide : Keycloak refuse la requête.
- **Effets** : `knpu_oauth2_client.yaml` : `client_id`, transmis dans la redirection vers Keycloak (`client_id=`) et dans l'échange du code.
- **À savoir** : le client Keycloak doit être de type « confidentiel » (secret) et son URI de redirection autorisée doit contenir `<URL de l'application>/oauth/callback`.

#### OIDC_CLIENT_SECRET
- **Rôle** : secret du client confidentiel Keycloak, utilisé par le serveur PHP pour échanger le code contre un jeton.
- **Type et valeurs** : chaîne. `.env.dist` : `secret` (valeur d'exemple, à remplacer).
- **Si absente** : même régime que `OIDC_REALM` (lue seulement par la configuration du client OAuth, donc à l'usage de `/oauth/*`). Non vérifié en exécution.
  Vide : l'échange de jeton échoue avec un client confidentiel.
- **Effets** : `knpu_oauth2_client.yaml` : `client_secret`. Jamais affiché ni journalisé par ce code.
- **À savoir** : à mettre dans `.env.local` ou dans l'environnement du serveur, pas dans un fichier versionné. La valeur `secret` de `.env.dist` doit être remplacée en production.

#### OIDC_KEYCLOAK_VERSION
- **Rôle** : indique au fournisseur la version de Keycloak, pour adapter les scopes demandés et l'URL de déconnexion.
- **Type et valeurs** : chaîne de version (comparée avec `version_compare`). `.env.dist` : `26.3`. Exemple de la bibliothèque : `20.0.1`.
- **Si absente** : même régime que `OIDC_REALM` (lue seulement par le client OAuth). Vide : traitée comme une version inférieure à 18, donc comme un très ancien Keycloak (`version_compare('', '18.0.0', '>=')` est faux).
- **Effets** (code de `Keycloak.php`) : la version ne modifie PAS les URL d'authentification, de jeton ni de `userinfo` : elles sont les mêmes pour toutes les versions
  (`/realms/<realm>/protocol/openid-connect/auth`, `/token`, `/userinfo`). Seuls deux comportements dépendent de la version :
  - **Scopes** : `profile` et `email` toujours ; `openid` s'ajoute si la version est supérieure ou égale à 20.0.0. Sous 20.0.0, le scope `openid` n'est pas demandé.
  - **Déconnexion** (`getLogoutUrl`) : si la version est supérieure ou égale à 18.0.0, le paramètre `redirect_uri` est supprimé de l'URL de déconnexion.
    Il n'est remplacé par `post_logout_redirect_uri` et `id_token_hint` que si l'appelant fournit l'option `access_token`.
    `OAuthController::logout` ne la fournit pas : avec la version 26.3, l'URL de déconnexion ne contient donc ni `post_logout_redirect_uri` ni `id_token_hint`.
    Le retour à l'accueil de l'application après la déconnexion n'est alors pas garanti : Keycloak affiche probablement sa propre page de confirmation de déconnexion (comportement de Keycloak non vérifié).
    Avec une version inférieure à 18.0.0, `redirect_uri` est conservé.
- **À savoir** : mettre la vraie version de Keycloak. Une version trop basse (ou vide) donne `redirect_uri` à Keycloak récent (refusé ou ignoré) ; une version trop haute pour un Keycloak ancien retire `redirect_uri` qui était utile.
  Le dossier `.docker/keycloak` contient la configuration d'exemple.

#### OIDC_ROLES_CLAIM
- **Rôle** : nom du claim de la réponse `userinfo` qui contient la liste des groupes ou rôles servant à calculer les `ROLE_*`.
- **Type et valeurs** : nom de clé de premier niveau, sans notation pointée (`$keycloakUser->toArray()[$roles_claim]`). `.env.dist` : `groups`.
  Valeur attendue du claim : tableau de chaînes.
- **Si absente** : plantage de Twig (global `oidc_roles_claim`) et de l'authentificateur. Vide : la clé `''` n'existe pas, donc liste vide, personne n'a de rôle autre que `ROLE_USER`.
- **Effets** : `KeycloakAuthenticator.php`, section roles : voir la vue d'ensemble. Si le claim existe mais n'est pas un tableau (par exemple une chaîne), le `foreach` émet un avertissement PHP (non vérifié : exception ou simple journal selon l'environnement).
- **À savoir** : avec le mappeur « Group Membership » de Keycloak, les groupes sont renvoyés avec leur chemin (`/parent/enfant`), comme dans les exemples, sauf si l'option « Full group path » est désactivée.
  Les valeurs des variables `OIDC_ROLE_*` doivent reprendre exactement le texte du claim.

#### OIDC_USER_ATTRIBUTE_* (famille)

Chaque variable donne le nom du claim de `userinfo` à lire pour un champ du bénéficiaire. La carte est `oidc_user_attributes_map` (`config/services.yaml:129-140`), lue par `getKeycloakUserAttribute`.

**Résolution du chemin** (`KeycloakAuthenticator::getKeycloakUserAttribute`) :
- Sans point (`firstName`) : `userinfo['firstName']`, si la clé existe et n'est pas nulle (`isset`).
- Avec points (`address.street1`) : descente dans les tableaux imbriqués `userinfo['address']['street1']`, un segment par point. Si un maillon manque (ou vaut `null`), le résultat est « absent ».
- Un nom de claim qui contient lui-même un point (par exemple `custom.claim`) n'est donc pas atteignable : il sera lu comme un chemin imbriqué.
- Valeur absente : valeur par défaut du code, ou `null` si elle n'en a pas.
- Variable d'environnement vide : la clé vaut `''`, qui n'existe pas dans la réponse : le champ est traité comme absent.
- Une valeur trouvée mais « fausse » en PHP (`""`, `0`, `"0"`, `false`) est traitée comme absente dans les contrôles d'obligation et pour l'adresse.
- Si la variable est absente de l'environnement : plantage (Twig, `oidc_user_attributes_map`, même avec `OIDC_ENABLE=false`).

| Variable | Champ rempli | Obligatoire à la connexion | Si le claim manque | Défaut de `.env.dist` |
|---|---|---|---|---|
| `OIDC_USER_ATTRIBUTE_FIRSTNAME` | prénom du bénéficiaire (`setFirstname`) | oui | exception « no firstname found, is `<clé>` a good mapping key ? available keys are : ... » | `firstName` |
| `OIDC_USER_ATTRIBUTE_LASTNAME` | nom (`setLastname`) | oui | exception « no lastname found... » | `lastName` |
| `OIDC_USER_ATTRIBUTE_MEMBER_NUMBER` | numéro de membre OIDC (`setOpenIdMemberNumber`) puis numéro de l'adhésion | oui | exception « no member_number found... » | `member_number` |
| `OIDC_USER_ATTRIBUTE_EMAIL` | e-mail de l'utilisateur, aussi clé de rattachement par e-mail | oui, deux fois | connexion refusée (403) si absent lors de la recherche ; exception « no email found... » plus loin | `email` |
| `OIDC_USER_ATTRIBUTE_PHONE` | téléphone (`setPhone`) | non | téléphone vidé (`null`) | `phone` |
| `OIDC_USER_ATTRIBUTE_FLYING` | « volant » du bénéficiaire (`setFlying`) | non | faux par défaut (`flying => false`) | `flying` |
| `OIDC_USER_ATTRIBUTE_ADDRESS_STREET1` | adresse, ligne 1 | non, mais requise pour avoir une adresse | adresse supprimée (voir plus bas) | `address.street1` |
| `OIDC_USER_ATTRIBUTE_ADDRESS_STREET2` | adresse, ligne 2 | non | ligne 2 vide (`null`) | `address.street2` |
| `OIDC_USER_ATTRIBUTE_ADDRESS_ZIPCODE` | code postal | non, mais requis pour avoir une adresse | adresse supprimée | `address.zipcode` |
| `OIDC_USER_ATTRIBUTE_ADDRESS_CITY` | ville | non, mais requise pour avoir une adresse | adresse supprimée | `address.city` |
| `OIDC_USER_ATTRIBUTE_CO_MEMBER_NUMBER` | numéro de membre du « co-membre » à rejoindre | non | pas de rattachement | `co_member_number` |

Détails par variable :

#### OIDC_USER_ATTRIBUTE_FIRSTNAME
- **Rôle** : claim du prénom.
- **Type et valeurs** : chemin de claim (voir la famille). `.env.dist` : `firstName`.
- **Si absente** : plantage. Vide : toute connexion échoue (champ obligatoire jamais trouvé).
- **Effets** : `updateBeneficiary` : `setFirstname`. Prénom absent ou faux : `\Exception` avec la liste des clés disponibles dans le `userinfo`. L'exception n'étant pas une `AuthenticationException`, la réponse est probablement une erreur 500 et non une page 403 (non vérifié).
- **À savoir** : en cas de refus, le message d'exception liste les clés disponibles, ce qui aide à trouver la bonne valeur de la variable.

#### OIDC_USER_ATTRIBUTE_LASTNAME
- **Rôle** : claim du nom de famille.
- **Type et valeurs** : chemin de claim. `.env.dist` : `lastName`.
- **Si absente** : plantage. Vide : toute connexion échoue.
- **Effets** : `setLastname`. Obligatoire, même mécanisme d'erreur que le prénom.
- **À savoir** : prénom et nom servent à créer le nom d'utilisateur (`User::makeUsername`) lors de la création.

#### OIDC_USER_ATTRIBUTE_MEMBER_NUMBER
- **Rôle** : claim du numéro de membre dans l'annuaire Keycloak.
- **Type et valeurs** : chemin de claim, valeur lue comme chaîne ou nombre. `.env.dist` : `member_number`.
- **Si absente** : plantage. Vide : toute connexion échoue (obligatoire).
- **Effets** :
  - Stocké dans `Beneficiary::openid_member_number` (colonne `openid_member_number`).
  - À la création : numéro de l'adhésion nouvellement créée (`createMembership`).
  - À chaque connexion d'un compte déjà connu par `sub` : `Membership::memberNumber` est réécrit avec cette valeur (`KeycloakAuthenticator.php`, cas « existant »).
  - Sert de clé pour retrouver un co-membre (`openid_member_number`).
  - Valeur « 0 » ou vide : considérée comme absente, donc erreur.
- **À savoir** : si deux comptes Keycloak portent le même numéro, la contrainte d'unicité de l'adhésion peut provoquer une erreur de base de données (non vérifié). Un compte rattaché par e-mail ne reçoit son nouveau numéro d'adhésion qu'à la connexion suivante.

#### OIDC_USER_ATTRIBUTE_EMAIL
- **Rôle** : claim de l'adresse e-mail.
- **Type et valeurs** : chemin de claim. `.env.dist` : `email`.
- **Si absente** : plantage. Vide : toute connexion refusée.
- **Effets** :
  - Clé de rattachement d'un compte existant par e-mail.
  - Écrite dans l'utilisateur à chaque connexion (`setEmail`).
  - E-mail absent avant la recherche : `findOrCreateUser` renvoie `null` (commentaire du code : « may be an admin ? »), connexion refusée avec la réponse HTTP 403.
- **À savoir** : modifier l'e-mail côté Keycloak modifie l'e-mail local à la prochaine connexion pour un compte déjà lié par `sub`. Pour un compte non lié, un changement d'e-mail empêche le rattachement automatique et en crée un nouveau (doublon).

#### OIDC_USER_ATTRIBUTE_PHONE
- **Rôle** : claim du téléphone.
- **Type et valeurs** : chemin de claim. `.env.dist` : `phone`.
- **Si absente** : plantage. Vide : téléphone jamais renseigné.
- **Effets** : `setPhone`. Facultatif : s'il manque, la valeur `null` écrase le numéro local à chaque connexion.
- **À savoir** : `ADDRESS_REQUIRED_FOR_MEMBERSHIP` et les réglages de téléphone obligatoire des formulaires ne s'appliquent pas à ce chemin.

#### OIDC_USER_ATTRIBUTE_FLYING
- **Rôle** : claim qui indique que le bénéficiaire est « volant » (mode créneaux non fixes).
- **Type et valeurs** : chemin de claim, booléen attendu (`setFlying(?bool)`). `.env.dist` : `flying`.
- **Si absente** : plantage. Vide : toujours faux.
- **Effets** : `setFlying`. Valeur absente ou fausse : faux (valeur par défaut du code). Si vrai, `Membership::setFlying(true)` est aussi appliqué.
  Le code ne remet jamais l'adhésion à « non volant ».
- **À savoir** : `Beneficiary::setFlying` est typé `?bool` : une chaîne comme `"true"` est convertie par PHP en mode non strict. Non vérifié selon les fichiers `declare(strict_types)`.

#### OIDC_USER_ATTRIBUTE_ADDRESS_STREET1
- **Rôle** : claim de la première ligne d'adresse.
- **Type et valeurs** : chemin de claim. `.env.dist` : `address.street1` (sous-objet `address` du `userinfo`).
- **Si absente** : plantage. Vide : jamais d'adresse.
- **Effets** : l'adresse n'est créée ou mise à jour que si rue 1, ville et code postal sont toutes présentes. Sinon l'adresse existante du bénéficiaire est supprimée (`$em->remove($address)`).
- **À savoir** : une adresse locale saisie à la main est donc effacée à la première connexion OIDC si Keycloak n'a pas les trois champs.

#### OIDC_USER_ATTRIBUTE_ADDRESS_STREET2
- **Rôle** : claim du complément d'adresse.
- **Type et valeurs** : chemin de claim. `.env.dist` : `address.street2`.
- **Si absente** : plantage. Vide : complément toujours vide.
- **Effets** : écrit dans `Address::street2`. Facultatif : son absence n'empêche pas la création de l'adresse.
- **À savoir** : néant de particulier.

#### OIDC_USER_ATTRIBUTE_ADDRESS_ZIPCODE
- **Rôle** : claim du code postal.
- **Type et valeurs** : chemin de claim. `.env.dist` : `address.zipcode`.
- **Si absente** : plantage. Vide : jamais d'adresse.
- **Effets** : requis avec rue 1 et ville pour qu'une adresse existe (voir `OIDC_USER_ATTRIBUTE_ADDRESS_STREET1`).
- **À savoir** : néant de particulier.

#### OIDC_USER_ATTRIBUTE_ADDRESS_CITY
- **Rôle** : claim de la ville.
- **Type et valeurs** : chemin de claim. `.env.dist` : `address.city`.
- **Si absente** : plantage. Vide : jamais d'adresse.
- **Effets** : requis avec rue 1 et code postal pour qu'une adresse existe.
- **À savoir** : néant de particulier.

#### OIDC_USER_ATTRIBUTE_CO_MEMBER_NUMBER
- **Rôle** : claim qui donne le numéro de membre d'un autre bénéficiaire avec qui celui qui se connecte partage une adhésion (« co-membre »).
- **Type et valeurs** : chemin de claim. `.env.dist` : `co_member_number`.
- **Si absente** : plantage. Vide : aucun rattachement de co-membre.
- **Effets** (`updateCoMembership`) :
  - Claim présent : recherche du bénéficiaire dont `openid_member_number` vaut cette valeur. S'il existe, la personne est rattachée à son adhésion (elle devient bénéficiaire de cette adhésion).
    Son ancienne adhésion est alors supprimée, après report de ses procurations données, de ses notes et de ses exemptions de créneaux vers la nouvelle adhésion.
    Le numéro de l'ancienne adhésion est incrémenté de 10000 avant suppression (pour éviter un conflit d'unicité).
  - Claim absent et adhésion partagée par plusieurs bénéficiaires : le code sépare les adhésions et crée une nouvelle adhésion pour le bénéficiaire qui n'est pas le titulaire principal (`createMembership`, numéro tiré de `openid_member_number`, sinon aléatoire entre 10000 et 100000).
  - Le co-membre cherché n'existe pas encore (il ne s'est jamais connecté) : aucun rattachement. Un des deux doit se connecter d'abord.
- **À savoir** : opération destructive (suppression d'une adhésion). Elle s'exécute à la connexion, sans confirmation. À tester avec soin avant de renseigner ce claim dans Keycloak.

#### OIDC_ROLE_* (famille)

Chaque variable donne le texte, dans le claim `OIDC_ROLES_CLAIM`, qui attribue un rôle Symfony. La carte est `oidc_roles_map` (`config/services.yaml:141-151`) : la clé est le nom du rôle sans `ROLE_`, la valeur la chaîne du claim.

- **Type et valeurs** : texte exact (chemin de groupe Keycloak, avec la barre oblique initiale). Comparaison stricte `===` : sensible à la casse, aucune expression, aucun joker.
- **Si absente** : plantage (paramètre `oidc_roles_map`, résolu par Twig, même avec `OIDC_ENABLE=false`).
- **Si vide** (`OIDC_ROLE_X=`) : la valeur `''` ne correspond à aucune chaîne d'un claim réaliste : le rôle n'est jamais attribué par OIDC. C'est la façon prévue de désactiver un rôle (cas de `OIDC_ROLE_OAUTH_LOGIN` dans `.env.dist`).
- Plusieurs rôles peuvent pointer sur la même valeur. Un groupe peut donc donner plusieurs rôles.
- Les rôles absents du jeton à la connexion sont retirés (remise à zéro à chaque connexion).

| Variable | Rôle Symfony | Droit correspondant (`security.yaml`) | Défaut de `.env.dist` |
|---|---|---|---|
| `OIDC_ROLE_USER` | `ROLE_USER` | aucun effet (voir plus bas) | `/cooperate` |
| `OIDC_ROLE_ADMIN_PANEL` | `ROLE_ADMIN_PANEL` | accès à `^/admin/` ; inclut `ROLE_USER` | `/infrastructure/informatique/elefan/admin` |
| `OIDC_ROLE_USER_VIEWER` | `ROLE_USER_VIEWER` | consultation des fiches membres ; inclut `ADMIN_PANEL` | idem admin |
| `OIDC_ROLE_USER_MANAGER` | `ROLE_USER_MANAGER` | gestion des membres ; inclut `USER_VIEWER` | idem admin |
| `OIDC_ROLE_SHIFT_MANAGER` | `ROLE_SHIFT_MANAGER` | gestion des créneaux ; inclut `ADMIN_PANEL` | idem admin |
| `OIDC_ROLE_FINANCE_MANAGER` | `ROLE_FINANCE_MANAGER` | finances ; inclut `ADMIN_PANEL` | idem admin |
| `OIDC_ROLE_PROCESS_MANAGER` | `ROLE_PROCESS_MANAGER` | processus ; inclut `ADMIN_PANEL` | idem admin |
| `OIDC_ROLE_ADMIN` | `ROLE_ADMIN` | inclut `USER_MANAGER`, `FINANCE_MANAGER`, `SHIFT_MANAGER`, `PROCESS_MANAGER` | `/infrastructure/informatique/elefan/admin` |
| `OIDC_ROLE_SUPER_ADMIN` | `ROLE_SUPER_ADMIN` | inclut `ROLE_ADMIN` ; commutation d'utilisateur (`switch_user`) réservée à `ROLE_ADMIN` | `/infrastructure/informatique/elefan/super_admin` |
| `OIDC_ROLE_OAUTH_LOGIN` | `ROLE_OAUTH_LOGIN` | accès à `^/api/oauth/` ; inclut `ROLE_USER` | vide |

#### OIDC_ROLE_USER
- **Rôle** : groupe Keycloak censé donner `ROLE_USER`.
- **Type et valeurs** : texte exact du groupe. `.env.dist` : `/cooperate`.
- **Si absente** : plantage. Vide : aucune différence.
- **Effets** : aucun en pratique. `User::addRole('ROLE_USER')` est ignoré par FOSUserBundle et `getRoles()` ajoute toujours `ROLE_USER`.
  Tout compte qui passe l'authentification Keycloak a donc `ROLE_USER`, qu'il soit ou non dans le groupe `/cooperate`.
- **À savoir** : cette variable ne sert pas à filtrer les accès : pour réserver l'application à un groupe, il faut le faire dans Keycloak (restriction d'accès au client). Voir les constats.

#### OIDC_ROLE_ADMIN_PANEL
- **Rôle** : groupe qui donne `ROLE_ADMIN_PANEL`, nécessaire pour toute adresse `^/admin/` (`access_control`).
- **Type et valeurs** : texte exact. `.env.dist` : `/infrastructure/informatique/elefan/admin`.
- **Si absente** : plantage. Vide : jamais attribué directement (peut venir de la hiérarchie : tout rôle de gestion l'inclut).
- **Effets** : accès à l'espace d'administration et au menu correspondant. Hérité par tous les rôles `*_MANAGER`, `ROLE_USER_VIEWER` et `ROLE_ADMIN`.
- **À savoir** : si le groupe admin n'est mappé que sur ce rôle, la personne voit l'administration mais pas les fonctions de gestion.

#### OIDC_ROLE_USER_VIEWER
- **Rôle** : groupe qui donne `ROLE_USER_VIEWER` (consultation des fiches membres).
- **Type et valeurs** : texte exact. `.env.dist` : groupe admin.
- **Si absente** : plantage. Vide : jamais attribué directement.
- **Effets** : `MembershipVoter::canView` accepte `ROLE_USER_VIEWER` ; affichage des blocs d'administration protégés par ce rôle (par exemple `admin/index.html.twig`, bloc « Adhésions » sous `is_granted("ROLE_USER_VIEWER")`).
  Hérité par `ROLE_USER_MANAGER`, donc par `ROLE_ADMIN`.
- **À savoir** : en mode OIDC, c'est le seul droit qui permette de consulter une fiche membre qui n'est pas la sienne (l'édition est interdite pour tous).

#### OIDC_ROLE_USER_MANAGER
- **Rôle** : groupe qui donne `ROLE_USER_MANAGER`.
- **Type et valeurs** : texte exact. `.env.dist` : groupe admin.
- **Si absente** : plantage. Vide : jamais attribué directement.
- **Effets** : en mode OIDC, il ne donne plus la modification des fiches (`canEdit` est faux pour tous). Il garde les accès de consultation via `ROLE_USER_VIEWER`, et les écrans qui testent `is_granted("ROLE_USER_MANAGER")`.
- **À savoir** : sans OIDC, il donne tous les droits sur les membres (bloc « tout est permis » de `MembershipVoter` et `UserVoter`).

#### OIDC_ROLE_SHIFT_MANAGER
- **Rôle** : groupe qui donne `ROLE_SHIFT_MANAGER` (gestion des créneaux, du planning).
- **Type et valeurs** : texte exact. `.env.dist` : groupe admin.
- **Si absente** : plantage. Vide : jamais attribué directement.
- **Effets** : accès aux écrans de gestion des créneaux, de la semaine type et des alertes de créneaux. Vérifications `is_granted("ROLE_SHIFT_MANAGER")` et `#[IsGranted]` dans les contrôleurs concernés (non listés ici).
- **À savoir** : le droit d'administration des créneaux n'est pas touché par `OIDC_ENABLE`.

#### OIDC_ROLE_FINANCE_MANAGER
- **Rôle** : groupe qui donne `ROLE_FINANCE_MANAGER`.
- **Type et valeurs** : texte exact. `.env.dist` : groupe admin.
- **Si absente** : plantage. Vide : jamais attribué directement.
- **Effets** : accès au bloc « Finances » de l'administration (`admin/index.html.twig:140`). En mode OIDC, le contenu du bloc (adhésions et paiements HelloAsso) est masqué et ses routes sont bloquées (`/registrations`, `/helloasso`).
- **À savoir** : en mode OIDC ce rôle n'a pratiquement plus d'écran de gestion à ouvrir dans ce bloc.

#### OIDC_ROLE_PROCESS_MANAGER
- **Rôle** : groupe qui donne `ROLE_PROCESS_MANAGER` (gestion des « processus », les nouveautés).
- **Type et valeurs** : texte exact. `.env.dist` : groupe admin.
- **Si absente** : plantage. Vide : jamais attribué directement.
- **Effets** : accès aux écrans de gestion des processus et à la voteuse `ProcessUpdateVoter`.
- **À savoir** : néant de particulier.

#### OIDC_ROLE_ADMIN
- **Rôle** : groupe qui donne `ROLE_ADMIN`, qui inclut les quatre rôles de gestion.
- **Type et valeurs** : texte exact. `.env.dist` : `/infrastructure/informatique/elefan/admin`.
- **Si absente** : plantage. Vide : jamais attribué.
- **Effets** : outre la hiérarchie, `ROLE_ADMIN` donne accès au bouton « Gérer les commissions », à `switch_user` (se connecter en tant que, `security.yaml`, `role: ROLE_ADMIN`), etc.
  Dans `templates/member/_partial/roles.html.twig:9`, en mode OIDC, tous les boutons de rôle sont inertes.
- **À savoir** : `ROLE_ADMIN` permet la commutation d'utilisateur (`_login_as`) : se faire passer pour un autre membre, y compris en mode OIDC.

#### OIDC_ROLE_SUPER_ADMIN
- **Rôle** : groupe qui donne `ROLE_SUPER_ADMIN`, au-dessus de `ROLE_ADMIN`.
- **Type et valeurs** : texte exact. `.env.dist` : `/infrastructure/informatique/elefan/super_admin`.
- **Si absente** : plantage. Vide : jamais attribué.
- **Effets** : `ROLE_SUPER_ADMIN` inclut `ROLE_ADMIN`. Le groupe admin de `.env.dist` ne donne pas `ROLE_SUPER_ADMIN`. Il faut être dans le groupe `super_admin`.
  Panneau « Actions super admin » de la fiche membre (`member/show.html.twig:338`) masqué en mode OIDC.
- **À savoir** : ce groupe ne donne pas par lui-même `ROLE_ADMIN_PANEL` ou les autres : ils viennent de la hiérarchie (`ROLE_SUPER_ADMIN` → `ROLE_ADMIN` → ...), donc il suffit d'appartenir au seul groupe `super_admin`.

#### OIDC_ROLE_OAUTH_LOGIN
- **Rôle** : groupe qui donne `ROLE_OAUTH_LOGIN`, nécessaire pour les adresses `^/api/oauth/` (`security.yaml`).
- **Type et valeurs** : texte exact, ou vide pour ne jamais l'attribuer. `.env.dist` : vide.
- **Si absente** : plantage. Vide (`OIDC_ROLE_OAUTH_LOGIN=`) : valide, le rôle n'est jamais attribué par OIDC. Distinction à retenir : absent = erreur, vide = désactivé.
- **Effets** : donne accès aux routes `/api/oauth/*`. `ROLE_OAUTH_LOGIN` inclut `ROLE_USER`.
- **À savoir** : en mode OIDC, les rôles sont remis à zéro à chaque connexion : un `ROLE_OAUTH_LOGIN` ajouté à la main est perdu. Il doit donc être donné par un groupe Keycloak dès que l'API OAuth est utilisée.

#### OIDC_FORMATIONS_CLAIM
- **Rôle** : nom du claim de `userinfo` qui contient les groupes de formations.
- **Type et valeurs** : nom de clé de premier niveau (pas de notation pointée). `.env.dist` : `groups`.
- **Si absente** : plantage. Vide : liste vide, donc toutes les formations du bénéficiaire sont retirées à chaque connexion.
- **Effets** : voir la vue d'ensemble. Claim absent de `userinfo` : liste vide, même effet que vide.
- **À savoir** : il peut être identique à `OIDC_ROLES_CLAIM` et `OIDC_COMMISSIONS_CLAIM` (c'est le cas par défaut : un seul claim `groups`).

#### OIDC_FORMATIONS_MAP
- **Rôle** : table de correspondance entre les formations de l'application et les groupes Keycloak.
- **Type et valeurs** : objet JSON (chaîne), **clé = nom de la formation côté application** (champ `name` de l'entité `Formation`, comparé avec `findOneBy(['name' => ...])`), **valeur = texte du groupe côté Keycloak** (comparé avec `===` au contenu du claim).
  Exemple de `.env.dist` : `'{"Accueil magasin": "/infrastructure/informatique/elefan/formations/accueil_magasin", "Caisse": "/infrastructure/informatique/elefan/formations/caisse"}'`.
  Lecture avec `json_decode` sans l'option tableau associatif : les clés deviennent des propriétés d'objet.
  Ce code parcourt `foreach ($map as $nom => $groupe)`.
- **Si absente** : plantage (global Twig `oidc_formations_map`). Vide ou JSON invalide : `json_decode` renvoie `null`. L'erreur n'apparaît que si l'utilisateur a au moins un groupe dans le claim :
  la boucle imbriquée parcourt alors `null` (avertissement PHP `foreach() argument must be of type array|object`, exception ou simple journal selon l'environnement : non vérifié). Les formations sont de toute façon déjà retirées avant.
- **Effets** :
  - Pour chaque groupe du claim, chaque entrée de la table dont la valeur est strictement égale est retenue ; si une `Formation` de ce nom existe en base, elle est ajoutée au bénéficiaire.
  - Une formation de la table qui n'existe pas en base est ignorée sans message (aucune création).
  - Une formation attribuée dans l'application mais absente de la table est retirée à chaque connexion.
- **À savoir** :
  - Avec la table de l'exemple, un utilisateur qui a le groupe `/infrastructure/informatique/elefan/formations/caisse` reçoit la formation dont le nom est exactement `Caisse` (casse et espaces compris).
  - Entourer le JSON d'apostrophes simples dans `.env` (le JSON contient des guillemets doubles).
  - Plusieurs formations peuvent partager un même groupe.

#### OIDC_COMMISSIONS_CLAIM
- **Rôle** : nom du claim de `userinfo` qui contient les groupes de commissions.
- **Type et valeurs** : nom de clé de premier niveau. `.env.dist` : `groups`.
- **Si absente** : plantage. Vide : liste vide, toutes les commissions du bénéficiaire sont retirées à chaque connexion.
- **Effets** : même mécanisme que `OIDC_FORMATIONS_CLAIM`.
- **À savoir** : lue aussi par Twig (`twig.yaml:113`), mais non utilisée par un gabarit.

#### OIDC_COMMISSIONS_MAP
- **Rôle** : table de correspondance entre les commissions de l'application et les groupes Keycloak.
- **Type et valeurs** : objet JSON, **clé = nom de la commission côté application** (champ `name` de l'entité `Commission`), **valeur = texte du groupe côté Keycloak**.
  Exemple de `.env.dist` : `'{"foo": "/grouvernance/foo", "bar": "/grouvernance/bar"}'` (valeurs d'exemple, avec la faute « grouvernance »).
- **Si absente** : plantage. Vide ou JSON invalide : même comportement que `OIDC_FORMATIONS_MAP`.
- **Effets** : un utilisateur qui a le groupe `/grouvernance/foo` est rattaché à la `Commission` dont le nom est exactement `foo`, si elle existe. Les commissions absentes de la table sont retirées à chaque connexion, y compris les commissions ajoutées à la main.
- **À savoir** : l'écran « Gérer les commissions » (`admin_commissions`) reste affiché en mode OIDC. Les appartenances qu'il pourrait modifier à la main sont écrasées à la prochaine connexion de l'intéressé.

---
