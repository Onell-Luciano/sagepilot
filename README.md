# SagePilot

**Administration, supervision et reporting d'une base de gestion commerciale de type Sage 100, en PHP 8 orienté objet et SQL Server.**

SagePilot reproduit la structure de la gestion commerciale Sage 100 sur SQL Server Express : `F_ARTICLE`, `F_COMPTET`, `F_DOCENTETE`, `F_DOCLIGNE`, `F_ARTSTOCK`… On y trouve trois ans de données fictives. Autour de cette base, l'application couvre le travail d'un administrateur de base de gestion :

- sauvegardes vérifiées et restaurations réellement testées ;
- santé de la base ;
- droits et audit des accès ;
- tableaux de bord et éditions pour la direction financière ;
- support des utilisateurs multi-sites ;
- documentation.

![Tableau de bord décisionnel](docs/captures/tableau-de-bord.png)

> Projet d'apprentissage personnel, ni affilié à Sage ni approuvé par Sage. Les données sont entièrement fictives et générées par script. Les noms de tables reprennent les conventions publiques de Sage 100 en version simplifiée ([correspondance détaillée](docs/sage100-correspondance.md)).

## Les modules

| Besoin | Module | Ce qui est fait |
|---|---|---|
| Administration, sauvegardes, restauration | **Admin & santé BDD** | sauvegardes FULL / DIFF / LOG avec `CHECKSUM` + `RESTORE VERIFYONLY`, **restauration testée dans une base séparée avec `DBCC CHECKDB` et RTO mesuré (3,6 s)**, fragmentation et maintenance des index, volumétrie et limite Express, requêtes les plus coûteuses (DMV), sessions |
| Utilisateurs, droits, traçabilité | **Sécurité & audit** | RBAC à 3 profils (le magasinier est limité à son dépôt), Argon2id, verrouillage après 5 échecs, CSRF, sessions durcies, **audit avant / après en JSON par triggers SQL** avec l'utilisateur applicatif transmis par `SESSION_CONTEXT`, journal d'administration |
| Requêtes, vues, procédures stockées | **Couche T-SQL** | 76 procédures stockées, 11 vues, 6 fonctions, 5 triggers : fenêtrage (`SUM() OVER`, `RANK`), CTE, `CROSS APPLY`, fonctions scalaire et inline comparées, triggers, index couvrants et filtrés, code signé par certificat |
| Tableaux de bord, KPI, BI | **Dashboard décisionnel** | CA, marge, N vs N-1, familles, multi-sites, top clients et concentration (HHI), **analyse ABC**, **rotation et couverture**, **formule de Wilson en T-SQL**, délais fournisseurs, commentaire automatique, modèle en étoile pour **Power BI** |
| Édition pilotée, reporting CFO | **Éditions automatiques** | **rapport mensuel CFO en PDF généré le 1er du mois et envoyé par e-mail**, avec un commentaire rédigé à partir des chiffres (« CA en hausse de 9,2 % vs N-1, porté par la famille Bureautique ») |
| Support utilisateurs multi-sites | **Helpdesk** | tickets par site, priorités avec cibles (4 h / 24 h / 72 h), cycle de vie contrôlé, notes internes, KPI de résolution |
| Documentation, procédures | **Wiki + docs** | la documentation du dépôt est importée dans un wiki versionné : [procédure de sauvegarde et restauration](docs/procedure-sauvegarde-restauration.md), [guide utilisateur](docs/guide-utilisateur.md), [sécurité](docs/securite.md), [performance](docs/performance.md), [planification Windows](docs/planification-windows.md), [Power BI](docs/power-bi.md) |

## Démarrer

Prérequis : Docker et Docker Compose.

```bash
cp .env.example .env              # changer les mots de passe hors démonstration
docker compose up -d --build      # environ 2 minutes au premier lancement
```

| Adresse | Quoi |
|---|---|
| <http://localhost:8090> | l'application |
| <http://localhost:8025> | boîte e-mail de test (rapports CFO, alertes) |
| `localhost,14330` | SQL Server (SSMS, Azure Data Studio, DBeaver, Power BI) |

Comptes de démonstration :

