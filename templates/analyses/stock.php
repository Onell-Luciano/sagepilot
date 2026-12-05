<?php
use SagePilot\Service\Format as F;

/** @var \SagePilot\Core\View $vue */
$qs = static fn (array $p) => http_build_query(array_filter($p + ['depot' => $depot]));
$classeDiag = static fn (string $d) => match ($d) { 'Rupture', 'Rupture imminente' => 'danger', 'Surstock', 'Dormant' => 'alerte', default => 'ok' };
?>
<div class="entete-page">
    <div>
        <h1>Rotation du stock et quantité économique</h1>
        <p>Couverture, rotation annuelle, et formule de Wilson calculée en T-SQL (<code>sp_RotationStock</code>, <code>sp_EOQ_Wilson</code>).</p>
    </div>
</div>
<?= $vue->partiel('filtres', ['action' => '/analyses/stock', 'depot' => $depot, 'listeDepots' => $listeDepots, 'caches' => ['vue' => $onglet]]) ?>

<section class="kpis">
    <?php foreach ($synthese as $s): ?>
        <?= $vue->partiel('kpi', ['libelle' => $s['Diagnostic'], 'valeur' => (string) $s['NbLignes'],
            'detail' => F::montantCourt($s['Valeur']) . ' · ' . F::pct($s['Pct_Valeur']) . ' de la valeur',
            'classe' => ['danger' => 'kpi-danger', 'alerte' => 'kpi-alerte', 'ok' => 'kpi-ok'][$classeDiag((string) $s['Diagnostic'])]]) ?>
    <?php endforeach ?>
</section>

<nav class="onglets">
    <a href="/analyses/stock?<?= e($qs(['vue' => 'rotation'])) ?>" <?= $onglet === 'rotation' ? 'aria-current="page"' : '' ?>>Rotation et couverture</a>
    <a href="/analyses/stock?<?= e($qs(['vue' => 'eoq'])) ?>" <?= $onglet === 'eoq' ? 'aria-current="page"' : '' ?>>Quantité économique (Wilson)</a>
</nav>

<?php if ($onglet === 'rotation'): ?>
<section class="carte">
    <div class="tableau-conteneur tableau-haut"><table>
        <thead><tr><th>Article</th><th>Dépôt</th><th class="nb">Stock</th><th class="nb">Conso / jour</th><th class="nb">Couverture</th><th class="nb">Rotation / an</th><th class="nb">Valeur</th><th>Diagnostic</th></tr></thead>
        <tbody>
        <?php foreach ($rotation as $l): ?>
            <tr>
                <td><a href="/articles/<?= e(rawurlencode($l['AR_Ref'])) ?>"><?= e($l['AR_Design']) ?></a><small><?= e($l['AR_Ref']) ?> · <?= e($l['FA_Intitule']) ?></small></td>
                <td><?= e($l['DE_Intitule']) ?></td>
                <td class="nb"><?= e(F::nombre($l['AS_QteSto'])) ?></td>
                <td class="nb"><?= e(F::nombre($l['ConsoJour'], 2)) ?></td>
                <td class="nb"><?= $l['CouvertureJours'] === null ? '—' : e(F::nombre($l['CouvertureJours'])) . ' j' ?></td>
                <td class="nb"><?= $l['RotationAn'] === null ? '—' : e(F::nombre($l['RotationAn'], 1)) ?></td>
                <td class="nb"><?= e(F::montant($l['AS_MontSto'])) ?></td>
                <td><span class="badge badge-<?= e($classeDiag((string) $l['Diagnostic'])) ?>"><?= e($l['Diagnostic']) ?></span></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</section>
<?php else: ?>
<div class="grille grille-2-1">
<section class="carte">
    <div class="carte-entete"><h2>Quantité économique de commande par article</h2><small><?= count(array_filter($eoq, static fn ($l) => $l['ACommander'])) ?> article(s) sous le point de commande</small></div>
    <div class="tableau-conteneur tableau-haut"><table>
        <thead><tr><th>Article</th><th class="nb">Demande / an</th><th class="nb">Q* Wilson</th><th class="nb">Cdes / an</th><th class="nb">Tous les</th><th class="nb">Délai fourn.</th><th class="nb">Point de cde</th><th class="nb">Stock</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($eoq as $l): ?>
            <tr>
                <td><a href="/articles/<?= e(rawurlencode($l['AR_Ref'])) ?>"><?= e($l['AR_Design']) ?></a><small><?= e($l['AR_Ref']) ?></small></td>
                <td class="nb"><?= e(F::nombre($l['DemandeAnnuelle'])) ?></td>
                <td class="nb"><strong><?= e(F::nombre($l['QteEconomique'])) ?></strong></td>
                <td class="nb"><?= e(F::nombre($l['NbCommandesAn'], 1)) ?></td>
                <td class="nb"><?= e(F::nombre($l['PeriodiciteJours'])) ?> j</td>
                <td class="nb"><?= e(F::nombre($l['DelaiFournisseurJours'], 1)) ?> j</td>
                <td class="nb"><?= e(F::nombre($l['PointCommande'])) ?></td>
                <td class="nb"><?= e(F::nombre($l['StockActuel'])) ?></td>
                <td><?= $l['ACommander'] ? '<span class="badge badge-danger">À commander</span>' : '' ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</section>
<section class="carte">
    <h2>La formule</h2>
    <p style="font-size:1.15rem;text-align:center;margin:.6rem 0 1rem"><strong>Q* = √(2 · D · S / H)</strong></p>
    <dl class="definitions">
        <dt>D</dt><dd>demande annuelle (ventes des 365 derniers jours)</dd>
        <dt>S</dt><dd>coût d'une commande : <?= e(F::montant($coutCommande)) ?></dd>
        <dt>H</dt><dd>coût de possession unitaire : <?= e(F::pct($tauxPossession * 100, false, 0)) ?> du prix d'achat / an</dd>
    </dl>
    <p class="doux" style="font-size:.85rem">Le <strong>point de commande</strong> = consommation journalière × délai fournisseur <em>réellement observé</em> sur la famille (bons de commande → bons de réception) + stock de sécurité (seuil mini). Paramètres S et H dans <code>SP_PARAMETRE</code>.</p>
</section>
</div>
<?php endif ?>
