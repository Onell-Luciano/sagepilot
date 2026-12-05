<?php
use SagePilot\Service\Format as F;

/** @var \SagePilot\Domain\Periode $periode */
$evoM1 = (float) $kpiM1['CA_HT'] > 0 ? 100 * ((float) $kpi['CA_HT'] - (float) $kpiM1['CA_HT']) / (float) $kpiM1['CA_HT'] : null;
?>
<div class="entete-page">
    <div><h1>Rapport CFO — <?= e(F::moisLong($periode->debut)) ?></h1><p>Aperçu à l'écran, mêmes données que le PDF.</p></div>
    <form method="get" action="/rapports/apercu" class="actions">
        <input type="month" name="mois" value="<?= e($mois) ?>" max="<?= e(date('Y-m')) ?>" style="width:auto"><button class="bouton" type="submit">Changer</button>
        <a class="bouton" href="/rapports">← Éditions</a>
    </form>
</div>
<section class="kpis">
    <?= $vue->partiel('kpi', ['libelle' => 'CA HT du mois', 'valeur' => F::montantCourt($kpi['CA_HT']), 'detail' => F::pct($evoM1, true) . ' vs M-1 · ' . F::pct($kpi['Evolution_CA'], true) . ' vs N-1', 'tendance' => ($evoM1 ?? 0) >= 0 ? 'hausse' : 'baisse']) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Marge brute', 'valeur' => F::montantCourt($kpi['Marge_HT']), 'detail' => 'Taux ' . F::pct($kpi['Taux_Marge'])]) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Factures', 'valeur' => F::nombre($kpi['NbFactures']), 'detail' => 'Panier moyen ' . F::montantCourt($kpi['PanierMoyen'])]) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Stock', 'valeur' => F::montantCourt($kpi['ValeurStock']), 'detail' => $kpi['NbRuptures'] . ' ruptures · ' . $kpi['NbSousMini'] . ' sous le mini']) ?>
</section>
<section class="carte commentaire"><h2>Commentaire automatique</h2><ul><?php foreach ($commentaire as $c): ?><li><?= e($c) ?></li><?php endforeach ?></ul></section>
<div class="grille grille-2">
    <section class="carte"><h2>CA 13 mois glissants</h2><img src="<?= e($graphique) ?>" alt="Évolution du CA sur 13 mois" style="width:100%;height:auto"></section>
    <section class="carte"><h2>Familles vs M-1</h2>
        <table><thead><tr><th>Famille</th><th class="nb">CA</th><th class="nb">M-1</th><th class="nb">Écart</th></tr></thead><tbody>
        <?php foreach ($familles as $f): ?><tr><td><?= e($f['FA_Intitule']) ?></td><td class="nb"><?= e(F::montantCourt($f['CA_HT'])) ?></td><td class="nb"><?= e(F::montantCourt($f['CA_Ref'])) ?></td>
            <td class="nb" style="color:<?= (float) $f['Ecart'] >= 0 ? 'var(--succes)' : 'var(--danger)' ?>"><?= e(((float) $f['Ecart'] >= 0 ? '+' : '−') . F::montantCourt(abs((float) $f['Ecart']))) ?></td></tr><?php endforeach ?>
        </tbody></table>
    </section>
</div>
