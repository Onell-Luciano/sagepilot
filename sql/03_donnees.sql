/* ==========================================================================
   03 — Jeu de données fictif (aucune donnée réelle d'entreprise)
   ~200 articles, 100 tiers, ~3 ans de ventes (≈ 20 000 lignes), achats
   avec délais fournisseurs, stocks cohérents avec la consommation.
   Tout est généré de façon ensembliste, sans boucle. Le « hasard » est
   déterministe (SHA-256 sur des clés fixes) : même résultat à chaque
   installation pour une même date du jour.
   Montants en ariary (MGA), TVA 20 %.
   ========================================================================== */
SET NOCOUNT ON;
USE SAGE_DEMO;
GO

/* Entier pseudo-aléatoire déterministe dans [0, @n[ */
CREATE OR ALTER FUNCTION dbo.fn_Hasard (@Cle NVARCHAR(400), @n INT)
RETURNS INT
WITH SCHEMABINDING
AS
BEGIN
    RETURN CAST(CAST(SUBSTRING(HASHBYTES('SHA2_256', @Cle), 1, 4) AS BIGINT) % @n AS INT);
END;
GO

/* Réel pseudo-aléatoire déterministe dans [0, 1[ */
CREATE OR ALTER FUNCTION dbo.fn_HasardF (@Cle NVARCHAR(400))
RETURNS FLOAT
WITH SCHEMABINDING
AS
BEGIN
    RETURN CAST(CAST(SUBSTRING(HASHBYTES('SHA2_256', @Cle), 1, 4) AS BIGINT) % 1000000 AS FLOAT) / 1000000.0;
END;
GO

/* --- Dépôts : quatre sites ----------------------------------------------- */
INSERT INTO dbo.F_DEPOT (DE_No, DE_Intitule, DE_Ville) VALUES
    (1, N'Dépôt central',  N'Antananarivo'),
    (2, N'Agence Sud',     N'Fianarantsoa'),
    (3, N'Agence Est',     N'Toamasina'),
    (4, N'Agence Nord',    N'Mahajanga');

/* --- Familles et articles : 10 familles × 6 produits × 4 gammes → 200 ---- */
INSERT INTO dbo.F_FAMILLE (FA_CodeFamille, FA_Intitule) VALUES
    (N'INFO', N'Informatique'),     (N'RES',  N'Réseau'),
    (N'BUR',  N'Bureautique'),      (N'MOB',  N'Mobilier de bureau'),
    (N'CONS', N'Consommables'),     (N'ELEC', N'Énergie'),
    (N'SECU', N'Sécurité'),         (N'TEL',  N'Téléphonie'),
    (N'LOG',  N'Logiciels'),        (N'ENT',  N'Équipement & entretien');

