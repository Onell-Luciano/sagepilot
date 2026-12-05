# Sécurité : modèle et choix

SagePilot applique la **défense en profondeur**. Chaque couche suppose que la précédente peut céder.

```
Navigateur ──► Application PHP (RBAC, CSRF, sessions) ──► SQL Server (comptes à droits minimaux, code signé, audit)
```

## 1. Comptes SQL à privilèges minimaux

Aucun compte utilisé par l'application n'est `sysadmin` ni `db_owner`.

| Compte | Droits | Utilisé par |
|---|---|---|
| `sagepilot_app` | `EXECUTE` sur le schéma `dbo` ; `DENY SELECT, INSERT, UPDATE, DELETE` sur `dbo` | toutes les pages |
| `sagepilot_admin` | idem + `EXECUTE` sur le schéma `adm` | module Admin & santé, planificateur |
| `sagepilot_bi` | `SELECT` sur le schéma `bi` uniquement | Power BI |

**Pourquoi seulement `EXECUTE` ?** Toutes les lectures et écritures passent par des procédures stockées. Les procédures et les tables ont le même propriétaire (`dbo`). SQL Server applique alors le **chaînage de propriété** (*ownership chaining*) : il ne vérifie pas les droits sur les tables quand c'est la procédure qui y accède. Conséquences :

- même avec une faille d'injection SQL, l'attaquant ne peut pas lire `SP_UTILISATEUR` (les hash), vider l'audit ou modifier des prix sans passer par les règles de gestion ;
- l'interface de la base est un **contrat** : une liste de procédures documentées, pas des tables ouvertes.

Vérifié par les tests d'intégration (`tests/Integration/SecuriteSqlTest.php`) :

```
SELECT TOP 1 * FROM dbo.F_ARTICLE      → Msg 229 : The SELECT permission was denied
EXEC adm.sp_Sauvegarder …              → Msg 229 : The EXECUTE permission was denied
```

## 2. Signature de code pour l'administration

Les procédures du schéma `adm` font des choses qui demandent des droits serveur : `BACKUP`, `RESTORE`, `DBCC CHECKDB`, lecture des DMV et de `msdb`. Trois solutions existent :

| Solution | Problème |
|---|---|
| Donner ces droits au compte de l'application | tout le code de l'application en hérite |
| `TRUSTWORTHY ON` + `EXECUTE AS OWNER` | faille d'élévation de privilèges connue : un `db_owner` peut devenir `sysadmin` |
| **Signer les procédures avec un certificat** ✔ | seul le code signé porte les droits ; modifier une procédure supprime sa signature |

Mise en œuvre (`sql/20_securite.sql`) :

1. Un certificat `cert_SagePilotAdmin` est créé dans `SAGE_DEMO`, sa clé privée protégée par mot de passe.
2. Sa clé publique est copiée dans `master` (`CERTENCODED` puis `CREATE CERTIFICATE … FROM BINARY`). Un login est créé à partir de ce certificat.
3. Ce login reçoit uniquement ce qui est nécessaire : `VIEW SERVER STATE`, `ALTER ANY DATABASE`, rôle `dbcreator`, `CREATE DATABASE` dans `master` (exigé par `RESTORE VERIFYONLY`), et `SELECT` sur deux tables de `msdb`.
4. Chaque procédure `adm` est signée (`ADD SIGNATURE`). Le script est rejouable : il re-signe tout à chaque démarrage.

**Deux pièges rencontrés et documentés dans le script :**

- Un `DENY` sur l'appelant l'emporte sur les droits apportés par la signature. Un `DENY ALTER` sur le rôle admin bloquait donc `ALTER INDEX` dans le code signé. Et rejouer un script ne retire pas un `DENY` : il faut un `REVOKE` explicite.
- `DBCC CHECKDB` exige `db_owner` sur la base contrôlée. La copie restaurée `SAGE_DEMO_TEST` contient l'utilisateur du certificat, puisqu'elle est une copie de `SAGE_DEMO` : le code signé y a donc les droits nécessaires, sans droit permanent pour personne.

Hors de ces procédures, `sagepilot_admin` ne peut ni sauvegarder, ni lire une DMV serveur, ni lire une table (test d'intégration à l'appui).

## 3. Contrôle d'accès dans l'application (RBAC)

