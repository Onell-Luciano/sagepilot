/* ==========================================================================
   10 — Fonctions et vues
   Rejouable (CREATE OR ALTER) : exécuté à chaque démarrage.
   ========================================================================== */
SET NOCOUNT ON;
USE SAGE_DEMO;
GO

/* Taux de marge en %, sans division par zéro (fonction pure, sans accès aux données) */
CREATE OR ALTER FUNCTION dbo.fn_TauxMarge (@MargeHT DECIMAL(18, 2), @CAHT DECIMAL(18, 2))
RETURNS DECIMAL(9, 2)
WITH SCHEMABINDING
AS
BEGIN
    RETURN CASE WHEN ISNULL(@CAHT, 0) = 0 THEN 0 ELSE CAST(100.0 * @MargeHT / @CAHT AS DECIMAL(9, 2)) END;
END;
GO

/* --------------------------------------------------------------------------
   Marge d'un article sur une période : deux écritures du même calcul.

   1) Fonction scalaire. Historiquement exécutée ligne par ligne (RBAR),
      opaque pour l'optimiseur (estimation fixe, pas de parallélisme).
      SQL Server 2019+ sait parfois l'« inliner » (Scalar UDF Inlining),
      mais pas toujours : dépend de la construction de la fonction.
   2) Fonction table inline (iTVF) : une simple requête paramétrée que
      l'optimiseur déplie dans la requête appelante, comme une vue.
      C'est la forme à préférer. Comparaison chiffrée : docs/performance.md.
   -------------------------------------------------------------------------- */
CREATE OR ALTER FUNCTION dbo.fn_MargeArticle (@AR_Ref NVARCHAR(19), @Debut DATE, @Fin DATE)
RETURNS DECIMAL(9, 2)
AS
BEGIN
    DECLARE @CA DECIMAL(18, 2), @Cout DECIMAL(18, 2);

    SELECT @CA = SUM(l.DL_MontantHT), @Cout = SUM(l.DL_Qte * l.DL_PrixRU)
    FROM dbo.F_DOCLIGNE l
    JOIN dbo.F_DOCENTETE e ON e.DO_Domaine = l.DO_Domaine AND e.DO_Type = l.DO_Type AND e.DO_Piece = l.DO_Piece
    WHERE l.AR_Ref = @AR_Ref AND e.DO_Domaine = 0 AND e.DO_Type IN (6, 7)
      AND e.DO_Date BETWEEN @Debut AND @Fin;

    RETURN CASE WHEN ISNULL(@CA, 0) = 0 THEN 0 ELSE CAST(100.0 * (@CA - @Cout) / @CA AS DECIMAL(9, 2)) END;
END;
GO

CREATE OR ALTER FUNCTION dbo.fn_MargeArticle_Inline (@AR_Ref NVARCHAR(19), @Debut DATE, @Fin DATE)
RETURNS TABLE
WITH SCHEMABINDING
AS
RETURN
    SELECT ISNULL(SUM(l.DL_MontantHT), 0)                                     AS CA_HT,
           ISNULL(SUM(l.DL_MontantHT - l.DL_Qte * l.DL_PrixRU), 0)            AS Marge_HT,
           CASE WHEN ISNULL(SUM(l.DL_MontantHT), 0) = 0 THEN CAST(0 AS DECIMAL(9, 2))
                ELSE CAST(100.0 * SUM(l.DL_MontantHT - l.DL_Qte * l.DL_PrixRU) / SUM(l.DL_MontantHT) AS DECIMAL(9, 2))
           END                                                                AS Taux_Marge
    FROM dbo.F_DOCLIGNE l
    JOIN dbo.F_DOCENTETE e ON e.DO_Domaine = l.DO_Domaine AND e.DO_Type = l.DO_Type AND e.DO_Piece = l.DO_Piece
    WHERE l.AR_Ref = @AR_Ref AND e.DO_Domaine = 0 AND e.DO_Type IN (6, 7)
      AND e.DO_Date BETWEEN @Debut AND @Fin;
GO

/* Lignes de factures de vente enrichies : base de toutes les analyses.
   Le CA ne compte que les factures (types 6 et 7), jamais devis ni commandes. */
CREATE OR ALTER VIEW dbo.vw_VentesLignes
AS
SELECT e.DO_Piece, e.DO_Date, e.DO_Type, e.DO_Tiers AS CT_Num, t.CT_Intitule, t.CT_Ville,
       l.DE_No, d.DE_Intitule, l.AR_Ref, a.AR_Design, a.FA_CodeFamille, f.FA_Intitule,
       l.DL_Qte, l.DL_MontantHT,
       CAST(l.DL_Qte * l.DL_PrixRU AS DECIMAL(18, 2))                     AS DL_CoutHT,
       CAST(l.DL_MontantHT - l.DL_Qte * l.DL_PrixRU AS DECIMAL(18, 2))    AS DL_MargeHT
