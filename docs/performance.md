# Performance : mesures avant / après

Toutes les mesures ont été faites sur la base de démonstration (≈ 27 500 lignes de documents), cache chaud, avec :

```sql
SET STATISTICS IO, TIME ON;
```

Les **lectures logiques** (pages de 8 Ko lues en mémoire) sont l'indicateur principal : elles ne dépendent ni de la charge de la machine ni du cache disque, et elles grossissent avec le volume de données. Sur une base Sage réelle de plusieurs millions de lignes, les écarts ci-dessous se multiplient d'autant.

## 1. Index couvrants sur F_DOCLIGNE et F_DOCENTETE

Requête mesurée : `EXEC dbo.sp_AnalyseABC` sur 12 mois.

| | F_DOCLIGNE | F_DOCENTETE | Temps |
|---|---:|---:|---:|
| Sans index couvrants | 608 lectures | 84 lectures | 50 ms |
| Avec index couvrants (`sql/05_index.sql`) | **231 lectures** (−62 %) | **24 lectures** (−71 %) | 47 ms |

Les deux index utiles :

```sql
-- Filtrer les factures d'une période : recherche (seek) sur domaine, type, date
CREATE INDEX IX_F_DOCENTETE_DATE ON dbo.F_DOCENTETE (DO_Domaine, DO_Type, DO_Date)
    INCLUDE (DO_Tiers, DE_No, DO_TotalHT);
-- Passer d'un en-tête à ses lignes sans « key lookup » : toutes les colonnes lues sont dans l'index
CREATE INDEX IX_F_DOCLIGNE_PIECE ON dbo.F_DOCLIGNE (DO_Domaine, DO_Type, DO_Piece)
    INCLUDE (AR_Ref, DE_No, DL_Qte, DL_MontantHT, DL_PrixRU);
```

Sans eux, le plan d'exécution parcourt l'index clustérisé entier (*Clustered Index Scan*). Avec eux, il fait une recherche ciblée (*Index Seek*) et n'a plus besoin de revenir à la table (*Key Lookup*), car l'index « couvre » la requête grâce à `INCLUDE`.

Le temps varie peu ici, car la base est petite et tient en mémoire. C'est la réduction des lectures qui compte : elle protège la base quand le volume grandit.

**Contrepartie** : chaque index ralentit les écritures et prend de la place (6,4 Mo d'index pour 11,2 Mo de données sur F_DOCLIGNE). On n'indexe que ce que les requêtes fréquentes utilisent.

## 2. Fonction scalaire ou fonction table inline

Même calcul (taux de marge d'un article sur l'année 2025) pour les 200 articles :

| Écriture | Temps | Lectures visibles |
|---|---:|---:|
| `dbo.fn_MargeArticle` scalaire, inlining désactivé | **241 ms** | *aucune* (!) |
| `dbo.fn_MargeArticle` scalaire, inlining automatique de SQL Server 2022 | 106 ms | 85 300 |
| `dbo.fn_MargeArticle_Inline` (fonction table inline + `CROSS APPLY`) | **57 ms** | 42 700 |

À retenir :

1. **Une fonction scalaire s'exécute ligne par ligne**, comme une boucle cachée. L'optimiseur ne voit pas ce qu'elle fait, l'estime mal et désactive le parallélisme.
2. **Ses lectures sont invisibles** dans `STATISTICS IO` : la première ligne du tableau semble « gratuite » alors qu'elle est la plus lente. C'est un piège classique quand on cherche un problème de performance.
3. **SQL Server 2019 et versions suivantes peuvent « inliner » une fonction scalaire** (*Scalar UDF Inlining*, `is_inlineable = 1` dans `sys.sql_modules`), mais c'est fragile : une variable de table, un appel à `GETDATE()` ou une construction non supportée suffisent à l'empêcher. Les versions antérieures, encore courantes sous Sage, ne le font jamais.
4. **La fonction table inline est une vue paramétrée** : son texte est fusionné dans la requête appelante et l'optimiseur la traite comme une jointure ordinaire. C'est la forme à privilégier. Elle est utilisée dans `sp_Article_Detail`.

```sql
-- Reproduire la comparaison
SELECT a.AR_Ref, dbo.fn_MargeArticle(a.AR_Ref, '2025-01-01', '2025-12-31')
FROM dbo.F_ARTICLE a OPTION (USE HINT('DISABLE_TSQL_SCALAR_UDF_INLINING'));

SELECT a.AR_Ref, m.Taux_Marge
FROM dbo.F_ARTICLE a CROSS APPLY dbo.fn_MargeArticle_Inline(a.AR_Ref, '2025-01-01', '2025-12-31') m;
```

## 3. Cas réel : sp_EOQ_Wilson, trouvée par le module « requêtes coûteuses »

Le module *Admin & santé BDD → Requêtes les plus coûteuses* (`sys.dm_exec_query_stats`) a classé `sp_EOQ_Wilson` en tête : **≈ 800 ms et 890 000 lectures par exécution**, très loin devant les autres procédures.

**Diagnostic**, avec les lectures table par table :

```
Table 'F_DOCLIGNE'. Scan count 48296, logical reads 615057
Table 'F_ARTICLE'.  Scan count 0,     logical reads 467552
```

48 296 parcours de `F_DOCLIGNE` pour 194 articles : la CTE qui calcule le délai fournisseur moyen par famille était **recalculée pour chaque article**. Une CTE n'est pas une table intermédiaire. SQL Server la recopie à chaque endroit où elle est utilisée, et ici l'optimiseur l'a placée à l'intérieur d'une boucle imbriquée (*Nested Loops*).

**Fausse piste** : réécrire la CTE sans passer par la vue `vw_ReceptionsFournisseurs`. Le résultat a été pire (1,13 million de lectures), car le problème n'était pas la vue.

**Correction** : matérialiser les résultats intermédiaires dans des tables temporaires (`#Demande`, `#DelaiFamille`), calculées une seule fois, puis faire la jointure finale.

| | Lectures logiques | Temps |
|---|---:|---:|
| Avant (CTE) | 891 752 | 791 ms |
| Après (tables temporaires) | **15 647** | **≈ 74 ms** |

**57 fois moins de lectures, environ 10 fois plus rapide**, et le résultat reste identique : le test d'intégration qui vérifie la formule de Wilson passe toujours.

La méthode est la même pour tout problème de ce type : mesurer, isoler la table responsable, comprendre le plan, corriger, mesurer à nouveau, vérifier que le résultat n'a pas changé.

## 4. Maintenance des index

Après chargement et activité, `UQ_F_DOCLIGNE_LIGNE` atteignait **36,8 %** de fragmentation. Un `REBUILD` l'a ramené à **0,8 %** en 255 ms.

Seuils appliqués par `adm.sp_MaintenanceIndex` :

- de 5 à 30 % de fragmentation : `REORGANIZE` (en ligne) puis `UPDATE STATISTICS` ;
- au-delà de 30 % : `REBUILD`, qui reconstruit l'index et met aussi les statistiques à jour.

Les index de moins de 100 pages sont ignorés : leur fragmentation n'a pas d'effet mesurable.

En édition Express, `REBUILD WITH (ONLINE = ON)` n'existe pas : l'index est indisponible pendant sa reconstruction. C'est pourquoi la tâche est planifiée le dimanche à 03:00.
