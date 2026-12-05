<?php use SagePilot\Service\Format as F; ?>
<div class="entete-page">
    <div><p style="margin:0"><a href="/wiki">Wiki</a> › <?= e($p['WP_Categorie']) ?></p></div>
    <div class="actions"><?php if ($peutEditer): ?><a class="bouton" href="/wiki/<?= e($p['WP_Slug']) ?>/modifier">Modifier</a><?php endif ?></div>
</div>
<div class="grille grille-2-1">
    <article class="carte prose"><?= $html /* Markdown rendu en mode sûr : HTML saisi échappé, liens dangereux refusés */ ?></article>
    <aside class="pile">
        <section class="carte"><h2>Page</h2>
            <dl class="definitions"><dt>Mise à jour</dt><dd><?= e(F::date($p['WP_MajLe'], true)) ?></dd><dt>Par</dt><dd><?= e($p['WP_MajPar']) ?></dd></dl></section>
        <?php if ($versions): ?>
        <section class="carte"><h2>Historique</h2>
            <ul style="padding-left:1rem;margin:0;font-size:.85rem"><?php foreach ($versions as $v): ?><li><?= e(F::date($v['WV_Date'], true)) ?> — <?= e($v['WV_Par']) ?> <small><?= e(F::nombre($v['Taille'])) ?> caractères</small></li><?php endforeach ?></ul></section>
        <?php endif ?>
    </aside>
</div>