FROM dbo.F_DOCLIGNE  l
JOIN dbo.F_DOCENTETE e ON e.DO_Domaine = l.DO_Domaine AND e.DO_Type = l.DO_Type AND e.DO_Piece = l.DO_Piece
JOIN dbo.F_COMPTET   t ON t.CT_Num = e.DO_Tiers
JOIN dbo.F_ARTICLE   a ON a.AR_Ref = l.AR_Ref
JOIN dbo.F_FAMILLE   f ON f.FA_CodeFamille = a.FA_CodeFamille
JOIN dbo.F_DEPOT     d ON d.DE_No = l.DE_No
WHERE e.DO_Domaine = 0 AND e.DO_Type IN (6, 7);
GO

/* Stock par article et dépôt, avec statut (articles actifs seulement) */
CREATE OR ALTER VIEW dbo.vw_Stock
AS
SELECT s.AR_Ref, a.AR_Design, a.FA_CodeFamille, f.FA_Intitule, s.DE_No, d.DE_Intitule,
       s.AS_QteSto, s.AS_QteMini, s.AS_QteMaxi, s.AS_MontSto, a.AR_PrixAch,
       CASE WHEN s.AS_QteSto <= 0            THEN N'Rupture'
            WHEN s.AS_QteSto <  s.AS_QteMini THEN N'Sous le minimum'
            WHEN s.AS_QteSto >  s.AS_QteMaxi THEN N'Surstock'
            ELSE N'Normal' END                                              AS Statut,
       CASE WHEN s.AS_QteSto < s.AS_QteMini THEN s.AS_QteMaxi - s.AS_QteSto ELSE 0 END AS QteACommander
FROM dbo.F_ARTSTOCK s
JOIN dbo.F_ARTICLE  a ON a.AR_Ref = s.AR_Ref
JOIN dbo.F_FAMILLE  f ON f.FA_CodeFamille = a.FA_CodeFamille
JOIN dbo.F_DEPOT    d ON d.DE_No = s.DE_No
WHERE a.AR_Sommeil = 0;
GO

/* Articles sous le seuil minimum, par dépôt, avec la valeur à réapprovisionner */
CREATE OR ALTER VIEW dbo.vw_StockSousMini
AS
SELECT AR_Ref, AR_Design, FA_Intitule, DE_No, DE_Intitule, AS_QteSto, AS_QteMini, AS_QteMaxi, Statut,
       QteACommander,
       CAST(QteACommander * AR_PrixAch AS DECIMAL(18, 2)) AS ValeurACommander
FROM dbo.vw_Stock
WHERE AS_QteSto < AS_QteMini;
GO

/* Réceptions fournisseurs : chaque bon de réception relié à sa commande
   par DL_PieceBC, avec délai réel, délai promis et retard */
CREATE OR ALTER VIEW dbo.vw_ReceptionsFournisseurs
AS
SELECT br.DO_Piece                                        AS PieceReception,
       bc.DO_Piece                                        AS PieceCommande,
       br.DO_Tiers                                        AS CT_Num,
       t.CT_Intitule,
       bc.DO_Date                                         AS DateCommande,
       bc.DO_DateLivr                                     AS DatePromise,
       br.DO_Date                                         AS DateReception,
       DATEDIFF(DAY, bc.DO_Date, br.DO_Date)              AS DelaiJours,
       DATEDIFF(DAY, bc.DO_Date, bc.DO_DateLivr)          AS DelaiPromisJours,
       DATEDIFF(DAY, bc.DO_DateLivr, br.DO_Date)          AS RetardJours,
       br.DO_TotalHT
FROM dbo.F_DOCENTETE br
CROSS APPLY (SELECT TOP (1) l.DL_PieceBC FROM dbo.F_DOCLIGNE l
             WHERE l.DO_Domaine = br.DO_Domaine AND l.DO_Type = br.DO_Type AND l.DO_Piece = br.DO_Piece
               AND l.DL_PieceBC IS NOT NULL) lien
JOIN dbo.F_DOCENTETE bc ON bc.DO_Domaine = 1 AND bc.DO_Type = 12 AND bc.DO_Piece = lien.DL_PieceBC
JOIN dbo.F_COMPTET t ON t.CT_Num = br.DO_Tiers
WHERE br.DO_Domaine = 1 AND br.DO_Type = 13;
GO
