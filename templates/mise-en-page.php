<?php
use SagePilot\Security\Permission as P;

/** @var string $contenu */ /** @var string $titre */ /** @var string $chemin */
/** @var ?\SagePilot\Domain\Utilisateur $utilisateur */ /** @var \SagePilot\Security\Rbac $rbac */
/** @var \SagePilot\Security\CsrfToken $csrf */ /** @var \SagePilot\Core\Session $session */
$menu = [
    'Pilotage' => [
        ['/', 'Tableau de bord', P::DASHBOARD, 'M3 13h8V3H3v10Zm0 8h8v-6H3v6Zm10 0h8V11h-8v10Zm0-18v6h8V3h-8Z'],
        ['/analyses/abc', 'Analyse ABC', P::ANALYSES, 'M4 20h16M6 16V9M11 16V5M16 16v-4M21 16V8'],
        ['/analyses/stock', 'Rotation & Wilson', P::ANALYSES, 'M4 4v16h16M8 14l3-3 3 3 5-6'],
        ['/analyses/fournisseurs', 'Délais fournisseurs', P::ANALYSES, 'M3 7h11v9H3zM14 10h4l3 3v3h-7zM7 19a2 2 0 1 0 0-.01M17 19a2 2 0 1 0 0-.01'],
        ['/rapports', 'Éditions CFO', P::RAPPORTS, 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6'],
    ],
    'Gestion' => [
        ['/stock', 'Stock', P::STOCK, 'M3 7l9-4 9 4-9 4-9-4Zm0 5 9 4 9-4M3 17l9 4 9-4'],
        ['/articles', 'Articles', P::ARTICLES, 'M4 6h16M4 12h16M4 18h10'],
    ],
    'Administration' => [
        ['/admin', 'Admin & santé BDD', P::ADMIN_SANTE, 'M4 6c0-1.7 3.6-3 8-3s8 1.3 8 3-3.6 3-8 3-8-1.3-8-3Zm0 0v12c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3'],
        ['/securite/utilisateurs', 'Utilisateurs & droits', P::UTILISATEURS, 'M16 11a4 4 0 1 0-8 0M3 21a9 9 0 0 1 18 0M12 3l7 3v5c0 4-3 7-7 8'],
        ['/securite/audit', 'Audit & traçabilité', P::AUDIT, 'M9 11l2 2 4-4M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4Z'],
    ],
    'Support' => [
        ['/tickets', 'Helpdesk', P::TICKETS, 'M4 5h16v11H8l-4 4V5Z'],
        ['/wiki', 'Wiki & procédures', P::WIKI, 'M5 4h10a4 4 0 0 1 4 4v12H9a4 4 0 0 1-4-4V4Zm4 4h6M9 12h6'],
    ],
];
$actif = static fn (string $lien) => $lien === '/' ? $chemin === '/' : str_starts_with($chemin, $lien);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre ?? 'SagePilot') ?> — SagePilot</title>
    <link rel="icon" href="/assets/logo.svg" type="image/svg+xml">
    <link rel="preload" href="/assets/fonts/inter-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/assets/fonts/sora-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/assets/app.css">
    <script src="/assets/vendor/chart.umd.min.js" defer></script>
    <script src="/assets/app.js" defer></script>
</head>
<body>
<div class="aurore" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
<div class="appli">
    <aside class="barre" aria-label="Navigation"><div class="barre-verre">
        <a class="marque" href="/">
            <img src="/assets/logo.svg" alt="" width="34" height="34">
            <span><strong>SagePilot</strong><small>Supervision SAGE_DEMO</small></span>
        </a>
        <nav>
            <?php foreach ($menu as $section => $liens): ?>
                <?php $visibles = array_filter($liens, static fn ($l) => $rbac->peut($utilisateur, $l[2])); ?>
                <?php if ($visibles): ?>
                    <p class="nav-titre"><?= e($section) ?></p>
                    <?php foreach ($visibles as [$lien, $libelle, , $icone]): ?>
                        <a href="<?= e($lien) ?>" <?= $actif($lien) ? 'aria-current="page"' : '' ?>>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= e($icone) ?>"/></svg><?= e($libelle) ?>
                        </a>
                    <?php endforeach ?>
                <?php endif ?>
            <?php endforeach ?>
        </nav>
        <?php if ($utilisateur): ?>
            <div class="profil">
                <span class="avatar" aria-hidden="true"><?= e($utilisateur->initiales()) ?></span>
                <div>
                    <strong><?= e($utilisateur->nomComplet) ?></strong>
                    <small><?= e($utilisateur->role->libelle()) ?><?= $utilisateur->depotLibelle ? ' · ' . e($utilisateur->depotLibelle) : '' ?></small>
                </div>
            </div>
            <div class="profil-actions">
                <a href="/mot-de-passe">Mot de passe</a>
                <form method="post" action="/deconnexion"><?= $csrf->champ() ?><button type="submit" class="lien">Déconnexion</button></form>
            </div>
        <?php endif ?>
    </div></aside>
    <main class="principal" id="contenu">
        <?php foreach ($session->lireFlashs() as [$type, $message]): ?>
            <div class="flash flash-<?= e($type) ?>" role="status"><?= e($message) ?></div>
        <?php endforeach ?>
        <?= $contenu ?>
        <footer class="pied">SagePilot · PHP <?= e(PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION) ?> · SQL Server Express · données fictives, schéma inspiré de Sage 100 (projet d'apprentissage, non affilié à Sage)</footer>
    </main>
</div>
</body>
</html>
