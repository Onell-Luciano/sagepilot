# Architecture

## Vue d'ensemble

```mermaid
flowchart LR
    U[Navigateur] -->|HTTP| A[app<br/>PHP 8.3 + Apache]
    P[planificateur<br/>bin/sagepilot] -->|tâches planifiées| A2[(mêmes classes PHP)]
    A -->|sagepilot_app<br/>EXECUTE dbo| DB[(SQL Server 2022 Express<br/>SAGE_DEMO)]
    A -->|sagepilot_admin<br/>EXECUTE adm| DB
    A2 --> DB
    BI[Power BI] -->|sagepilot_bi<br/>SELECT bi| DB
    A -->|SMTP| M[mailpit]
    A2 -->|SMTP| M
    I[db-init<br/>sqlcmd] -->|scripts sql/| DB
```

Les cinq conteneurs Docker :

| Service | Rôle |
|---|---|
| `db` | SQL Server 2022, édition Express (gratuite) |
| `db-init` | joue les scripts `sql/` au démarrage, puis s'arrête |
| `app` | application web : PHP 8.3, Apache, pilote `pdo_sqlsrv` |
| `planificateur` | même image que `app`, boucle `bin/sagepilot planificateur` : remplace SQL Server Agent |
| `mailpit` | serveur SMTP de test : les e-mails envoyés sont lisibles sur <http://localhost:8025> |

## Couches de l'application

```
public/index.php            contrôleur frontal : toutes les requêtes passent ici
src/Core/                   App (noyau, routes), Router, Request/Response, Session, View, Container, Database
src/Security/               Auth, Rbac, Permission, Role, CsrfToken, PasswordPolicy, AuditLogger
src/Controller/             un contrôleur par module ; aucun SQL, aucune règle de calcul
src/Service/                logique métier : KPI, commentaire automatique, sauvegardes, rapport CFO, planificateur…
src/Repository/             accès aux données : uniquement des appels de procédures stockées
src/Domain/                 objets métier : Utilisateur, Periode, Article, StatutTicket, CategorieTicket
templates/                  gabarits PHP ; toute sortie échappée par e()
sql/                        schéma, données, vues, procédures, triggers, sécurité
```

**Pourquoi une architecture maison plutôt qu'un framework ?** Pour montrer la POO et la sécurité sans « magie » : routage, injection de dépendances, contrôle d'accès et protection CSRF tiennent chacun en quelques dizaines de lignes lisibles. En production, un framework (Symfony, Laravel) apporterait davantage d'outillage. Les principes restent les mêmes.

## Cycle d'une requête

`App::traiter()` (`src/Core/App.php`) :

1. Démarrage d'une session durcie (expiration après 30 minutes d'inactivité).
2. Chargement de l'utilisateur connecté, relu en base à chaque requête.
3. Recherche de la route (404, 405).
4. Si la page n'est pas publique : authentification obligatoire, puis transmission du login à SQL Server (`SESSION_CONTEXT`) pour l'audit.
5. Mot de passe provisoire : redirection obligatoire vers le changement de mot de passe.
6. Vérification de la **permission RBAC** déclarée par la route (refus journalisé).
7. **Jeton CSRF** vérifié sur tout `POST`.
8. Appel du contrôleur, instancié par le conteneur (auto-câblage par les types du constructeur).
9. Erreurs : `HttpException` donne une page d'erreur propre. Une erreur base de données donne une page 503 sans détail technique, et l'erreur est inscrite dans le journal du serveur.

## Base de données

| Fichier | Contenu | Rejoué à chaque démarrage |
|---|---|:---:|
| `00_base.sql` | base, noms logiques des fichiers, `RECOVERY FULL`, RCSI, schémas `adm` et `bi` | |
| `01_tables_sage.sql` | tables de type Sage 100 (`F_…`) | |
| `02_tables_sagepilot.sql` | tables de l'application (`SP_…`) | |
| `03_donnees.sql` | données fictives : environ 200 articles, 100 tiers, 3 ans de ventes, achats, stocks | |
| `04_donnees_app.sql` | utilisateurs de démonstration, historique du helpdesk | |
| `05_index.sql` | index couvrants | |
| `10_fonctions_vues.sql` | fonctions (scalaire / inline), vues d'analyse | ✔ |
| `11_procedures_reporting.sql` | KPI, ABC, Wilson, rotation, fournisseurs… | ✔ |
| `12_procedures_app.sql` | utilisateurs, audit, articles, helpdesk, wiki, rapports, tâches | ✔ |
| `13_triggers_audit.sql` | triggers d'audit avant / après en JSON | ✔ |
| `14_procedures_admin.sql` | sauvegarde, restauration testée, index, volumétrie, DMV (schéma `adm`) | ✔ |
| `15_bi.sql` | modèle en étoile pour Power BI | ✔ |
| `20_securite.sql` | comptes, rôles, `DENY`, certificat, signature des procédures `adm` | ✔ |

Les scripts numérotés 10 et plus sont rejouables (`CREATE OR ALTER`, contrôles d'existence) : on fait évoluer une procédure, on redémarre, et la nouvelle version est installée et re-signée.

### Données générées sans boucle

`03_donnees.sql` produit environ 20 000 lignes de vente en quelques secondes, sans curseur :

- une table de nombres (*tally*) ;
- des CTE ;
- un « hasard » **déterministe** : `HASHBYTES('SHA2_256', clé)`, qui donne les mêmes données à chaque installation ;
- une **loi de puissance** pour tirer les articles et les clients, d'où une répartition de Pareto réaliste (60 articles font 80 % du CA) ;
- de la saisonnalité, de la croissance d'une année sur l'autre et de l'inflation.

## Décisions techniques notables

| Décision | Raison |
|---|---|
| Procédures stockées pour tout accès | droits minimaux (`EXECUTE` seul), règles de gestion au plus près des données, plans d'exécution mis en cache |
| Deux comptes SQL (app / admin) | une faille dans une page ordinaire ne donne aucun accès aux sauvegardes |
| Signature par certificat plutôt que `TRUSTWORTHY` | droits serveur limités au code relu et signé |
| `READ_COMMITTED_SNAPSHOT ON` | les lectures (tableaux de bord) ne bloquent pas les écritures |
| Graphiques Chart.js à l'écran, SVG côté serveur dans le PDF | Dompdf n'exécute pas de JavaScript |
| Chart.js servi localement | CSP stricte, aucune dépendance à un CDN, fonctionne hors ligne |
| Tables temporaires plutôt que CTE pour les résultats intermédiaires réutilisés | une CTE n'est pas matérialisée ([performance](performance.md)) |
| Planificateur maison | l'édition Express n'a pas d'Agent ; toutes les exécutions sont tracées dans `SP_TACHE` |

## Qualité

- **PHPUnit** : 42 tests unitaires (RBAC, mots de passe, périodes, commentaire automatique, planification, routeur, CSRF, formats) et 11 tests d'intégration contre la vraie base. Ces derniers prouvent le modèle de sécurité SQL, la cohérence de l'analyse ABC, la formule de Wilson et l'audit par triggers.
- **PHPStan** niveau 6 : aucune erreur.
- **Intégration continue** GitHub Actions (`.github/workflows/ci.yml`) : construit la pile Docker complète, initialise la base et lance les deux suites de tests ainsi que l'analyse statique.
