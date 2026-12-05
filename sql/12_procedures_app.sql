/* ==========================================================================
   12 — Procédures de l'application : utilisateurs, journal, articles,
   stock, helpdesk, wiki, rapports, paramètres, tâches.
   ========================================================================== */
SET NOCOUNT ON;
USE SAGE_DEMO;
GO

/* ========================= Utilisateurs ================================= */
CREATE OR ALTER PROCEDURE dbo.sp_Utilisateur_ParLogin @Login NVARCHAR(50)
AS
BEGIN
    SET NOCOUNT ON;
    SELECT u.UT_Id, u.UT_Login, u.UT_NomComplet, u.UT_Email, u.UT_MotDePasse, u.UT_Role, u.DE_No, d.DE_Intitule,
           u.UT_Actif, u.UT_DoitChangerMdp, u.UT_EchecsConnexion, u.UT_VerrouilleJusqua, u.UT_DerniereConnexion
    FROM dbo.SP_UTILISATEUR u LEFT JOIN dbo.F_DEPOT d ON d.DE_No = u.DE_No
    WHERE u.UT_Login = @Login;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Utilisateur_ParId @UT_Id INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT u.UT_Id, u.UT_Login, u.UT_NomComplet, u.UT_Email, u.UT_MotDePasse, u.UT_Role, u.DE_No, d.DE_Intitule,
           u.UT_Actif, u.UT_DoitChangerMdp, u.UT_EchecsConnexion, u.UT_VerrouilleJusqua, u.UT_DerniereConnexion
    FROM dbo.SP_UTILISATEUR u LEFT JOIN dbo.F_DEPOT d ON d.DE_No = u.DE_No
    WHERE u.UT_Id = @UT_Id;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Utilisateur_Liste
AS
BEGIN
    SET NOCOUNT ON;
    SELECT u.UT_Id, u.UT_Login, u.UT_NomComplet, u.UT_Email, u.UT_Role, u.DE_No, d.DE_Intitule, u.UT_Actif,
           u.UT_DoitChangerMdp, u.UT_EchecsConnexion, u.UT_VerrouilleJusqua, u.UT_DerniereConnexion, u.UT_Creation,
           CASE WHEN u.UT_MotDePasse = N'!' THEN 1 ELSE 0 END AS SansMotDePasse
    FROM dbo.SP_UTILISATEUR u LEFT JOIN dbo.F_DEPOT d ON d.DE_No = u.DE_No
    ORDER BY u.UT_Role, u.UT_Login;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Utilisateur_Creer
    @Login NVARCHAR(50), @NomComplet NVARCHAR(100), @Email NVARCHAR(150), @MotDePasse NVARCHAR(255),
    @Role VARCHAR(20), @DE_No INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    IF EXISTS (SELECT 1 FROM dbo.SP_UTILISATEUR WHERE UT_Login = @Login)
        THROW 50101, N'Cet identifiant existe déjà.', 1;

    INSERT INTO dbo.SP_UTILISATEUR (UT_Login, UT_NomComplet, UT_Email, UT_MotDePasse, UT_Role, DE_No, UT_DoitChangerMdp)
    VALUES (@Login, @NomComplet, @Email, @MotDePasse, @Role, CASE WHEN @Role = 'MAGASINIER' THEN @DE_No END, 1);

    SELECT CAST(SCOPE_IDENTITY() AS INT) AS UT_Id;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Utilisateur_Modifier
    @UT_Id INT, @NomComplet NVARCHAR(100), @Email NVARCHAR(150), @Role VARCHAR(20), @DE_No INT = NULL, @Actif BIT
