# Connecter Power BI à SAGE_DEMO

Un schéma dédié, `bi`, expose un **modèle en étoile** prêt pour Power BI. Le compte `sagepilot_bi` n'a que le droit `SELECT` sur ce schéma : Power BI ne voit ni les tables Sage brutes, ni les tables applicatives (mots de passe, audit).

## 1. Connexion

Dans Power BI Desktop : **Obtenir des données → SQL Server**.

| Champ | Valeur |
|---|---|
| Serveur | `localhost,14330` (Docker), ou le nom du serveur SQL |
| Base de données | `SAGE_DEMO` |
| Mode | Importer (Import) |
| Authentification | **Base de données** : `sagepilot_bi` / mot de passe du `.env` |

Sélectionnez les vues du schéma `bi` :

| Vue | Type | Grain |
|---|---|---|
| `bi.vw_FaitVentes` | fait | ligne de facture (CA, coût, marge, quantité) |
| `bi.vw_FaitStock` | fait | article × dépôt (photo courante) |
| `bi.vw_FaitReceptions` | fait | réception fournisseur (délai, retard) |
| `bi.vw_DimDate` | dimension | jour (année, trimestre, mois, semaine ISO, noms en français) |
| `bi.vw_DimArticle` | dimension | article, famille, prix |
| `bi.vw_DimTiers` | dimension | client ou fournisseur, ville |
| `bi.vw_DimDepot` | dimension | dépôt |

## 2. Relations (vue Modèle)

- `vw_FaitVentes[DateCle]` → `vw_DimDate[DateCle]`
- `vw_FaitVentes[ArticleCle]` → `vw_DimArticle[ArticleCle]`
- `vw_FaitVentes[TiersCle]` → `vw_DimTiers[TiersCle]`
- `vw_FaitVentes[DepotCle]` → `vw_DimDepot[DepotCle]`
- `vw_FaitStock` : vers `vw_DimArticle` et `vw_DimDepot`
- `vw_FaitReceptions` : vers `vw_DimDate` et `vw_DimTiers`

Marquez `vw_DimDate` comme **table de dates** (colonne `Date`).

## 3. Mesures DAX de base

```dax
CA HT = SUM ( vw_FaitVentes[CA_HT] )
Marge HT = SUM ( vw_FaitVentes[Marge_HT] )
Taux de marge = DIVIDE ( [Marge HT], [CA HT] )
CA N-1 = CALCULATE ( [CA HT], SAMEPERIODLASTYEAR ( vw_DimDate[Date] ) )
Évolution N-1 = DIVIDE ( [CA HT] - [CA N-1], [CA N-1] )
Panier moyen = DIVIDE ( [CA HT], DISTINCTCOUNT ( vw_FaitVentes[Piece] ) )
Valeur du stock = SUM ( vw_FaitStock[Valeur] )
Retard fournisseur moyen = AVERAGE ( vw_FaitReceptions[RetardJours] )
```

## 4. Pages suggérées

1. **Synthèse** : cartes CA, marge, évolution N-1 ; courbe mensuelle N vs N-1 ; segment dépôt.
2. **Produits** : matrice famille → article, nuage de points CA / taux de marge.
3. **Clients** : top 10, carte par ville.
4. **Stock et achats** : valeur par statut, retards fournisseurs.

Les chiffres doivent être identiques à ceux de SagePilot : mêmes règles (seules les factures de type 6 et 7 comptent), mêmes vues sources (`dbo.vw_VentesLignes`).

## 5. Actualisation planifiée

Après publication sur Power BI Service, la base est locale : l'actualisation planifiée passe par une **passerelle de données locale** (*on-premises data gateway*) installée sur un serveur qui voit SQL Server, configurée avec le compte `sagepilot_bi`.
