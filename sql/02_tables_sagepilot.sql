/* ==========================================================================
   02 — Tables propres à SagePilot (préfixe SP_)
   Comme les tables personnalisées qu'on ajoute à côté d'une base Sage :
   jamais de modification des tables F_, des tables à part et préfixées.
   ========================================================================== */
SET NOCOUNT ON;
USE SAGE_DEMO;
GO

/* --- Utilisateurs de l'application et rôles (RBAC) ----------------------- */
CREATE TABLE dbo.SP_UTILISATEUR (
    UT_Id                 INT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_SP_UTILISATEUR PRIMARY KEY,
    UT_Login              NVARCHAR(50)   NOT NULL CONSTRAINT UQ_SP_UTILISATEUR_LOGIN UNIQUE,
    UT_NomComplet         NVARCHAR(100)  NOT NULL,
    UT_Email              NVARCHAR(150)  NOT NULL,
    UT_MotDePasse         NVARCHAR(255)  NOT NULL,             -- hash password_hash() (Argon2id / bcrypt), jamais le mot de passe
    UT_Role               VARCHAR(20)    NOT NULL CONSTRAINT CK_SP_UTILISATEUR_ROLE CHECK (UT_Role IN ('ADMIN', 'CONTROLEUR', 'MAGASINIER')),
    DE_No                 INT            NULL CONSTRAINT FK_SP_UTILISATEUR_DEPOT REFERENCES dbo.F_DEPOT (DE_No),
    UT_Actif              BIT            NOT NULL CONSTRAINT DF_SP_UTILISATEUR_ACTIF DEFAULT (1),
    UT_DoitChangerMdp     BIT            NOT NULL CONSTRAINT DF_SP_UTILISATEUR_CHANGER DEFAULT (0),
    UT_EchecsConnexion    INT            NOT NULL CONSTRAINT DF_SP_UTILISATEUR_ECHECS DEFAULT (0),
    UT_VerrouilleJusqua   DATETIME2(0)   NULL,
    UT_DerniereConnexion  DATETIME2(0)   NULL,
    UT_Creation           DATETIME2(0)   NOT NULL CONSTRAINT DF_SP_UTILISATEUR_CREATION DEFAULT (SYSDATETIME()),
    -- Un magasinier est toujours rattaché à un dépôt
    CONSTRAINT CK_SP_UTILISATEUR_DEPOT CHECK (UT_Role <> 'MAGASINIER' OR DE_No IS NOT NULL)
);

/* --- Audit des données (alimenté par triggers, voir 08_triggers_audit.sql) */
CREATE TABLE dbo.SP_AUDIT_LOG (
    AU_Id           BIGINT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_SP_AUDIT_LOG PRIMARY KEY,
    AU_Date         DATETIME2(3)   NOT NULL CONSTRAINT DF_SP_AUDIT_LOG_DATE DEFAULT (SYSDATETIME()),
    AU_Utilisateur  NVARCHAR(128)  NOT NULL,                  -- utilisateur applicatif (SESSION_CONTEXT) ou login SQL
    AU_LoginSql     NVARCHAR(128)  NOT NULL CONSTRAINT DF_SP_AUDIT_LOG_LOGIN DEFAULT (ORIGINAL_LOGIN()),
    AU_Application  NVARCHAR(128)  NULL CONSTRAINT DF_SP_AUDIT_LOG_APP DEFAULT (APP_NAME()),
    AU_Table        NVARCHAR(128)  NOT NULL,
    AU_Action       VARCHAR(6)     NOT NULL CONSTRAINT CK_SP_AUDIT_LOG_ACTION CHECK (AU_Action IN ('INSERT', 'UPDATE', 'DELETE')),
    AU_Cle          NVARCHAR(200)  NOT NULL,
    AU_Avant        NVARCHAR(MAX)  NULL,                      -- état avant, en JSON
    AU_Apres        NVARCHAR(MAX)  NULL                       -- état après, en JSON
);
CREATE INDEX IX_SP_AUDIT_LOG_DATE ON dbo.SP_AUDIT_LOG (AU_Date DESC) INCLUDE (AU_Table, AU_Action, AU_Utilisateur);

/* --- Journal des actions d'administration (connexions, sauvegardes…) ---- */
CREATE TABLE dbo.SP_JOURNAL_ADMIN (
    JA_Id       BIGINT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_SP_JOURNAL_ADMIN PRIMARY KEY,
    JA_Date     DATETIME2(3)   NOT NULL CONSTRAINT DF_SP_JOURNAL_ADMIN_DATE DEFAULT (SYSDATETIME()),
    UT_Id       INT            NULL,
    JA_Login    NVARCHAR(50)   NOT NULL,
    JA_Action   VARCHAR(40)    NOT NULL,
    JA_Details  NVARCHAR(1000) NULL,
    JA_Ip       VARCHAR(45)    NULL,
    JA_Succes   BIT            NOT NULL CONSTRAINT DF_SP_JOURNAL_ADMIN_SUCCES DEFAULT (1)
);
CREATE INDEX IX_SP_JOURNAL_ADMIN_DATE ON dbo.SP_JOURNAL_ADMIN (JA_Date DESC) INCLUDE (JA_Action, JA_Login, JA_Succes);