AS
BEGIN
    SET NOCOUNT ON;
    -- Garde-fou : il doit toujours rester au moins un administrateur actif
    IF (@Role <> 'ADMIN' OR @Actif = 0)
       AND EXISTS (SELECT 1 FROM dbo.SP_UTILISATEUR WHERE UT_Id = @UT_Id AND UT_Role = 'ADMIN')
       AND NOT EXISTS (SELECT 1 FROM dbo.SP_UTILISATEUR WHERE UT_Id <> @UT_Id AND UT_Role = 'ADMIN' AND UT_Actif = 1)
        THROW 50102, N'Impossible : ce compte est le dernier administrateur actif.', 1;

    UPDATE dbo.SP_UTILISATEUR
    SET UT_NomComplet = @NomComplet, UT_Email = @Email, UT_Role = @Role,
        DE_No = CASE WHEN @Role = 'MAGASINIER' THEN @DE_No END, UT_Actif = @Actif
    WHERE UT_Id = @UT_Id;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Utilisateur_ChangerMotDePasse
    @UT_Id INT, @MotDePasse NVARCHAR(255), @DoitChanger BIT = 0
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE dbo.SP_UTILISATEUR
    SET UT_MotDePasse = @MotDePasse, UT_DoitChangerMdp = @DoitChanger, UT_EchecsConnexion = 0, UT_VerrouilleJusqua = NULL
    WHERE UT_Id = @UT_Id;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Utilisateur_ConnexionReussie @UT_Id INT
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE dbo.SP_UTILISATEUR
    SET UT_EchecsConnexion = 0, UT_VerrouilleJusqua = NULL, UT_DerniereConnexion = SYSDATETIME()
    WHERE UT_Id = @UT_Id;
END;
GO

/* Échec de connexion : verrouillage temporaire au-delà de @MaxEchecs (anti force brute) */
CREATE OR ALTER PROCEDURE dbo.sp_Utilisateur_ConnexionEchouee
    @UT_Id INT, @MaxEchecs INT = 5, @MinutesVerrou INT = 15
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE dbo.SP_UTILISATEUR
    SET UT_EchecsConnexion = UT_EchecsConnexion + 1,
        UT_VerrouilleJusqua = CASE WHEN UT_EchecsConnexion + 1 >= @MaxEchecs
                                   THEN DATEADD(MINUTE, @MinutesVerrou, SYSDATETIME()) ELSE UT_VerrouilleJusqua END
    WHERE UT_Id = @UT_Id;

    SELECT UT_EchecsConnexion, UT_VerrouilleJusqua FROM dbo.SP_UTILISATEUR WHERE UT_Id = @UT_Id;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Utilisateur_Deverrouiller @UT_Id INT
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE dbo.SP_UTILISATEUR SET UT_EchecsConnexion = 0, UT_VerrouilleJusqua = NULL WHERE UT_Id = @UT_Id;
END;
GO

/* Comptes sans mot de passe utilisable (initialisation des comptes de démonstration) */
CREATE OR ALTER PROCEDURE dbo.sp_Utilisateur_SansMotDePasse
AS
BEGIN
    SET NOCOUNT ON;
    SELECT UT_Id, UT_Login, UT_Role FROM dbo.SP_UTILISATEUR WHERE UT_MotDePasse = N'!';
END;
GO

/* ========================= Journal et audit ============================== */
CREATE OR ALTER PROCEDURE dbo.sp_Journal_Ecrire
    @UT_Id INT = NULL, @Login NVARCHAR(50), @Action VARCHAR(40), @Details NVARCHAR(1000) = NULL,
    @Ip VARCHAR(45) = NULL, @Succes BIT = 1
AS
BEGIN
    SET NOCOUNT ON;
    INSERT INTO dbo.SP_JOURNAL_ADMIN (UT_Id, JA_Login, JA_Action, JA_Details, JA_Ip, JA_Succes)
    VALUES (@UT_Id, @Login, @Action, @Details, @Ip, @Succes);
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Journal_Liste
    @Debut DATE, @Fin DATE, @Action VARCHAR(40) = NULL, @Login NVARCHAR(50) = NULL, @EchecsSeuls BIT = 0, @Top INT = 300
AS
BEGIN
    SET NOCOUNT ON;
    SELECT TOP (@Top) JA_Id, JA_Date, JA_Login, JA_Action, JA_Details, JA_Ip, JA_Succes
    FROM dbo.SP_JOURNAL_ADMIN
    WHERE JA_Date >= @Debut AND JA_Date < DATEADD(DAY, 1, @Fin)
      AND (@Action IS NULL OR JA_Action = @Action)
      AND (@Login IS NULL OR JA_Login = @Login)
      AND (@EchecsSeuls = 0 OR JA_Succes = 0)
    ORDER BY JA_Date DESC;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Journal_Actions
