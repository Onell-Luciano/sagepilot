/* ==========================================================================
   11 — Procédures d'analyse (dashboard décisionnel, éditions)
   L'application n'a que le droit EXECUTE : toute lecture passe par ici.
   Paramètre @DE_No NULL = tous les dépôts (un magasinier reçoit toujours
   son dépôt, imposé côté PHP par le RBAC).
   ========================================================================== */
SET NOCOUNT ON;
USE SAGE_DEMO;
GO

/* --------------------------------------------------------------------------
   KPI d'une période + même période N-1 + état du stock
   -------------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_KPI_Periode
    @Debut DATE, @Fin DATE, @DE_No INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    IF @Debut > @Fin THROW 50001, N'La date de début doit précéder la date de fin.', 1;

    DECLARE @DebutN1 DATE = DATEADD(YEAR, -1, @Debut), @FinN1 DATE = DATEADD(YEAR, -1, @Fin);

    WITH P AS (
        SELECT CASE WHEN DO_Date >= @Debut THEN 'N' ELSE 'N1' END AS Per, DL_MontantHT, DL_MargeHT, DO_Piece, CT_Num
        FROM dbo.vw_VentesLignes
        WHERE (DO_Date BETWEEN @Debut AND @Fin OR DO_Date BETWEEN @DebutN1 AND @FinN1)
          AND (@DE_No IS NULL OR DE_No = @DE_No)
    ),
    A AS (
        SELECT SUM(CASE WHEN Per = 'N'  THEN DL_MontantHT ELSE 0 END) AS CA,
               SUM(CASE WHEN Per = 'N1' THEN DL_MontantHT ELSE 0 END) AS CA_N1,
               SUM(CASE WHEN Per = 'N'  THEN DL_MargeHT ELSE 0 END)   AS Marge,
               SUM(CASE WHEN Per = 'N1' THEN DL_MargeHT ELSE 0 END)   AS Marge_N1,
               COUNT(DISTINCT CASE WHEN Per = 'N' THEN DO_Piece END)  AS NbFactures,
               COUNT(DISTINCT CASE WHEN Per = 'N' THEN CT_Num END)    AS NbClients
        FROM P
    )
    SELECT ISNULL(CA, 0)                                                  AS CA_HT,
           ISNULL(CA_N1, 0)                                               AS CA_HT_N1,
           CASE WHEN ISNULL(CA_N1, 0) = 0 THEN NULL
                ELSE CAST(100.0 * (CA - CA_N1) / CA_N1 AS DECIMAL(9, 2)) END AS Evolution_CA,
           ISNULL(Marge, 0)                                               AS Marge_HT,
           dbo.fn_TauxMarge(ISNULL(Marge, 0), ISNULL(CA, 0))              AS Taux_Marge,
           dbo.fn_TauxMarge(ISNULL(Marge_N1, 0), ISNULL(CA_N1, 0))        AS Taux_Marge_N1,
           NbFactures,
           NbClients,
           CASE WHEN NbFactures = 0 THEN 0 ELSE CAST(CA / NbFactures AS DECIMAL(18, 2)) END AS PanierMoyen,
           (SELECT ISNULL(SUM(AS_MontSto), 0) FROM dbo.vw_Stock WHERE @DE_No IS NULL OR DE_No = @DE_No) AS ValeurStock,
           (SELECT COUNT(*) FROM dbo.vw_Stock WHERE Statut = N'Sous le minimum' AND (@DE_No IS NULL OR DE_No = @DE_No)) AS NbSousMini,
           (SELECT COUNT(*) FROM dbo.vw_Stock WHERE Statut = N'Rupture' AND (@DE_No IS NULL OR DE_No = @DE_No)) AS NbRuptures
    FROM A;
END;
GO

/* CA et marge des 12 mois d'une année, avec N-1 et cumuls (fenêtrage) */
CREATE OR ALTER PROCEDURE dbo.sp_CA_Mensuel
    @Annee INT, @DE_No INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    WITH Mois AS (SELECT m FROM (VALUES (1),(2),(3),(4),(5),(6),(7),(8),(9),(10),(11),(12)) v (m)),
    V AS (
        SELECT YEAR(DO_Date) AS Annee, MONTH(DO_Date) AS m, SUM(DL_MontantHT) AS CA, SUM(DL_MargeHT) AS Marge
        FROM dbo.vw_VentesLignes
        WHERE DO_Date >= DATEFROMPARTS(@Annee - 1, 1, 1) AND DO_Date < DATEFROMPARTS(@Annee + 1, 1, 1)
          AND (@DE_No IS NULL OR DE_No = @DE_No)
        GROUP BY YEAR(DO_Date), MONTH(DO_Date)
    )
    SELECT Mois.m AS Mois,
           ISNULL(n.CA, 0) AS CA_HT, ISNULL(n.Marge, 0) AS Marge_HT, ISNULL(n1.CA, 0) AS CA_HT_N1,
           SUM(ISNULL(n.CA, 0))  OVER (ORDER BY Mois.m ROWS UNBOUNDED PRECEDING) AS CA_Cumul,
           SUM(ISNULL(n1.CA, 0)) OVER (ORDER BY Mois.m ROWS UNBOUNDED PRECEDING) AS CA_Cumul_N1
    FROM Mois
    LEFT JOIN V n  ON n.m  = Mois.m AND n.Annee  = @Annee
    LEFT JOIN V n1 ON n1.m = Mois.m AND n1.Annee = @Annee - 1
    ORDER BY Mois.m;
