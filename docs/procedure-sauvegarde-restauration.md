# Procédure de sauvegarde et de restauration — SAGE_DEMO

> **Objet** : garantir qu'on peut remettre la base de gestion commerciale en service après un incident (panne disque, erreur de manipulation, corruption, rançongiciel), dans un délai et avec une perte de données connus.
> **Public** : administrateur de la base. **Dernière vérification** : test de restauration réel, RTO mesuré ci-dessous.

## 1. Stratégie

| Sauvegarde | Fréquence | Commande | Rôle |
|---|---|---|---|
| Complète (FULL) | tous les jours à 02:00 | `BACKUP DATABASE … WITH CHECKSUM` | point de départ de toute restauration |
| Différentielle (DIFF) | à la demande (ou toutes les 6 h si l'activité augmente) | `… WITH DIFFERENTIAL, CHECKSUM` | raccourcit la restauration : FULL + dernière DIFF |
| Journal (LOG) | toutes les heures | `BACKUP LOG … WITH CHECKSUM` | restauration à un instant précis (point-in-time) |

Chaque sauvegarde est suivie d'un `RESTORE VERIFYONLY … WITH CHECKSUM` : le fichier est complet et lisible. La base est en **mode de récupération FULL**, sinon les sauvegardes du journal sont impossibles.

**Engagements qui en découlent :**

- **RPO** (perte de données maximale) : **1 heure**, soit l'intervalle entre deux sauvegardes du journal.
- **RTO** (délai de remise en service) : **3,6 s mesurées** pour la restauration + contrôle d'intégrité de la base de démonstration (20 Mo). Sur une vraie base Sage de plusieurs Go, refaire la mesure : c'est le but du test mensuel (§ 4).

**Limites de l'édition Express, et comment on les contourne :**

| Limite | Conséquence | Réponse |
|---|---|---|
| Pas de SQL Server Agent | rien ne planifie les sauvegardes | conteneur `planificateur` (Docker) ou Planificateur de tâches Windows + `sqlcmd` ([planification-windows](planification-windows.md)) |
| Pas de compression de sauvegarde | fichiers aussi gros que les données | prévoir l'espace disque ; compresser hors SQL Server si besoin (7-Zip) |
| 10 Go maximum par base | la base finit par atteindre la limite | suivi du % de la limite dans Admin & santé ; archivage ou passage en Standard |

## 2. Où sont les sauvegardes

- Conteneur `db`, dossier `/var/opt/mssql/backup/` (volume Docker `mssql-data`).
- Nommage : `SAGE_DEMO_<TYPE>_<AAAAMMJJ_HHMMSS>.bak` (ou `.trn` pour le journal).
- Historique : `msdb.dbo.backupset` (source de vérité de SQL Server) et `dbo.SP_SAUVEGARDE` (qui l'a lancée, résultat de la vérification).

**Règle 3-2-1** : en production, copier chaque nuit le dossier de sauvegarde **hors du serveur** (NAS, autre site, stockage objet), dont une copie non modifiable. Une sauvegarde sur le même disque que la base ne protège ni d'une panne disque ni d'un rançongiciel.

## 3. Lancer une sauvegarde manuelle

**Depuis l'application** : *Admin & santé BDD* → *Sauvegardes* → *Complète*, *Différentielle* ou *Journal*. Le résultat (durée, taille, vérification) s'affiche et l'action est inscrite au journal d'administration.

**En ligne de commande** :

```bash
docker compose exec app php bin/sagepilot sauvegarde FULL     # ou DIFF, LOG
```

**En T-SQL** (compte `sagepilot_admin`) :

```sql
EXEC adm.sp_Sauvegarder @Type = 'FULL', @Origine = 'MANUELLE', @Utilisateur = N'votre.login';
```

Avant une opération risquée (mise à jour de Sage, import massif, script de correction), **toujours** faire une sauvegarde complète juste avant.

## 4. Test de restauration (tous les mois, et après tout changement d'infrastructure)

Une sauvegarde qui n'a jamais été restaurée n'est qu'une hypothèse.

1. *Admin & santé BDD* → *Restauration testée* → **Tester la restauration dans SAGE_DEMO_TEST**.
2. SagePilot restaure la dernière sauvegarde complète vérifiée dans une base **séparée** (`SAGE_DEMO_TEST`) : la production n'est jamais touchée.
3. Il lance `DBCC CHECKDB` (intégrité physique et logique), compte les documents et les lignes, et enregistre le **temps total = RTO observé**.
4. Vérifier que le résultat est *CHECKDB OK* et que le nombre de lignes est cohérent avec la production.

Équivalent en ligne de commande : `docker compose exec app php bin/sagepilot restauration-test`

Dernier résultat mesuré : restauration 2,6 s, total avec CHECKDB **3,6 s**, 27 491 lignes de documents, CHECKDB sans erreur.

## 5. Restaurer la production après un incident

> ⚠ Restaurer remplace la base. Prévenir les utilisateurs, arrêter l'application, et noter l'heure de l'incident.

### 5.1 Arrêter les écritures

```bash
docker compose stop app planificateur
```

### 5.2 Sauvegarder la fin du journal (tail-log)

Si la base est encore accessible, on sauve les transactions faites depuis la dernière sauvegarde du journal : c'est ce qui permet de ne **rien** perdre.

```sql
BACKUP LOG SAGE_DEMO TO DISK = N'/var/opt/mssql/backup/SAGE_DEMO_TAIL.trn'
    WITH NORECOVERY, CHECKSUM, NO_TRUNCATE;   -- la base passe en état RESTORING
```

### 5.3 Identifier la chaîne de sauvegardes

```sql
SELECT b.type, b.backup_finish_date, f.physical_device_name, b.first_lsn, b.last_lsn
FROM msdb.dbo.backupset b
JOIN msdb.dbo.backupmediafamily f ON f.media_set_id = b.media_set_id
WHERE b.database_name = N'SAGE_DEMO'
ORDER BY b.backup_finish_date;
```

Il faut : la dernière **FULL**, la dernière **DIFF** postérieure (s'il y en a une), puis **tous les LOG** postérieurs dans l'ordre, sans trou de LSN.

### 5.4 Restaurer, dans l'ordre, sans remettre en service avant la fin

```sql
RESTORE DATABASE SAGE_DEMO FROM DISK = N'/var/opt/mssql/backup/SAGE_DEMO_FULL_….bak'
    WITH NORECOVERY, REPLACE, CHECKSUM;
RESTORE DATABASE SAGE_DEMO FROM DISK = N'/var/opt/mssql/backup/SAGE_DEMO_DIFF_….bak'
    WITH NORECOVERY, CHECKSUM;                      -- si une DIFF existe
RESTORE LOG SAGE_DEMO FROM DISK = N'/var/opt/mssql/backup/SAGE_DEMO_LOG_….trn'
    WITH NORECOVERY, CHECKSUM;                      -- un RESTORE LOG par fichier, dans l'ordre
RESTORE LOG SAGE_DEMO FROM DISK = N'/var/opt/mssql/backup/SAGE_DEMO_TAIL.trn'
    WITH RECOVERY;                                  -- le dernier fichier remet la base en ligne
```

**Restauration à un instant précis** (ex. une suppression erronée à 14:32) : sur le dernier `RESTORE LOG`, ajouter `STOPAT = '2026-12-04T14:31:00'` puis `WITH RECOVERY`.

### 5.5 Contrôler et remettre en service

```sql
DBCC CHECKDB (N'SAGE_DEMO') WITH NO_INFOMSGS;
```

Puis rejouer la sécurité : la restauration remet les procédures `adm` avec leurs signatures, mais les logins du serveur doivent correspondre.

```bash
docker compose run --rm db-init          # rejoue vues, procédures, signatures, comptes
docker compose start app planificateur
```

Vérifier dans l'application : connexion, tableau de bord, *Admin & santé* (statut des sauvegardes). Faire immédiatement une **nouvelle sauvegarde complète** : la chaîne de journaux repart de zéro.

### 5.6 Après l'incident

- Inscrire l'incident au helpdesk (catégorie *Gestion commerciale*) : cause, heure, données perdues, durée réelle.
- Comparer la durée réelle au RTO mesuré : si l'écart est important, ajuster la stratégie (DIFF plus fréquentes, matériel).

## 6. Contrôles quotidiens (2 minutes)

- *Admin & santé BDD* : carte **Dernière sauvegarde complète** au vert (< 24 h). Sinon, une alerte e-mail est déjà partie aux administrateurs.
- *Tâches planifiées* : aucune tâche en échec.
- *Limite Express* : sous 80 %.