AS
BEGIN
    SET NOCOUNT ON;
    SELECT DISTINCT JA_Action FROM dbo.SP_JOURNAL_ADMIN ORDER BY JA_Action;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Audit_Liste
    @Debut DATE, @Fin DATE, @Table NVARCHAR(128) = NULL, @Utilisateur NVARCHAR(128) = NULL, @Top INT = 300
AS
BEGIN
    SET NOCOUNT ON;
    SELECT TOP (@Top) AU_Id, AU_Date, AU_Utilisateur, AU_LoginSql, AU_Table, AU_Action, AU_Cle, AU_Avant, AU_Apres
    FROM dbo.SP_AUDIT_LOG
    WHERE AU_Date >= @Debut AND AU_Date < DATEADD(DAY, 1, @Fin)
      AND (@Table IS NULL OR AU_Table = @Table)
      AND (@Utilisateur IS NULL OR AU_Utilisateur = @Utilisateur)
    ORDER BY AU_Date DESC;
END;
GO

/* Synthèse sécurité sur 7 jours */
CREATE OR ALTER PROCEDURE dbo.sp_Securite_Synthese
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @Depuis DATETIME2 = DATEADD(DAY, -7, SYSDATETIME());
    SELECT
        (SELECT COUNT(*) FROM dbo.SP_JOURNAL_ADMIN WHERE JA_Action = 'CONNEXION' AND JA_Succes = 1 AND JA_Date >= @Depuis) AS Connexions7j,
        (SELECT COUNT(*) FROM dbo.SP_JOURNAL_ADMIN WHERE JA_Action = 'CONNEXION' AND JA_Succes = 0 AND JA_Date >= @Depuis) AS Echecs7j,
        (SELECT COUNT(*) FROM dbo.SP_UTILISATEUR WHERE UT_VerrouilleJusqua > SYSDATETIME()) AS ComptesVerrouilles,
        (SELECT COUNT(*) FROM dbo.SP_UTILISATEUR WHERE UT_Actif = 1) AS ComptesActifs,
        (SELECT COUNT(*) FROM dbo.SP_AUDIT_LOG WHERE AU_Date >= @Depuis) AS Modifications7j,
        (SELECT COUNT(*) FROM dbo.SP_JOURNAL_ADMIN
          WHERE JA_Action IN ('SAUVEGARDE', 'RESTAURATION_TEST', 'MAINTENANCE_INDEX', 'UTILISATEUR_CREATION',
                              'UTILISATEUR_MODIFICATION', 'MOT_DE_PASSE_REINITIALISE') AND JA_Date >= @Depuis) AS ActionsAdmin7j;
END;
GO

/* ========================= Référentiels ================================== */
CREATE OR ALTER PROCEDURE dbo.sp_Depots
AS
BEGIN
    SET NOCOUNT ON;
    SELECT DE_No, DE_Intitule, DE_Ville FROM dbo.F_DEPOT ORDER BY DE_No;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Familles
AS
BEGIN
    SET NOCOUNT ON;
    SELECT FA_CodeFamille, FA_Intitule FROM dbo.F_FAMILLE ORDER BY FA_Intitule;
END;
GO

/* Liste paginée des articles (pagination côté serveur : OFFSET / FETCH) */
CREATE OR ALTER PROCEDURE dbo.sp_Article_Liste
    @Recherche NVARCHAR(69) = NULL, @Famille NVARCHAR(11) = NULL, @AvecSommeil BIT = 0,
    @Page INT = 1, @TaillePage INT = 25
