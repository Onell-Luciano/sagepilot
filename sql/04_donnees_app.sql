/* ==========================================================================
   04 — Données de démonstration de l'application
   Utilisateurs : le mot de passe est volontairement inutilisable ('!').
   En mode démo, la commande `bin/sagepilot init` le remplace par un hash
   password_hash() des mots de passe de démonstration (jamais de hash en dur).
   Tickets : 8 mois d'historique du helpdesk, pour les KPI de résolution.
   ========================================================================== */
SET NOCOUNT ON;
USE SAGE_DEMO;
GO

SET IDENTITY_INSERT dbo.SP_UTILISATEUR ON;
INSERT INTO dbo.SP_UTILISATEUR (UT_Id, UT_Login, UT_NomComplet, UT_Email, UT_MotDePasse, UT_Role, DE_No) VALUES
    (1, N'admin',        N'Administrateur SI',       N'admin@sagepilot.local',      N'!', 'ADMIN',      NULL),
    (2, N'tech.support', N'Technicien support',      N'support@sagepilot.local',    N'!', 'ADMIN',      NULL),
    (3, N'controleur',   N'Contrôleur de gestion',   N'controle@sagepilot.local',   N'!', 'CONTROLEUR', NULL),
    (4, N'daf',          N'Directeur financier',     N'daf@sagepilot.local',        N'!', 'CONTROLEUR', NULL),
    (5, N'mag.tana',     N'Magasinier Antananarivo', N'mag.tana@sagepilot.local',   N'!', 'MAGASINIER', 1),
    (6, N'mag.fianar',   N'Magasinier Fianarantsoa', N'mag.fianar@sagepilot.local', N'!', 'MAGASINIER', 2),
    (7, N'mag.tamatave', N'Magasinier Toamasina',    N'mag.tamatave@sagepilot.local', N'!', 'MAGASINIER', 3),
    (8, N'mag.majunga',  N'Magasinier Mahajanga',    N'mag.majunga@sagepilot.local', N'!', 'MAGASINIER', 4);
SET IDENTITY_INSERT dbo.SP_UTILISATEUR OFF;
GO

/* --- Tickets : ~2 par semaine et par site sur 8 mois --------------------- */
DECLARE @Maintenant DATETIME2(0) = SYSDATETIME();

WITH Modeles (Categorie, k, Titre, Diagnostic) AS (
    SELECT * FROM (VALUES
        ('SAGE',       0, N'Impossible de valider une facture dans la gestion commerciale', N'Pièce verrouillée par une session restée ouverte. Session fermée, pièce validée.'),
        ('SAGE',       1, N'Erreur de numérotation des pièces de vente',                    N'Souche de numérotation désynchronisée après import. Compteur corrigé.'),
        ('SAGE',       2, N'Lenteur à l''ouverture du fichier commercial',                  N'Statistiques d''index obsolètes. Maintenance des index planifiée et lancée.'),
        ('MATERIEL',   0, N'Écran qui ne s''allume plus',                                   N'Câble d''alimentation défectueux remplacé.'),
        ('MATERIEL',   1, N'Poste très lent au démarrage',                                  N'Disque saturé et programmes au démarrage. Nettoyage et passage en SSD.'),
        ('MATERIEL',   2, N'Clavier défectueux',                                            N'Clavier remplacé depuis le stock du dépôt central.'),
        ('RESEAU',     0, N'Pas d''accès au serveur depuis l''agence',                      N'Tunnel VPN tombé suite à une coupure électrique. Routeur redémarré, onduleur ajouté.'),
        ('RESEAU',     1, N'Coupure VPN intermittente',                                     N'Lien 4G de secours instable. Bascule sur la fibre et supervision du lien.'),
        ('RESEAU',     2, N'Wi-Fi instable en salle de réunion',                            N'Interférences sur le canal 6. Point d''accès reconfiguré.'),
        ('IMPRESSION', 0, N'Imprimante bloquée en file d''attente',                         N'Spouleur d''impression planté. Service redémarré, travaux purgés.'),
        ('IMPRESSION', 1, N'Bons de livraison imprimés sans logo',                          N'Modèle de mise en page réinitialisé par une mise à jour. Modèle restauré.'),
        ('IMPRESSION', 2, N'Bourrage papier récurrent',                                     N'Rouleau d''entraînement usé. Kit de maintenance installé.'),
        ('DROITS',     0, N'Accès refusé au module stock',                                  N'Profil utilisateur sans droit de consultation du dépôt. Droits ajustés selon la fiche de poste.'),
        ('DROITS',     1, N'Création d''un compte pour un nouvel arrivant',                 N'Compte créé avec le profil Magasinier, mot de passe à changer à la première connexion.'),
        ('DROITS',     2, N'Compte verrouillé après plusieurs erreurs de mot de passe',     N'Verrouillage automatique après 5 échecs. Identité vérifiée par téléphone, compte déverrouillé.'),
        ('AUTRE',      0, N'Demande de formation à l''export Excel',                        N'Session de formation de 30 min réalisée, fiche ajoutée au wiki.'),
        ('AUTRE',      1, N'Écart entre l''état des stocks et l''inventaire physique',      N'Bon de réception non saisi. Saisie régularisée, écart expliqué.'),
        ('AUTRE',      2, N'Demande d''extraction des ventes par client',                   N'Extraction fournie via le tableau de bord, filtre par période.')
    ) v (Categorie, k, Titre, Diagnostic)
),
Categories (c, Categorie) AS (
    SELECT * FROM (VALUES (0, 'SAGE'), (1, 'SAGE'), (2, 'MATERIEL'), (3, 'RESEAU'), (4, 'IMPRESSION'),
                          (5, 'IMPRESSION'), (6, 'DROITS'), (7, 'AUTRE')) v (c, Categorie)
),
Tally AS (
    SELECT TOP (120) ROW_NUMBER() OVER (ORDER BY (SELECT NULL)) AS n FROM sys.all_objects
),
Brut AS (
    SELECT t.n,
           -- Création répartie sur 240 jours aux heures de bureau ; les 10 derniers tickets datent des 3 derniers jours
           CASE WHEN t.n > 110
                THEN DATEADD(MINUTE, -30 - dbo.fn_Hasard(CONCAT(t.n, N'|recent'), 3 * 24 * 60), @Maintenant)
                ELSE DATEADD(MINUTE, 8 * 60 + dbo.fn_Hasard(CONCAT(t.n, N'|h'), 540),
                         CAST(CAST(DATEADD(DAY, -3 - dbo.fn_Hasard(CONCAT(t.n, N'|j'), 237), @Maintenant) AS DATE) AS DATETIME2(0)))
           END AS Creation,
           c.Categorie,
           dbo.fn_Hasard(CONCAT(t.n, N'|modele'), 3) AS k,
           CASE WHEN dbo.fn_Hasard(CONCAT(t.n, N'|p'), 10) < 2 THEN 1
                WHEN dbo.fn_Hasard(CONCAT(t.n, N'|p'), 10) < 7 THEN 2 ELSE 3 END AS Priorite,
           1 + dbo.fn_Hasard(CONCAT(t.n, N'|site'), 4) AS DE_No,
           CASE WHEN dbo.fn_Hasard(CONCAT(t.n, N'|tech'), 3) = 0 THEN 1 ELSE 2 END AS Assigne
    FROM Tally t
    JOIN Categories c ON c.c = dbo.fn_Hasard(CONCAT(t.n, N'|cat'), 8)
),
Delais AS (
    SELECT b.*,
           -- Prise en charge : de 10 min à 4 h ; résolution selon la priorité (cible 4 h / 24 h / 72 h)
           DATEADD(MINUTE, 10 + dbo.fn_Hasard(CONCAT(b.n, N'|pec'), 230), b.Creation) AS PriseEnCharge,
           DATEADD(MINUTE,
                   CASE b.Priorite WHEN 1 THEN 45 + dbo.fn_Hasard(CONCAT(b.n, N'|res'), 330)
                                   WHEN 2 THEN 120 + dbo.fn_Hasard(CONCAT(b.n, N'|res'), 1800)
                                   ELSE 240 + dbo.fn_Hasard(CONCAT(b.n, N'|res'), 5400) END,
                   b.Creation) AS Resolution
    FROM Brut b
)
INSERT INTO dbo.SP_TICKET (TK_Titre, TK_Description, TK_Categorie, TK_Priorite, TK_Statut, DE_No, TK_Demandeur, TK_Assigne,
                           TK_Creation, TK_PriseEnCharge, TK_Resolution, TK_Cloture, TK_Diagnostic)
