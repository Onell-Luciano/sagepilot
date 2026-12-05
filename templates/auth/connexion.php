<?php /** @var \SagePilot\Security\CsrfToken $csrf */ ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — SagePilot</title>
    <link rel="icon" href="/assets/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<div class="page-connexion">
    <section class="connexion-visuel">
        <img src="/assets/logo.svg" alt="" width="56" height="56">
        <h1>SagePilot</h1>
        <p>Administration, supervision et reporting d'une base de gestion commerciale de type Sage 100, sur SQL Server.</p>
        <ul>
            <li>Tableau de bord décisionnel, analyse ABC, rotation des stocks, formule de Wilson</li>
            <li>Sauvegardes vérifiées, restauration testée avec RTO mesuré, santé des index</li>
            <li>Droits par rôle, comptes SQL à privilèges minimaux, audit des modifications</li>
            <li>Rapport mensuel CFO automatique, helpdesk multi-sites, wiki des procédures</li>
        </ul>
    </section>
    <section class="connexion-formulaire">
        <form method="post" action="/connexion" autocomplete="on">
            <?= $csrf->champ() ?>
            <input type="hidden" name="retour" value="<?= e($retour ?? '') ?>">
            <div>
                <h2 style="font-size:1.35rem;margin:0">Connexion</h2>
                <p class="doux" style="margin:.2rem 0 0">Accès réservé aux utilisateurs habilités.</p>
            </div>
            <?php if (!empty($erreur)): ?><div class="erreurs" role="alert"><?= e($erreur) ?></div><?php endif ?>
            <label class="champ">Identifiant
                <input type="text" name="login" value="<?= e($login ?? '') ?>" required autofocus autocomplete="username" maxlength="50">
            </label>
            <label class="champ">Mot de passe
                <input type="password" name="mot_de_passe" required autocomplete="current-password">
            </label>
            <button class="bouton bouton-plein" type="submit">Se connecter</button>
            <div class="comptes-demo">
                <strong>Comptes de démonstration</strong>
                <table>
                    <tr><td><code>admin</code></td><td>Administrateur</td><td><code>Admin#Demo2026</code></td></tr>
                    <tr><td><code>controleur</code></td><td>Contrôleur de gestion</td><td><code>Controle#Demo2026</code></td></tr>
                    <tr><td><code>mag.fianar</code></td><td>Magasinier (Fianarantsoa)</td><td><code>Magasin#Demo2026</code></td></tr>
                </table>
                <small>5 échecs consécutifs verrouillent le compte 15 minutes.</small>
            </div>
        </form>
    </section>
</div>
</body>
</html>