/* --- Historique des sauvegardes lancées par SagePilot -------------------- */
CREATE TABLE dbo.SP_SAUVEGARDE (
    SV_Id            INT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_SP_SAUVEGARDE PRIMARY KEY,
    SV_Type          VARCHAR(4)     NOT NULL CONSTRAINT CK_SP_SAUVEGARDE_TYPE CHECK (SV_Type IN ('FULL', 'DIFF', 'LOG')),
    SV_Fichier       NVARCHAR(260)  NOT NULL,
    SV_Debut         DATETIME2(3)   NOT NULL,
    SV_Fin           DATETIME2(3)   NULL,
    SV_DureeMs       INT            NULL,
    SV_TailleOctets  BIGINT         NULL,
    SV_VerifOk       BIT            NULL,                     -- résultat de RESTORE VERIFYONLY
    SV_Origine       VARCHAR(10)    NOT NULL CONSTRAINT CK_SP_SAUVEGARDE_ORIGINE CHECK (SV_Origine IN ('MANUELLE', 'PLANIFIEE')),
    SV_Utilisateur   NVARCHAR(128)  NOT NULL,
    SV_Message       NVARCHAR(2000) NULL
);

/* --- Tests de restauration : la preuve que les sauvegardes sont utilisables (RTO mesuré) */
CREATE TABLE dbo.SP_TEST_RESTAURATION (
    TR_Id            INT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_SP_TEST_RESTAURATION PRIMARY KEY,
    TR_Fichier       NVARCHAR(260)  NOT NULL,
    TR_BaseCible     SYSNAME        NOT NULL,
    TR_Debut         DATETIME2(3)   NOT NULL,
    TR_Fin           DATETIME2(3)   NULL,
    TR_DureeRestaurationMs INT      NULL,
    TR_DureeTotaleMs INT            NULL,                     -- restauration + contrôle d'intégrité = RTO observé
    TR_CheckDbOk     BIT            NULL,
    TR_NbDocuments   INT            NULL,
    TR_NbLignes      INT            NULL,
    TR_Utilisateur   NVARCHAR(128)  NOT NULL,
    TR_Message       NVARCHAR(2000) NULL
);

/* --- Tâches planifiées (SQL Server Express n'a pas d'Agent : suivi maison) */
CREATE TABLE dbo.SP_TACHE (
    TA_Code              VARCHAR(30)    NOT NULL CONSTRAINT PK_SP_TACHE PRIMARY KEY,
    TA_Libelle           NVARCHAR(100)  NOT NULL,
    TA_Planification     NVARCHAR(100)  NOT NULL,
    TA_DerniereExecution DATETIME2(0)   NULL,
    TA_Statut            VARCHAR(10)    NULL CONSTRAINT CK_SP_TACHE_STATUT CHECK (TA_Statut IN ('OK', 'ECHEC', 'EN_COURS')),
    TA_Message           NVARCHAR(1000) NULL,
    TA_Actif             BIT            NOT NULL CONSTRAINT DF_SP_TACHE_ACTIF DEFAULT (1)
);

/* --- Paramètres applicatifs ---------------------------------------------- */
CREATE TABLE dbo.SP_PARAMETRE (
    PA_Cle          VARCHAR(50)    NOT NULL CONSTRAINT PK_SP_PARAMETRE PRIMARY KEY,
    PA_Valeur       NVARCHAR(400)  NOT NULL,
    PA_Description  NVARCHAR(200)  NOT NULL
);

/* --- Rapports générés (éditions pilotées) -------------------------------- */
CREATE TABLE dbo.SP_RAPPORT (
    RP_Id            INT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_SP_RAPPORT PRIMARY KEY,
    RP_Type          VARCHAR(20)    NOT NULL,
    RP_Periode       CHAR(7)        NOT NULL,                 -- AAAA-MM
    RP_GenereLe      DATETIME2(0)   NOT NULL CONSTRAINT DF_SP_RAPPORT_DATE DEFAULT (SYSDATETIME()),
    RP_Fichier       NVARCHAR(260)  NOT NULL,
    RP_Destinataires NVARCHAR(400)  NULL,
    RP_Envoye        BIT            NOT NULL CONSTRAINT DF_SP_RAPPORT_ENVOYE DEFAULT (0),
    RP_Origine       VARCHAR(10)    NOT NULL,
    RP_Utilisateur   NVARCHAR(128)  NOT NULL,
    RP_Message       NVARCHAR(1000) NULL
);

