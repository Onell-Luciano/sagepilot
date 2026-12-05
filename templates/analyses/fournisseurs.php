<?php
use SagePilot\Service\Format as F;

/** @var \SagePilot\Core\View $vue */
$graph = ['type' => 'bar', 'data' => [
    'labels' => array_map(static fn ($f) => $f['CT_Intitule'], $fournisseurs),
    'datasets' => [
        ['label' => 'Délai promis (j)', 'data' => array_map(static fn ($f) => (float) $f['DelaiPromisMoyen'], $fournisseurs), 'backgroundColor' => '#cbd5e1', 'borderRadius' => 3],
        ['label' => 'Délai réel (j)', 'data' => array_map(static fn ($f) => (float) $f['DelaiMoyen'], $fournisseurs), 'backgroundColor' => '#0f766e', 'borderRadius' => 3],
    ]], 'options' => ['indexAxis' => 'y', 'scales' => ['y' => ['beginAtZero' => false]]]];
$moyen = $fournisseurs ? array_sum(array_column($fournisseurs, 'DelaiMoyen')) / count($fournisseurs) : 0;
$ponctualite = $fournisseurs ? array_sum(array_column($fournisseurs, 'PctALHeure')) / count($fournisseurs) : 0;
$retardTotal = array_sum(array_map(static fn ($a) => $a['JoursRetard'] > 0 ? 1 : 0, $attente));
?>
<div class="entete-page">
    <div>
        <h1>Délais fournisseurs</h1>
        <p>Chaque bon de réception (DO_Type 13) est relié à sa commande (12) par <code>DL_PieceBC</code>, comme dans Sage.</p>
    </div>
</div>
<?= $vue->partiel('filtres', ['action' => '/analyses/fournisseurs', 'periode' => $periode]) ?>
<section class="kpis">
    <?= $vue->partiel('kpi', ['libelle' => 'Délai moyen', 'valeur' => F::nombre($moyen, 1) . ' j']) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Livraisons à l\'heure', 'valeur' => F::pct($ponctualite), 'classe' => $ponctualite < 50 ? 'kpi-alerte' : '']) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Commandes en attente', 'valeur' => (string) count($attente), 'detail' => $retardTotal . ' en retard sur la date promise', 'classe' => $retardTotal ? 'kpi-alerte' : '']) ?>
</section>
<div class="grille grille-2">
    <section class="carte">
        <h2>Promis vs réel</h2>
        <div class="graphique" style="height:<?= 60 + 22 * count($fournisseurs) ?>px"><canvas data-format="nombre" data-graphique="<?= e(json_encode($graph)) ?>"></canvas></div>
    </section>
    <section class="carte">
        <h2>Classement par retard moyen</h2>
        <div class="tableau-conteneur"><table>
            <thead><tr><th>Fournisseur</th><th class="nb">Récept.</th><th class="nb">Réel</th><th class="nb">Retard</th><th class="nb">À l'heure</th><th class="nb">Écart-type</th></tr></thead>
            <tbody>
            <?php foreach ($fournisseurs as $f): ?>
                <tr><td><?= e($f['CT_Intitule']) ?><small><?= e($f['CT_Num']) ?></small></td>
                    <td class="nb"><?= e($f['NbReceptions']) ?></td>
                    <td class="nb"><?= e(F::nombre($f['DelaiMoyen'], 1)) ?> j</td>
                    <td class="nb" style="color:<?= (float) $f['RetardMoyen'] > 3 ? 'var(--danger)' : 'inherit' ?>"><?= e(($f['RetardMoyen'] > 0 ? '+' : '') . F::nombre($f['RetardMoyen'], 1)) ?> j</td>
                    <td class="nb"><?= e(F::pct($f['PctALHeure'], false, 0)) ?></td>
                    <td class="nb"><?= e(F::nombre($f['EcartTypeDelai'], 1)) ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table></div>
        <p class="doux" style="font-size:.8rem">L'écart-type mesure la régularité : un fournisseur lent mais régulier est plus facile à planifier qu'un fournisseur imprévisible.</p>
    </section>
</div>
<section class="carte">
    <h2>Commandes fournisseurs non réceptionnées</h2>
    <table>
        <thead><tr><th>Pièce</th><th>Fournisseur</th><th>Commandé le</th><th>Promis le</th><th class="nb">Montant HT</th><th class="nb">Retard</th></tr></thead>
        <tbody>
        <?php foreach ($attente as $a): ?>
            <tr><td class="mono"><?= e($a['DO_Piece']) ?></td><td><?= e($a['CT_Intitule']) ?></td><td><?= e(F::date($a['DO_Date'])) ?></td><td><?= e(F::date($a['DO_DateLivr'])) ?></td>
                <td class="nb"><?= e(F::montant($a['DO_TotalHT'])) ?></td>
                <td class="nb"><?= $a['JoursRetard'] > 0 ? '<span class="badge badge-danger">' . e($a['JoursRetard']) . ' j</span>' : '<span class="badge">dans les temps</span>' ?></td></tr>
        <?php endforeach ?>
        <?php if (!$attente): ?><tr><td colspan="6" class="vide">Aucune commande en attente.</td></tr><?php endif ?>
        </tbody>
    </table>
</section>
