# Planifier les sauvegardes sous Windows (SQL Server Express)

L'édition **Express n'a pas de SQL Server Agent** : aucun travail planifié n'est possible dans SQL Server lui-même. Dans SagePilot sous Docker, c'est le conteneur `planificateur` qui tient ce rôle (`bin/sagepilot planificateur`, tâches suivies dans `SP_TACHE`). Sur un serveur Windows, comme c'est souvent le cas avec Sage 100, on utilise le **Planificateur de tâches** et **sqlcmd**.

## 1. Script de sauvegarde

Enregistrer `C:\SagePilot\sauvegarde-sage.cmd` :

```bat
@echo off
REM Sauvegarde vérifiée de SAGE_DEMO. Usage : sauvegarde-sage.cmd FULL|DIFF|LOG
setlocal
set TYPE=%1
if "%TYPE%"=="" set TYPE=FULL
set LOG=C:\SagePilot\logs\sauvegarde_%DATE:~6,4%%DATE:~3,2%%DATE:~0,2%.log

REM -E : authentification Windows (compte de service dédié, membre du rôle autorisé)
REM -b : code de retour non nul en cas d'erreur, pour que la tâche soit marquée en échec
sqlcmd -S .\SQLEXPRESS -E -b -d SAGE_DEMO ^
  -Q "EXEC adm.sp_Sauvegarder @Type = '%TYPE%', @Origine = 'PLANIFIEE', @Utilisateur = N'tache-windows';" ^
  >> "%LOG%" 2>&1

if errorlevel 1 (
  echo [%DATE% %TIME%] ECHEC sauvegarde %TYPE% >> "%LOG%"
  exit /b 1
)
echo [%DATE% %TIME%] OK sauvegarde %TYPE% >> "%LOG%"
exit /b 0
```

Le compte de service Windows doit être déclaré dans la base et membre du rôle d'administration, sans autre droit :

```sql
CREATE LOGIN [DOMAINE\svc-sagepilot] FROM WINDOWS;
USE SAGE_DEMO;
CREATE USER [DOMAINE\svc-sagepilot] FOR LOGIN [DOMAINE\svc-sagepilot];
ALTER ROLE rl_sagepilot_admin ADD MEMBER [DOMAINE\svc-sagepilot];
```

La procédure `adm.sp_Sauvegarder` fait elle-même `BACKUP … WITH CHECKSUM` puis `RESTORE VERIFYONLY`, et trace le résultat dans `SP_SAUVEGARDE`. Le script Windows ne fait que la déclencher.

## 2. Création des tâches (PowerShell administrateur)

```powershell
$compte = "DOMAINE\svc-sagepilot"   # compte de service, jamais un compte personnel

$action = New-ScheduledTaskAction -Execute "C:\SagePilot\sauvegarde-sage.cmd" -Argument "FULL"
$declencheur = New-ScheduledTaskTrigger -Daily -At 02:00
Register-ScheduledTask -TaskName "SagePilot - Sauvegarde complète" -Action $action -Trigger $declencheur `
  -User $compte -Password (Read-Host "Mot de passe") -RunLevel Highest

$action = New-ScheduledTaskAction -Execute "C:\SagePilot\sauvegarde-sage.cmd" -Argument "LOG"
$declencheur = New-ScheduledTaskTrigger -Once -At 00:15 -RepetitionInterval (New-TimeSpan -Hours 1)
Register-ScheduledTask -TaskName "SagePilot - Sauvegarde du journal" -Action $action -Trigger $declencheur `
  -User $compte -Password (Read-Host "Mot de passe") -RunLevel Highest
```

Même principe pour la maintenance des index (`EXEC adm.sp_MaintenanceIndex @Utilisateur = N'tache-windows'`, le dimanche à 03:00) et pour le rapport CFO (`php bin\sagepilot rapport-cfo --envoyer`, le 1er du mois).

## 3. Surveiller que ça tourne

Une tâche planifiée peut échouer en silence : compte expiré, disque plein, serveur redémarré. Trois garde-fous :

1. Le code de retour de `sqlcmd -b` marque la tâche en échec dans le Planificateur.
2. SagePilot affiche l'âge de la dernière sauvegarde complète et passe en **rouge au-delà de 24 h** (*Admin & santé BDD*).
3. La tâche `ALERTE_SAUVEGARDE` envoie un e-mail aux administrateurs si aucune sauvegarde complète récente n'existe.

## 4. Copie hors serveur

Ajouter une étape `robocopy` vers un partage réseau ou un NAS après la sauvegarde complète :

```bat
robocopy "C:\SQLBackup" "\\nas\sauvegardes\SAGE_DEMO" *.bak *.trn /MAXAGE:2 /R:2 /W:30 /NP /LOG+:C:\SagePilot\logs\copie.log
```