AS
BEGIN
    SET NOCOUNT ON;
    SET @Page = CASE WHEN @Page < 1 THEN 1 ELSE @Page END;
    SELECT a.AR_Ref, a.AR_Design, a.FA_CodeFamille, f.FA_Intitule, a.AR_PrixAch, a.AR_PrixVen, a.AR_Sommeil,
           dbo.fn_TauxMarge(a.AR_PrixVen - a.AR_PrixAch, a.AR_PrixVen) AS Taux_Marge_Catalogue,
           s.QteSto, s.MontSto,
           COUNT(*) OVER () AS Total
    FROM dbo.F_ARTICLE a
    JOIN dbo.F_FAMILLE f ON f.FA_CodeFamille = a.FA_CodeFamille
    OUTER APPLY (SELECT SUM(AS_QteSto) AS QteSto, SUM(AS_MontSto) AS MontSto FROM dbo.F_ARTSTOCK x WHERE x.AR_Ref = a.AR_Ref) s
    WHERE (@Recherche IS NULL OR a.AR_Ref LIKE N'%' + @Recherche + N'%' OR a.AR_Design LIKE N'%' + @Recherche + N'%')
      AND (@Famille IS NULL OR a.FA_CodeFamille = @Famille)
      AND (@AvecSommeil = 1 OR a.AR_Sommeil = 0)
    ORDER BY a.AR_Ref
    OFFSET (@Page - 1) * @TaillePage ROWS FETCH NEXT @TaillePage ROWS ONLY;
END;
GO

/* Fiche article : catalogue + marge réalisée 12 mois (fonction table inline) */
CREATE OR ALTER PROCEDURE dbo.sp_Article_Detail @AR_Ref NVARCHAR(19)
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @Fin DATE = CAST(GETDATE() AS DATE), @Debut DATE = DATEADD(DAY, -365, CAST(GETDATE() AS DATE));
    SELECT a.AR_Ref, a.AR_Design, a.FA_CodeFamille, f.FA_Intitule, a.AR_PrixAch, a.AR_PrixVen, a.AR_UniteVen, a.AR_Sommeil,
           a.cbCreation, a.cbModification, m.CA_HT AS CA_12Mois, m.Marge_HT AS Marge_12Mois, m.Taux_Marge AS Taux_Marge_12Mois
    FROM dbo.F_ARTICLE a
    JOIN dbo.F_FAMILLE f ON f.FA_CodeFamille = a.FA_CodeFamille
    CROSS APPLY dbo.fn_MargeArticle_Inline(a.AR_Ref, @Debut, @Fin) m
    WHERE a.AR_Ref = @AR_Ref;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Article_Stock @AR_Ref NVARCHAR(19), @DE_No INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SELECT s.DE_No, d.DE_Intitule, s.AS_QteSto, s.AS_QteMini, s.AS_QteMaxi, s.AS_MontSto
    FROM dbo.F_ARTSTOCK s JOIN dbo.F_DEPOT d ON d.DE_No = s.DE_No
    WHERE s.AR_Ref = @AR_Ref AND (@DE_No IS NULL OR s.DE_No = @DE_No)
    ORDER BY s.DE_No;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Article_Ventes12Mois @AR_Ref NVARCHAR(19)
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @Premier DATE = DATEADD(MONTH, -11, DATEFROMPARTS(YEAR(GETDATE()), MONTH(GETDATE()), 1));
    WITH Mois AS (SELECT TOP (12) DATEADD(MONTH, ROW_NUMBER() OVER (ORDER BY (SELECT NULL)) - 1, @Premier) AS M FROM sys.all_objects)
    SELECT Mois.M AS Mois, ISNULL(SUM(v.DL_Qte), 0) AS Qte, ISNULL(SUM(v.DL_MontantHT), 0) AS CA_HT
    FROM Mois
    LEFT JOIN dbo.vw_VentesLignes v ON v.AR_Ref = @AR_Ref AND v.DO_Date >= Mois.M AND v.DO_Date < DATEADD(MONTH, 1, Mois.M)
    GROUP BY Mois.M ORDER BY Mois.M;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Article_Modifier
    @AR_Ref NVARCHAR(19), @AR_Design NVARCHAR(69), @AR_PrixAch DECIMAL(18, 2), @AR_PrixVen DECIMAL(18, 2), @AR_Sommeil BIT
