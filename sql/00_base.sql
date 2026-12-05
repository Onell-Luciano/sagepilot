/* ==========================================================================
   00 — Création de la base SAGE_DEMO
   Les noms logiques des fichiers sont fixés ici (SAGE_DEMO_data / _log) :
   la restauration de test les déplace avec RESTORE … WITH MOVE.
   Mode de récupération FULL : sauvegardes du journal possibles,
   donc restauration à un instant précis (point-in-time).
   ========================================================================== */
SET NOCOUNT ON;
GO

IF DB_ID(N'SAGE_DEMO') IS NULL
BEGIN
    CREATE DATABASE SAGE_DEMO
        ON PRIMARY (NAME = N'SAGE_DEMO_data', FILENAME = N'/var/opt/mssql/data/SAGE_DEMO.mdf',
                    SIZE = 64MB, FILEGROWTH = 64MB)
        LOG ON     (NAME = N'SAGE_DEMO_log',  FILENAME = N'/var/opt/mssql/data/SAGE_DEMO_log.ldf',
                    SIZE = 32MB, FILEGROWTH = 32MB)
        COLLATE French_CI_AS;

    ALTER DATABASE SAGE_DEMO SET RECOVERY FULL;
    ALTER DATABASE SAGE_DEMO SET PAGE_VERIFY CHECKSUM;
    -- Lectures cohérentes sans bloquer les écritures (versionnement de lignes)
    ALTER DATABASE SAGE_DEMO SET READ_COMMITTED_SNAPSHOT ON;
END;
GO

USE SAGE_DEMO;
GO

-- adm : procédures d'administration (signées par certificat, voir 20_securite.sql)
-- bi  : vues en étoile pour Power BI (accès lecture seule dédié)
IF SCHEMA_ID(N'adm') IS NULL EXEC (N'CREATE SCHEMA adm AUTHORIZATION dbo');
IF SCHEMA_ID(N'bi')  IS NULL EXEC (N'CREATE SCHEMA bi AUTHORIZATION dbo');
GO
