<?php
use SagePilot\Service\Format as F;

/** @var array<string, mixed> $article */
$graph = ['type' => 'bar', 'data' => [
    'labels' => array_map(static fn ($v) => F::mois((int) (new DateTimeImmutable((string) $v['Mois']))->format('n')), $ventes),
    'datasets' => [['label' => 'CA HT', 'data' => array_map(static fn ($v) => (float) $v['CA_HT'], $ventes), 'backgroundColor' => '#0f766e', 'borderRadius' => 4]],
]];
?>
<div class="entete-page">
    <div>
        <h1><?= e($article['AR_Design']) ?></h1>
        <p class="mono"><?= e($article['AR_Ref']) ?> · <?= e($article['FA_Intitule']) ?> · unité <?= e($article['AR_UniteVen']) ?>
            <?= $article['AR_Sommeil'] ? ' · <span class="badge">En sommeil</span>' : '' ?></p>
    </div>
    <a class="bouton" href="/articles">← Articles</a>
</div>
<section class="kpis">
    <?php if ($peutModifier): ?>
        <?= $vue->partiel('kpi', ['libelle' => 'Prix de vente catalogue', 'valeur' => F::montant($article['AR_PrixVen']), 'detail' => 'Achat ' . F::montant($article['AR_PrixAch'])]) ?>
        <?= $vue->partiel('kpi', ['libelle' => 'CA 12 mois', 'valeur' => F::montantCourt($article['CA_12Mois'])]) ?>
        <?= $vue->partiel('kpi', ['libelle' => 'Marge réalisée 12 mois', 'valeur' => F::pct($article['Taux_Marge_12Mois']), 'detail' => F::montantCourt($article['Marge_12Mois']) . ' · via fn_MargeArticle_Inline']) ?>
    <?php endif ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Stock (périmètre visible)', 'valeur' => F::nombre(array_sum(array_column($stock, 'AS_QteSto')))]) ?>
</section>
<div class="grille grille-2">
    <section class="carte">
        <h2>Ventes des 12 derniers mois</h2>
        <div class="graphique graphique-petit"><canvas data-graphique="<?= e(json_encode($graph)) ?>"></canvas></div>
    </section>
    <section class="carte">
        <h2>Stock par dépôt</h2>
        <table>
            <thead><tr><th>Dépôt</th><th class="nb">Stock</th><th class="nb">Mini</th><th class="nb">Maxi</th><th class="nb">Valeur</th></tr></thead>
            <tbody>
            <?php foreach ($stock as $s): ?>
                <tr><td><?= e($s['DE_Intitule']) ?></td><td class="nb"><?= e(F::nombre($s['AS_QteSto'])) ?></td><td class="nb"><?= e(F::nombre($s['AS_QteMini'])) ?></td><td class="nb"><?= e(F::nombre($s['AS_QteMaxi'])) ?></td><td class="nb"><?= e(F::montant($s['AS_MontSto'])) ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </section>
</div>
<?php if ($peutModifier): ?>
<section class="carte">
    <h2>Modifier l'article</h2>
    <form method="post" action="/articles/<?= e(rawurlencode($article['AR_Ref'])) ?>" class="formulaire">
        <?= $csrf->champ() ?>
        <?php if ($erreurs): ?><div class="erreurs"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach ?></ul></div><?php endif ?>
        <label class="champ">Désignation <input type="text" name="designation" maxlength="69" required value="<?= e($article['AR_Design']) ?>"></label>
        <div class="ligne-champs">
            <label class="champ">Prix d'achat (Ar) <input type="number" name="prix_achat" min="0" step="100" required value="<?= e((float) $article['AR_PrixAch']) ?>"></label>
            <label class="champ">Prix de vente (Ar) <input type="number" name="prix_vente" min="0" step="100" required value="<?= e((float) $article['AR_PrixVen']) ?>"></label>
        </div>
        <label class="champ" style="flex-direction:row;align-items:center;gap:.5rem"><input type="checkbox" name="sommeil" value="1" <?= $article['AR_Sommeil'] ? 'checked' : '' ?>> Mettre en sommeil</label>
        <p class="aide doux" style="margin:0">Chaque modification est enregistrée par le trigger <code>trg_Audit_F_ARTICLE</code> (état avant / après en JSON, utilisateur applicatif via SESSION_CONTEXT).</p>
        <div><button class="bouton bouton-plein" type="submit">Enregistrer</button></div>
    </form>
</section>
<?php endif ?>
