/* ==========================================================================
   20 — Sécurité : comptes SQL à droits minimaux et signature de code
   Rejouable : exécuté à chaque démarrage (re-signe les procédures adm).
   Les mots de passe viennent du fichier .env via des variables sqlcmd.

   Trois comptes, trois périmètres :
     sagepilot_app    EXECUTE sur le schéma dbo, et rien d'autre :
                      aucune lecture directe des tables (DENY explicite).
     sagepilot_admin  idem + EXECUTE sur le schéma adm (administration).
     sagepilot_bi     SELECT sur le schéma bi (vues Power BI) uniquement.

   Les procédures adm ont besoin de droits serveur (BACKUP, RESTORE, DMV,
   msdb). Elles sont signées par un certificat : un login créé à partir du
   même certificat dans master porte ces droits, et seul le code signé en
   bénéficie. Aucun compte humain ou applicatif n'est sysadmin.
   ========================================================================== */
SET NOCOUNT ON;
USE master;
GO

/* --- Logins (mot de passe resynchronisé avec .env à chaque démarrage) ---- */
IF SUSER_ID(N'sagepilot_app') IS NULL
    CREATE LOGIN sagepilot_app WITH PASSWORD = N'$(APP_PASSWORD)', DEFAULT_DATABASE = SAGE_DEMO, CHECK_POLICY = ON;
ELSE
    ALTER LOGIN sagepilot_app WITH PASSWORD = N'$(APP_PASSWORD)';

IF SUSER_ID(N'sagepilot_admin') IS NULL
    CREATE LOGIN sagepilot_admin WITH PASSWORD = N'$(ADMIN_PASSWORD)', DEFAULT_DATABASE = SAGE_DEMO, CHECK_POLICY = ON;
ELSE
    ALTER LOGIN sagepilot_admin WITH PASSWORD = N'$(ADMIN_PASSWORD)';

IF SUSER_ID(N'sagepilot_bi') IS NULL
    CREATE LOGIN sagepilot_bi WITH PASSWORD = N'$(BI_PASSWORD)', DEFAULT_DATABASE = SAGE_DEMO, CHECK_POLICY = ON;
ELSE
    ALTER LOGIN sagepilot_bi WITH PASSWORD = N'$(BI_PASSWORD)';
GO

USE SAGE_DEMO;
GO

/* --- Utilisateurs et rôles de base de données --------------------------- */
IF USER_ID(N'sagepilot_app')   IS NULL CREATE USER sagepilot_app   FOR LOGIN sagepilot_app;
IF USER_ID(N'sagepilot_admin') IS NULL CREATE USER sagepilot_admin FOR LOGIN sagepilot_admin;
IF USER_ID(N'sagepilot_bi')    IS NULL CREATE USER sagepilot_bi    FOR LOGIN sagepilot_bi;

IF DATABASE_PRINCIPAL_ID(N'rl_sagepilot_app')   IS NULL CREATE ROLE rl_sagepilot_app;
IF DATABASE_PRINCIPAL_ID(N'rl_sagepilot_admin') IS NULL CREATE ROLE rl_sagepilot_admin;
IF DATABASE_PRINCIPAL_ID(N'rl_sagepilot_bi')    IS NULL CREATE ROLE rl_sagepilot_bi;

-- EXECUTE seulement : les procédures accèdent aux tables par chaînage de propriété (même propriétaire dbo)
GRANT EXECUTE ON SCHEMA::dbo TO rl_sagepilot_app;
DENY SELECT, INSERT, UPDATE, DELETE, ALTER ON SCHEMA::dbo TO rl_sagepilot_app;   -- défense en profondeur, explicite

GRANT EXECUTE ON SCHEMA::dbo TO rl_sagepilot_admin;
GRANT EXECUTE ON SCHEMA::adm TO rl_sagepilot_admin;
-- Pas de DENY ALTER ici : un DENY sur l'appelant l'emporte sur les droits apportés par la
-- signature, et bloquerait ALTER INDEX / UPDATE STATISTICS dans les procédures signées.
REVOKE ALTER ON SCHEMA::dbo FROM rl_sagepilot_admin;   -- rejouable : retire un éventuel DENY ALTER antérieur
REVOKE ALTER ON SCHEMA::adm FROM rl_sagepilot_admin;
DENY SELECT, INSERT, UPDATE, DELETE ON SCHEMA::dbo TO rl_sagepilot_admin;
DENY SELECT, INSERT, UPDATE, DELETE ON SCHEMA::adm TO rl_sagepilot_admin;

GRANT SELECT ON SCHEMA::bi TO rl_sagepilot_bi;

IF IS_ROLEMEMBER(N'rl_sagepilot_app', N'sagepilot_app') = 0     ALTER ROLE rl_sagepilot_app ADD MEMBER sagepilot_app;
IF IS_ROLEMEMBER(N'rl_sagepilot_admin', N'sagepilot_admin') = 0 ALTER ROLE rl_sagepilot_admin ADD MEMBER sagepilot_admin;
IF IS_ROLEMEMBER(N'rl_sagepilot_bi', N'sagepilot_bi') = 0       ALTER ROLE rl_sagepilot_bi ADD MEMBER sagepilot_bi;
GO

/* --- Certificat de signature --------------------------------------------- */
IF CERT_ID(N'cert_SagePilotAdmin') IS NULL
    CREATE CERTIFICATE cert_SagePilotAdmin
        ENCRYPTION BY PASSWORD = N'$(CERT_PASSWORD)'
        WITH SUBJECT = N'SagePilot — signature des procédures d''administration', EXPIRY_DATE = '20361231';
GO

/* Copie de la clé publique dans master (même empreinte), puis un login
   associé au certificat : il porte les droits serveur. Si la base a été
   recréée, le certificat a changé : on remplace la copie de master. */
