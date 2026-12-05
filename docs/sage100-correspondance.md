# Correspondance avec Sage 100 Gestion commerciale

> **Avertissement** : SagePilot est un projet d'apprentissage, ni affilié à Sage ni approuvé par Sage. La base `SAGE_DEMO` **reproduit la logique** de la base Sage 100 (noms de tables, préfixes de colonnes, codes de documents) en version très simplifiée, avec des données fictives. Les noms et les codes ci-dessous sont à **vérifier** dans la documentation officielle de la version utilisée (dictionnaire des données, kit d'intégration) avant de s'en servir sur une vraie base.

## Tables reprises

| Table Sage | Contenu | Colonnes reprises dans SAGE_DEMO |
|---|---|---|
| `F_ARTICLE` | articles | `AR_Ref`, `AR_Design`, `FA_CodeFamille`, `AR_PrixAch`, `AR_PrixVen`, `AR_UniteVen`, `AR_Sommeil`, `cbCreation`, `cbModification` |
| `F_FAMILLE` | familles d'articles | `FA_CodeFamille`, `FA_Intitule` |
| `F_ARTSTOCK` | stock par article et dépôt | `AR_Ref`, `DE_No`, `AS_QteSto`, `AS_QteMini`, `AS_QteMaxi`, `AS_MontSto` |
| `F_DEPOT` | dépôts | `DE_No`, `DE_Intitule` |
| `F_COMPTET` | tiers (clients, fournisseurs) | `CT_Num`, `CT_Intitule`, `CT_Type`, `CT_Ville`, `CT_Pays`, `CT_Sommeil` |
| `F_DOCENTETE` | en-têtes de documents | `DO_Domaine`, `DO_Type`, `DO_Piece`, `DO_Date`, `DO_DateLivr`, `DO_Tiers`, `DE_No`, `DO_TotalHT`, `DO_TotalTTC`, `cbMarq` |
| `F_DOCLIGNE` | lignes de documents | `DO_Domaine`, `DO_Type`, `DO_Piece`, `DL_Ligne`, `AR_Ref`, `DL_Design`, `DL_Qte`, `DL_PrixUnitaire`, `DL_PrixRU`, `DL_Remise`, `DL_MontantHT`, `DL_PieceBC`, `DE_No`, `cbMarq` |

Les tables propres à SagePilot portent le préfixe `SP_`. Elles sont **à côté** des tables Sage, jamais mélangées avec elles : c'est la règle avec un ERP, dont la mise à jour peut écraser ce qui a été ajouté à ses propres tables.

## Codes de documents (`DO_Domaine`, `DO_Type`)

| Domaine | Type | Document |
|---|---|---|
| 0 vente | 0 | devis |
| 0 vente | 1 | bon de commande |
| 0 vente | 3 | bon de livraison |
| 0 vente | 6 | facture |
| 0 vente | 7 | facture comptabilisée |
| 1 achat | 12 | bon de commande fournisseur |
| 1 achat | 13 | bon de réception |
| 1 achat | 16 / 17 | facture fournisseur / comptabilisée |

**Règle appliquée partout** : le chiffre d'affaires ne compte que les types 6 et 7. Devis et commandes ne sont pas du CA (`dbo.vw_VentesLignes`).

## Conventions Sage reprises

- **Clé d'un document** : `(DO_Domaine, DO_Type, DO_Piece)`. Le même numéro de pièce peut exister dans deux types différents.
- **`cbMarq`** : identifiant technique auto-incrémenté de chaque ligne.
- **`DL_Ligne`** numérotée par pas de 1000, pour pouvoir insérer des lignes entre deux autres.
- **`DL_PieceBC`** : sur une ligne de livraison ou de réception, la pièce du bon de commande d'origine. C'est elle qui permet de mesurer les délais fournisseurs (commande → réception).
- **`AR_Sommeil` / `CT_Sommeil`** : un article ou un tiers « en sommeil » n'est plus proposé, mais son historique reste.
- **Valorisation du stock** `AS_MontSto` au prix d'achat.

## Simplifications importantes

- Une vraie table `F_DOCLIGNE` compte bien plus de colonnes : taxes, conditionnements, gammes, numéros de série et de lot, prix de revient selon la méthode (CMUP, FIFO…).
- Absents : la comptabilité (`F_ECRITUREC`, `F_COMPTEG`…), les règlements, les tarifs par catégorie, les représentants, la gestion multi-devises.
- TVA unique à 20 %, montants en ariary.
- Sur une base Sage réelle, **on n'écrit pas directement dans les tables** : on passe par l'interface, les imports ou les objets métier fournis par l'éditeur, pour respecter les règles internes (cumuls, stocks, comptabilisation). SagePilot ne fait des écritures que sur sa base de démonstration. Sur une vraie base, ses analyses fonctionneraient en **lecture seule**, via des vues et un compte dédié.
