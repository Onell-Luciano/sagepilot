<?php use SagePilot\Service\Format as F; ?>
<div class="entete-page">
    <div><h1>Wiki &amp; procédures</h1><p>La documentation du dépôt (<code>docs/*.md</code>) est importée ici : une seule source, lisible sur GitHub comme dans l'application. Chaque modification est versionnée.</p></div>
    <?php if ($peutEditer): ?><a class="bouton bouton-plein" href="/wiki/nouvelle">Nouvelle page</a><?php endif ?>
</div>
<div class="grille grille-2">
    <?php foreach ($parCategorie as $categorie => $pages): ?>
        <section class="carte">
            <h2><?= e($categorie) ?></h2>
            <ul style="list-style:none;padding:0;margin:0;display:grid;gap:.55rem">
                <?php foreach ($pages as $p): ?>
                    <li><a href="/wiki/<?= e($p['WP_Slug']) ?>"><strong><?= e($p['WP_Titre']) ?></strong></a>
                        <small>Mis à jour le <?= e(F::date($p['WP_MajLe'], true)) ?> par <?= e($p['WP_MajPar']) ?><?= $p['NbVersions'] ? ' · ' . e($p['NbVersions']) . ' version(s) archivée(s)' : '' ?></small></li>
                <?php endforeach ?>
            </ul>
        </section>
    <?php endforeach ?>
    <?php if (!$parCategorie): ?><section class="carte vide">Le wiki est vide : lancez <code>bin/sagepilot init</code>.</section><?php endif ?>
</div>