AS
BEGIN
    SET NOCOUNT ON;
    IF @AR_PrixVen < @AR_PrixAch
        THROW 50201, N'Le prix de vente est inférieur au prix d''achat : vente à perte refusée.', 1;

    UPDATE dbo.F_ARTICLE
    SET AR_Design = @AR_Design, AR_PrixAch = @AR_PrixAch, AR_PrixVen = @AR_PrixVen, AR_Sommeil = @AR_Sommeil,
        cbModification = SYSDATETIME()
    WHERE AR_Ref = @AR_Ref;

    IF @@ROWCOUNT = 0 THROW 50202, N'Article introuvable.', 1;

    -- La valeur du stock suit le nouveau prix d'achat
    UPDATE dbo.F_ARTSTOCK SET AS_MontSto = AS_QteSto * @AR_PrixAch WHERE AR_Ref = @AR_Ref;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Stock_ModifierSeuils
    @AR_Ref NVARCHAR(19), @DE_No INT, @AS_QteMini DECIMAL(18, 3), @AS_QteMaxi DECIMAL(18, 3)
AS
BEGIN
    SET NOCOUNT ON;
    IF @AS_QteMini < 0 OR @AS_QteMaxi < @AS_QteMini
        THROW 50301, N'Seuils invalides : il faut 0 ≤ mini ≤ maxi.', 1;

    UPDATE dbo.F_ARTSTOCK SET AS_QteMini = @AS_QteMini, AS_QteMaxi = @AS_QteMaxi
    WHERE AR_Ref = @AR_Ref AND DE_No = @DE_No;

    IF @@ROWCOUNT = 0 THROW 50302, N'Ligne de stock introuvable.', 1;
END;
GO

/* ========================= Helpdesk ===================================== */
CREATE OR ALTER PROCEDURE dbo.sp_Ticket_Liste
    @Statut VARCHAR(10) = NULL, @DE_No INT = NULL, @Demandeur INT = NULL, @Categorie VARCHAR(20) = NULL, @Top INT = 200
AS
BEGIN
    SET NOCOUNT ON;
    SELECT TOP (@Top) t.TK_Id, t.TK_Numero, t.TK_Titre, t.TK_Categorie, t.TK_Priorite, t.TK_Statut, t.DE_No, d.DE_Intitule,
           dem.UT_NomComplet AS Demandeur, ass.UT_NomComplet AS Assigne, t.TK_Creation, t.TK_Resolution,
           DATEDIFF(MINUTE, t.TK_Creation, ISNULL(t.TK_Resolution, SYSDATETIME())) / 60.0 AS AgeHeures,
           CASE t.TK_Priorite WHEN 1 THEN 4 WHEN 2 THEN 24 ELSE 72 END AS CibleHeures
    FROM dbo.SP_TICKET t
    JOIN dbo.F_DEPOT d ON d.DE_No = t.DE_No
    JOIN dbo.SP_UTILISATEUR dem ON dem.UT_Id = t.TK_Demandeur
    LEFT JOIN dbo.SP_UTILISATEUR ass ON ass.UT_Id = t.TK_Assigne
    WHERE (@Statut IS NULL OR t.TK_Statut = @Statut OR (@Statut = 'ACTIFS' AND t.TK_Statut IN ('OUVERT', 'EN_COURS')))
      AND (@DE_No IS NULL OR t.DE_No = @DE_No)
      AND (@Demandeur IS NULL OR t.TK_Demandeur = @Demandeur)
      AND (@Categorie IS NULL OR t.TK_Categorie = @Categorie)
    ORDER BY CASE WHEN t.TK_Statut IN ('OUVERT', 'EN_COURS') THEN 0 ELSE 1 END, t.TK_Priorite, t.TK_Creation DESC;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Ticket_Detail @TK_Id INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT t.*, d.DE_Intitule, dem.UT_NomComplet AS Demandeur, ass.UT_NomComplet AS Assigne
    FROM dbo.SP_TICKET t
    JOIN dbo.F_DEPOT d ON d.DE_No = t.DE_No
    JOIN dbo.SP_UTILISATEUR dem ON dem.UT_Id = t.TK_Demandeur
    LEFT JOIN dbo.SP_UTILISATEUR ass ON ass.UT_Id = t.TK_Assigne
    WHERE t.TK_Id = @TK_Id;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Ticket_Commentaires @TK_Id INT, @AvecInternes BIT = 0
