/* ==========================================================================
   01 — Tables de la gestion commerciale, à la manière de Sage 100
   Noms de tables et préfixes de colonnes repris de Sage (F_ARTICLE / AR_,
   F_COMPTET / CT_, F_DOCENTETE / DO_, F_DOCLIGNE / DL_…), en version
   simplifiée : la vraie base compte des centaines de colonnes par table.
   À vérifier dans la documentation Sage avant d'en parler comme d'une
   référence exacte (voir docs/sage100-correspondance.md).
   ========================================================================== */
SET NOCOUNT ON;
USE SAGE_DEMO;
GO

CREATE TABLE dbo.F_FAMILLE (
    FA_CodeFamille  NVARCHAR(11)  NOT NULL CONSTRAINT PK_F_FAMILLE PRIMARY KEY,
    FA_Intitule     NVARCHAR(35)  NOT NULL
);

CREATE TABLE dbo.F_ARTICLE (
    AR_Ref          NVARCHAR(19)   NOT NULL CONSTRAINT PK_F_ARTICLE PRIMARY KEY,
    AR_Design       NVARCHAR(69)   NOT NULL,
    FA_CodeFamille  NVARCHAR(11)   NOT NULL CONSTRAINT FK_F_ARTICLE_FAMILLE REFERENCES dbo.F_FAMILLE (FA_CodeFamille),
    AR_PrixAch      DECIMAL(18, 2) NOT NULL CONSTRAINT CK_F_ARTICLE_PRIXACH CHECK (AR_PrixAch >= 0),
    AR_PrixVen      DECIMAL(18, 2) NOT NULL CONSTRAINT CK_F_ARTICLE_PRIXVEN CHECK (AR_PrixVen >= 0),
    AR_UniteVen     NVARCHAR(10)   NOT NULL CONSTRAINT DF_F_ARTICLE_UNITE DEFAULT (N'U'),
    AR_Sommeil      BIT            NOT NULL CONSTRAINT DF_F_ARTICLE_SOMMEIL DEFAULT (0),
    cbCreation      DATETIME2(0)   NOT NULL CONSTRAINT DF_F_ARTICLE_CREATION DEFAULT (SYSDATETIME()),
    cbModification  DATETIME2(0)   NOT NULL CONSTRAINT DF_F_ARTICLE_MODIF DEFAULT (SYSDATETIME())
);

CREATE TABLE dbo.F_DEPOT (
    DE_No           INT           NOT NULL CONSTRAINT PK_F_DEPOT PRIMARY KEY,
    DE_Intitule     NVARCHAR(35)  NOT NULL,
    DE_Ville        NVARCHAR(35)  NOT NULL
);

CREATE TABLE dbo.F_ARTSTOCK (
    AR_Ref          NVARCHAR(19)   NOT NULL CONSTRAINT FK_F_ARTSTOCK_ARTICLE REFERENCES dbo.F_ARTICLE (AR_Ref),
    DE_No           INT            NOT NULL CONSTRAINT FK_F_ARTSTOCK_DEPOT REFERENCES dbo.F_DEPOT (DE_No),
    AS_QteSto       DECIMAL(18, 3) NOT NULL CONSTRAINT DF_F_ARTSTOCK_QTE DEFAULT (0),
    AS_QteMini      DECIMAL(18, 3) NOT NULL CONSTRAINT DF_F_ARTSTOCK_MINI DEFAULT (0),
    AS_QteMaxi      DECIMAL(18, 3) NOT NULL CONSTRAINT DF_F_ARTSTOCK_MAXI DEFAULT (0),
    AS_MontSto      DECIMAL(18, 2) NOT NULL CONSTRAINT DF_F_ARTSTOCK_MONT DEFAULT (0),
    CONSTRAINT PK_F_ARTSTOCK PRIMARY KEY (AR_Ref, DE_No),
    CONSTRAINT CK_F_ARTSTOCK_SEUILS CHECK (AS_QteMini >= 0 AND AS_QteMaxi >= AS_QteMini)
);

