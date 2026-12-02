# Leed avec Docker

Déploiement de [Leed](https://github.com/LeedRSS/Leed) (agrégateur de flux RSS) avec Docker Compose. Le code de Leed n'est pas dans ce dépôt : il est téléchargé pendant le build, à la version choisie dans le `.env`.

| Service | Rôle |
|---|---|
| `app` | Leed (Apache + PHP), image construite avec `app/Dockerfile` |
| `db` | Base MariaDB |
| `sync` | Synchronise les flux toutes les `SYNC_INTERVAL` secondes |
| `backup` | Sauvegarde la base dans `./backups` |

## Lancer le projet (configuration minimale)

Il faut Docker avec Docker Compose et un port libre (8080 par défaut).

```bash
cp .env.example .env
# changer au minimum DB_PASSWORD, DB_ROOT_PASSWORD et LEED_ADMIN_PASSWORD
docker compose up -d --build
```

Ouvrir http://localhost:8080 et se connecter avec `LEED_ADMIN_LOGIN` / `LEED_ADMIN_PASSWORD`. Il n'y a pas de page d'installation : au premier lancement, Leed est installé tout seul à partir du `.env`.

## Variables du `.env`

Toute la configuration est dans le `.env`.

| Variable | Rôle | Défaut |
|---|---|---|
| `APP_ENV` | `prod` ou `dev` | `prod` |
| `PHP_VERSION` / `LEED_VERSION` / `MARIADB_VERSION` | Versions utilisées | `8.2` / `v1.9.2` / `11.4` |
| `LEED_PORT` | Port de la machine pour accéder à Leed | `8080` |
| `LEED_ADMIN_LOGIN` / `LEED_ADMIN_PASSWORD` | Compte admin, créé au premier lancement | `admin` / à changer |
| `SYNC_INTERVAL` | Secondes entre deux synchros des flux | `3600` |
| `DB_NAME` / `DB_USER` / `DB_PASSWORD` | Base et utilisateur de Leed | `leed` / `leed` / à changer |
| `DB_ROOT_PASSWORD` | Mot de passe root de MariaDB | à changer |
| `DB_PREFIX` | Préfixe des tables | `leed_` |
| `BACKUP_INTERVAL` / `BACKUP_RETENTION_DAYS` | Fréquence des sauvegardes (s) et durée de conservation (jours) | `86400` / `7` |

## Modifications possibles

Après une modification du `.env`, relancer avec `docker compose up -d` (ajouter `--build` pour une version ou le mode).

- **Port** : `LEED_PORT=9000`, Leed est alors sur http://localhost:9000.
- **Version de Leed** : `LEED_VERSION=v1.16.0` (un tag GitHub de Leed, avec le `v`) puis `--build`. Les données sont gardées et Leed fait ses mises à jour SQL tout seul.
- **Mode dev** : `APP_ENV=dev` puis `--build`. Les erreurs PHP s'affichent et xdebug est installé.
- **Synchro des flux** : `SYNC_INTERVAL=300` pour toutes les 5 minutes (`docker compose logs -f sync` pour la voir).
- **Compte admin** : il n'est créé qu'une fois, ensuite le mot de passe se change dans les réglages de Leed.
- **Identifiants de la base** : pris en compte seulement sur une base neuve (`docker compose down -v`, ⚠️ efface les données).

## Données et sauvegardes

| Volume | Contenu |
|---|---|
| `db_data` | La base (flux, articles, comptes) |
| `leed_plugins` | Les plugins installés |
| `leed_data` | `update.json`, la liste des mises à jour SQL déjà faites |

Restaurer une sauvegarde :
```bash
gunzip -c backups/leed-AAAA-MM-JJ_HH-MM.sql.gz | docker compose exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"'
```

## Commandes utiles

```bash
docker compose ps            # état des services
docker compose logs -f app   # logs de Leed
docker compose down          # arrêter (les données restent)
docker compose down -v       # arrêter et supprimer les données
```
