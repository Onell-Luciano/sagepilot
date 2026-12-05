<?php /** @var string $libelle */ /** @var string $valeur */ ?>
<article class="kpi <?= e($classe ?? '') ?>">
    <h2><?= e($libelle) ?></h2>
    <p class="kpi-valeur"><?= e($valeur) ?></p>
    <?php if (!empty($detail)): ?><p class="kpi-detail <?= e($tendance ?? '') ?>"><?= e($detail) ?></p><?php endif ?>
    <?php if (!empty($lien)): ?><a class="kpi-lien" href="<?= e($lien) ?>"><?= e($lienTexte ?? 'Voir') ?> →</a><?php endif ?>
</article>
