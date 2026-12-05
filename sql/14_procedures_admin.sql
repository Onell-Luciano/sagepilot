/* ==========================================================================
   14 — Administration et santé de la base (schéma adm)
   Ces procédures ont besoin de droits serveur (BACKUP, RESTORE, DMV,
   msdb…) que le compte de l'application n'a pas. Plutôt que de lui donner
   ces droits, ou d'utiliser TRUSTWORTHY ON, on SIGNE chaque procédure avec
   un certificat (20_securite.sql) : les droits sont portés par le code
   signé, pas par l'utilisateur. Modifier une procédure supprime sa
   signature, il faut la re-signer (fait à chaque démarrage).
   ========================================================================== */
SET NOCOUNT ON;
USE SAGE_DEMO;
GO

/* Informations sur l'instance */
CREATE OR ALTER PROCEDURE adm.sp_Infos
AS
BEGIN
    SET NOCOUNT ON;
    SELECT CAST(SERVERPROPERTY('ProductVersion') AS NVARCHAR(50))     AS Version,
           CAST(SERVERPROPERTY('ProductLevel') AS NVARCHAR(50))       AS Niveau,
           CAST(SERVERPROPERTY('ProductUpdateLevel') AS NVARCHAR(50)) AS MiseAJour,
           CAST(SERVERPROPERTY('Edition') AS NVARCHAR(100))           AS Edition,
           CAST(SERVERPROPERTY('EngineEdition') AS INT)               AS EngineEdition,  -- 4 = Express
           @@SERVERNAME                                               AS Serveur,
           (SELECT sqlserver_start_time FROM sys.dm_os_sys_info)      AS DemarreLe,
           DATEDIFF(MINUTE, (SELECT sqlserver_start_time FROM sys.dm_os_sys_info), SYSDATETIME()) AS UptimeMinutes,
           d.compatibility_level                                      AS NiveauCompatibilite,
           d.recovery_model_desc                                      AS ModeRecuperation,
           d.collation_name                                           AS Classement,
           d.is_read_committed_snapshot_on                            AS RCSI,
           d.page_verify_option_desc                                  AS VerificationPages
    FROM sys.databases d WHERE d.name = N'SAGE_DEMO';
END;
GO

/* Historique des sauvegardes (source de vérité : msdb) */
CREATE OR ALTER PROCEDURE adm.sp_EtatSauvegardes @Top INT = 30
AS
BEGIN
    SET NOCOUNT ON;
    SELECT TOP (@Top)
           b.backup_set_id,
           CASE b.type WHEN 'D' THEN 'FULL' WHEN 'I' THEN 'DIFF' WHEN 'L' THEN 'LOG' ELSE b.type END AS TypeSauvegarde,
           b.backup_start_date, b.backup_finish_date,
           DATEDIFF(MILLISECOND, b.backup_start_date, b.backup_finish_date) AS DureeMs,
           CAST(b.backup_size / 1048576.0 AS DECIMAL(18, 2))            AS TailleMo,
           b.has_backup_checksums, b.is_damaged, b.is_copy_only,
           b.first_lsn, b.last_lsn,
           f.physical_device_name                                      AS Fichier,
           b.user_name                                                 AS Utilisateur
    FROM msdb.dbo.backupset b
    JOIN msdb.dbo.backupmediafamily f ON f.media_set_id = b.media_set_id
    WHERE b.database_name = N'SAGE_DEMO'
    ORDER BY b.backup_finish_date DESC;
END;
GO

