<?php $slug = $p['WP_Slug'] ?? 'nouvelle'; ?>
<div class="entete-page">
    <div><h1><?= $p ? 'Modifier la page' : 'Nouvelle page' ?></h1><p>Syntaxe Markdown. La version actuelle sera archivée.</p></div>
    <a class="bouton" href="/wiki<?= $p && $slug !== 'nouvelle' ? '/' . e($slug) : '' ?>">Annuler</a>
</div>
<section class="carte">
    <form method="post" action="/wiki/<?= e($slug) ?>" class="formulaire" style="max-width:none">
        <?= $csrf->champ() ?>
        <?php if ($erreurs): ?><div class="erreurs"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach ?></ul></div><?php endif ?>
        <div class="ligne-champs">
            <label class="champ">Titre <input type="text" name="titre" value="<?= e($p['WP_Titre'] ?? '') ?>" required maxlength="150"></label>
            <label class="champ">Catégorie <input type="text" name="categorie" value="<?= e($p['WP_Categorie'] ?? 'Procédures d\'exploitation') ?>" maxlength="50"></label>
        </div>
        <label class="champ">Contenu <textarea class="editeur" name="contenu" required><?= e($p['WP_Contenu'] ?? "# Titre\n\n## Objectif\n\n## Étapes\n\n1. \n") ?></textarea></label>
        <div><button class="bouton bouton-plein" type="submit">Enregistrer</button></div>
    </form>
</section>
