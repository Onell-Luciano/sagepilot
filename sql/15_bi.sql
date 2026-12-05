/* ==========================================================================
   15 — Modèle en étoile pour Power BI (schéma bi)
   Le compte sagepilot_bi n'a que SELECT sur ce schéma : Power BI ne voit
   ni les tables Sage, ni les tables applicatives (mots de passe, audit).
   Connexion : docs/power-bi.md.
   ========================================================================== */
SET NOCOUNT ON;
USE SAGE_DEMO;
GO

CREATE OR ALTER VIEW bi.vw_DimDate
AS
WITH Bornes AS (
    SELECT DATEFROMPARTS(YEAR(MIN(DO_Date)), 1, 1) AS Debut, DATEFROMPARTS(YEAR(MAX(DO_Date)), 12, 31) AS Fin
    FROM dbo.F_DOCENTETE
),
Jours AS (
    SELECT TOP (4000) DATEADD(DAY, ROW_NUMBER() OVER (ORDER BY (SELECT NULL)) - 1, b.Debut) AS D, b.Fin
    FROM Bornes b CROSS JOIN sys.all_objects a CROSS JOIN sys.all_objects c
)
SELECT CAST(FORMAT(D, 'yyyyMMdd') AS INT) AS DateCle,
       D AS [Date],
       YEAR(D) AS Annee,
       DATEPART(QUARTER, D) AS Trimestre,
       MONTH(D) AS Mois,
       FORMAT(D, 'MMMM', 'fr-FR') AS NomMois,
       FORMAT(D, 'yyyy-MM') AS AnneeMois,
       DATEPART(ISO_WEEK, D) AS SemaineIso,
       FORMAT(D, 'dddd', 'fr-FR') AS NomJour
FROM Jours WHERE D <= Fin;
GO

CREATE OR ALTER VIEW bi.vw_DimArticle
AS
SELECT a.AR_Ref AS ArticleCle, a.AR_Design AS Article, f.FA_CodeFamille AS FamilleCode, f.FA_Intitule AS Famille,
       a.AR_PrixAch AS PrixAchat, a.AR_PrixVen AS PrixVente, a.AR_Sommeil AS EnSommeil
FROM dbo.F_ARTICLE a JOIN dbo.F_FAMILLE f ON f.FA_CodeFamille = a.FA_CodeFamille;
GO

CREATE OR ALTER VIEW bi.vw_DimTiers
AS
SELECT CT_Num AS TiersCle, CT_Intitule AS Tiers, CASE CT_Type WHEN 0 THEN N'Client' ELSE N'Fournisseur' END AS TypeTiers,
       CT_Ville AS Ville, CT_Pays AS Pays
FROM dbo.F_COMPTET;
GO

CREATE OR ALTER VIEW bi.vw_DimDepot
AS
SELECT DE_No AS DepotCle, DE_Intitule AS Depot, DE_Ville AS Ville FROM dbo.F_DEPOT;
GO

/* Fait ventes au grain de la ligne de facture */
CREATE OR ALTER VIEW bi.vw_FaitVentes
AS
SELECT CAST(FORMAT(DO_Date, 'yyyyMMdd') AS INT) AS DateCle, AR_Ref AS ArticleCle, CT_Num AS TiersCle, DE_No AS DepotCle,
       DO_Piece AS Piece, DL_Qte AS Quantite, DL_MontantHT AS CA_HT, DL_CoutHT AS Cout_HT, DL_MargeHT AS Marge_HT
FROM dbo.vw_VentesLignes;
GO

/* Photo du stock courant */
CREATE OR ALTER VIEW bi.vw_FaitStock
AS
SELECT AR_Ref AS ArticleCle, DE_No AS DepotCle, AS_QteSto AS Quantite, AS_QteMini AS SeuilMini, AS_QteMaxi AS SeuilMaxi,
       AS_MontSto AS Valeur, Statut
FROM dbo.vw_Stock;
GO

/* Réceptions fournisseurs (délais) */
CREATE OR ALTER VIEW bi.vw_FaitReceptions
AS
SELECT CAST(FORMAT(DateReception, 'yyyyMMdd') AS INT) AS DateCle, CT_Num AS TiersCle, PieceCommande, PieceReception,
       DelaiJours, DelaiPromisJours, RetardJours, DO_TotalHT AS Montant_HT
FROM dbo.vw_ReceptionsFournisseurs;
GO