/* Synthèse : âge de la dernière sauvegarde de chaque type, et alerte */
CREATE OR ALTER PROCEDURE adm.sp_SyntheseSauvegardes
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @Seuil INT = ISNULL((SELECT TRY_CAST(PA_Valeur AS INT) FROM dbo.SP_PARAMETRE WHERE PA_Cle = 'SAUVEGARDE_ALERTE_H'), 24);

    WITH Derniere AS (
        SELECT b.type, MAX(b.backup_finish_date) AS Fin
        FROM msdb.dbo.backupset b WHERE b.database_name = N'SAGE_DEMO' GROUP BY b.type
    )
    SELECT (SELECT Fin FROM Derniere WHERE type = 'D')                               AS DerniereFull,
           (SELECT Fin FROM Derniere WHERE type = 'I')                               AS DerniereDiff,
           (SELECT Fin FROM Derniere WHERE type = 'L')                               AS DerniereLog,
           DATEDIFF(MINUTE, (SELECT Fin FROM Derniere WHERE type = 'D'), GETDATE()) / 60.0 AS AgeFullHeures,
           DATEDIFF(MINUTE, (SELECT Fin FROM Derniere WHERE type = 'L'), GETDATE()) / 60.0 AS AgeLogHeures,
           @Seuil                                                                    AS SeuilHeures,
           CASE WHEN (SELECT Fin FROM Derniere WHERE type = 'D') IS NULL THEN 'AUCUNE'
                WHEN DATEDIFF(MINUTE, (SELECT Fin FROM Derniere WHERE type = 'D'), GETDATE()) > @Seuil * 60 THEN 'ALERTE'
                ELSE 'OK' END                                                        AS Statut,
           (SELECT recovery_model_desc FROM sys.databases WHERE name = N'SAGE_DEMO') AS ModeRecuperation,
           (SELECT TOP (1) TR_DureeTotaleMs FROM dbo.SP_TEST_RESTAURATION WHERE TR_CheckDbOk = 1 ORDER BY TR_Debut DESC) AS DernierRtoMs,
           (SELECT TOP (1) TR_Debut FROM dbo.SP_TEST_RESTAURATION WHERE TR_CheckDbOk = 1 ORDER BY TR_Debut DESC) AS DernierTestRestauration;
END;
GO

