<?php /** @var \SagePilot\Security\CsrfToken $csrf */ ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — SagePilot</title>
    <link rel="icon" href="/assets/logo.svg" type="image/svg+xml">
    <link rel="preload" href="/assets/fonts/inter-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/assets/fonts/sora-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/app.css">
    <script src="/assets/app.js" defer></script>
</head>
<body>
<div class="aurore" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
<main class="page-connexion">
    <section class="connexion-visuel">
        <span class="marque-grande"><img src="/assets/logo.svg" alt="" width="44" height="44">SagePilot</span>
        <h1>Votre base Sage,<br><em>pilotée en un regard.</em></h1>
        <p>Administration, supervision et reporting d'une gestion commerciale de type Sage 100 sur SQL Server : sauvegardes vérifiées, tableaux de bord vivants, rapport CFO qui part tout seul.</p>
        <ul>
            <li>Analyse ABC &amp; Wilson</li>
            <li>Restauration testée</li>
            <li>Audit par triggers</li>
            <li>Rapport CFO automatique</li>
            <li>Helpdesk multi-sites</li>
        </ul>
        <div class="vitrine" aria-hidden="true">
            <div class="puce-flottante"><i><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></i><div><b>3,6 s</b><small>RTO mesuré · CHECKDB OK</small></div></div>
            <div class="puce-flottante"><i><svg viewBox="0 0 24 24"><path d="M4 17l6-6 4 4 6-8"/></svg></i><div><b>−98 %</b><small>lectures après optimisation</small></div></div>
            <div class="puce-flottante"><i><svg viewBox="0 0 24 24"><path d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4Z"/></svg></i><div><b>EXECUTE</b><small>seul droit du compte applicatif</small></div></div>
            <div class="puce-flottante"><i><svg viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7zM14 3v5h5"/></svg></i><div><b>1er du mois</b><small>rapport CFO envoyé</small></div></div>
        </div>
    </section>

    <section class="connexion-formulaire">
        <div class="carte-connexion">
            <form method="post" action="/connexion" autocomplete="on">
                <?= $csrf->champ() ?>
                <input type="hidden" name="retour" value="<?= e($retour ?? '') ?>">
                <div>
                    <h2>Bon retour</h2>
                    <p class="sous-titre">Accès réservé aux utilisateurs habilités.</p>
                </div>
                <?php if (!empty($erreur)): ?><div class="erreurs" role="alert"><?= e($erreur) ?></div><?php endif ?>
                <label class="champ">Identifiant
                    <input type="text" name="login" value="<?= e($login ?? '') ?>" required autofocus autocomplete="username" maxlength="50" placeholder="ex. admin">
                </label>
                <label class="champ">Mot de passe
                    <input type="password" name="mot_de_passe" required autocomplete="current-password" placeholder="••••••••••••">
                </label>
                <button class="bouton bouton-plein" type="submit">Se connecter</button>
                <!-- <div class="comptes-demo">
                    <strong>Comptes de démonstration</strong> <small>· cliquez pour remplir</small>
                    <table>
                        <tr data-remplir="admin|Admin#Demo2026"><td><code>admin</code></td><td>Administrateur</td><td><code>Admin#Demo2026</code></td></tr>
                        <tr data-remplir="controleur|Controle#Demo2026"><td><code>controleur</code></td><td>Contrôleur de gestion</td><td><code>Controle#Demo2026</code></td></tr>
                        <tr data-remplir="mag.fianar|Magasin#Demo2026"><td><code>mag.fianar</code></td><td>Magasinier (Fianarantsoa)</td><td><code>Magasin#Demo2026</code></td></tr>
                    </table>
                    <small>5 échecs consécutifs verrouillent le compte 15 minutes.</small>
                </div> -->
            </form>
        </div>
    </section>
</main>
</body>
</html>