WITH Produits (Fam, Code, Libelle, Prix, Marge, Unite) AS (
    SELECT * FROM (VALUES
        (N'INFO', N'PORT', N'Ordinateur portable',        3200000, 0.22, N'U'),
        (N'INFO', N'UC',   N'Unité centrale',             2100000, 0.24, N'U'),
        (N'INFO', N'ECR',  N'Écran',                       690000, 0.28, N'U'),
        (N'INFO', N'SSD',  N'Disque SSD',                  280000, 0.30, N'U'),
        (N'INFO', N'DOCK', N'Station d''accueil',          450000, 0.31, N'U'),
        (N'INFO', N'CLAV', N'Ensemble clavier souris',      98000, 0.36, N'U'),
        (N'RES',  N'SW',   N'Switch',                      960000, 0.27, N'U'),
        (N'RES',  N'ROUT', N'Routeur',                     345000, 0.30, N'U'),
        (N'RES',  N'AP',   N'Point d''accès Wi-Fi',        560000, 0.29, N'U'),
        (N'RES',  N'CAB',  N'Câble RJ45 Cat6 305 m',       380000, 0.33, N'BOB'),
        (N'RES',  N'BAIE', N'Baie de brassage',           1250000, 0.26, N'U'),
        (N'RES',  N'FW',   N'Pare-feu',                   2400000, 0.24, N'U'),
        (N'BUR',  N'LAS',  N'Imprimante laser',            990000, 0.25, N'U'),
        (N'BUR',  N'MFP',  N'Imprimante multifonction',   1790000, 0.24, N'U'),
        (N'BUR',  N'SCAN', N'Scanner de documents',        890000, 0.27, N'U'),
        (N'BUR',  N'DEST', N'Destructeur de documents',    299000, 0.32, N'U'),
        (N'BUR',  N'VP',   N'Vidéoprojecteur',            1650000, 0.25, N'U'),
        (N'BUR',  N'CALC', N'Calculatrice imprimante',     145000, 0.38, N'U'),
        (N'MOB',  N'BUR',  N'Bureau droit',                780000, 0.34, N'U'),
        (N'MOB',  N'FAUT', N'Fauteuil ergonomique',        650000, 0.35, N'U'),
        (N'MOB',  N'ARM',  N'Armoire métallique',          890000, 0.31, N'U'),
        (N'MOB',  N'CAIS', N'Caisson mobile',              320000, 0.37, N'U'),
        (N'MOB',  N'TABL', N'Table de réunion',           1400000, 0.33, N'U'),
        (N'MOB',  N'ETAG', N'Étagère d''archivage',        410000, 0.36, N'U'),
        (N'CONS', N'PAP',  N'Ramettes papier A4 (x5)',     125000, 0.29, N'CTN'),
        (N'CONS', N'TON',  N'Toner noir',                  245000, 0.33, N'U'),
        (N'CONS', N'CART', N'Cartouches couleur (pack)',   285000, 0.32, N'U'),
        (N'CONS', N'CLAS', N'Classeurs à levier (x10)',     65000, 0.42, N'LOT'),
        (N'CONS', N'STYL', N'Stylos bille (boîte de 50)',   38000, 0.45, N'BTE'),
        (N'CONS', N'ENV',  N'Enveloppes kraft (x250)',      72000, 0.40, N'LOT'),
        (N'ELEC', N'OND',  N'Onduleur',                    445000, 0.28, N'U'),
        (N'ELEC', N'MULT', N'Multiprise parafoudre',        58000, 0.40, N'U'),
        (N'ELEC', N'REG',  N'Régulateur de tension',       260000, 0.31, N'U'),
        (N'ELEC', N'SOL',  N'Kit panneau solaire',        2900000, 0.22, N'U'),
        (N'ELEC', N'BAT',  N'Batterie de secours',         720000, 0.26, N'U'),
        (N'ELEC', N'GEN',  N'Groupe électrogène',         5800000, 0.18, N'U'),
        (N'SECU', N'CAM',  N'Caméra IP',                   390000, 0.33, N'U'),
        (N'SECU', N'NVR',  N'Enregistreur vidéo NVR',     1150000, 0.28, N'U'),
        (N'SECU', N'BADG', N'Lecteur de badges',           540000, 0.30, N'U'),
        (N'SECU', N'COF',  N'Coffre-fort',                1350000, 0.27, N'U'),
        (N'SECU', N'EXT',  N'Extincteur',                  185000, 0.35, N'U'),
        (N'SECU', N'ALAR', N'Centrale d''alarme',          960000, 0.29, N'U'),
        (N'TEL',  N'SMAR', N'Smartphone',                 1100000, 0.18, N'U'),
        (N'TEL',  N'TIP',  N'Téléphone IP',                320000, 0.30, N'U'),
        (N'TEL',  N'STD',  N'Standard téléphonique',      2600000, 0.25, N'U'),
        (N'TEL',  N'TAB',  N'Tablette',                    980000, 0.20, N'U'),
        (N'TEL',  N'TW',   N'Talkie-walkie (paire)',       350000, 0.32, N'PR'),
        (N'TEL',  N'DECT', N'Casque DECT',                 420000, 0.31, N'U'),
        (N'LOG',  N'OFF',  N'Suite bureautique 1 an',      390000, 0.20, N'LIC'),
        (N'LOG',  N'AV',   N'Antivirus 1 an',               95000, 0.35, N'LIC'),
        (N'LOG',  N'GES',  N'Module gestion commerciale', 2400000, 0.30, N'LIC'),
        (N'LOG',  N'SAV',  N'Sauvegarde en ligne 1 an',    480000, 0.38, N'LIC'),
        (N'LOG',  N'OS',   N'Licence système',             620000, 0.15, N'LIC'),
        (N'LOG',  N'SUP',  N'Contrat de support annuel',  1500000, 0.55, N'LIC'),
        (N'ENT',  N'FONT', N'Fontaine à eau',              680000, 0.30, N'U'),
        (N'ENT',  N'CLIM', N'Climatiseur split',          1900000, 0.24, N'U'),
        (N'ENT',  N'VENT', N'Ventilateur sur pied',        135000, 0.36, N'U'),
        (N'ENT',  N'ASP',  N'Aspirateur professionnel',    560000, 0.30, N'U'),
        (N'ENT',  N'PROD', N'Produits d''entretien (lot)',  85000, 0.40, N'LOT'),
        (N'ENT',  N'FRIG', N'Réfrigérateur',              1450000, 0.23, N'U')
    ) v (Fam, Code, Libelle, Prix, Marge, Unite)
),
Gammes (Gamme, Suffixe, Facteur, Ordre) AS (
    SELECT * FROM (VALUES (N'ECO', N'Éco', 0.72, 1), (N'STD', N'Standard', 1.00, 2),
                          (N'PRO', N'Pro', 1.45, 3), (N'PRM', N'Premium', 2.10, 4)) g (Gamme, Suffixe, Facteur, Ordre)
),
Catalogue AS (
    SELECT p.Fam, p.Code, p.Libelle, p.Unite, g.Gamme, g.Suffixe,
           -- Prix de vente arrondi à 1 000 Ar, marge propre à chaque article (± 4 points)
           ROUND(p.Prix * g.Facteur, -3) AS PrixVen,
           p.Marge + (dbo.fn_HasardF(CONCAT(p.Code, g.Gamme, N'|marge')) - 0.5) * 0.08 AS Marge,
           ROW_NUMBER() OVER (ORDER BY p.Fam, p.Code, g.Ordre) AS i
    FROM Produits p CROSS JOIN Gammes g
)
INSERT INTO dbo.F_ARTICLE (AR_Ref, AR_Design, FA_CodeFamille, AR_PrixAch, AR_PrixVen, AR_UniteVen)
SELECT TOP (200)
       CONCAT(Fam, N'-', Code, N'-', Gamme),
       CONCAT(Libelle, N' ', Suffixe),
       Fam,
       ROUND(PrixVen * (1 - Marge), -2),
       PrixVen,
       Unite