| Identifiant | Mot de passe | Profil |
|---|---|---|
| `admin` | `Admin#Demo2026` | Administrateur |
| `controleur` | `Controle#Demo2026` | Contrôleur de gestion |
| `mag.fianar` | `Magasin#Demo2026` | Magasinier, dépôt de Fianarantsoa uniquement |

Repartir d'une base neuve : `RESET_DB=1 docker compose up db-init`, puis `docker compose restart app planificateur`.

Outils en ligne de commande, utilisables aussi par cron ou le Planificateur de tâches Windows :

```bash
docker compose exec app php bin/sagepilot sauvegarde FULL
docker compose exec app php bin/sagepilot restauration-test
docker compose exec app php bin/sagepilot rapport-cfo 2026-11 --envoyer
```

## Captures

| | |
|---|---|
| ![Admin et santé](docs/captures/admin-sante.png) **Admin & santé** : sauvegardes, RTO, index, DMV | ![Audit](docs/captures/audit-donnees.png) **Audit par triggers** : avant / après, auteur réel |
| ![ABC](docs/captures/analyse-abc.png) **Analyse ABC** (Pareto) | ![Wilson](docs/captures/wilson.png) **Quantité économique** (Wilson) et point de commande |
| ![Droits](docs/captures/matrice-droits.png) **Matrice des droits** : RBAC + comptes SQL | ![Helpdesk](docs/captures/helpdesk.png) **Helpdesk** multi-sites et KPI |

## Choix techniques

**La sécurité en deux couches** ([détail](docs/securite.md))

- L'application se connecte avec `sagepilot_app`, qui n'a **que le droit `EXECUTE`** sur les procédures. Un `DENY` explicite interdit de lire ou d'écrire une table directement. Même en cas d'injection SQL, impossible de lire les hash des mots de passe ou de vider l'audit.
- Les sauvegardes et restaurations passent par un second compte, `sagepilot_admin`, ouvert uniquement par le module Admin.
- Les procédures d'administration sont **signées par un certificat** plutôt que de recourir à `TRUSTWORTHY ON` ou à un compte `sysadmin` : seul le code signé porte les droits serveur.
- Le tout est vérifié par des tests d'intégration.

**Les limites de l'édition Express, assumées** : pas de SQL Server Agent, donc un planificateur maison ou le [Planificateur de tâches Windows avec sqlcmd](docs/planification-windows.md). Pas de compression de sauvegarde, pas de `REBUILD ONLINE`, 10 Go maximum par base, suivi dans l'interface.

**La performance mesurée, pas supposée** ([détail](docs/performance.md))

- Index couvrants : −62 % de lectures sur `F_DOCLIGNE`.
- Fonction table inline contre fonction scalaire : 57 ms contre 241 ms.
- Un cas réel trouvé grâce au module « requêtes coûteuses » : une CTE réévaluée 194 fois. Correction : **891 752 lectures ramenées à 15 647**.

**Une architecture PHP maison, en POO stricte** ([détail](docs/architecture.md)) : `strict_types`, propriétés `readonly`, `enum`, conteneur à injection de dépendances, routeur avec permissions déclaratives, dépôts de données qui n'appellent que des procédures stockées, CSP stricte sans script inline.

## Qualité

```bash
docker compose exec app vendor/bin/phpunit                    # 53 tests : unitaires + intégration sur la vraie base
docker compose exec app vendor/bin/phpstan analyse            # niveau 6, 0 erreur
```

L'intégration continue GitHub Actions construit la pile complète et lance les tests et l'analyse à chaque push.

## Structure

```
sql/          00–05 : base, tables, données (une seule fois) · 10–20 : vues, procédures, triggers, sécurité (rejoués)
src/          Core · Security · Domain · Repository · Service · Controller
templates/    vues HTML, PDF et e-mails
bin/          outil en ligne de commande et planificateur
tests/        Unit · Integration
docs/         procédures, guides, mesures, captures (importés dans le wiki de l'application)
docker/       Dockerfile, initialisation de la base
```

## Pistes d'évolution

- Connexion en **lecture seule** à une vraie base Sage, via des vues et un compte dédié, à la place de la base de démonstration.
- Expédition des journaux de transactions vers un second serveur (*log shipping*) pour un RTO de quelques minutes sur de gros volumes.
- Double authentification pour les administrateurs, HTTPS, secrets dans un coffre.
- Rapport Power BI publié à partir du modèle `bi`.