END;
GO

/* 13 derniers mois glissants jusqu'au mois de @Fin (graphique du rapport CFO) */
CREATE OR ALTER PROCEDURE dbo.sp_CA_13Mois
    @Fin DATE, @DE_No INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @Premier DATE = DATEADD(MONTH, -12, DATEFROMPARTS(YEAR(@Fin), MONTH(@Fin), 1));
    WITH Mois AS (
        SELECT TOP (13) DATEADD(MONTH, ROW_NUMBER() OVER (ORDER BY (SELECT NULL)) - 1, @Premier) AS M FROM sys.all_objects
    )
    SELECT Mois.M AS Mois, ISNULL(SUM(v.DL_MontantHT), 0) AS CA_HT, ISNULL(SUM(v.DL_MargeHT), 0) AS Marge_HT
    FROM Mois
    LEFT JOIN dbo.vw_VentesLignes v
           ON v.DO_Date >= Mois.M AND v.DO_Date < DATEADD(MONTH, 1, Mois.M)
          AND (@DE_No IS NULL OR v.DE_No = @DE_No)
    GROUP BY Mois.M
    ORDER BY Mois.M;
END;
GO

/* CA par famille, comparé à une période de référence (M-1, N-1…) */
CREATE OR ALTER PROCEDURE dbo.sp_CA_Famille
    @Debut DATE, @Fin DATE, @DebutRef DATE = NULL, @FinRef DATE = NULL, @DE_No INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET @DebutRef = ISNULL(@DebutRef, DATEADD(YEAR, -1, @Debut));
    SET @FinRef   = ISNULL(@FinRef,   DATEADD(YEAR, -1, @Fin));

    SELECT f.FA_CodeFamille, f.FA_Intitule,
           ISNULL(SUM(CASE WHEN v.DO_Date BETWEEN @Debut AND @Fin THEN v.DL_MontantHT END), 0)       AS CA_HT,
           ISNULL(SUM(CASE WHEN v.DO_Date BETWEEN @Debut AND @Fin THEN v.DL_MargeHT END), 0)         AS Marge_HT,
           ISNULL(SUM(CASE WHEN v.DO_Date BETWEEN @DebutRef AND @FinRef THEN v.DL_MontantHT END), 0) AS CA_Ref,
           ISNULL(SUM(CASE WHEN v.DO_Date BETWEEN @Debut AND @Fin THEN v.DL_MontantHT END), 0)
         - ISNULL(SUM(CASE WHEN v.DO_Date BETWEEN @DebutRef AND @FinRef THEN v.DL_MontantHT END), 0) AS Ecart,
           CAST(100.0 * ISNULL(SUM(CASE WHEN v.DO_Date BETWEEN @Debut AND @Fin THEN v.DL_MontantHT END), 0)
                / NULLIF(SUM(SUM(CASE WHEN v.DO_Date BETWEEN @Debut AND @Fin THEN v.DL_MontantHT END)) OVER (), 0)
                AS DECIMAL(9, 2))                                                                    AS Part_CA
    FROM dbo.F_FAMILLE f
    LEFT JOIN dbo.vw_VentesLignes v
           ON v.FA_CodeFamille = f.FA_CodeFamille
          AND (v.DO_Date BETWEEN @Debut AND @Fin OR v.DO_Date BETWEEN @DebutRef AND @FinRef)
          AND (@DE_No IS NULL OR v.DE_No = @DE_No)
    GROUP BY f.FA_CodeFamille, f.FA_Intitule
    ORDER BY CA_HT DESC;