/* --- Helpdesk ------------------------------------------------------------ */
CREATE TABLE dbo.SP_TICKET (
    TK_Id            INT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_SP_TICKET PRIMARY KEY,
    TK_Numero        AS CAST(N'TK-' + RIGHT(N'00000' + CAST(TK_Id AS NVARCHAR(10)), 5) AS NVARCHAR(10)) PERSISTED,
    TK_Titre         NVARCHAR(150)  NOT NULL,
    TK_Description   NVARCHAR(MAX)  NOT NULL,
    TK_Categorie     VARCHAR(20)    NOT NULL CONSTRAINT CK_SP_TICKET_CATEGORIE
                         CHECK (TK_Categorie IN ('SAGE', 'MATERIEL', 'RESEAU', 'IMPRESSION', 'DROITS', 'AUTRE')),
    TK_Priorite      TINYINT        NOT NULL CONSTRAINT CK_SP_TICKET_PRIORITE CHECK (TK_Priorite BETWEEN 1 AND 3),  -- 1 haute
    TK_Statut        VARCHAR(10)    NOT NULL CONSTRAINT DF_SP_TICKET_STATUT DEFAULT ('OUVERT')
                         CONSTRAINT CK_SP_TICKET_STATUT CHECK (TK_Statut IN ('OUVERT', 'EN_COURS', 'RESOLU', 'CLOS')),
    DE_No            INT            NOT NULL CONSTRAINT FK_SP_TICKET_DEPOT REFERENCES dbo.F_DEPOT (DE_No),
    TK_Demandeur     INT            NOT NULL CONSTRAINT FK_SP_TICKET_DEMANDEUR REFERENCES dbo.SP_UTILISATEUR (UT_Id),
    TK_Assigne       INT            NULL CONSTRAINT FK_SP_TICKET_ASSIGNE REFERENCES dbo.SP_UTILISATEUR (UT_Id),
    TK_Creation      DATETIME2(0)   NOT NULL CONSTRAINT DF_SP_TICKET_CREATION DEFAULT (SYSDATETIME()),
    TK_PriseEnCharge DATETIME2(0)   NULL,
    TK_Resolution    DATETIME2(0)   NULL,
    TK_Cloture       DATETIME2(0)   NULL,
    TK_Diagnostic    NVARCHAR(MAX)  NULL
);
CREATE INDEX IX_SP_TICKET_STATUT ON dbo.SP_TICKET (TK_Statut, TK_Priorite) INCLUDE (DE_No, TK_Creation);

CREATE TABLE dbo.SP_TICKET_COMMENTAIRE (
    TC_Id      INT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_SP_TICKET_COMMENTAIRE PRIMARY KEY,
    TK_Id      INT            NOT NULL CONSTRAINT FK_SP_TICKET_COMMENTAIRE_TICKET REFERENCES dbo.SP_TICKET (TK_Id) ON DELETE CASCADE,
    UT_Id      INT            NOT NULL CONSTRAINT FK_SP_TICKET_COMMENTAIRE_UT REFERENCES dbo.SP_UTILISATEUR (UT_Id),
    TC_Date    DATETIME2(0)   NOT NULL CONSTRAINT DF_SP_TICKET_COMMENTAIRE_DATE DEFAULT (SYSDATETIME()),
    TC_Texte   NVARCHAR(MAX)  NOT NULL,
    TC_Interne BIT            NOT NULL CONSTRAINT DF_SP_TICKET_COMMENTAIRE_INTERNE DEFAULT (0)  -- note visible du support seulement
);

/* --- Wiki (procédures, FAQ) avec historique des versions ----------------- */
CREATE TABLE dbo.SP_WIKI_PAGE (
    WP_Id        INT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_SP_WIKI_PAGE PRIMARY KEY,
    WP_Slug      VARCHAR(80)    NOT NULL CONSTRAINT UQ_SP_WIKI_PAGE_SLUG UNIQUE,
    WP_Titre     NVARCHAR(150)  NOT NULL,
    WP_Categorie NVARCHAR(50)   NOT NULL,
    WP_Contenu   NVARCHAR(MAX)  NOT NULL,                     -- Markdown
    WP_MajLe     DATETIME2(0)   NOT NULL CONSTRAINT DF_SP_WIKI_PAGE_MAJ DEFAULT (SYSDATETIME()),
    WP_MajPar    NVARCHAR(50)   NOT NULL
);

CREATE TABLE dbo.SP_WIKI_VERSION (
    WV_Id      INT IDENTITY(1, 1) NOT NULL CONSTRAINT PK_SP_WIKI_VERSION PRIMARY KEY,
    WP_Id      INT            NOT NULL CONSTRAINT FK_SP_WIKI_VERSION_PAGE REFERENCES dbo.SP_WIKI_PAGE (WP_Id) ON DELETE CASCADE,
    WV_Titre   NVARCHAR(150)  NOT NULL,
    WV_Contenu NVARCHAR(MAX)  NOT NULL,
    WV_Date    DATETIME2(0)   NOT NULL,
    WV_Par     NVARCHAR(50)   NOT NULL
);
GO