Trois rôles : **Administrateur**, **Contrôleur de gestion**, **Magasinier**. La matrice complète est dans l'application (*Utilisateurs & droits → Matrice des droits*) et dans `src/Security/Rbac.php`.

- Chaque route déclare sa permission. Le noyau la vérifie **avant** d'appeler le contrôleur, et un refus est journalisé (`ACCES_REFUSE`).
- **Restriction de périmètre** : un magasinier ne voit et ne modifie que **son** dépôt. Le dépôt est imposé côté serveur, le paramètre `?depot=` envoyé par le navigateur est ignoré.
- **Pas d'IDOR** : un utilisateur qui n'est pas du support ne voit que ses tickets. Changer le numéro dans l'URL renvoie « introuvable », et non « interdit », pour ne pas révéler l'existence du ticket.
- Un administrateur ne peut pas retirer ses propres droits. La base refuse aussi de désactiver le dernier administrateur actif.

## 4. Authentification

- Mots de passe hachés avec **Argon2id** (`password_hash`), et rehachage transparent si l'algorithme évolue.
- Politique : 12 caractères minimum, 3 types de caractères, sans l'identifiant, liste de mots de passe interdits.
- **Verrouillage 15 minutes après 5 échecs**, avec un message identique que le compte existe ou non. Quand le compte n'existe pas, l'application vérifie un hash factice pour que le temps de réponse soit le même (pas d'énumération des comptes par le temps).
- Mot de passe provisoire aléatoire à la création ou à la réinitialisation, affiché **une seule fois** et à changer à la première connexion.
- Le compte est relu en base à chaque requête : un compte désactivé est déconnecté immédiatement.

## 5. Sessions, CSRF, en-têtes

- Cookie `HttpOnly`, `SameSite=Strict`, `Secure` en HTTPS. L'identifiant de session est régénéré à la connexion (anti-fixation). La session expire après 30 minutes d'inactivité.
- **Jeton CSRF** de session sur chaque `POST`, vérifié avec `hash_equals`, et renouvelé à la connexion.
- **CSP stricte** : `script-src 'self'`, aucun script inline. Les données des graphiques passent par des attributs `data-*`. S'y ajoutent `X-Frame-Options: DENY`, `nosniff` et `Referrer-Policy`.
- Redirection après connexion limitée aux chemins internes (pas de redirection ouverte, ou *open redirect*).
- Tout affichage passe par `e()` (`htmlspecialchars`). Le wiki rend le Markdown en mode sûr : le HTML est échappé et les liens `javascript:` sont refusés.

## 6. Traçabilité

Deux journaux complémentaires, consultables dans *Audit & traçabilité* :

| Journal | Contenu | Alimenté par |
|---|---|---|
| `SP_JOURNAL_ADMIN` | connexions (réussies, échouées), accès refusés, sauvegardes, restaurations, maintenance, gestion des comptes, rapports | l'application (`AuditLogger`) |
| `SP_AUDIT_LOG` | chaque ligne modifiée dans `F_ARTICLE`, `F_ARTSTOCK` (seuils), `F_COMPTET`, `SP_UTILISATEUR`, `SP_PARAMETRE` : état avant / après en JSON | **triggers SQL Server** |

L'application se connecte avec un seul compte SQL. Comment le trigger sait-il qui a agi ? Au début de chaque requête, l'application déclare l'utilisateur réel :

```sql
EXEC sys.sp_set_session_context @key = N'sp_login', @value = N'mag.fianar';
```

Le trigger le lit avec `SESSION_CONTEXT(N'sp_login')` et conserve aussi le compte SQL réel (`ORIGINAL_LOGIN()`). Une modification faite directement dans SSMS est donc tracée elle aussi, avec le login SQL de son auteur. Le hash d'un mot de passe n'est **jamais** copié dans l'audit : seul le fait qu'il ait changé l'est.

## 7. Ce qu'il faudrait ajouter en production

- HTTPS (proxy inverse) et un vrai certificat pour la connexion SQL : aujourd'hui `TrustServerCertificate=1`, acceptable uniquement en local.
- Secrets dans un coffre (Vault, gestionnaire de secrets) plutôt que dans `.env`.
- Double authentification pour les administrateurs.
- Copie des sauvegardes hors site, chiffrées (`BACKUP … WITH ENCRYPTION`, disponible à partir de l'édition Standard).
- Envoi des journaux vers un SIEM et alerte sur les échecs de connexion en rafale.
