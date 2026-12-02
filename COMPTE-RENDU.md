# Projet Leed – compte rendu

Gabriel Da Silva Peixoto - BUT3 Info - R5 Virtualisation avancée

## Ce que j'ai fait

Le but était de déployer Leed (lecteur de flux RSS en PHP + MySQL) avec Docker et docker compose. 

J'ai quatre services : `app` (Leed avec Apache et PHP, image construite avec mon Dockerfile), `db` (MariaDB), `sync` (synchro automatique des flux) et `backup` (sauvegarde de la base). Toute la configuration est dans le `.env`, avec un `.env.example` dans le dépôt.

## Mes choix

**Dockerfile en plusieurs étapes.** Une étape alpine télécharge l'archive de Leed sur GitHub avec curl, et l'image finale récupère seulement les fichiers, donc curl et tar ne sont pas dans l'image finale. J'ai pris l'archive plutôt qu'un `git clone` parce que je n'ai pas besoin de l'historique. Pour les extensions PHP, j'ai regardé ce que demandait l'installeur de Leed : mysqli et gd, plus zip pour les plugins.

**Installation automatique.** Normalement Leed s'installe avec un formulaire (`install.php`) qui écrit les infos de la base dans un fichier `constant.php`. Il fallait donc retaper des infos déjà dans le `.env`. J'ai remplacé ça par :
- un `constant.php` à moi, dans l'image, qui lit les infos de la base avec `getenv` ;
- un script `install-leed.php` lancé avant Apache : si les tables de Leed n'existent pas, il lance l'installation avec le compte admin du `.env`. Il réutilise la classe `Install` de Leed, donc les tables sont les mêmes qu'avec le formulaire.

`install.php` est supprimé de l'image puisqu'il ne sert plus.

**Volumes.** Le code vient de l'image, donc pour changer de version il suffit de changer `LEED_VERSION` et de rebuild. Seules les données sont dans des volumes : la base (`db_data`), les plugins (`leed_plugins`) et `update.json` (`leed_data`), le fichier où Leed note les mises à jour SQL déjà faites. Au début tout le site était dans un volume, et en changeant de version ce fichier était perdu : Leed rejouait toutes ses mises à jour et plantait. L'idée de mettre `update.json` dans un volume vient du projet d'un camarade.

**Modes et comportement configurable.** `APP_ENV` choisit l'étape `prod` (erreurs cachées) ou `dev` (erreurs affichées + xdebug) du Dockerfile. Pour le comportement configurable : Leed ne récupère les articles que quand on clique sur synchroniser, et sa doc conseille de lancer `php action.php` régulièrement. Le service `sync` le fait toutes les `SYNC_INTERVAL` secondes.

## Bonnes pratiques

J'ai suivi la checklist « mise en production » du cours en faisant validé par une IA a chaque étape :
- versions fixées dans le `.env`, pas de `latest` ;
- aucun mot de passe en dur, `.env` dans le `.gitignore` ;
- Apache en non-root (`www-data`), donc il écoute sur 8080 dans le conteneur, le port côté machine reste `LEED_PORT` ;
- healthchecks sur `db` et `app`, `app` attend la base et `sync` attend `app` ;
- limites CPU/mémoire, rotation des logs et `restart: unless-stopped` sur tous les services ;
- deux réseaux : la base est sur un réseau interne, sans accès à internet et sans port publié ;
- sauvegarde automatique de la base.

Par rapport au Twelve-Factor App :

| Facteur | Chez moi |
|---|---|
| I. Base de code | un seul dépôt git pour le packaging, Leed récupéré à un tag précis |
| II. Dépendances | versions et extensions déclarées dans le Dockerfile |
| III. Configuration | tout dans le `.env`, même la connexion à la base grâce à mon `constant.php` |
| IV. Services externes | la base est un service séparé, contacté par son nom `db` |
| V. Build, release, run | image construite, puis lancée avec le `.env` |
| VI. Processus | presque : seuls les plugins et `update.json` sont gardés en fichiers |
| VII. Ports | port publié choisi avec `LEED_PORT` |
| VIII. Concurrence | le web et la synchro sont deux services séparés |
| IX. Jetable | les conteneurs peuvent être supprimés et recréés sans rien perdre, les données sont dans les volumes |
| X. Parité dev/prod | même Dockerfile, seule la dernière étape change |
| XI. Logs | sortie standard, lus avec `docker compose logs` |
| XII. Processus d'admin | l'installation, la synchro et les sauvegardes sont des commandes lancées dans les conteneurs, pas des actions à la main |

## Tests

J'ai testé en partant de zéro : installation automatique, connexion admin, ajout d'un flux, synchro, sauvegarde, redémarrage sans perte de données, changement de port, passage de Leed v1.9.2 à v1.16.0, build en mode dev, et vérifié que la base n'a pas accès à internet.

## Limites

- Le compte admin n'est créé qu'une fois : changer `LEED_ADMIN_PASSWORD` ensuite ne fait rien.
- L'installation automatique dépend de la classe `Install` de Leed, elle pourrait devoir être adaptée pour une future version.
- xdebug est installé en dev mais pas configuré pour le débogage pas à pas.

## Sources

Le sujet, la checklist « mise en production » et mes notes de TP. Le dépôt de Leed (https://github.com/LeedRSS/Leed) et son code (installeur, mises à jour SQL). La doc de Docker Compose et les pages des images php et mariadb sur Docker Hub. install-php-extensions (https://github.com/mlocati/docker-php-extension-installer).

J'ai utilisé une IA, Claude (Anthropic) : pour comprendre des erreurs, relire mes fichiers, aide pour la partie sur l'installation automatique, et m'aider à rédiger le README et ce compte rendu. J'ai testé chaque modification avant de la garder.