/* --------------------------------------------------------------------------
   Sauvegarde vérifiée : BACKUP … WITH CHECKSUM (contrôle de chaque page
   lue), puis RESTORE VERIFYONLY (le fichier est complet et lisible).
   Pas de COMPRESSION : non disponible en édition Express.
   -------------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE adm.sp_Sauvegarder
    @Type VARCHAR(4) = 'FULL', @Origine VARCHAR(10) = 'MANUELLE', @Utilisateur NVARCHAR(128)
AS
BEGIN
    SET NOCOUNT ON;
    IF @Type NOT IN ('FULL', 'DIFF', 'LOG') THROW 50601, N'Type de sauvegarde inconnu (FULL, DIFF ou LOG).', 1;

    DECLARE @Fichier NVARCHAR(260) = CONCAT(N'/var/opt/mssql/backup/SAGE_DEMO_', @Type, N'_',
                                            FORMAT(SYSDATETIME(), 'yyyyMMdd_HHmmss'),
                                            CASE WHEN @Type = 'LOG' THEN N'.trn' ELSE N'.bak' END);
    DECLARE @Nom NVARCHAR(128) = CONCAT(N'SagePilot ', @Type, N' ', FORMAT(SYSDATETIME(), 'yyyy-MM-dd HH:mm'));
    DECLARE @Debut DATETIME2(3) = SYSDATETIME(), @Id INT;

    INSERT INTO dbo.SP_SAUVEGARDE (SV_Type, SV_Fichier, SV_Debut, SV_Origine, SV_Utilisateur)
    VALUES (@Type, @Fichier, @Debut, @Origine, @Utilisateur);
    SET @Id = SCOPE_IDENTITY();

    BEGIN TRY
        IF @Type = 'FULL'
            BACKUP DATABASE SAGE_DEMO TO DISK = @Fichier WITH CHECKSUM, INIT, FORMAT, NAME = @Nom;
        ELSE IF @Type = 'DIFF'
            BACKUP DATABASE SAGE_DEMO TO DISK = @Fichier WITH DIFFERENTIAL, CHECKSUM, INIT, FORMAT, NAME = @Nom;
        ELSE
            BACKUP LOG SAGE_DEMO TO DISK = @Fichier WITH CHECKSUM, INIT, FORMAT, NAME = @Nom;

        RESTORE VERIFYONLY FROM DISK = @Fichier WITH CHECKSUM;

        UPDATE dbo.SP_SAUVEGARDE
        SET SV_Fin = SYSDATETIME(),
            SV_DureeMs = DATEDIFF(MILLISECOND, @Debut, SYSDATETIME()),
            SV_TailleOctets = (SELECT TOP (1) b.backup_size FROM msdb.dbo.backupset b
                               JOIN msdb.dbo.backupmediafamily f ON f.media_set_id = b.media_set_id
                               WHERE f.physical_device_name = @Fichier ORDER BY b.backup_finish_date DESC),
            SV_VerifOk = 1,
            SV_Message = N'Sauvegarde terminée et vérifiée (CHECKSUM + RESTORE VERIFYONLY).'
        WHERE SV_Id = @Id;
    END TRY
    BEGIN CATCH
        UPDATE dbo.SP_SAUVEGARDE
        SET SV_Fin = SYSDATETIME(), SV_DureeMs = DATEDIFF(MILLISECOND, @Debut, SYSDATETIME()), SV_VerifOk = 0,
            SV_Message = CONCAT(N'Échec (erreur ', ERROR_NUMBER(), N') : ', ERROR_MESSAGE(),
                                CASE WHEN @Type IN ('DIFF', 'LOG') THEN N' Une sauvegarde complète préalable est nécessaire.' END)
        WHERE SV_Id = @Id;
    END CATCH;

    SELECT SV_Id, SV_Type, SV_Fichier, SV_Debut, SV_Fin, SV_DureeMs, SV_TailleOctets, SV_VerifOk, SV_Message
    FROM dbo.SP_SAUVEGARDE WHERE SV_Id = @Id;
END;
GO

CREATE OR ALTER PROCEDURE adm.sp_HistoriqueSauvegardesApp @Top INT = 20
AS
BEGIN
    SET NOCOUNT ON;
    SELECT TOP (@Top) SV_Id, SV_Type, SV_Fichier, SV_Debut, SV_DureeMs, SV_TailleOctets, SV_VerifOk, SV_Origine, SV_Utilisateur, SV_Message
    FROM dbo.SP_SAUVEGARDE ORDER BY SV_Debut DESC;
END;
GO

/* --------------------------------------------------------------------------
   Test de restauration : la seule preuve qu'une sauvegarde est utilisable.
   Restaure la dernière sauvegarde complète vérifiée dans SAGE_DEMO_TEST,
   contrôle l'intégrité (DBCC CHECKDB), compte les données, et mesure le
   temps total : c'est le RTO observé (Recovery Time Objective).
   Le fichier est choisi dans l'historique, jamais saisi librement.
   -------------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE adm.sp_TestRestauration
    @Utilisateur NVARCHAR(128), @SV_Id INT = NULL, @Supprimer BIT = 0
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @Fichier NVARCHAR(260) = (
        SELECT TOP (1) SV_Fichier FROM dbo.SP_SAUVEGARDE
        WHERE SV_Type = 'FULL' AND SV_VerifOk = 1 AND (@SV_Id IS NULL OR SV_Id = @SV_Id)
        ORDER BY SV_Debut DESC);
    IF @Fichier IS NULL THROW 50701, N'Aucune sauvegarde complète vérifiée : lancez d''abord une sauvegarde FULL.', 1;

    DECLARE @Debut DATETIME2(3) = SYSDATETIME(), @FinRestauration DATETIME2(3), @Id INT,
            @NbDoc INT, @NbLignes INT, @CheckOk BIT = 0;

    INSERT INTO dbo.SP_TEST_RESTAURATION (TR_Fichier, TR_BaseCible, TR_Debut, TR_Utilisateur)
    VALUES (@Fichier, N'SAGE_DEMO_TEST', @Debut, @Utilisateur);
    SET @Id = SCOPE_IDENTITY();

    BEGIN TRY
        IF DB_ID(N'SAGE_DEMO_TEST') IS NOT NULL
            ALTER DATABASE SAGE_DEMO_TEST SET SINGLE_USER WITH ROLLBACK IMMEDIATE;

        RESTORE DATABASE SAGE_DEMO_TEST FROM DISK = @Fichier
            WITH MOVE N'SAGE_DEMO_data' TO N'/var/opt/mssql/data/SAGE_DEMO_TEST.mdf',
                 MOVE N'SAGE_DEMO_log'  TO N'/var/opt/mssql/data/SAGE_DEMO_TEST_log.ldf',
                 REPLACE, CHECKSUM, RECOVERY;

        ALTER DATABASE SAGE_DEMO_TEST SET MULTI_USER;
        -- Copie de test : pas besoin du journal complet
        ALTER DATABASE SAGE_DEMO_TEST SET RECOVERY SIMPLE;
        SET @FinRestauration = SYSDATETIME();

        DBCC CHECKDB (N'SAGE_DEMO_TEST') WITH NO_INFOMSGS, ALL_ERRORMSGS;
        SET @CheckOk = 1;

        -- Comptage par les métadonnées (pas de SELECT sur les tables : les DENY du rôle
        -- applicatif existent aussi dans la copie restaurée)
        EXEC sys.sp_executesql
            N'USE SAGE_DEMO_TEST;
              SELECT @d = SUM(CASE WHEN object_id = OBJECT_ID(N''dbo.F_DOCENTETE'') THEN row_count END),
                     @l = SUM(CASE WHEN object_id = OBJECT_ID(N''dbo.F_DOCLIGNE'') THEN row_count END)
              FROM sys.dm_db_partition_stats WHERE index_id IN (0, 1);',
            N'@d INT OUTPUT, @l INT OUTPUT', @d = @NbDoc OUTPUT, @l = @NbLignes OUTPUT;

        IF @Supprimer = 1
        BEGIN
            ALTER DATABASE SAGE_DEMO_TEST SET SINGLE_USER WITH ROLLBACK IMMEDIATE;
            DROP DATABASE SAGE_DEMO_TEST;
        END;

        UPDATE dbo.SP_TEST_RESTAURATION
        SET TR_Fin = SYSDATETIME(),
            TR_DureeRestaurationMs = DATEDIFF(MILLISECOND, @Debut, @FinRestauration),
            TR_DureeTotaleMs = DATEDIFF(MILLISECOND, @Debut, SYSDATETIME()),
            TR_CheckDbOk = @CheckOk, TR_NbDocuments = @NbDoc, TR_NbLignes = @NbLignes,
            TR_Message = N'Restauration réussie, DBCC CHECKDB sans erreur.'
        WHERE TR_Id = @Id;
    END TRY
    BEGIN CATCH
        UPDATE dbo.SP_TEST_RESTAURATION
        SET TR_Fin = SYSDATETIME(), TR_DureeTotaleMs = DATEDIFF(MILLISECOND, @Debut, SYSDATETIME()),
            TR_CheckDbOk = 0, TR_Message = CONCAT(N'Échec (erreur ', ERROR_NUMBER(), N') : ', ERROR_MESSAGE())
        WHERE TR_Id = @Id;
    END CATCH;

    SELECT TR_Id, TR_Fichier, TR_BaseCible, TR_Debut, TR_Fin, TR_DureeRestaurationMs, TR_DureeTotaleMs,
           TR_CheckDbOk, TR_NbDocuments, TR_NbLignes, TR_Message
    FROM dbo.SP_TEST_RESTAURATION WHERE TR_Id = @Id;
END;
GO

CREATE OR ALTER PROCEDURE adm.sp_HistoriqueTestsRestauration @Top INT = 10
AS
BEGIN
    SET NOCOUNT ON;
    SELECT TOP (@Top) TR_Id, TR_Fichier, TR_Debut, TR_DureeRestaurationMs, TR_DureeTotaleMs, TR_CheckDbOk,
           TR_NbDocuments, TR_NbLignes, TR_Utilisateur, TR_Message
    FROM dbo.SP_TEST_RESTAURATION ORDER BY TR_Debut DESC;
END;
GO

/* --------------------------------------------------------------------------
   Fragmentation des index et action recommandée (seuils usuels :
   5–30 % REORGANIZE, > 30 % REBUILD ; sous ~100 pages, sans objet).
   -------------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE adm.sp_Fragmentation @PagesMin INT = 100
AS
BEGIN
    SET NOCOUNT ON;
    SELECT s.name AS SchemaNom, o.name AS TableNom, i.name AS IndexNom, i.type_desc AS TypeIndex,
           ips.page_count AS Pages,
           CAST(ips.avg_fragmentation_in_percent AS DECIMAL(9, 2)) AS FragmentationPct,
           CASE WHEN ips.page_count < @PagesMin THEN 'AUCUNE'
                WHEN ips.avg_fragmentation_in_percent >= 30 THEN 'REBUILD'
                WHEN ips.avg_fragmentation_in_percent >= 5  THEN 'REORGANIZE'
                ELSE 'AUCUNE' END AS Action,
           STATS_DATE(i.object_id, i.index_id) AS StatistiquesDu
    FROM sys.dm_db_index_physical_stats(DB_ID(), NULL, NULL, NULL, 'LIMITED') ips
    JOIN sys.indexes i ON i.object_id = ips.object_id AND i.index_id = ips.index_id
    JOIN sys.objects o ON o.object_id = i.object_id AND o.is_ms_shipped = 0
    JOIN sys.schemas s ON s.schema_id = o.schema_id
    WHERE i.index_id > 0 AND ips.alloc_unit_type_desc = 'IN_ROW_DATA'
    ORDER BY CASE WHEN ips.page_count < @PagesMin THEN 1 ELSE 0 END, ips.avg_fragmentation_in_percent DESC;
END;
GO

/* Maintenance : REORGANIZE ou REBUILD selon le seuil, ou un index précis.
   Noms protégés par QUOTENAME et vérifiés dans sys.indexes.
   Express : pas de REBUILD ONLINE (Enterprise), l'index est indisponible
   pendant la reconstruction : à planifier hors des heures de travail. */
