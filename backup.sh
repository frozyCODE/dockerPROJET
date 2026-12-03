#!/bin/sh
# sauvegarde de la bdd toutes les BACKUP_INTERVAL secondes dans /backups
# et suppression des sauvegardes de plus de BACKUP_RETENTION_DAYS jours

while true; do
    fichier=/backups/leed-$(date +%F_%H-%M).sql.gz

    if mariadb-dump -h db -u "$DB_USER" --single-transaction "$DB_NAME" | gzip > "$fichier"; then
        echo "[backup] $fichier"
    else
        echo "[backup] echec"
        rm -f "$fichier"
    fi

    find /backups -name 'leed-*.sql.gz' -mtime +"$BACKUP_RETENTION_DAYS" -delete
    sleep "$BACKUP_INTERVAL"
done