SELECT m.Titre,
       CONCAT(N'Signalé depuis le site de ', dep.DE_Ville, N'. ', m.Titre, N'. Merci de traiter rapidement.'),
       d.Categorie, d.Priorite,
       s.Statut,
       d.DE_No,
       4 + d.DE_No,                                           -- le magasinier du site
       CASE WHEN s.Statut = 'OUVERT' THEN NULL ELSE d.Assigne END,
       d.Creation,
       CASE WHEN s.Statut = 'OUVERT' THEN NULL ELSE d.PriseEnCharge END,
       CASE WHEN s.Statut IN ('RESOLU', 'CLOS') THEN d.Resolution END,
       CASE WHEN s.Statut = 'CLOS' THEN DATEADD(DAY, 1, d.Resolution) END,
       CASE WHEN s.Statut IN ('RESOLU', 'CLOS') THEN m.Diagnostic END
FROM Delais d
JOIN Modeles m ON m.Categorie = d.Categorie AND m.k = d.k
JOIN dbo.F_DEPOT dep ON dep.DE_No = d.DE_No
CROSS APPLY (SELECT CASE WHEN d.Resolution > @Maintenant OR d.Creation > DATEADD(DAY, -2, @Maintenant)
                              THEN CASE WHEN d.PriseEnCharge > @Maintenant OR dbo.fn_Hasard(CONCAT(d.n, N'|ouv'), 2) = 0
                                        THEN 'OUVERT' ELSE 'EN_COURS' END
                         WHEN DATEADD(DAY, 1, d.Resolution) > @Maintenant THEN 'RESOLU'
                         ELSE 'CLOS' END AS Statut) s
ORDER BY d.Creation;

-- Un commentaire de prise en charge, et un commentaire de résolution quand il y a lieu
INSERT INTO dbo.SP_TICKET_COMMENTAIRE (TK_Id, UT_Id, TC_Date, TC_Texte, TC_Interne)
SELECT TK_Id, TK_Assigne, TK_PriseEnCharge, N'Ticket pris en charge, diagnostic en cours.', 0
FROM dbo.SP_TICKET WHERE TK_PriseEnCharge IS NOT NULL
UNION ALL
SELECT TK_Id, TK_Assigne, TK_Resolution, TK_Diagnostic, 0
FROM dbo.SP_TICKET WHERE TK_Resolution IS NOT NULL;
GO