END;
GO

/* CA, marge et évolution par dépôt (vue multi-sites) */
CREATE OR ALTER PROCEDURE dbo.sp_CA_Depot
    @Debut DATE, @Fin DATE
AS
BEGIN
    SET NOCOUNT ON;
    DECLARE @DebutN1 DATE = DATEADD(YEAR, -1, @Debut), @FinN1 DATE = DATEADD(YEAR, -1, @Fin);

    SELECT d.DE_No, d.DE_Intitule, d.DE_Ville,
           ISNULL(SUM(CASE WHEN v.DO_Date >= @Debut THEN v.DL_MontantHT END), 0) AS CA_HT,
           ISNULL(SUM(CASE WHEN v.DO_Date >= @Debut THEN v.DL_MargeHT END), 0)   AS Marge_HT,
           ISNULL(SUM(CASE WHEN v.DO_Date <  @Debut THEN v.DL_MontantHT END), 0) AS CA_HT_N1,
           dbo.fn_TauxMarge(ISNULL(SUM(CASE WHEN v.DO_Date >= @Debut THEN v.DL_MargeHT END), 0),
                            ISNULL(SUM(CASE WHEN v.DO_Date >= @Debut THEN v.DL_MontantHT END), 0)) AS Taux_Marge,
           COUNT(DISTINCT CASE WHEN v.DO_Date >= @Debut THEN v.DO_Piece END) AS NbFactures
    FROM dbo.F_DEPOT d
    LEFT JOIN dbo.vw_VentesLignes v
           ON v.DE_No = d.DE_No AND (v.DO_Date BETWEEN @Debut AND @Fin OR v.DO_Date BETWEEN @DebutN1 AND @FinN1)
    GROUP BY d.DE_No, d.DE_Intitule, d.DE_Ville
    ORDER BY d.DE_No;
END;
GO

/* Meilleurs clients, avec part et part cumulée du CA */
CREATE OR ALTER PROCEDURE dbo.sp_Top_Clients
    @Debut DATE, @Fin DATE, @Top INT = 10, @DE_No INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    WITH C AS (
        SELECT CT_Num, CT_Intitule, CT_Ville, COUNT(DISTINCT DO_Piece) AS NbFactures,
               SUM(DL_MontantHT) AS CA_HT, SUM(DL_MargeHT) AS Marge_HT, MAX(DO_Date) AS DerniereFacture
        FROM dbo.vw_VentesLignes
        WHERE DO_Date BETWEEN @Debut AND @Fin AND (@DE_No IS NULL OR DE_No = @DE_No)
        GROUP BY CT_Num, CT_Intitule, CT_Ville
    ),
    R AS (
        SELECT *,
               ROW_NUMBER() OVER (ORDER BY CA_HT DESC, CT_Num) AS Rang,
               CAST(100.0 * CA_HT / NULLIF(SUM(CA_HT) OVER (), 0) AS DECIMAL(9, 2)) AS Part_CA,
               CAST(100.0 * SUM(CA_HT) OVER (ORDER BY CA_HT DESC, CT_Num ROWS UNBOUNDED PRECEDING)
                    / NULLIF(SUM(CA_HT) OVER (), 0) AS DECIMAL(9, 2)) AS Part_Cumulee
        FROM C
    )
    SELECT Rang, CT_Num, CT_Intitule, CT_Ville, NbFactures, CA_HT, Marge_HT,
           dbo.fn_TauxMarge(Marge_HT, CA_HT) AS Taux_Marge, Part_CA, Part_Cumulee, DerniereFacture
    FROM R WHERE Rang <= @Top ORDER BY Rang;