CREATE TABLE dbo.F_COMPTET (
    CT_Num          NVARCHAR(17)  NOT NULL CONSTRAINT PK_F_COMPTET PRIMARY KEY,
    CT_Intitule     NVARCHAR(69)  NOT NULL,
    CT_Type         TINYINT       NOT NULL CONSTRAINT CK_F_COMPTET_TYPE CHECK (CT_Type IN (0, 1)),  -- 0 client, 1 fournisseur
    CT_Ville        NVARCHAR(35)  NOT NULL,
    CT_Pays         NVARCHAR(35)  NOT NULL CONSTRAINT DF_F_COMPTET_PAYS DEFAULT (N'Madagascar'),
    CT_Sommeil      BIT           NOT NULL CONSTRAINT DF_F_COMPTET_SOMMEIL DEFAULT (0)
);

/* DO_Domaine : 0 vente, 1 achat
   DO_Type    : ventes 0 devis, 1 bon de commande, 3 bon de livraison, 6 facture, 7 facture comptabilisée
                achats 12 bon de commande, 13 bon de livraison, 16 facture, 17 facture comptabilisée
   DO_DateLivr : date de livraison prévue (sur les bons de commande) */
CREATE TABLE dbo.F_DOCENTETE (
    DO_Domaine      TINYINT        NOT NULL CONSTRAINT CK_F_DOCENTETE_DOMAINE CHECK (DO_Domaine IN (0, 1)),
    DO_Type         SMALLINT       NOT NULL,
    DO_Piece        NVARCHAR(13)   NOT NULL,
    DO_Date         DATE           NOT NULL,
    DO_DateLivr     DATE           NULL,
    DO_Tiers        NVARCHAR(17)   NOT NULL CONSTRAINT FK_F_DOCENTETE_TIERS REFERENCES dbo.F_COMPTET (CT_Num),
    DE_No           INT            NOT NULL CONSTRAINT FK_F_DOCENTETE_DEPOT REFERENCES dbo.F_DEPOT (DE_No),
    DO_TotalHT      DECIMAL(18, 2) NOT NULL CONSTRAINT DF_F_DOCENTETE_HT DEFAULT (0),
    DO_TotalTTC     DECIMAL(18, 2) NOT NULL CONSTRAINT DF_F_DOCENTETE_TTC DEFAULT (0),
    cbMarq          INT IDENTITY(1, 1) NOT NULL CONSTRAINT UQ_F_DOCENTETE_CBMARQ UNIQUE,
    CONSTRAINT PK_F_DOCENTETE PRIMARY KEY (DO_Domaine, DO_Type, DO_Piece)
);

/* DL_PieceBC : pièce du bon de commande d'origine (traçabilité commande → livraison, comme dans Sage) */
CREATE TABLE dbo.F_DOCLIGNE (
    cbMarq          INT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_F_DOCLIGNE PRIMARY KEY,
    DO_Domaine      TINYINT        NOT NULL,
    DO_Type         SMALLINT       NOT NULL,
    DO_Piece        NVARCHAR(13)   NOT NULL,
    DL_Ligne        INT            NOT NULL,
    AR_Ref          NVARCHAR(19)   NOT NULL CONSTRAINT FK_F_DOCLIGNE_ARTICLE REFERENCES dbo.F_ARTICLE (AR_Ref),
    DL_Design       NVARCHAR(69)   NOT NULL,
    DL_Qte          DECIMAL(18, 3) NOT NULL CONSTRAINT CK_F_DOCLIGNE_QTE CHECK (DL_Qte > 0),
    DL_PrixUnitaire DECIMAL(18, 2) NOT NULL,
    DL_PrixRU       DECIMAL(18, 2) NOT NULL,  -- prix de revient unitaire, pour la marge
    DL_Remise       DECIMAL(5, 2)  NOT NULL CONSTRAINT DF_F_DOCLIGNE_REMISE DEFAULT (0),
    DL_MontantHT    AS CAST(ROUND(DL_Qte * DL_PrixUnitaire * (1 - DL_Remise / 100), 2) AS DECIMAL(18, 2)) PERSISTED,
    DL_PieceBC      NVARCHAR(13)   NULL,
    DE_No           INT            NOT NULL CONSTRAINT FK_F_DOCLIGNE_DEPOT REFERENCES dbo.F_DEPOT (DE_No),
    CONSTRAINT FK_F_DOCLIGNE_DOCENTETE FOREIGN KEY (DO_Domaine, DO_Type, DO_Piece)
        REFERENCES dbo.F_DOCENTETE (DO_Domaine, DO_Type, DO_Piece) ON DELETE CASCADE,
    CONSTRAINT UQ_F_DOCLIGNE_LIGNE UNIQUE (DO_Domaine, DO_Type, DO_Piece, DL_Ligne)
);
GO