CREATE OR ALTER PROCEDURE adm.sp_MaintenanceIndex
    @Utilisateur NVARCHAR(128), @Table SYSNAME = NULL, @Index SYSNAME = NULL, @Forcer BIT = 0, @PagesMin INT = 100
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @Resultats TABLE (TableNom SYSNAME, IndexNom SYSNAME, Action VARCHAR(10), Pages BIGINT,
                              FragAvant DECIMAL(9, 2), FragApres DECIMAL(9, 2), DureeMs INT, Message NVARCHAR(400));

    DECLARE @Candidats TABLE (ObjId INT, IdxId INT, SchemaNom SYSNAME, TableNom SYSNAME, IndexNom SYSNAME,
                              Pages BIGINT, Frag FLOAT);
    INSERT INTO @Candidats
    SELECT i.object_id, i.index_id, s.name, o.name, i.name, ips.page_count, ips.avg_fragmentation_in_percent
    FROM sys.dm_db_index_physical_stats(DB_ID(), NULL, NULL, NULL, 'LIMITED') ips
    JOIN sys.indexes i ON i.object_id = ips.object_id AND i.index_id = ips.index_id
    JOIN sys.objects o ON o.object_id = i.object_id AND o.is_ms_shipped = 0
    JOIN sys.schemas s ON s.schema_id = o.schema_id
    WHERE i.index_id > 0 AND ips.alloc_unit_type_desc = 'IN_ROW_DATA'
      AND (@Table IS NULL OR o.name = @Table)
      AND (@Index IS NULL OR i.name = @Index)
      AND (@Forcer = 1 OR (ips.page_count >= @PagesMin AND ips.avg_fragmentation_in_percent >= 5));

    IF (@Table IS NOT NULL OR @Index IS NOT NULL) AND NOT EXISTS (SELECT 1 FROM @Candidats) AND @Forcer = 1
        THROW 50801, N'Index introuvable.', 1;

    DECLARE @ObjId INT, @IdxId INT, @Schema SYSNAME, @Tab SYSNAME, @Idx SYSNAME, @Pages BIGINT, @Frag FLOAT,
            @Action VARCHAR(10), @Sql NVARCHAR(1000), @T0 DATETIME2(3), @Apres FLOAT;

    DECLARE c CURSOR LOCAL FAST_FORWARD FOR SELECT ObjId, IdxId, SchemaNom, TableNom, IndexNom, Pages, Frag FROM @Candidats;
    OPEN c;
    FETCH NEXT FROM c INTO @ObjId, @IdxId, @Schema, @Tab, @Idx, @Pages, @Frag;
    WHILE @@FETCH_STATUS = 0
    BEGIN
        SET @Action = CASE WHEN @Forcer = 1 OR @Frag >= 30 THEN 'REBUILD' ELSE 'REORGANIZE' END;
        SET @Sql = CONCAT(N'ALTER INDEX ', QUOTENAME(@Idx), N' ON ', QUOTENAME(@Schema), N'.', QUOTENAME(@Tab),
                          CASE @Action WHEN 'REBUILD' THEN N' REBUILD WITH (SORT_IN_TEMPDB = ON)' ELSE N' REORGANIZE' END);
        SET @T0 = SYSDATETIME();
        BEGIN TRY
            EXEC sys.sp_executesql @Sql;
            IF @Action = 'REORGANIZE'   -- REBUILD met déjà les statistiques à jour, pas REORGANIZE
            BEGIN
                SET @Sql = CONCAT(N'UPDATE STATISTICS ', QUOTENAME(@Schema), N'.', QUOTENAME(@Tab), N' ', QUOTENAME(@Idx));
                EXEC sys.sp_executesql @Sql;
            END;
            SELECT @Apres = avg_fragmentation_in_percent
            FROM sys.dm_db_index_physical_stats(DB_ID(), @ObjId, @IdxId, NULL, 'LIMITED') WHERE alloc_unit_type_desc = 'IN_ROW_DATA';
            INSERT INTO @Resultats VALUES (@Tab, @Idx, @Action, @Pages, @Frag, @Apres, DATEDIFF(MILLISECOND, @T0, SYSDATETIME()), N'OK');
        END TRY
        BEGIN CATCH
            INSERT INTO @Resultats VALUES (@Tab, @Idx, @Action, @Pages, @Frag, NULL, DATEDIFF(MILLISECOND, @T0, SYSDATETIME()), ERROR_MESSAGE());
        END CATCH;
        FETCH NEXT FROM c INTO @ObjId, @IdxId, @Schema, @Tab, @Idx, @Pages, @Frag;
    END;
    CLOSE c; DEALLOCATE c;

    SELECT TableNom, IndexNom, Action, Pages, FragAvant, FragApres, DureeMs, Message FROM @Resultats;
