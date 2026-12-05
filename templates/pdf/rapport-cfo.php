<?php
use SagePilot\Service\Format as F;

/** @var \SagePilot\Domain\Periode $periode */ /** @var \DateTimeImmutable $genereLe */
$evoM1 = (float) $kpiM1['CA_HT'] > 0 ? 100 * ((float) $kpi['CA_HT'] - (float) $kpiM1['CA_HT']) / (float) $kpiM1['CA_HT'] : null;
$cls = static fn (?float $v) => $v === null ? '' : ($v >= 0 ? 'hausse' : 'baisse');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 16mm 13mm 16mm; }
    body { font-family: "DejaVu Sans", sans-serif; font-size: 8.6pt; color: #111827; }
    h1 { font-size: 17pt; margin: 0; color: #0b1f2a; }
    h2 { font-size: 10pt; margin: 13pt 0 5pt; color: #0f766e; text-transform: uppercase; letter-spacing: .5pt; }
    .doux { color: #6b7280; }
    .bandeau { border-bottom: 2.5pt solid #0f766e; padding-bottom: 6pt; margin-bottom: 9pt; }
    .bandeau td { border: 0; padding: 0; }
    table { width: 100%; border-collapse: collapse; }
    th { text-align: left; font-size: 7pt; text-transform: uppercase; color: #6b7280; border-bottom: .8pt solid #cbd5e1; padding: 3pt 4pt; }
    td { padding: 3pt 4pt; border-bottom: .4pt solid #eef0f3; }
    .nb { text-align: right; white-space: nowrap; }
    .kpis td { width: 25%; border: .8pt solid #e5e7eb; padding: 6pt 7pt; vertical-align: top; }
    .lib { font-size: 6.8pt; text-transform: uppercase; color: #6b7280; }
    .val { font-size: 13.5pt; font-weight: bold; margin: 2pt 0; }
    .hausse { color: #15803d; } .baisse { color: #b91c1c; }
    .commentaire { background: #f0fdfa; border-left: 3pt solid #0f766e; padding: 6pt 9pt; margin-top: 9pt; }
    .commentaire li { margin: 2pt 0; }
    .col td.c { width: 50%; vertical-align: top; border: 0; padding: 0 6pt 0 0; }
    .col td.c + td.c { padding: 0 0 0 6pt; }
    .badge { padding: 1pt 4pt; border-radius: 3pt; font-size: 7pt; background: #f3f4f6; }
    .A { background: #dcfce7; color: #15803d; } .B { background: #fef3c7; color: #b45309; } .C { background: #dbeafe; color: #1d4ed8; }
    .pied { position: fixed; bottom: -9mm; left: 0; right: 0; font-size: 6.8pt; color: #6b7280; text-align: center; }
    .saut { page-break-before: always; }
</style>
</head>
<body>
<div class="pied">SagePilot — rapport mensuel CFO <?= e($mois) ?> · généré le <?= e($genereLe->format('d/m/Y à H:i')) ?> par <?= e($genereParLogin) ?> · données fictives · confidentiel</div>

<table class="bandeau"><tr>
    <td><h1>Rapport mensuel CFO</h1><span class="doux"><?= e(ucfirst(F::moisLong($periode->debut))) ?> · tous dépôts · montants HT en ariary</span></td>
    <td class="nb" style="vertical-align:bottom"><strong style="color:#0f766e;font-size:11pt">SagePilot</strong></td>
</tr></table>

<table class="kpis"><tr>
    <td><div class="lib">Chiffre d'affaires</div><div class="val"><?= e(F::montantCourt($kpi['CA_HT'])) ?></div>
        <span class="<?= $cls($evoM1) ?>"><?= e(F::pct($evoM1, true)) ?> vs M-1</span><br><span class="<?= $cls($kpi['Evolution_CA'] === null ? null : (float) $kpi['Evolution_CA']) ?>"><?= e(F::pct($kpi['Evolution_CA'], true)) ?> vs N-1</span></td>
    <td><div class="lib">Marge brute</div><div class="val"><?= e(F::montantCourt($kpi['Marge_HT'])) ?></div>
        Taux <?= e(F::pct($kpi['Taux_Marge'])) ?><br><span class="doux">M-1 : <?= e(F::pct($kpiM1['Taux_Marge'])) ?></span></td>
    <td><div class="lib">Activité</div><div class="val"><?= e(F::nombre($kpi['NbFactures'])) ?> factures</div>
        Panier moyen <?= e(F::montantCourt($kpi['PanierMoyen'])) ?><br><span class="doux"><?= e($kpi['NbClients']) ?> clients actifs</span></td>
    <td><div class="lib">Stock</div><div class="val"><?= e(F::montantCourt($kpi['ValeurStock'])) ?></div>
        <?= e($kpi['NbRuptures']) ?> ruptures<br><?= e($kpi['NbSousMini']) ?> sous le seuil mini</td>
</tr></table>

<div class="commentaire"><strong>Commentaire de gestion</strong>
    <ul style="margin:3pt 0 0;padding-left:12pt"><?php foreach ($commentaire as $c): ?><li><?= e($c) ?></li><?php endforeach ?></ul>
</div>

<h2>Chiffre d'affaires — 13 mois glissants</h2>
<img src="<?= e($graphique) ?>" style="width:100%" alt="">

<table class="col"><tr>
<td class="c">
    <h2>Familles (vs M-1)</h2>
    <table><thead><tr><th>Famille</th><th class="nb">CA</th><th class="nb">Écart</th><th class="nb">Marge</th></tr></thead><tbody>
    <?php foreach ($familles as $f): ?>
        <tr><td><?= e($f['FA_Intitule']) ?></td><td class="nb"><?= e(F::montantCourt($f['CA_HT'])) ?></td>
            <td class="nb <?= (float) $f['Ecart'] >= 0 ? 'hausse' : 'baisse' ?>"><?= e(((float) $f['Ecart'] >= 0 ? '+' : '−') . F::montantCourt(abs((float) $f['Ecart']))) ?></td>
            <td class="nb"><?= e(F::pct((float) $f['CA_HT'] > 0 ? 100 * (float) $f['Marge_HT'] / (float) $f['CA_HT'] : 0)) ?></td></tr>
    <?php endforeach ?>
    </tbody></table>
</td>
<td class="c">
    <h2>Dépôts (vs même mois N-1)</h2>
    <table><thead><tr><th>Dépôt</th><th class="nb">CA</th><th class="nb">Évol.</th><th class="nb">Marge</th></tr></thead><tbody>
    <?php foreach ($depots as $d): $ev = (float) $d['CA_HT_N1'] > 0 ? 100 * ((float) $d['CA_HT'] - (float) $d['CA_HT_N1']) / (float) $d['CA_HT_N1'] : null; ?>
        <tr><td><?= e($d['DE_Intitule']) ?></td><td class="nb"><?= e(F::montantCourt($d['CA_HT'])) ?></td>
            <td class="nb <?= $cls($ev) ?>"><?= e(F::pct($ev, true)) ?></td><td class="nb"><?= e(F::pct($d['Taux_Marge'])) ?></td></tr>
    <?php endforeach ?>
    </tbody></table>
    <h2>Top 5 clients du mois</h2>
    <table><thead><tr><th>Client</th><th class="nb">CA</th><th class="nb">Part</th></tr></thead><tbody>
    <?php foreach ($clients as $c): ?><tr><td><?= e($c['CT_Intitule']) ?></td><td class="nb"><?= e(F::montantCourt($c['CA_HT'])) ?></td><td class="nb"><?= e(F::pct($c['Part_CA'])) ?></td></tr><?php endforeach ?>
    </tbody></table>
</td>
</tr></table>

<div class="saut"></div>
<table class="col"><tr>
<td class="c">
    <h2>Analyse ABC — 12 mois glissants</h2>
    <table><thead><tr><th>Classe</th><th class="nb">Articles</th><th class="nb">% du CA</th><th class="nb">Marge</th></tr></thead><tbody>
    <?php foreach ($abc as $a): ?><tr><td><span class="badge <?= e($a['Classe']) ?>"><?= e($a['Classe']) ?></span></td><td class="nb"><?= e($a['NbArticles']) ?> (<?= e(F::pct($a['Pct_Articles'], false, 0)) ?>)</td><td class="nb"><?= e(F::pct($a['Pct_CA'])) ?></td><td class="nb"><?= e(F::pct($a['Taux_Marge'])) ?></td></tr><?php endforeach ?>
    </tbody></table>
    <h2>Concentration client (12 mois)</h2>
    <table><tbody>
        <tr><td>Part du top 5 / top 10</td><td class="nb"><?= e(F::pct($concentration['Part_Top5'] ?? 0)) ?> / <?= e(F::pct($concentration['Part_Top10'] ?? 0)) ?></td></tr>
        <tr><td>Clients faisant 80 % du CA</td><td class="nb"><?= e($concentration['NbClients80'] ?? 0) ?> sur <?= e($concentration['NbClients'] ?? 0) ?></td></tr>
        <tr><td>Indice de Herfindahl (HHI)</td><td class="nb"><?= e(F::nombre($concentration['IndiceHHI'] ?? 0)) ?></td></tr>
    </tbody></table>
</td>
<td class="c">
    <h2>Couverture du stock</h2>
    <table><thead><tr><th>Diagnostic</th><th class="nb">Lignes</th><th class="nb">Valeur</th><th class="nb">Part</th></tr></thead><tbody>
    <?php foreach ($couverture as $c): ?><tr><td><?= e($c['Diagnostic']) ?></td><td class="nb"><?= e($c['NbLignes']) ?></td><td class="nb"><?= e(F::montantCourt($c['Valeur'])) ?></td><td class="nb"><?= e(F::pct($c['Pct_Valeur'])) ?></td></tr><?php endforeach ?>
    </tbody></table>
    <h2>Fournisseurs les moins ponctuels (3 mois)</h2>
    <table><thead><tr><th>Fournisseur</th><th class="nb">Délai</th><th class="nb">Retard</th><th class="nb">À l'heure</th></tr></thead><tbody>
    <?php foreach ($fournisseurs as $f): ?><tr><td><?= e($f['CT_Intitule']) ?></td><td class="nb"><?= e(F::nombre($f['DelaiMoyen'], 1)) ?> j</td><td class="nb">+<?= e(F::nombre($f['RetardMoyen'], 1)) ?> j</td><td class="nb"><?= e(F::pct($f['PctALHeure'], false, 0)) ?></td></tr><?php endforeach ?>
    </tbody></table>
</td>
</tr></table>

<h2>Articles à réapprovisionner (valeur la plus élevée)</h2>
<table><thead><tr><th>Article</th><th>Dépôt</th><th class="nb">Stock</th><th class="nb">Mini</th><th class="nb">À commander</th><th class="nb">Valeur</th></tr></thead><tbody>
<?php foreach ($sousMini as $s): ?>
    <tr><td><?= e($s['AR_Design']) ?> <span class="doux">(<?= e($s['AR_Ref']) ?>)</span></td><td><?= e($s['DE_Intitule']) ?></td>
        <td class="nb <?= (float) $s['AS_QteSto'] <= 0 ? 'baisse' : '' ?>"><?= e(F::nombre($s['AS_QteSto'])) ?></td><td class="nb"><?= e(F::nombre($s['AS_QteMini'])) ?></td>
        <td class="nb"><?= e(F::nombre($s['QteACommander'])) ?></td><td class="nb"><?= e(F::montant($s['ValeurACommander'])) ?></td></tr>
<?php endforeach ?>
</tbody></table>
</body>
</html>