FROM Catalogue
-- 240 combinaisons possibles : on écarte 40 articles « au hasard » pour en garder 200
ORDER BY dbo.fn_Hasard(CONCAT(Fam, Code, Gamme, N'|garde'), 1000);

-- Quelques articles en sommeil (ils restent dans l'historique mais sortent des listes actives)
UPDATE TOP (6) a SET AR_Sommeil = 1
FROM dbo.F_ARTICLE a
WHERE dbo.fn_Hasard(CONCAT(a.AR_Ref, N'|sommeil'), 30) = 0;

/* --- Tiers : 80 clients, 20 fournisseurs --------------------------------- */
WITH Types (t, Libelle) AS (
    SELECT * FROM (VALUES (0, N'Hôtel'), (1, N'Cabinet'), (2, N'Pharmacie'), (3, N'Lycée'), (4, N'Clinique'),
                          (5, N'Coopérative'), (6, N'Transports'), (7, N'Garage'), (8, N'Société'), (9, N'Rizerie'),
                          (10, N'ONG'), (11, N'Banque'), (12, N'Imprimerie'), (13, N'Boulangerie'),
                          (14, N'Agence'), (15, N'Commune')) v (t, Libelle)
),
Noms (n, Nom) AS (
    SELECT * FROM (VALUES (0, N'Ravelo'), (1, N'Fanilo'), (2, N'Mahery'), (3, N'Soa'), (4, N'Tiana'),
                          (5, N'Vola'), (6, N'Hery'), (7, N'Fitia'), (8, N'Miora'), (9, N'Rindra'),
                          (10, N'Lalaina'), (11, N'Andry'), (12, N'Nirina'), (13, N'Faly'), (14, N'Tsiry'),
                          (15, N'Voahirana'), (16, N'Mamy'), (17, N'Haja'), (18, N'Ony'), (19, N'Zo'),
                          (20, N'Lova'), (21, N'Toky'), (22, N'Sitraka'), (23, N'Ando'), (24, N'Feno')) v (n, Nom)
),
Villes (v, Ville) AS (
    SELECT * FROM (VALUES (0, N'Antananarivo'), (1, N'Antananarivo'), (2, N'Antananarivo'), (3, N'Antsirabe'),
                          (4, N'Fianarantsoa'), (5, N'Ambalavao'), (6, N'Toliara'), (7, N'Toamasina'),
                          (8, N'Toamasina'), (9, N'Mahajanga'), (10, N'Antsiranana'), (11, N'Nosy Be')) v (v, Ville)
),
Clients AS (
    SELECT TOP (80) ROW_NUMBER() OVER (ORDER BY (SELECT NULL)) AS i FROM sys.all_objects
)
INSERT INTO dbo.F_COMPTET (CT_Num, CT_Intitule, CT_Type, CT_Ville)
SELECT CONCAT(N'CL', RIGHT(CONCAT(N'0000', c.i), 4)),
       CONCAT(t.Libelle, N' ', n.Nom),            -- (i mod 16, i mod 25) : couples uniques jusqu'à 400 clients
       0,
       v.Ville
FROM Clients c
JOIN Types t ON t.t = (c.i - 1) % 16
JOIN Noms  n ON n.n = (c.i - 1) % 25
JOIN Villes v ON v.v = dbo.fn_Hasard(CONCAT(N'ville', c.i), 12);

INSERT INTO dbo.F_COMPTET (CT_Num, CT_Intitule, CT_Type, CT_Ville)
SELECT CONCAT(N'FR', RIGHT(CONCAT(N'0000', f.i), 4)), f.Nom, 1, f.Ville
FROM (VALUES
    (1,  N'Distrib Info Océan Indien',  N'Antananarivo'), (2,  N'Tech Import Madagascar',   N'Toamasina'),
    (3,  N'Réseaux & Câblage SA',       N'Antananarivo'), (4,  N'NetPro Distribution',      N'Antananarivo'),
    (5,  N'Bureau Équipement Pro',      N'Antananarivo'), (6,  N'Office Plus Import',       N'Toamasina'),
    (7,  N'Mobilier Pro Import',        N'Toamasina'),    (8,  N'Atelier Bois Betsileo',    N'Fianarantsoa'),
    (9,  N'Papeterie Centrale',         N'Antananarivo'), (10, N'Consommables Express',     N'Antananarivo'),
    (11, N'Énergie Solaire Mada',       N'Antananarivo'), (12, N'Power Systems OI',         N'Mahajanga'),
    (13, N'Sécurité Globale Services',  N'Antananarivo'), (14, N'Protect Import',           N'Toamasina'),
    (15, N'Télécom Distribution',       N'Antananarivo'), (16, N'Mobile Pro Grossiste',     N'Antananarivo'),
    (17, N'Logiciels & Licences OI',    N'Antananarivo'), (18, N'Cloud Services Mada',      N'Antananarivo'),
    (19, N'Froid & Clim Import',        N'Toamasina'),    (20, N'Entretien Pro Distribution', N'Mahajanga')
) f (i, Nom, Ville);
GO

/* ==========================================================================
   Ventes : factures sur ~3 ans, avec saisonnalité, croissance et inflation.
   Clients et articles tirés avec une loi de puissance : quelques clients
   et articles concentrent l'essentiel du CA (Pareto réaliste pour l'ABC).
   ========================================================================== */
DECLARE @Debut DATE = '2024-01-01';
DECLARE @Fin   DATE = CAST(GETDATE() AS DATE);

-- Rang « commercial » des articles et des clients (ordre pseudo-aléatoire)
SELECT a.AR_Ref, a.AR_Design, a.AR_PrixVen, a.AR_PrixAch, a.FA_CodeFamille,
       ROW_NUMBER() OVER (ORDER BY dbo.fn_Hasard(CONCAT(a.AR_Ref, N'|rang'), 1000000)) AS Rang
INTO #Articles
FROM dbo.F_ARTICLE a;

SELECT c.CT_Num,
       CASE WHEN c.CT_Ville IN (N'Antananarivo', N'Antsirabe') THEN 1
            WHEN c.CT_Ville IN (N'Fianarantsoa', N'Ambalavao', N'Toliara') THEN 2
            WHEN c.CT_Ville = N'Toamasina' THEN 3
            ELSE 4 END AS DepotHabituel,
       ROW_NUMBER() OVER (ORDER BY dbo.fn_Hasard(CONCAT(c.CT_Num, N'|rang'), 1000000)) AS Rang
INTO #Clients
FROM dbo.F_COMPTET c WHERE c.CT_Type = 0;

DECLARE @NbArticles INT = (SELECT COUNT(*) FROM #Articles), @NbClients INT = (SELECT COUNT(*) FROM #Clients);

WITH Tally AS (
    SELECT TOP (DATEDIFF(DAY, @Debut, @Fin) + 1) ROW_NUMBER() OVER (ORDER BY (SELECT NULL)) - 1 AS n
    FROM sys.all_objects a CROSS JOIN sys.all_objects b
),
Jours AS (
    -- Lundi à samedi (le 7 janvier 1900 est un dimanche, quel que soit DATEFIRST)
    SELECT DATEADD(DAY, n, @Debut) AS J FROM Tally
    WHERE DATEDIFF(DAY, '19000107', DATEADD(DAY, n, @Debut)) % 7 <> 0
),
Volume AS (
    SELECT J,
           FLOOR((4.5 + 5.0 * dbo.fn_HasardF(CONCAT(J, N'|nb')))
                 * CASE MONTH(J) WHEN 1 THEN 0.85 WHEN 2 THEN 0.90 WHEN 3 THEN 1.00 WHEN 4 THEN 1.00
                                 WHEN 5 THEN 1.05 WHEN 6 THEN 0.95 WHEN 7 THEN 0.90 WHEN 8 THEN 0.80
                                 WHEN 9 THEN 1.10 WHEN 10 THEN 1.10 WHEN 11 THEN 1.15 ELSE 1.30 END
                 * (1 + 0.09 * DATEDIFF(MONTH, @Debut, J) / 12.0)) AS Nb
    FROM Jours
)
SELECT ROW_NUMBER() OVER (ORDER BY v.J, k.k) AS No, v.J
INTO #Factures
FROM Volume v
JOIN (SELECT TOP (20) ROW_NUMBER() OVER (ORDER BY (SELECT NULL)) AS k FROM sys.all_objects) k ON k.k <= v.Nb;

INSERT INTO dbo.F_DOCENTETE (DO_Domaine, DO_Type, DO_Piece, DO_Date, DO_Tiers, DE_No)
SELECT 0,
       CASE WHEN f.J < DATEADD(MONTH, -2, @Fin) THEN 7 ELSE 6 END,
       CONCAT(N'FA', RIGHT(CONCAT(N'000000', f.No), 6)),
       f.J,
       c.CT_Num,
       CASE WHEN dbo.fn_Hasard(CONCAT(f.No, N'|dep'), 100) < 85 THEN c.DepotHabituel
            ELSE 1 + dbo.fn_Hasard(CONCAT(f.No, N'|dep2'), 4) END
FROM #Factures f
JOIN #Clients c ON c.Rang = 1 + FLOOR(@NbClients * POWER(dbo.fn_HasardF(CONCAT(f.No, N'|client')), 1.8));

INSERT INTO dbo.F_DOCLIGNE (DO_Domaine, DO_Type, DO_Piece, DL_Ligne, AR_Ref, DL_Design, DL_Qte,
                            DL_PrixUnitaire, DL_PrixRU, DL_Remise, DE_No)
SELECT e.DO_Domaine, e.DO_Type, e.DO_Piece,
       l.l * 1000,
       a.AR_Ref, a.AR_Design,
       CASE a.FA_CodeFamille
            WHEN N'CONS' THEN 2 + dbo.fn_Hasard(CONCAT(e.DO_Piece, l.l, N'|q'), 19)
            WHEN N'LOG'  THEN 1 + dbo.fn_Hasard(CONCAT(e.DO_Piece, l.l, N'|q'), 10)
            WHEN N'MOB'  THEN 1 + dbo.fn_Hasard(CONCAT(e.DO_Piece, l.l, N'|q'), 6)
            ELSE              1 + dbo.fn_Hasard(CONCAT(e.DO_Piece, l.l, N'|q'), 4)
       END,
       -- Inflation : les prix de 2024 sont 8 % plus bas que ceux du catalogue actuel
       ROUND(a.AR_PrixVen * (0.92 + 0.04 * (YEAR(e.DO_Date) - 2024)), -2),
       ROUND(a.AR_PrixAch * (0.92 + 0.04 * (YEAR(e.DO_Date) - 2024)), -2),
       CASE WHEN dbo.fn_Hasard(CONCAT(e.DO_Piece, l.l, N'|r'), 100) < 10 THEN 5
            WHEN dbo.fn_Hasard(CONCAT(e.DO_Piece, l.l, N'|r'), 100) < 14 THEN 10 ELSE 0 END,
       e.DE_No
FROM dbo.F_DOCENTETE e
CROSS JOIN (VALUES (1), (2), (3), (4), (5)) l (l)
JOIN #Articles a ON a.Rang = 1 + FLOOR(@NbArticles * POWER(dbo.fn_HasardF(CONCAT(e.DO_Piece, l.l, N'|art')), 2.4))
WHERE e.DO_Domaine = 0
  AND l.l <= 1 + dbo.fn_Hasard(CONCAT(e.DO_Piece, N'|lignes'), 5);

/* --- Devis et bons de commande de vente récents (exclus du CA) ----------- */
INSERT INTO dbo.F_DOCENTETE (DO_Domaine, DO_Type, DO_Piece, DO_Date, DO_Tiers, DE_No)
SELECT 0, t.DO_Type, CONCAT(t.Prefixe, RIGHT(CONCAT(N'000000', f.No), 6)), f.J, c.CT_Num, c.DepotHabituel
FROM #Factures f
JOIN (VALUES (0, N'DE'), (1, N'BC')) t (DO_Type, Prefixe) ON 1 = 1
JOIN #Clients c ON c.Rang = 1 + dbo.fn_Hasard(CONCAT(f.No, t.Prefixe), @NbClients)
WHERE f.J >= DATEADD(MONTH, -3, @Fin)
  AND dbo.fn_Hasard(CONCAT(f.No, t.Prefixe, N'|garde'), 4) = 0;

INSERT INTO dbo.F_DOCLIGNE (DO_Domaine, DO_Type, DO_Piece, DL_Ligne, AR_Ref, DL_Design, DL_Qte, DL_PrixUnitaire, DL_PrixRU, DE_No)
SELECT e.DO_Domaine, e.DO_Type, e.DO_Piece, 1000, a.AR_Ref, a.AR_Design,
       1 + dbo.fn_Hasard(CONCAT(e.DO_Piece, N'|q'), 5), a.AR_PrixVen, a.AR_PrixAch, e.DE_No
FROM dbo.F_DOCENTETE e
JOIN #Articles a ON a.Rang = 1 + dbo.fn_Hasard(CONCAT(e.DO_Piece, N'|a'), @NbArticles)
WHERE e.DO_Domaine = 0 AND e.DO_Type IN (0, 1);

/* ==========================================================================
   Achats : chaque fournisseur couvre une famille. Un bon de commande (12)
   par mois et par fournisseur, avec une date de livraison promise, puis un
   bon de réception (13) à la date réelle. Chaque fournisseur a sa propre
   fiabilité : c'est ce que mesure l'indicateur « délai fournisseur ».
   ========================================================================== */
SELECT f.CT_Num,
       fam.FA_CodeFamille,
       7 + dbo.fn_Hasard(CONCAT(f.CT_Num, N'|promis'), 22)     AS DelaiPromis,   -- 7 à 28 jours
       -3 + dbo.fn_Hasard(CONCAT(f.CT_Num, N'|retard'), 14)    AS RetardMoyen,   -- de 3 j d'avance à 10 j de retard
       ROW_NUMBER() OVER (ORDER BY f.CT_Num) AS i
INTO #Fournisseurs
FROM dbo.F_COMPTET f
JOIN (VALUES (N'FR0001', N'INFO'), (N'FR0002', N'INFO'), (N'FR0003', N'RES'),  (N'FR0004', N'RES'),
             (N'FR0005', N'BUR'),  (N'FR0006', N'BUR'),  (N'FR0007', N'MOB'),  (N'FR0008', N'MOB'),
             (N'FR0009', N'CONS'), (N'FR0010', N'CONS'), (N'FR0011', N'ELEC'), (N'FR0012', N'ELEC'),
             (N'FR0013', N'SECU'), (N'FR0014', N'SECU'), (N'FR0015', N'TEL'),  (N'FR0016', N'TEL'),
             (N'FR0017', N'LOG'),  (N'FR0018', N'LOG'),  (N'FR0019', N'ENT'),  (N'FR0020', N'ENT')
     ) fam (CT_Num, FA_CodeFamille) ON fam.CT_Num = f.CT_Num
WHERE f.CT_Type = 1;

WITH Mois AS (
    SELECT @Debut AS M
    UNION ALL
    SELECT DATEADD(MONTH, 1, M) FROM Mois WHERE DATEADD(MONTH, 1, M) <= @Fin
)
SELECT ROW_NUMBER() OVER (ORDER BY m.M, f.CT_Num) AS No,
       f.CT_Num, f.FA_CodeFamille,
       DATEADD(DAY, f.i % 20, m.M) AS DateCommande,
       DATEADD(DAY, f.DelaiPromis, DATEADD(DAY, f.i % 20, m.M)) AS DatePromise,
       DATEADD(DAY, f.DelaiPromis + f.RetardMoyen
                    + dbo.fn_Hasard(CONCAT(f.CT_Num, m.M, N'|alea'), 7) - 3,
               DATEADD(DAY, f.i % 20, m.M)) AS DateReception
INTO #Commandes
FROM Mois m CROSS JOIN #Fournisseurs f
WHERE DATEADD(DAY, f.i % 20, m.M) <= @Fin
OPTION (MAXRECURSION 100);

INSERT INTO dbo.F_DOCENTETE (DO_Domaine, DO_Type, DO_Piece, DO_Date, DO_DateLivr, DO_Tiers, DE_No)
SELECT 1, 12, CONCAT(N'CF', RIGHT(CONCAT(N'000000', No), 6)), DateCommande, DatePromise, CT_Num, 1
FROM #Commandes;

INSERT INTO dbo.F_DOCLIGNE (DO_Domaine, DO_Type, DO_Piece, DL_Ligne, AR_Ref, DL_Design, DL_Qte, DL_PrixUnitaire, DL_PrixRU, DE_No)
SELECT 1, 12, CONCAT(N'CF', RIGHT(CONCAT(N'000000', c.No), 6)),
       ROW_NUMBER() OVER (PARTITION BY c.No ORDER BY a.AR_Ref) * 1000,
       a.AR_Ref, a.AR_Design,
       10 + dbo.fn_Hasard(CONCAT(c.No, a.AR_Ref, N'|qa'), 50),
       a.AR_PrixAch, a.AR_PrixAch, 1
FROM #Commandes c
JOIN #Articles a ON a.FA_CodeFamille = c.FA_CodeFamille
WHERE dbo.fn_Hasard(CONCAT(c.No, a.AR_Ref, N'|cde'), 4) = 0;

-- Réceptions : seulement les commandes déjà livrées (les plus récentes restent « en attente »)
INSERT INTO dbo.F_DOCENTETE (DO_Domaine, DO_Type, DO_Piece, DO_Date, DO_Tiers, DE_No)
SELECT 1, 13, CONCAT(N'BR', RIGHT(CONCAT(N'000000', No), 6)), DateReception, CT_Num, 1
FROM #Commandes
WHERE DateReception <= @Fin;

INSERT INTO dbo.F_DOCLIGNE (DO_Domaine, DO_Type, DO_Piece, DL_Ligne, AR_Ref, DL_Design, DL_Qte, DL_PrixUnitaire, DL_PrixRU, DL_PieceBC, DE_No)
SELECT 1, 13, CONCAT(N'BR', SUBSTRING(l.DO_Piece, 3, 11)), l.DL_Ligne, l.AR_Ref, l.DL_Design, l.DL_Qte,
       l.DL_PrixUnitaire, l.DL_PrixRU, l.DO_Piece, 1
FROM dbo.F_DOCLIGNE l
JOIN dbo.F_DOCENTETE br ON br.DO_Domaine = 1 AND br.DO_Type = 13 AND br.DO_Piece = CONCAT(N'BR', SUBSTRING(l.DO_Piece, 3, 11))
WHERE l.DO_Domaine = 1 AND l.DO_Type = 12;

-- Un document sans ligne n'a pas de sens
DELETE e FROM dbo.F_DOCENTETE e
WHERE NOT EXISTS (SELECT 1 FROM dbo.F_DOCLIGNE l
                  WHERE l.DO_Domaine = e.DO_Domaine AND l.DO_Type = e.DO_Type AND l.DO_Piece = e.DO_Piece);

/* --- Totaux des en-têtes ------------------------------------------------- */
UPDATE e
SET DO_TotalHT = t.HT, DO_TotalTTC = ROUND(t.HT * 1.20, 2)
FROM dbo.F_DOCENTETE e
JOIN (SELECT DO_Domaine, DO_Type, DO_Piece, SUM(DL_MontantHT) AS HT
      FROM dbo.F_DOCLIGNE GROUP BY DO_Domaine, DO_Type, DO_Piece) t
  ON t.DO_Domaine = e.DO_Domaine AND t.DO_Type = e.DO_Type AND t.DO_Piece = e.DO_Piece;

/* ==========================================================================
   Stocks : seuils calculés sur la consommation des 90 derniers jours
   (mini ≈ 15 jours, maxi ≈ 75 jours), quantité en stock tirée pour obtenir
   un mélange réaliste : ruptures, sous le minimum, normal, surstock.
   ========================================================================== */
WITH Conso AS (
    SELECT l.AR_Ref, l.DE_No, SUM(l.DL_Qte) / 90.0 AS ParJour
    FROM dbo.F_DOCLIGNE l
    JOIN dbo.F_DOCENTETE e ON e.DO_Domaine = l.DO_Domaine AND e.DO_Type = l.DO_Type AND e.DO_Piece = l.DO_Piece
    WHERE e.DO_Domaine = 0 AND e.DO_Type IN (6, 7) AND e.DO_Date > DATEADD(DAY, -90, @Fin)
    GROUP BY l.AR_Ref, l.DE_No
),
Base AS (
    SELECT a.AR_Ref, d.DE_No, a.AR_PrixAch,
           ISNULL(c.ParJour, 0) AS ParJour,
           dbo.fn_HasardF(CONCAT(a.AR_Ref, N'|', d.DE_No, N'|profil')) AS Profil,
           dbo.fn_HasardF(CONCAT(a.AR_Ref, N'|', d.DE_No, N'|cover'))  AS Alea
    FROM #Articles a CROSS JOIN dbo.F_DEPOT d
    LEFT JOIN Conso c ON c.AR_Ref = a.AR_Ref AND c.DE_No = d.DE_No
),
Seuils AS (
    SELECT *,
           CEILING(CASE WHEN ParJour * 15 < 2 THEN 2 ELSE ParJour * 15 END) AS Mini,
           CEILING(CASE WHEN ParJour * 75 < 10 THEN 10 ELSE ParJour * 75 END) AS Maxi
    FROM Base
)
INSERT INTO dbo.F_ARTSTOCK (AR_Ref, DE_No, AS_QteSto, AS_QteMini, AS_QteMaxi, AS_MontSto)
SELECT AR_Ref, DE_No, q.Qte, Mini, Maxi, q.Qte * AR_PrixAch
FROM Seuils
-- Profil tiré par ligne : 3 % en rupture, 7 % sous le minimum, 72 % normal, 18 % en surstock.
-- Sans vente récente, le stock est « dormant » : quelques unités qui ne tournent pas.
CROSS APPLY (SELECT CAST(CASE
        WHEN ParJour = 0    THEN 3 + dbo.fn_Hasard(CONCAT(AR_Ref, DE_No, N'|dormant'), 9)
        WHEN Profil < 0.03  THEN 0
        WHEN Profil < 0.10  THEN 1 + FLOOR((Mini - 1) * Alea)
        WHEN Profil < 0.82  THEN Mini + FLOOR((Maxi - Mini) * Alea)
        ELSE Maxi + 1 + FLOOR(Maxi * Alea) END AS DECIMAL(18, 3)) AS Qte) q;

DROP TABLE #Articles, #Clients, #Factures, #Fournisseurs, #Commandes;
GO

/* --- Paramètres applicatifs ---------------------------------------------- */
INSERT INTO dbo.SP_PARAMETRE (PA_Cle, PA_Valeur, PA_Description) VALUES
    ('EOQ_COUT_COMMANDE',   N'150000', N'Coût de passation d''une commande (Ar), pour la formule de Wilson'),
    ('EOQ_TAUX_POSSESSION', N'0.20',   N'Taux annuel de possession du stock (part du prix d''achat)'),
    ('SAUVEGARDE_ALERTE_H', N'24',     N'Âge maximal de la dernière sauvegarde complète avant alerte (heures)'),
    ('CFO_DESTINATAIRES',   N'daf@sagepilot.local', N'Destinataires du rapport mensuel CFO (séparés par des virgules)'),
    ('TVA_TAUX',            N'0.20',   N'Taux de TVA appliqué aux totaux TTC');

INSERT INTO dbo.SP_TACHE (TA_Code, TA_Libelle, TA_Planification) VALUES
    ('SAUVEGARDE_FULL', N'Sauvegarde complète + vérification', N'Tous les jours à 02:00'),
    ('SAUVEGARDE_LOG',  N'Sauvegarde du journal de transactions', N'Toutes les heures'),
    ('MAINTENANCE_IDX', N'Maintenance des index fragmentés', N'Le dimanche à 03:00'),
    ('RAPPORT_CFO',     N'Rapport mensuel CFO (PDF + e-mail)', N'Le 1er du mois à 07:00'),
    ('ALERTE_SAUVEGARDE', N'Alerte si aucune sauvegarde récente', N'Toutes les heures');
GO