END;
GO

/* Fichiers de la base : taille, espace utilisé, croissance */
CREATE OR ALTER PROCEDURE adm.sp_FichiersBase
AS
BEGIN
    SET NOCOUNT ON;
    SELECT name AS NomLogique, type_desc AS TypeFichier, physical_name AS Chemin,
           CAST(size / 128.0 AS DECIMAL(18, 2))                                 AS TailleMo,
           CAST(FILEPROPERTY(name, 'SpaceUsed') / 128.0 AS DECIMAL(18, 2))      AS UtiliseMo,
           CASE WHEN is_percent_growth = 1 THEN CONCAT(growth, N' %')
                ELSE CONCAT(CAST(growth / 128.0 AS DECIMAL(9, 0)), N' Mo') END  AS Croissance,
           CASE max_size WHEN -1 THEN NULL ELSE CAST(max_size / 128.0 AS DECIMAL(18, 0)) END AS TailleMaxMo
    FROM sys.database_files;
END;
GO

/* Synthèse volumétrie : limite Express de 10 Go (fichiers de données) et journal */
CREATE OR ALTER PROCEDURE adm.sp_TailleSynthese
AS
BEGIN
    SET NOCOUNT ON;
    SELECT CAST(SUM(CASE WHEN type = 0 THEN size END) / 128.0 AS DECIMAL(18, 2))                       AS DonneesMo,
           CAST(SUM(CASE WHEN type = 0 THEN FILEPROPERTY(name, 'SpaceUsed') END) / 128.0 AS DECIMAL(18, 2)) AS DonneesUtiliseesMo,
           CAST(SUM(CASE WHEN type = 1 THEN size END) / 128.0 AS DECIMAL(18, 2))                       AS JournalMo,
           CAST((SELECT used_log_space_in_percent FROM sys.dm_db_log_space_usage) AS DECIMAL(9, 2))     AS JournalUtilisePct,
           10240                                                                                       AS LimiteExpressMo,
           CAST(100.0 * SUM(CASE WHEN type = 0 THEN size END) / 128.0 / 10240 AS DECIMAL(9, 2))         AS PctLimiteExpress,
           (SELECT log_reuse_wait_desc FROM sys.databases WHERE name = N'SAGE_DEMO')                    AS AttenteJournal
    FROM sys.database_files;
