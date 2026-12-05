<?php $v = static fn (string $c, $d = '') => $saisie[$c] ?? $d; ?>
<div class="entete-page">
    <div><h1>Signaler une anomalie</h1><p>Plus la description est précise, plus le diagnostic est rapide.</p></div>
    <a class="bouton" href="/tickets">← Helpdesk</a>
</div>
<section class="carte">
    <form method="post" action="/tickets" class="formulaire">
        <?= $csrf->champ() ?>
        <?php if ($erreurs): ?><div class="erreurs"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach ?></ul></div><?php endif ?>
        <label class="champ">Objet <input type="text" name="titre" value="<?= e($v('titre')) ?>" required maxlength="150" placeholder="ex. Impossible de valider une facture"></label>
        <div class="ligne-champs">
            <label class="champ">Catégorie
                <select name="categorie" required><option value="">— Choisir —</option>
                    <?php foreach ($categories as $c): ?><option value="<?= e($c->value) ?>" <?= $v('categorie') === $c->value ? 'selected' : '' ?>><?= e($c->libelle()) ?></option><?php endforeach ?>
                </select></label>
            <label class="champ">Priorité
                <select name="priorite">
                    <option value="1" <?= (int) $v('priorite', 2) === 1 ? 'selected' : '' ?>>P1 — bloquant, plusieurs personnes arrêtées</option>
                    <option value="2" <?= (int) $v('priorite', 2) === 2 ? 'selected' : '' ?>>P2 — gênant, contournement possible</option>
                    <option value="3" <?= (int) $v('priorite', 2) === 3 ? 'selected' : '' ?>>P3 — demande ou question</option>
                </select></label>
            <label class="champ">Site
                <select name="depot" <?= $depotImpose ? 'disabled' : '' ?>>
                    <?php foreach ($listeDepots as $no => $lib): ?><option value="<?= e($no) ?>" <?= (int) $v('depot', $depotImpose ?? 1) === $no ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach ?>
                </select></label>
        </div>
        <label class="champ">Description
            <textarea name="description" required placeholder="Que se passe-t-il ? Depuis quand ? Message d'erreur exact ? Qui est concerné ?"><?= e($v('description')) ?></textarea></label>
        <div><button class="bouton bouton-plein" type="submit">Envoyer au support</button></div>
    </form>
</section>
