/* ==========================================================================
   13 — Audit des modifications par triggers
   Une ligne d'audit par ligne modifiée, état avant / après en JSON.
   Qui ? L'application se connecte avec un seul compte SQL : elle déclare
   l'utilisateur réel au début de chaque requête HTTP avec
       EXEC sp_set_session_context @key = N'sp_login', @value = …, @read_only = 1
   et le trigger le lit avec SESSION_CONTEXT(). Hors application (SSMS…),
   c'est le login SQL qui est enregistré (ORIGINAL_LOGIN).
   ========================================================================== */
SET NOCOUNT ON;
USE SAGE_DEMO;
GO

CREATE OR ALTER FUNCTION dbo.fn_UtilisateurAudit ()
RETURNS NVARCHAR(128)
AS
BEGIN
    RETURN COALESCE(CAST(SESSION_CONTEXT(N'sp_login') AS NVARCHAR(128)), ORIGINAL_LOGIN());
END;
GO

/* --- Articles : prix, désignation, mise en sommeil ----------------------- */
CREATE OR ALTER TRIGGER dbo.trg_Audit_F_ARTICLE ON dbo.F_ARTICLE
AFTER INSERT, UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;
    IF NOT EXISTS (SELECT 1 FROM inserted) AND NOT EXISTS (SELECT 1 FROM deleted) RETURN;

    INSERT INTO dbo.SP_AUDIT_LOG (AU_Utilisateur, AU_Table, AU_Action, AU_Cle, AU_Avant, AU_Apres)
    SELECT dbo.fn_UtilisateurAudit(), N'F_ARTICLE',
           CASE WHEN i.AR_Ref IS NULL THEN 'DELETE' WHEN d.AR_Ref IS NULL THEN 'INSERT' ELSE 'UPDATE' END,
           COALESCE(i.AR_Ref, d.AR_Ref), j.Avant, j.Apres
    FROM inserted i
    FULL OUTER JOIN deleted d ON d.AR_Ref = i.AR_Ref
    CROSS APPLY (SELECT
        (SELECT x.AR_Ref, x.AR_Design, x.FA_CodeFamille, x.AR_PrixAch, x.AR_PrixVen, x.AR_Sommeil
         FROM deleted x WHERE x.AR_Ref = d.AR_Ref FOR JSON PATH, WITHOUT_ARRAY_WRAPPER) AS Avant,
        (SELECT x.AR_Ref, x.AR_Design, x.FA_CodeFamille, x.AR_PrixAch, x.AR_PrixVen, x.AR_Sommeil
         FROM inserted x WHERE x.AR_Ref = i.AR_Ref FOR JSON PATH, WITHOUT_ARRAY_WRAPPER) AS Apres) j
    -- Un UPDATE qui ne change rien d'audité (ex. cbModification seule) n'est pas tracé
    WHERE ISNULL(j.Avant, N'') <> ISNULL(j.Apres, N'');
END;
GO

/* --- Stock : seulement les seuils (les quantités bougent à chaque pièce) - */
CREATE OR ALTER TRIGGER dbo.trg_Audit_F_ARTSTOCK ON dbo.F_ARTSTOCK
AFTER INSERT, UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;
    IF NOT EXISTS (SELECT 1 FROM inserted) AND NOT EXISTS (SELECT 1 FROM deleted) RETURN;
    IF EXISTS (SELECT 1 FROM inserted) AND EXISTS (SELECT 1 FROM deleted)
       AND NOT (UPDATE(AS_QteMini) OR UPDATE(AS_QteMaxi)) RETURN;

    INSERT INTO dbo.SP_AUDIT_LOG (AU_Utilisateur, AU_Table, AU_Action, AU_Cle, AU_Avant, AU_Apres)
    SELECT dbo.fn_UtilisateurAudit(), N'F_ARTSTOCK',
           CASE WHEN i.AR_Ref IS NULL THEN 'DELETE' WHEN d.AR_Ref IS NULL THEN 'INSERT' ELSE 'UPDATE' END,
           CONCAT(COALESCE(i.AR_Ref, d.AR_Ref), N' / dépôt ', COALESCE(i.DE_No, d.DE_No)), j.Avant, j.Apres
    FROM inserted i
    FULL OUTER JOIN deleted d ON d.AR_Ref = i.AR_Ref AND d.DE_No = i.DE_No
    CROSS APPLY (SELECT
        (SELECT x.AR_Ref, x.DE_No, x.AS_QteMini, x.AS_QteMaxi FROM deleted x
         WHERE x.AR_Ref = d.AR_Ref AND x.DE_No = d.DE_No FOR JSON PATH, WITHOUT_ARRAY_WRAPPER) AS Avant,
        (SELECT x.AR_Ref, x.DE_No, x.AS_QteMini, x.AS_QteMaxi FROM inserted x
         WHERE x.AR_Ref = i.AR_Ref AND x.DE_No = i.DE_No FOR JSON PATH, WITHOUT_ARRAY_WRAPPER) AS Apres) j
    WHERE ISNULL(j.Avant, N'') <> ISNULL(j.Apres, N'');
END;
GO