END;
GO

/* Tables les plus volumineuses */
CREATE OR ALTER PROCEDURE adm.sp_TablesVolumineuses @Top INT = 12
AS
BEGIN
    SET NOCOUNT ON;
    SELECT TOP (@Top) s.name AS SchemaNom, o.name AS TableNom,
           SUM(CASE WHEN ps.index_id IN (0, 1) THEN ps.row_count ELSE 0 END)  AS NbLignes,
           CAST(SUM(ps.reserved_page_count) / 128.0 AS DECIMAL(18, 2))         AS ReserveMo,
           CAST(SUM(CASE WHEN ps.index_id > 1 THEN ps.reserved_page_count ELSE 0 END) / 128.0 AS DECIMAL(18, 2)) AS IndexMo
    FROM sys.dm_db_partition_stats ps
    JOIN sys.objects o ON o.object_id = ps.object_id AND o.is_ms_shipped = 0
    JOIN sys.schemas s ON s.schema_id = o.schema_id
    GROUP BY s.name, o.name
    ORDER BY SUM(ps.reserved_page_count) DESC;
END;
GO

/* Croissance : taille des sauvegardes complètes et volume de journal généré */
CREATE OR ALTER PROCEDURE adm.sp_Croissance @Jours INT = 60
AS
BEGIN
    SET NOCOUNT ON;
    SELECT CAST(b.backup_finish_date AS DATE) AS Jour,
           CAST(MAX(CASE WHEN b.type = 'D' THEN b.backup_size END) / 1048576.0 AS DECIMAL(18, 2)) AS TailleFullMo,
           CAST(SUM(CASE WHEN b.type = 'L' THEN b.backup_size ELSE 0 END) / 1048576.0 AS DECIMAL(18, 2)) AS JournalGenereMo
    FROM msdb.dbo.backupset b
    WHERE b.database_name = N'SAGE_DEMO' AND b.backup_finish_date >= DATEADD(DAY, -@Jours, GETDATE())
    GROUP BY CAST(b.backup_finish_date AS DATE)
    ORDER BY Jour;