DECLARE @Empreinte VARBINARY(32) = (SELECT thumbprint FROM sys.certificates WHERE name = N'cert_SagePilotAdmin');
DECLARE @Public VARBINARY(MAX) = CERTENCODED(CERT_ID(N'cert_SagePilotAdmin'));
DECLARE @Sql NVARCHAR(MAX);

IF EXISTS (SELECT 1 FROM master.sys.certificates WHERE name = N'cert_SagePilotAdmin' AND thumbprint <> @Empreinte)
BEGIN
    EXEC (N'USE msdb; IF USER_ID(N''us_cert_SagePilotAdmin'') IS NOT NULL DROP USER us_cert_SagePilotAdmin;');
    EXEC (N'USE master; IF USER_ID(N''us_cert_SagePilotAdmin'') IS NOT NULL DROP USER us_cert_SagePilotAdmin;
                        IF SUSER_ID(N''lg_cert_SagePilotAdmin'') IS NOT NULL DROP LOGIN lg_cert_SagePilotAdmin;
                        DROP CERTIFICATE cert_SagePilotAdmin;');
END;

IF NOT EXISTS (SELECT 1 FROM master.sys.certificates WHERE name = N'cert_SagePilotAdmin')
BEGIN
    SET @Sql = N'USE master; CREATE CERTIFICATE cert_SagePilotAdmin FROM BINARY = ' + CONVERT(NVARCHAR(MAX), @Public, 1) + N';';
    EXEC (@Sql);
END;
GO

USE master;
GO
IF SUSER_ID(N'lg_cert_SagePilotAdmin') IS NULL
    CREATE LOGIN lg_cert_SagePilotAdmin FROM CERTIFICATE cert_SagePilotAdmin;
GRANT VIEW SERVER STATE TO lg_cert_SagePilotAdmin;          -- DMV : requêtes coûteuses, sessions, uptime
GRANT ALTER ANY DATABASE TO lg_cert_SagePilotAdmin;         -- remplacer / passer en SINGLE_USER la copie SAGE_DEMO_TEST
-- RESTORE vers SAGE_DEMO_TEST et RESTORE VERIFYONLY
IF IS_SRVROLEMEMBER(N'dbcreator', N'lg_cert_SagePilotAdmin') = 0
    ALTER SERVER ROLE dbcreator ADD MEMBER lg_cert_SagePilotAdmin;
-- RESTORE VERIFYONLY / HEADERONLY vérifient CREATE DATABASE au niveau de la base master :
-- le rôle serveur ne suffit pas, il faut un utilisateur dans master avec ce droit précis.
IF USER_ID(N'us_cert_SagePilotAdmin') IS NULL
    CREATE USER us_cert_SagePilotAdmin FOR LOGIN lg_cert_SagePilotAdmin;
GRANT CREATE DATABASE TO us_cert_SagePilotAdmin;
GO

/* msdb : lecture de l'historique des sauvegardes seulement */
USE msdb;
GO
IF USER_ID(N'us_cert_SagePilotAdmin') IS NULL
    CREATE USER us_cert_SagePilotAdmin FOR LOGIN lg_cert_SagePilotAdmin;
GRANT SELECT ON dbo.backupset TO us_cert_SagePilotAdmin;
GRANT SELECT ON dbo.backupmediafamily TO us_cert_SagePilotAdmin;
GO

USE SAGE_DEMO;
GO
IF USER_ID(N'us_cert_SagePilotAdmin') IS NULL
    CREATE USER us_cert_SagePilotAdmin FROM CERTIFICATE cert_SagePilotAdmin;
/* db_owner, et seulement pour le code signé : BACKUP, ALTER INDEX en SQL dynamique, DMV de la base.
   Surtout, DBCC CHECKDB exige db_owner sur la base contrôlée. La copie restaurée
   SAGE_DEMO_TEST contient ce même utilisateur (c'est une copie de SAGE_DEMO) : le code
   signé y est donc aussi db_owner, sans aucun droit permanent pour un compte humain. */
IF IS_ROLEMEMBER(N'db_owner', N'us_cert_SagePilotAdmin') = 0
    ALTER ROLE db_owner ADD MEMBER us_cert_SagePilotAdmin;
GO

/* --- Signature de chaque procédure du schéma adm ------------------------- */
DECLARE @Proc NVARCHAR(300), @Sql NVARCHAR(MAX);
DECLARE p CURSOR LOCAL FAST_FORWARD FOR
    SELECT QUOTENAME(SCHEMA_NAME(o.schema_id)) + N'.' + QUOTENAME(o.name)
    FROM sys.objects o WHERE o.type = 'P' AND SCHEMA_NAME(o.schema_id) = N'adm';
OPEN p;
FETCH NEXT FROM p INTO @Proc;
WHILE @@FETCH_STATUS = 0
BEGIN
    IF NOT EXISTS (SELECT 1 FROM sys.crypt_properties cp
                   JOIN sys.certificates c ON c.thumbprint = cp.thumbprint AND c.name = N'cert_SagePilotAdmin'
                   WHERE cp.major_id = OBJECT_ID(@Proc))
    BEGIN
        SET @Sql = N'ADD SIGNATURE TO ' + @Proc + N' BY CERTIFICATE cert_SagePilotAdmin WITH PASSWORD = N''$(CERT_PASSWORD)'';';
        EXEC (@Sql);
    END;
    FETCH NEXT FROM p INTO @Proc;
END;
CLOSE p; DEALLOCATE p;

SELECT o.name AS ProcedureSignee
FROM sys.crypt_properties cp JOIN sys.objects o ON o.object_id = cp.major_id
ORDER BY o.name;
GO
