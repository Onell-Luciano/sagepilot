<?php
use SagePilot\Service\Format as F;

/** @var \SagePilot\Core\View $vue */ /** @var \SagePilot\Domain\Periode $periode */
$courbe = ['type' => 'line', 'data' => ['datasets' => [[
    'label' => 'Part cumulée du CA', 'data' => $courbe, 'borderColor' => '#0f766e', 'backgroundColor' => 'rgba(15,118,110,.08)',
    'fill' => true, 'pointRadius' => 0, 'tension' => .2,
]]], 'options' => ['parsing' => false, 'scales' => ['x' => ['type' => 'linear', 'title' => ['display' => true, 'text' => 'Articles classés par CA décroissant']], 'y' => ['max' => 100]]]];
$base = array_filter($periode->enParametres() + ['depot' => $depot]);
?>
<div class="entete-page">
    <div>
        <h1>Analyse ABC (Pareto)</h1>
        <p>Classe A : articles qui font 80 % du CA · B : les 15 % suivants · C : le reste. <code>EXEC dbo.sp_AnalyseABC</code></p>
    </div>
</div>
<?= $vue->partiel('filtres', ['action' => '/analyses/abc', 'periode' => $periode, 'depot' => $depot, 'listeDepots' => $listeDepots]) ?>

<div class="grille grille-2-1">
    <section class="carte">
        <div class="carte-entete"><h2>Courbe de Pareto</h2><small>Seuils 80 % / 95 %</small></div>
        <div class="graphique"><canvas data-format="pct" data-graphique="<?= e(json_encode($courbe)) ?>"></canvas></div>
    </section>
    <section class="carte">
        <h2>Synthèse par classe</h2>
        <table>
            <thead><tr><th>Classe</th><th class="nb">Articles</th><th class="nb">% CA</th><th class="nb">Marge</th></tr></thead>
            <tbody>
            <?php foreach ($synthese as $s): ?>
                <tr><td><a href="/analyses/abc?<?= e(http_build_query($base + ['classe' => $s['Classe']])) ?>"><span class="badge badge-<?= e($s['Classe']) ?>"><?= e($s['Classe']) ?></span></a></td>
                    <td class="nb"><?= e($s['NbArticles']) ?> <small style="display:inline">(<?= e(F::pct($s['Pct_Articles'], false, 0)) ?>)</small></td>
                    <td class="nb"><?= e(F::pct($s['Pct_CA'])) ?></td><td class="nb"><?= e(F::pct($s['Taux_Marge'])) ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
        <div class="encadre" style="margin-top:1rem">
            <strong>À quoi ça sert ?</strong> Concentrer l'effort : inventaires tournants plus fréquents, stock de sécurité et suivi fournisseur renforcés sur la classe A ; réduction de gamme possible en C.
        </div>
    </section>
</div>

<section class="carte">
    <div class="carte-entete">
        <h2><?= $classe ? 'Articles de classe ' . e($classe) : 'Tous les articles vendus' ?> (<?= count($lignes) ?>)</h2>
        <?php if ($classe): ?><a href="/analyses/abc?<?= e(http_build_query($base)) ?>">Voir toutes les classes</a><?php endif ?>
    </div>
    <div class="tableau-conteneur tableau-haut"><table>
        <thead><tr><th>Rang</th><th>Article</th><th>Famille</th><th class="nb">Qté</th><th class="nb">CA HT</th><th class="nb">Part</th><th class="nb">Cumul</th><th class="nb">Marge</th><th>Classe</th></tr></thead>
        <tbody>
        <?php foreach ($lignes as $l): ?>
            <tr>
                <td><?= e($l['Rang']) ?></td>
                <td><a href="/articles/<?= e(rawurlencode($l['AR_Ref'])) ?>"><?= e($l['AR_Design']) ?></a><small><?= e($l['AR_Ref']) ?></small></td>
                <td><?= e($l['FA_Intitule']) ?></td>
                <td class="nb"><?= e(F::nombre($l['Qte'])) ?></td>
                <td class="nb"><?= e(F::montant($l['CA_HT'])) ?></td>
                <td class="nb"><?= e(F::pct($l['Part_CA'], false, 2)) ?></td>
                <td class="nb"><?= e(F::pct($l['PctCumul'])) ?></td>
                <td class="nb"><?= e(F::pct($l['Taux_Marge'])) ?></td>
                <td><span class="badge badge-<?= e($l['Classe']) ?>"><?= e($l['Classe']) ?></span></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</section>