END;
GO

/* Concentration du CA client : dépendance aux gros comptes.
   HHI (indice de Herfindahl) = somme des parts² × 10 000 : < 1 500 peu concentré. */
CREATE OR ALTER PROCEDURE dbo.sp_Concentration_Clients
    @Debut DATE, @Fin DATE, @DE_No INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    WITH C AS (
        SELECT CT_Num, SUM(DL_MontantHT) AS CA
        FROM dbo.vw_VentesLignes
        WHERE DO_Date BETWEEN @Debut AND @Fin AND (@DE_No IS NULL OR DE_No = @DE_No)
        GROUP BY CT_Num
    ),
    R AS (
        SELECT CA,
               ROW_NUMBER() OVER (ORDER BY CA DESC, CT_Num) AS Rang,
               CA / NULLIF(SUM(CA) OVER (), 0) AS Part,
               (SUM(CA) OVER (ORDER BY CA DESC, CT_Num ROWS UNBOUNDED PRECEDING) - CA) / NULLIF(SUM(CA) OVER (), 0) AS PartAvant
        FROM C
    )
    SELECT COUNT(*)                                                        AS NbClients,
           CAST(100.0 * SUM(CASE WHEN Rang <= 5  THEN Part ELSE 0 END) AS DECIMAL(9, 2)) AS Part_Top5,
           CAST(100.0 * SUM(CASE WHEN Rang <= 10 THEN Part ELSE 0 END) AS DECIMAL(9, 2)) AS Part_Top10,
           SUM(CASE WHEN PartAvant < 0.80 THEN 1 ELSE 0 END)               AS NbClients80,
           CAST(100.0 * SUM(CASE WHEN PartAvant < 0.80 THEN 1 ELSE 0 END) / NULLIF(COUNT(*), 0) AS DECIMAL(9, 2)) AS PctClients80,
           CAST(SUM(Part * Part) * 10000 AS DECIMAL(9, 0))                 AS IndiceHHI
    FROM R;
END;
GO