AS
BEGIN
    SET NOCOUNT ON;
    SELECT c.TC_Id, c.TC_Date, c.TC_Texte, c.TC_Interne, u.UT_NomComplet, u.UT_Role
    FROM dbo.SP_TICKET_COMMENTAIRE c JOIN dbo.SP_UTILISATEUR u ON u.UT_Id = c.UT_Id
    WHERE c.TK_Id = @TK_Id AND (@AvecInternes = 1 OR c.TC_Interne = 0)
    ORDER BY c.TC_Date;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Ticket_Creer
    @Titre NVARCHAR(150), @Description NVARCHAR(MAX), @Categorie VARCHAR(20), @Priorite TINYINT, @DE_No INT, @Demandeur INT
AS
BEGIN
    SET NOCOUNT ON;
    INSERT INTO dbo.SP_TICKET (TK_Titre, TK_Description, TK_Categorie, TK_Priorite, DE_No, TK_Demandeur)
    VALUES (@Titre, @Description, @Categorie, @Priorite, @DE_No, @Demandeur);
    SELECT TK_Id, TK_Numero FROM dbo.SP_TICKET WHERE TK_Id = SCOPE_IDENTITY();
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Ticket_Commenter @TK_Id INT, @UT_Id INT, @Texte NVARCHAR(MAX), @Interne BIT = 0
AS
BEGIN
    SET NOCOUNT ON;
    INSERT INTO dbo.SP_TICKET_COMMENTAIRE (TK_Id, UT_Id, TC_Texte, TC_Interne) VALUES (@TK_Id, @UT_Id, @Texte, @Interne);
END;
GO

/* Cycle de vie : OUVERT → EN_COURS → RESOLU → CLOS (réouverture possible) ; horodatages tenus ici */
CREATE OR ALTER PROCEDURE dbo.sp_Ticket_ChangerStatut
    @TK_Id INT, @Statut VARCHAR(10), @Assigne INT = NULL, @Diagnostic NVARCHAR(MAX) = NULL
AS
BEGIN
    SET NOCOUNT ON;
    IF @Statut = 'RESOLU' AND NULLIF(LTRIM(@Diagnostic), N'') IS NULL
        THROW 50401, N'Un diagnostic est obligatoire pour résoudre un ticket.', 1;

    UPDATE dbo.SP_TICKET
    SET TK_Statut        = @Statut,
        TK_Assigne       = COALESCE(@Assigne, TK_Assigne),
        TK_PriseEnCharge = CASE WHEN @Statut IN ('EN_COURS', 'RESOLU') THEN COALESCE(TK_PriseEnCharge, SYSDATETIME()) ELSE TK_PriseEnCharge END,
        TK_Resolution    = CASE WHEN @Statut = 'RESOLU' THEN SYSDATETIME()
                                WHEN @Statut IN ('OUVERT', 'EN_COURS') THEN NULL ELSE TK_Resolution END,
        TK_Cloture       = CASE WHEN @Statut = 'CLOS' THEN SYSDATETIME() ELSE NULL END,
        TK_Diagnostic    = COALESCE(NULLIF(@Diagnostic, N''), TK_Diagnostic)
    WHERE TK_Id = @TK_Id;
END;
GO