END;
GO

/* Requêtes les plus coûteuses de la base (cache de plans) */
CREATE OR ALTER PROCEDURE adm.sp_RequetesCouteuses @Top INT = 10, @Tri VARCHAR(10) = 'TEMPS'
AS
BEGIN
    SET NOCOUNT ON;
    SELECT TOP (@Top)
           CAST(qs.total_elapsed_time / qs.execution_count / 1000.0 AS DECIMAL(18, 2))   AS TempsMoyenMs,
           CAST(qs.total_worker_time / qs.execution_count / 1000.0 AS DECIMAL(18, 2))    AS CpuMoyenMs,
           qs.total_logical_reads / qs.execution_count                                   AS LecturesMoyennes,
           qs.execution_count                                                            AS Executions,
           CAST(qs.total_elapsed_time / 1000.0 AS DECIMAL(18, 0))                        AS TempsTotalMs,
           qs.last_execution_time                                                        AS DerniereExecution,
           OBJECT_SCHEMA_NAME(st.objectid, st.dbid) + N'.' + OBJECT_NAME(st.objectid, st.dbid) AS Objet,
           LEFT(SUBSTRING(st.text, qs.statement_start_offset / 2 + 1,
                ((CASE qs.statement_end_offset WHEN -1 THEN DATALENGTH(st.text) ELSE qs.statement_end_offset END)
                 - qs.statement_start_offset) / 2 + 1), 600)                             AS Requete
    FROM sys.dm_exec_query_stats qs
    CROSS APPLY sys.dm_exec_sql_text(qs.sql_handle) st
    CROSS APPLY (SELECT CAST(value AS INT) AS dbid FROM sys.dm_exec_plan_attributes(qs.plan_handle) WHERE attribute = 'dbid') pa
    WHERE pa.dbid = DB_ID(N'SAGE_DEMO')
    ORDER BY CASE @Tri WHEN 'CPU' THEN qs.total_worker_time / qs.execution_count
                       WHEN 'LECTURES' THEN qs.total_logical_reads / qs.execution_count
                       WHEN 'TOTAL' THEN qs.total_elapsed_time
                       ELSE qs.total_elapsed_time / qs.execution_count END DESC;
END;
GO

/* Connexions ouvertes sur la base, par compte et application */
CREATE OR ALTER PROCEDURE adm.sp_Sessions
AS
BEGIN
    SET NOCOUNT ON;
    SELECT login_name AS Login, program_name AS Programme, host_name AS Poste, COUNT(*) AS NbSessions,
           MAX(last_request_end_time) AS DerniereActivite
    FROM sys.dm_exec_sessions
    WHERE database_id = DB_ID(N'SAGE_DEMO') AND is_user_process = 1
    GROUP BY login_name, program_name, host_name
    ORDER BY NbSessions DESC;
END;
GO