/* --------------------------------------------------------------------------
   Analyse ABC (Pareto) des articles par CA.
   La classe se décide sur la part cumulée AVANT l'article : l'article qui
   franchit 80 % reste en A (sinon le premier article pourrait être en B).
   -------------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_AnalyseABC
    @DateDebut DATE, @DateFin DATE, @DE_No INT = NULL, @SeuilA DECIMAL(5, 2) = 80, @SeuilB DECIMAL(5, 2) = 95
AS
BEGIN
    SET NOCOUNT ON;
    WITH CA AS (
        SELECT AR_Ref, AR_Design, FA_Intitule, SUM(DL_Qte) AS Qte, SUM(DL_MontantHT) AS CA_HT, SUM(DL_MargeHT) AS Marge_HT
        FROM dbo.vw_VentesLignes
        WHERE DO_Date BETWEEN @DateDebut AND @DateFin AND (@DE_No IS NULL OR DE_No = @DE_No)
        GROUP BY AR_Ref, AR_Design, FA_Intitule
    ),
    Cumul AS (
        SELECT *,
               ROW_NUMBER() OVER (ORDER BY CA_HT DESC, AR_Ref) AS Rang,
               100.0 * CA_HT / NULLIF(SUM(CA_HT) OVER (), 0) AS Part,
               100.0 * SUM(CA_HT) OVER (ORDER BY CA_HT DESC, AR_Ref ROWS UNBOUNDED PRECEDING) / NULLIF(SUM(CA_HT) OVER (), 0) AS PctCumul
        FROM CA
    )
    SELECT Rang, AR_Ref, AR_Design, FA_Intitule, Qte, CA_HT, Marge_HT,
           dbo.fn_TauxMarge(Marge_HT, CA_HT) AS Taux_Marge,
           CAST(Part AS DECIMAL(9, 2))     AS Part_CA,
           CAST(PctCumul AS DECIMAL(9, 2)) AS PctCumul,
           CASE WHEN PctCumul - Part < @SeuilA THEN 'A'
                WHEN PctCumul - Part < @SeuilB THEN 'B'
                ELSE 'C' END                AS Classe
    FROM Cumul
    ORDER BY Rang;
END;
GO

/* Synthèse ABC : combien d'articles font quelle part du CA */
CREATE OR ALTER PROCEDURE dbo.sp_AnalyseABC_Synthese
    @DateDebut DATE, @DateFin DATE, @DE_No INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    CREATE TABLE #ABC (Rang INT, AR_Ref NVARCHAR(19), AR_Design NVARCHAR(69), FA_Intitule NVARCHAR(35), Qte DECIMAL(18, 3),
                       CA_HT DECIMAL(18, 2), Marge_HT DECIMAL(18, 2), Taux_Marge DECIMAL(9, 2), Part_CA DECIMAL(9, 2),
                       PctCumul DECIMAL(9, 2), Classe CHAR(1));
    INSERT INTO #ABC EXEC dbo.sp_AnalyseABC @DateDebut, @DateFin, @DE_No;

    SELECT Classe,
           COUNT(*)                                                         AS NbArticles,
           CAST(100.0 * COUNT(*) / SUM(COUNT(*)) OVER () AS DECIMAL(9, 2))  AS Pct_Articles,
           SUM(CA_HT)                                                       AS CA_HT,
           CAST(100.0 * SUM(CA_HT) / NULLIF(SUM(SUM(CA_HT)) OVER (), 0) AS DECIMAL(9, 2)) AS Pct_CA,
           dbo.fn_TauxMarge(SUM(Marge_HT), SUM(CA_HT))                      AS Taux_Marge
    FROM #ABC
    GROUP BY Classe
    ORDER BY Classe;
END;
GO

