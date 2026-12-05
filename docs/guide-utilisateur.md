# Guide utilisateur

SagePilot s'ouvre dans un navigateur : <http://localhost:8090> en démonstration. Ce que vous voyez dépend de votre profil : chacun n'a accès qu'aux écrans utiles à son métier.

| Profil | Accès |
|---|---|
| **Magasinier** | stock de **son** dépôt, seuils mini / maxi, articles, helpdesk, wiki |
| **Contrôleur de gestion** | tableau de bord, analyses, stock de tous les dépôts, prix des articles, rapports CFO, helpdesk, wiki |
| **Administrateur** | tout, plus l'administration de la base, les comptes et l'audit |

![Écran de connexion](captures/connexion.png)

## Se connecter

- Saisissez votre identifiant et votre mot de passe.
- Après **5 erreurs**, le compte est verrouillé 15 minutes. Contactez le support si besoin.
- À la première connexion avec un mot de passe provisoire, l'application vous demande d'en choisir un nouveau : 12 caractères au moins, mélangeant minuscules, majuscules, chiffres et symboles.
- Sans activité pendant 30 minutes, la session se ferme d'elle-même.

---

## Magasinier

### Suivre le stock de mon dépôt

Menu **Stock**. Vous ne voyez que votre dépôt, quoi que vous saisissiez.

![Stock d'un magasinier](captures/stock-magasinier.png)

- **Statut** : *Rupture* (stock nul), *Sous le minimum* (à commander), *Surstock* (au-dessus du maxi), *Normal*.
- Le filtre **Ruptures et sous le mini** donne la liste de réapprovisionnement. La colonne **À commander** indique la quantité pour revenir au maxi.
- Bouton **Seuils** : ajustez le mini et le maxi d'un article de votre dépôt. Chaque changement est enregistré dans l'audit.

### Signaler une anomalie

Menu **Helpdesk → Signaler une anomalie**. Indiquez :

- ce qui se passe et depuis quand ;
- le message d'erreur exact ;
- les personnes concernées.

Choisissez la priorité honnêtement :

- **P1** : bloquant pour plusieurs personnes (cible : 4 h) ;
- **P2** : gênant, avec un contournement possible (24 h) ;
- **P3** : question ou demande (72 h).

Vous suivez ensuite l'avancement et échangez avec le support depuis la fiche du ticket.

---

## Contrôleur de gestion

### Tableau de bord décisionnel

![Tableau de bord](captures/tableau-de-bord.png)

- **Filtres** : période (du 1er janvier à aujourd'hui par défaut) et dépôt. Tout est comparé à la **même période N-1**.
- **Cartes** : CA HT, marge brute et taux, nombre de factures et panier moyen, valeur du stock et alertes.
- **Lecture automatique** : trois phrases qui résument la période (évolution, famille qui l'explique, marge, stock).
- **Familles, multi-sites, top clients** : cliquez un dépôt pour filtrer tout le tableau de bord sur ce site.
- **Concentration** : part du CA faite par les 5 et 10 premiers clients, nombre de clients qui font 80 % du CA, indice de Herfindahl (HHI : au-dessous de 1 500, la dépendance à quelques clients est faible).

Seules les **factures** (types Sage 6 et 7) comptent dans le CA : ni devis ni bons de commande.

### Analyse ABC

![Analyse ABC](captures/analyse-abc.png)

12 mois glissants par défaut.

- **Classe A** : les articles qui font 80 % du CA.
- **Classe B** : les 15 % suivants.
- **Classe C** : le reste.

Cliquez une classe pour filtrer la liste. Usage type : inventaires tournants et stock de sécurité renforcés sur A, réduction de gamme possible sur C.

### Rotation du stock et formule de Wilson

![Quantité économique](captures/wilson.png)

- **Rotation et couverture** : la couverture correspond au nombre de jours de vente que représente le stock. Diagnostic : *Rupture imminente* (moins de 7 jours), *Surstock* (plus de 120 jours), *Dormant* (aucune vente depuis 90 jours).
- **Quantité économique (Wilson)** : pour chaque article, la quantité à commander qui minimise le coût total (passation + possession), le nombre de commandes par an et le **point de commande**. Le point de commande tient compte du délai réel des fournisseurs de la famille. Les articles passés sous ce point sont marqués **À commander**.

### Délais fournisseurs

![Délais fournisseurs](captures/fournisseurs.png)

Délai promis contre délai réel, retard moyen, part des livraisons à l'heure, régularité (écart-type), et commandes non encore reçues.

### Rapport mensuel CFO

![Éditions](captures/rapports.png)

- Il est généré **automatiquement le 1er de chaque mois à 07:00**, puis envoyé par e-mail aux destinataires paramétrés. En démonstration, les e-mails arrivent dans Mailpit : <http://localhost:8025>.
- **Générer le PDF** : n'importe quel mois passé, avec ou sans envoi.
- **Aperçu à l'écran** : les mêmes données, sans générer de fichier.

### Modifier un article

Menu **Articles** → choisissez un article → **Modifier l'article**. Un prix de vente inférieur au prix d'achat est refusé. Chaque modification est tracée (avant / après).

---

## Administrateur

### Admin & santé de la base

![Admin et santé](captures/admin-sante.png)

| Bloc | À regarder | Action |
|---|---|---|
| Dernière sauvegarde complète | vert si moins de 24 h | *Complète*, *Différentielle*, *Journal* |
| RTO mesuré | date du dernier test | **Tester la restauration** (base séparée, la production n'est pas touchée) |
| Fragmentation | index en orange ou rouge | **Maintenance automatique** ou **REBUILD** d'un index |
| Volumétrie | % de la limite Express (10 Go), journal | anticiper l'archivage |
| Tâches planifiées | aucune en échec | **Lancer** pour exécuter une tâche maintenant |
| Requêtes coûteuses | les procédures les plus lentes | analyser, indexer, réécrire |

La procédure détaillée est dans le wiki : *Procédure de sauvegarde et de restauration*.

### Comptes et droits

![Utilisateurs](captures/utilisateurs.png)

- **Nouveau compte** : choisissez le rôle, et le dépôt pour un magasinier. Le mot de passe provisoire s'affiche **une seule fois** : transmettez-le par un autre canal (téléphone, en main propre).
- **Réinit. mdp** : nouveau mot de passe provisoire, à changer à la connexion.
- **Déverrouiller** : après 5 échecs de connexion, une fois l'identité de la personne vérifiée.
- **Matrice des droits** : qui peut faire quoi, côté application et côté base de données.

### Audit et traçabilité

![Audit des données](captures/audit-donnees.png)

- **Journal d'administration** : connexions (dont les échecs), accès refusés, sauvegardes, restaurations, gestion des comptes, rapports.
- **Modifications de données** : pour chaque ligne modifiée, l'auteur, la date et les valeurs avant / après. Ces informations sont enregistrées par la base elle-même (triggers), y compris pour une modification faite en dehors de l'application.

### Helpdesk (support)

![Helpdesk](captures/helpdesk.png)

1. Prenez en charge un ticket (*En cours*) et assignez-le.
2. Échangez avec le demandeur. Une **note interne** reste invisible pour lui.
3. Passez le ticket en **Résolu**, avec un diagnostic obligatoire. Le demandeur vérifie, puis le ticket est **Clos**, ou rouvert si la solution ne tient pas.

Indicateurs : tickets ouverts, délais moyens de prise en charge et de résolution, part des tickets résolus dans les cibles, répartition par catégorie et par site.
