/* ==========================================================================
   05 — Index couvrants
   Créés après le chargement des données (plus rapide, et index non
   fragmentés). Mesures avant / après : docs/performance.md.
   ========================================================================== */
SET NOCOUNT ON;
USE SAGE_DEMO;
GO

-- Filtrer les factures de vente d'une période : seek sur (domaine, type, date)
CREATE INDEX IX_F_DOCENTETE_DATE
    ON dbo.F_DOCENTETE (DO_Domaine, DO_Type, DO_Date)
    INCLUDE (DO_Tiers, DE_No, DO_TotalHT);

-- Passer d'un en-tête à ses lignes sans lookup : la clé de jointure,
-- puis toutes les colonnes lues par les analyses (index couvrant)
CREATE INDEX IX_F_DOCLIGNE_PIECE
    ON dbo.F_DOCLIGNE (DO_Domaine, DO_Type, DO_Piece)
    INCLUDE (AR_Ref, DE_No, DL_Qte, DL_MontantHT, DL_PrixRU);

-- Historique d'un article (fiche article, marge, rotation)
CREATE INDEX IX_F_DOCLIGNE_ARTICLE
    ON dbo.F_DOCLIGNE (AR_Ref, DO_Domaine, DO_Type)
    INCLUDE (DO_Piece, DE_No, DL_Qte, DL_MontantHT, DL_PrixRU);

-- Index filtré : seules les lignes de réception portent un bon de commande d'origine
CREATE INDEX IX_F_DOCLIGNE_PIECEBC
    ON dbo.F_DOCLIGNE (DL_PieceBC)
    INCLUDE (DO_Piece)
    WHERE DL_PieceBC IS NOT NULL;

CREATE INDEX IX_F_COMPTET_TYPE ON dbo.F_COMPTET (CT_Type) INCLUDE (CT_Intitule, CT_Ville);
GO