/* --------------------------------------------------------------------------
   Quantité économique de commande (formule de Wilson) :
       Q* = √(2·D·S / H)
   D : demande annuelle (quantités vendues sur 365 jours glissants)
   S : coût de passation d'une commande (paramètre EOQ_COUT_COMMANDE)
   H : coût de possession unitaire annuel = taux × prix d'achat
   Point de commande = consommation journalière × délai fournisseur moyen
   observé pour la famille + stock de sécurité (seuil mini).
   -------------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_EOQ_Wilson
    @DE_No INT = NULL, @Fin DATE = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET @Fin = ISNULL(@Fin, CAST(GETDATE() AS DATE));
    DECLARE @S FLOAT = (SELECT CAST(PA_Valeur AS FLOAT) FROM dbo.SP_PARAMETRE WHERE PA_Cle = 'EOQ_COUT_COMMANDE');
    DECLARE @Taux FLOAT = (SELECT CAST(PA_Valeur AS FLOAT) FROM dbo.SP_PARAMETRE WHERE PA_Cle = 'EOQ_TAUX_POSSESSION');

    /* Résultats intermédiaires matérialisés en tables temporaires : une CTE n'est PAS
       matérialisée par SQL Server. Écrite en CTE, la moyenne des délais par famille était
       recalculée pour chaque article (48 000 parcours de F_DOCLIGNE, 1,1 million de
       lectures). Voir docs/performance.md. */
    SELECT AR_Ref, SUM(DL_Qte) AS D
    INTO #Demande
    FROM dbo.vw_VentesLignes
    WHERE DO_Date > DATEADD(DAY, -365, @Fin) AND DO_Date <= @Fin AND (@DE_No IS NULL OR DE_No = @DE_No)
    GROUP BY AR_Ref;

    -- Délai moyen observé sur les lignes reçues des 12 derniers mois, par famille (BR → BC via DL_PieceBC)
    SELECT a.FA_CodeFamille, AVG(CAST(DATEDIFF(DAY, bc.DO_Date, br.DO_Date) AS FLOAT)) AS Delai
    INTO #DelaiFamille
    FROM dbo.F_DOCLIGNE l
    JOIN dbo.F_DOCENTETE br ON br.DO_Domaine = 1 AND br.DO_Type = 13 AND br.DO_Piece = l.DO_Piece
    JOIN dbo.F_DOCENTETE bc ON bc.DO_Domaine = 1 AND bc.DO_Type = 12 AND bc.DO_Piece = l.DL_PieceBC
    JOIN dbo.F_ARTICLE a ON a.AR_Ref = l.AR_Ref
    WHERE l.DO_Domaine = 1 AND l.DO_Type = 13 AND br.DO_Date > DATEADD(DAY, -365, @Fin)
    GROUP BY a.FA_CodeFamille;

    WITH Stock AS (
        SELECT AR_Ref, SUM(AS_QteSto) AS QteSto, SUM(AS_QteMini) AS QteMini
        FROM dbo.F_ARTSTOCK WHERE @DE_No IS NULL OR DE_No = @DE_No
        GROUP BY AR_Ref
    ),
    Calcul AS (
        SELECT a.AR_Ref, a.AR_Design, f.FA_Intitule, a.AR_PrixAch,
               CAST(d.D AS FLOAT) AS D,
               @Taux * a.AR_PrixAch AS H,
               SQRT(2.0 * d.D * @S / NULLIF(@Taux * a.AR_PrixAch, 0)) AS QEtoile,
               ISNULL(df.Delai, 14) AS Delai,
               s.QteSto, s.QteMini
        FROM #Demande d
        JOIN dbo.F_ARTICLE a ON a.AR_Ref = d.AR_Ref
        JOIN dbo.F_FAMILLE f ON f.FA_CodeFamille = a.FA_CodeFamille
        LEFT JOIN #DelaiFamille df ON df.FA_CodeFamille = a.FA_CodeFamille
        LEFT JOIN Stock s ON s.AR_Ref = a.AR_Ref
        WHERE a.AR_Sommeil = 0 AND a.AR_PrixAch > 0
    )
    SELECT AR_Ref, AR_Design, FA_Intitule,
           CAST(D AS DECIMAL(18, 0))                                       AS DemandeAnnuelle,
           CAST(CEILING(QEtoile) AS DECIMAL(18, 0))                        AS QteEconomique,
           CAST(D / NULLIF(CEILING(QEtoile), 0) AS DECIMAL(9, 1))          AS NbCommandesAn,
           CAST(365.0 / NULLIF(D / NULLIF(CEILING(QEtoile), 0), 0) AS DECIMAL(9, 0)) AS PeriodiciteJours,
           CAST((D / NULLIF(CEILING(QEtoile), 0)) * @S + (CEILING(QEtoile) / 2.0) * H AS DECIMAL(18, 0)) AS CoutAnnuel,
           CAST(Delai AS DECIMAL(9, 1))                                    AS DelaiFournisseurJours,
           CAST(CEILING(D / 365.0 * Delai + ISNULL(QteMini, 0)) AS DECIMAL(18, 0)) AS PointCommande,
           CAST(ISNULL(QteSto, 0) AS DECIMAL(18, 0))                       AS StockActuel,
           CASE WHEN ISNULL(QteSto, 0) <= CEILING(D / 365.0 * Delai + ISNULL(QteMini, 0)) THEN 1 ELSE 0 END AS ACommander
    FROM Calcul
    ORDER BY ACommander DESC, D * AR_PrixAch DESC;
END;
GO

/* --------------------------------------------------------------------------
   Rotation et couverture du stock.
   Couverture (jours) = stock / consommation journalière moyenne
   Rotation annuelle = coût des ventes sur 365 j / valeur du stock
   -------------------------------------------------------------------------- */