/* KPI helpdesk : délais de résolution et respect des cibles (P1 4 h, P2 24 h, P3 72 h) */
CREATE OR ALTER PROCEDURE dbo.sp_Ticket_Kpi @Jours INT = 90, @DE_No INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @Depuis DATETIME2 = DATEADD(DAY, -@Jours, SYSDATETIME());
    SELECT
        (SELECT COUNT(*) FROM dbo.SP_TICKET WHERE TK_Statut = 'OUVERT' AND (@DE_No IS NULL OR DE_No = @DE_No))   AS Ouverts,
        (SELECT COUNT(*) FROM dbo.SP_TICKET WHERE TK_Statut = 'EN_COURS' AND (@DE_No IS NULL OR DE_No = @DE_No)) AS EnCours,
        COUNT(*)                                                                         AS ResolusPeriode,
        CAST(AVG(DATEDIFF(MINUTE, TK_Creation, TK_PriseEnCharge) / 60.0) AS DECIMAL(9, 1)) AS DelaiPriseEnChargeH,
        CAST(AVG(DATEDIFF(MINUTE, TK_Creation, TK_Resolution) / 60.0) AS DECIMAL(9, 1))  AS DelaiResolutionH,
        CAST(100.0 * SUM(CASE WHEN DATEDIFF(MINUTE, TK_Creation, TK_Resolution)
                                   <= 60 * CASE TK_Priorite WHEN 1 THEN 4 WHEN 2 THEN 24 ELSE 72 END THEN 1 ELSE 0 END)
             / NULLIF(COUNT(*), 0) AS DECIMAL(9, 1))                                     AS PctDansLesCibles
    FROM dbo.SP_TICKET
    WHERE TK_Resolution >= @Depuis AND (@DE_No IS NULL OR DE_No = @DE_No);
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Ticket_KpiRepartition @Jours INT = 90, @Axe VARCHAR(10) = 'CATEGORIE'
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @Depuis DATETIME2 = DATEADD(DAY, -@Jours, SYSDATETIME());
    SELECT CASE WHEN @Axe = 'SITE' THEN d.DE_Intitule ELSE t.TK_Categorie END AS Libelle,
           COUNT(*) AS NbTickets,
           CAST(AVG(CASE WHEN t.TK_Resolution IS NOT NULL THEN DATEDIFF(MINUTE, t.TK_Creation, t.TK_Resolution) / 60.0 END) AS DECIMAL(9, 1)) AS DelaiResolutionH
    FROM dbo.SP_TICKET t JOIN dbo.F_DEPOT d ON d.DE_No = t.DE_No
    WHERE t.TK_Creation >= @Depuis
    GROUP BY CASE WHEN @Axe = 'SITE' THEN d.DE_Intitule ELSE t.TK_Categorie END
    ORDER BY NbTickets DESC;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Support_Liste
AS
BEGIN
    SET NOCOUNT ON;
    SELECT UT_Id, UT_NomComplet FROM dbo.SP_UTILISATEUR WHERE UT_Role = 'ADMIN' AND UT_Actif = 1 ORDER BY UT_NomComplet;
END;
GO

/* ========================= Wiki ========================================= */
CREATE OR ALTER PROCEDURE dbo.sp_Wiki_Liste
AS
BEGIN
    SET NOCOUNT ON;
    SELECT WP_Id, WP_Slug, WP_Titre, WP_Categorie, WP_MajLe, WP_MajPar,
           (SELECT COUNT(*) FROM dbo.SP_WIKI_VERSION v WHERE v.WP_Id = p.WP_Id) AS NbVersions
    FROM dbo.SP_WIKI_PAGE p ORDER BY WP_Categorie, WP_Titre;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Wiki_Lire @Slug VARCHAR(80)
AS
BEGIN
    SET NOCOUNT ON;
    SELECT WP_Id, WP_Slug, WP_Titre, WP_Categorie, WP_Contenu, WP_MajLe, WP_MajPar FROM dbo.SP_WIKI_PAGE WHERE WP_Slug = @Slug;
END;
GO

/* Création ou mise à jour ; l'ancienne version est archivée dans la même transaction */
CREATE OR ALTER PROCEDURE dbo.sp_Wiki_Enregistrer
    @Slug VARCHAR(80), @Titre NVARCHAR(150), @Categorie NVARCHAR(50), @Contenu NVARCHAR(MAX), @Par NVARCHAR(50)
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;
    BEGIN TRANSACTION;
        INSERT INTO dbo.SP_WIKI_VERSION (WP_Id, WV_Titre, WV_Contenu, WV_Date, WV_Par)
        SELECT WP_Id, WP_Titre, WP_Contenu, WP_MajLe, WP_MajPar FROM dbo.SP_WIKI_PAGE WITH (UPDLOCK, HOLDLOCK)
        WHERE WP_Slug = @Slug AND (WP_Contenu <> @Contenu OR WP_Titre <> @Titre);

        UPDATE dbo.SP_WIKI_PAGE
        SET WP_Titre = @Titre, WP_Categorie = @Categorie, WP_Contenu = @Contenu, WP_MajLe = SYSDATETIME(), WP_MajPar = @Par
        WHERE WP_Slug = @Slug AND (WP_Contenu <> @Contenu OR WP_Titre <> @Titre OR WP_Categorie <> @Categorie);

        IF NOT EXISTS (SELECT 1 FROM dbo.SP_WIKI_PAGE WHERE WP_Slug = @Slug)
            INSERT INTO dbo.SP_WIKI_PAGE (WP_Slug, WP_Titre, WP_Categorie, WP_Contenu, WP_MajPar)
            VALUES (@Slug, @Titre, @Categorie, @Contenu, @Par);
    COMMIT TRANSACTION;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Wiki_Versions @Slug VARCHAR(80)