/* --- Tiers --------------------------------------------------------------- */
CREATE OR ALTER TRIGGER dbo.trg_Audit_F_COMPTET ON dbo.F_COMPTET
AFTER INSERT, UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;
    IF NOT EXISTS (SELECT 1 FROM inserted) AND NOT EXISTS (SELECT 1 FROM deleted) RETURN;

    INSERT INTO dbo.SP_AUDIT_LOG (AU_Utilisateur, AU_Table, AU_Action, AU_Cle, AU_Avant, AU_Apres)
    SELECT dbo.fn_UtilisateurAudit(), N'F_COMPTET',
           CASE WHEN i.CT_Num IS NULL THEN 'DELETE' WHEN d.CT_Num IS NULL THEN 'INSERT' ELSE 'UPDATE' END,
           COALESCE(i.CT_Num, d.CT_Num), j.Avant, j.Apres
    FROM inserted i
    FULL OUTER JOIN deleted d ON d.CT_Num = i.CT_Num
    CROSS APPLY (SELECT
        (SELECT x.* FROM deleted x WHERE x.CT_Num = d.CT_Num FOR JSON PATH, WITHOUT_ARRAY_WRAPPER) AS Avant,
        (SELECT x.* FROM inserted x WHERE x.CT_Num = i.CT_Num FOR JSON PATH, WITHOUT_ARRAY_WRAPPER) AS Apres) j
    WHERE ISNULL(j.Avant, N'') <> ISNULL(j.Apres, N'');
END;
GO

/* --- Utilisateurs et droits : le hash du mot de passe n'est JAMAIS copié
       dans l'audit, seul le fait qu'il ait changé est tracé. ------------- */
CREATE OR ALTER TRIGGER dbo.trg_Audit_SP_UTILISATEUR ON dbo.SP_UTILISATEUR
AFTER INSERT, UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;
    IF NOT EXISTS (SELECT 1 FROM inserted) AND NOT EXISTS (SELECT 1 FROM deleted) RETURN;

    INSERT INTO dbo.SP_AUDIT_LOG (AU_Utilisateur, AU_Table, AU_Action, AU_Cle, AU_Avant, AU_Apres)
    SELECT dbo.fn_UtilisateurAudit(), N'SP_UTILISATEUR',
           CASE WHEN i.UT_Id IS NULL THEN 'DELETE' WHEN d.UT_Id IS NULL THEN 'INSERT' ELSE 'UPDATE' END,
           COALESCE(i.UT_Login, d.UT_Login), j.Avant, j.Apres
    FROM inserted i
    FULL OUTER JOIN deleted d ON d.UT_Id = i.UT_Id
    CROSS APPLY (SELECT
        (SELECT x.UT_Login, x.UT_NomComplet, x.UT_Email, x.UT_Role, x.DE_No, x.UT_Actif, x.UT_DoitChangerMdp,
                CASE WHEN x.UT_VerrouilleJusqua > SYSDATETIME() THEN 1 ELSE 0 END AS Verrouille
         FROM deleted x WHERE x.UT_Id = d.UT_Id FOR JSON PATH, WITHOUT_ARRAY_WRAPPER) AS Avant,
        (SELECT x.UT_Login, x.UT_NomComplet, x.UT_Email, x.UT_Role, x.DE_No, x.UT_Actif, x.UT_DoitChangerMdp,
                CASE WHEN x.UT_VerrouilleJusqua > SYSDATETIME() THEN 1 ELSE 0 END AS Verrouille,
                CASE WHEN d.UT_MotDePasse IS NOT NULL AND x.UT_MotDePasse <> d.UT_MotDePasse THEN 1 END AS MotDePasseModifie
         FROM inserted x WHERE x.UT_Id = i.UT_Id FOR JSON PATH, WITHOUT_ARRAY_WRAPPER) AS Apres) j
    -- Les compteurs d'échecs et la date de dernière connexion bougent à chaque connexion : non audités
    WHERE ISNULL(j.Avant, N'') <> ISNULL(JSON_MODIFY(j.Apres, '$.MotDePasseModifie', NULL), N'')
       OR JSON_VALUE(j.Apres, '$.MotDePasseModifie') = '1';
END;
GO

/* --- Paramètres applicatifs ---------------------------------------------- */
CREATE OR ALTER TRIGGER dbo.trg_Audit_SP_PARAMETRE ON dbo.SP_PARAMETRE
AFTER INSERT, UPDATE, DELETE
AS
BEGIN
    SET NOCOUNT ON;
    INSERT INTO dbo.SP_AUDIT_LOG (AU_Utilisateur, AU_Table, AU_Action, AU_Cle, AU_Avant, AU_Apres)
    SELECT dbo.fn_UtilisateurAudit(), N'SP_PARAMETRE',
           CASE WHEN i.PA_Cle IS NULL THEN 'DELETE' WHEN d.PA_Cle IS NULL THEN 'INSERT' ELSE 'UPDATE' END,
           COALESCE(i.PA_Cle, d.PA_Cle),
           CASE WHEN d.PA_Cle IS NOT NULL THEN (SELECT d.PA_Valeur AS Valeur FOR JSON PATH, WITHOUT_ARRAY_WRAPPER) END,
           CASE WHEN i.PA_Cle IS NOT NULL THEN (SELECT i.PA_Valeur AS Valeur FOR JSON PATH, WITHOUT_ARRAY_WRAPPER) END
    FROM inserted i
    FULL OUTER JOIN deleted d ON d.PA_Cle = i.PA_Cle
    WHERE ISNULL(i.PA_Valeur, N'') <> ISNULL(d.PA_Valeur, N'');
END;
GO