CREATE OR ALTER PROCEDURE dbo.sp_RotationStock
    @DE_No INT = NULL, @Jours INT = 90, @Fin DATE = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SET @Fin = ISNULL(@Fin, CAST(GETDATE() AS DATE));

    WITH Conso AS (
        SELECT AR_Ref, DE_No,
               SUM(CASE WHEN DO_Date > DATEADD(DAY, -@Jours, @Fin) THEN DL_Qte ELSE 0 END) / CAST(@Jours AS FLOAT) AS ParJour,
               SUM(DL_CoutHT) AS Cout365
        FROM dbo.vw_VentesLignes
        WHERE DO_Date > DATEADD(DAY, -365, @Fin) AND DO_Date <= @Fin AND (@DE_No IS NULL OR DE_No = @DE_No)
        GROUP BY AR_Ref, DE_No
    )
    SELECT s.AR_Ref, s.AR_Design, s.FA_Intitule, s.DE_No, s.DE_Intitule, s.AS_QteSto, s.AS_QteMini, s.AS_MontSto,
           CAST(ISNULL(c.ParJour, 0) AS DECIMAL(18, 3))                                         AS ConsoJour,
           CASE WHEN ISNULL(c.ParJour, 0) = 0 THEN NULL
                ELSE CAST(s.AS_QteSto / c.ParJour AS DECIMAL(9, 0)) END                         AS CouvertureJours,
           CASE WHEN s.AS_MontSto = 0 THEN NULL
                ELSE CAST(ISNULL(c.Cout365, 0) / s.AS_MontSto AS DECIMAL(9, 1)) END             AS RotationAn,
           CASE WHEN ISNULL(c.ParJour, 0) = 0 AND s.AS_QteSto > 0 THEN N'Dormant'
                WHEN s.AS_QteSto <= 0 THEN N'Rupture'
                WHEN s.AS_QteSto / c.ParJour < 7 THEN N'Rupture imminente'
                WHEN s.AS_QteSto / c.ParJour > 120 THEN N'Surstock'
                ELSE N'Normal' END                                                              AS Diagnostic
    FROM dbo.vw_Stock s
    LEFT JOIN Conso c ON c.AR_Ref = s.AR_Ref AND c.DE_No = s.DE_No
    WHERE @DE_No IS NULL OR s.DE_No = @DE_No
    ORDER BY CASE WHEN ISNULL(c.ParJour, 0) = 0 THEN 999999 ELSE s.AS_QteSto / c.ParJour END, s.AR_Ref;
END;
GO

/* Synthèse de la couverture pour le tableau de bord */
CREATE OR ALTER PROCEDURE dbo.sp_RotationStock_Synthese
    @DE_No INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    CREATE TABLE #R (AR_Ref NVARCHAR(19), AR_Design NVARCHAR(69), FA_Intitule NVARCHAR(35), DE_No INT, DE_Intitule NVARCHAR(35),
                     AS_QteSto DECIMAL(18, 3), AS_QteMini DECIMAL(18, 3), AS_MontSto DECIMAL(18, 2), ConsoJour DECIMAL(18, 3),
                     CouvertureJours DECIMAL(9, 0), RotationAn DECIMAL(9, 1), Diagnostic NVARCHAR(20));
    INSERT INTO #R EXEC dbo.sp_RotationStock @DE_No;

    SELECT Diagnostic, COUNT(*) AS NbLignes, SUM(AS_MontSto) AS Valeur,
           CAST(100.0 * SUM(AS_MontSto) / NULLIF(SUM(SUM(AS_MontSto)) OVER (), 0) AS DECIMAL(9, 2)) AS Pct_Valeur
    FROM #R GROUP BY Diagnostic
    ORDER BY CASE Diagnostic WHEN N'Rupture' THEN 1 WHEN N'Rupture imminente' THEN 2 WHEN N'Normal' THEN 3
                             WHEN N'Surstock' THEN 4 ELSE 5 END;
END;
GO