AS
BEGIN
    SET NOCOUNT ON;
    SELECT v.WV_Id, v.WV_Titre, v.WV_Date, v.WV_Par, LEN(v.WV_Contenu) AS Taille
    FROM dbo.SP_WIKI_VERSION v JOIN dbo.SP_WIKI_PAGE p ON p.WP_Id = v.WP_Id
    WHERE p.WP_Slug = @Slug ORDER BY v.WV_Date DESC;
END;
GO

/* ========================= Rapports, paramètres, tâches ================= */
CREATE OR ALTER PROCEDURE dbo.sp_Rapport_Enregistrer
    @Type VARCHAR(20), @Periode CHAR(7), @Fichier NVARCHAR(260), @Destinataires NVARCHAR(400) = NULL,
    @Envoye BIT = 0, @Origine VARCHAR(10), @Utilisateur NVARCHAR(128), @Message NVARCHAR(1000) = NULL
AS
BEGIN
    SET NOCOUNT ON;
    INSERT INTO dbo.SP_RAPPORT (RP_Type, RP_Periode, RP_Fichier, RP_Destinataires, RP_Envoye, RP_Origine, RP_Utilisateur, RP_Message)
    VALUES (@Type, @Periode, @Fichier, @Destinataires, @Envoye, @Origine, @Utilisateur, @Message);
    SELECT CAST(SCOPE_IDENTITY() AS INT) AS RP_Id;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Rapport_Liste @Top INT = 50
AS
BEGIN
    SET NOCOUNT ON;
    SELECT TOP (@Top) RP_Id, RP_Type, RP_Periode, RP_GenereLe, RP_Fichier, RP_Destinataires, RP_Envoye, RP_Origine, RP_Utilisateur, RP_Message
    FROM dbo.SP_RAPPORT ORDER BY RP_GenereLe DESC;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Rapport_Detail @RP_Id INT
AS
BEGIN
    SET NOCOUNT ON;
    SELECT RP_Id, RP_Type, RP_Periode, RP_GenereLe, RP_Fichier FROM dbo.SP_RAPPORT WHERE RP_Id = @RP_Id;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Rapport_Existe @Type VARCHAR(20), @Periode CHAR(7)
AS
BEGIN
    SET NOCOUNT ON;
    SELECT COUNT(*) AS Nb FROM dbo.SP_RAPPORT WHERE RP_Type = @Type AND RP_Periode = @Periode AND RP_Origine = 'PLANIFIEE';
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Parametre_Liste
AS
BEGIN
    SET NOCOUNT ON;
    SELECT PA_Cle, PA_Valeur, PA_Description FROM dbo.SP_PARAMETRE ORDER BY PA_Cle;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Parametre_Ecrire @Cle VARCHAR(50), @Valeur NVARCHAR(400)
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE dbo.SP_PARAMETRE SET PA_Valeur = @Valeur WHERE PA_Cle = @Cle;
    IF @@ROWCOUNT = 0 THROW 50501, N'Paramètre inconnu.', 1;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Tache_Liste
AS
BEGIN
    SET NOCOUNT ON;
    SELECT TA_Code, TA_Libelle, TA_Planification, TA_DerniereExecution, TA_Statut, TA_Message, TA_Actif
    FROM dbo.SP_TACHE ORDER BY TA_Code;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Tache_Debut @Code VARCHAR(30)
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE dbo.SP_TACHE SET TA_Statut = 'EN_COURS', TA_DerniereExecution = SYSDATETIME(), TA_Message = NULL WHERE TA_Code = @Code;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_Tache_Fin @Code VARCHAR(30), @Statut VARCHAR(10), @Message NVARCHAR(1000) = NULL
AS
BEGIN
    SET NOCOUNT ON;
    UPDATE dbo.SP_TACHE SET TA_Statut = @Statut, TA_Message = @Message WHERE TA_Code = @Code;
END;
GO