/* Délais fournisseurs : délai réel, promis, retard, ponctualité, régularité */
CREATE OR ALTER PROCEDURE dbo.sp_DelaiFournisseur
    @Debut DATE, @Fin DATE
AS
BEGIN
    SET NOCOUNT ON;
    SELECT CT_Num, CT_Intitule,
           COUNT(*)                                                           AS NbReceptions,
           CAST(AVG(CAST(DelaiJours AS FLOAT)) AS DECIMAL(9, 1))              AS DelaiMoyen,
           CAST(AVG(CAST(DelaiPromisJours AS FLOAT)) AS DECIMAL(9, 1))        AS DelaiPromisMoyen,
           CAST(AVG(CAST(RetardJours AS FLOAT)) AS DECIMAL(9, 1))             AS RetardMoyen,
           CAST(100.0 * SUM(CASE WHEN RetardJours <= 0 THEN 1 ELSE 0 END) / COUNT(*) AS DECIMAL(9, 1)) AS PctALHeure,
           CAST(ISNULL(STDEV(DelaiJours), 0) AS DECIMAL(9, 1))                AS EcartTypeDelai,
           SUM(DO_TotalHT)                                                    AS MontantReceptionne
    FROM dbo.vw_ReceptionsFournisseurs
    WHERE DateReception BETWEEN @Debut AND @Fin
    GROUP BY CT_Num, CT_Intitule
    ORDER BY RetardMoyen DESC;
END;
GO

/* Commandes fournisseurs non encore réceptionnées */
CREATE OR ALTER PROCEDURE dbo.sp_CommandesEnAttente
AS
BEGIN
    SET NOCOUNT ON;
    SELECT bc.DO_Piece, bc.DO_Date, bc.DO_DateLivr, bc.DO_Tiers AS CT_Num, t.CT_Intitule, bc.DO_TotalHT,
           DATEDIFF(DAY, bc.DO_DateLivr, CAST(GETDATE() AS DATE)) AS JoursRetard
    FROM dbo.F_DOCENTETE bc
    JOIN dbo.F_COMPTET t ON t.CT_Num = bc.DO_Tiers
    WHERE bc.DO_Domaine = 1 AND bc.DO_Type = 12
      AND NOT EXISTS (SELECT 1 FROM dbo.F_DOCLIGNE l WHERE l.DL_PieceBC = bc.DO_Piece)
    ORDER BY bc.DO_DateLivr;
END;
GO

/* État du stock, filtrable (dépôt, statut, recherche) */
CREATE OR ALTER PROCEDURE dbo.sp_Stock
    @DE_No INT = NULL, @Filtre VARCHAR(10) = 'TOUS', @Recherche NVARCHAR(69) = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SELECT AR_Ref, AR_Design, FA_Intitule, DE_No, DE_Intitule, AS_QteSto, AS_QteMini, AS_QteMaxi, AS_MontSto,
           Statut, QteACommander
    FROM dbo.vw_Stock
    WHERE (@DE_No IS NULL OR DE_No = @DE_No)
      AND (@Filtre = 'TOUS'
           OR (@Filtre = 'ALERTES'  AND Statut IN (N'Rupture', N'Sous le minimum'))
           OR (@Filtre = 'SURSTOCK' AND Statut = N'Surstock'))
      AND (@Recherche IS NULL OR AR_Ref LIKE N'%' + @Recherche + N'%' OR AR_Design LIKE N'%' + @Recherche + N'%')
    ORDER BY CASE Statut WHEN N'Rupture' THEN 0 WHEN N'Sous le minimum' THEN 1 WHEN N'Surstock' THEN 2 ELSE 3 END,
             AR_Ref, DE_No;
END;
GO

CREATE OR ALTER PROCEDURE dbo.sp_StockSousMini
    @DE_No INT = NULL
AS
BEGIN
    SET NOCOUNT ON;
    SELECT * FROM dbo.vw_StockSousMini
    WHERE @DE_No IS NULL OR DE_No = @DE_No
    ORDER BY CASE Statut WHEN N'Rupture' THEN 0 ELSE 1 END, ValeurACommander DESC;
END;
GO
