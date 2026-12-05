<?php
use SagePilot\Service\Format as F;

/** @var \SagePilot\Domain\Periode $periode */ /** @var array<string, mixed> $kpi */ /** @var \SagePilot\Core\View $vue */
$evo = $kpi['Evolution_CA'] ?? null;
$ecartMarge = (float) $kpi['Taux_Marge'] - (float) $kpi['Taux_Marge_N1'];
$graph = [
    'type' => 'bar',
    'data' => [
        'labels' => array_map(static fn ($m) => F::mois((int) $m['Mois']), $mensuel),
        'datasets' => [
            ['label' => (string) ($annee - 1), 'data' => array_map(static fn ($m) => (float) $m['CA_HT_N1'], $mensuel), 'backgroundColor' => '#cbd5e1', 'borderRadius' => 4],
            ['label' => (string) $annee, 'data' => array_map(static fn ($m) => (float) $m['CA_HT'], $mensuel), 'backgroundColor' => '#0f766e', 'borderRadius' => 4],
        ],
    ],
];
$graphFamilles = [
    'type' => 'doughnut',
    'data' => [
        'labels' => array_map(static fn ($f) => $f['FA_Intitule'], $familles),
        'datasets' => [['data' => array_map(static fn ($f) => (float) $f['CA_HT'], $familles),
            'backgroundColor' => ['#0f766e', '#14b8a6', '#5eead4', '#0369a1', '#38bdf8', '#7c3aed', '#a78bfa', '#d97706', '#fbbf24', '#94a3b8']]],
    ],
    'options' => ['plugins' => ['legend' => ['position' => 'right']], 'cutout' => '62%'],
];
$qs = http_build_query(array_filter($periode->enParametres() + ['depot' => $depot]));
?>
<div class="entete-page">
    <div>
        <?php $prenom = isset($utilisateur) ? explode(' ', $utilisateur->nomComplet)[0] : ''; $h = (int) date('G'); ?>
        <p class="surtitre"><?= $h < 18 ? 'Bonjour' : 'Bonsoir' ?><?= $prenom !== '' ? ' ' . e($prenom) : '' ?> · données à jour</p>
        <h1>Tableau de bord décisionnel</h1>
        <p><?= e($periode->libelle()) ?> · <?= $depot ? e($listeDepots[$depot]) : 'tous les dépôts' ?> · comparaison à la même période N-1</p>
    </div>
    <div class="actions"><a class="bouton" href="/analyses/abc">Analyse ABC</a><a class="bouton bouton-plein" href="/rapports">Rapport CFO</a></div>
</div>

<?= $vue->partiel('filtres', ['action' => '/', 'periode' => $periode, 'depot' => $depot, 'listeDepots' => $listeDepots]) ?>

<section class="kpis" aria-label="Indicateurs clés">
    <?= $vue->partiel('kpi', ['libelle' => 'Chiffre d\'affaires HT', 'valeur' => F::montantCourt($kpi['CA_HT']),
        'detail' => F::pct($evo, true) . ' vs N-1 (' . F::montantCourt($kpi['CA_HT_N1']) . ')', 'tendance' => $evo === null ? '' : ($evo >= 0 ? 'hausse' : 'baisse')]) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Marge brute', 'valeur' => F::montantCourt($kpi['Marge_HT']),
        'detail' => 'Taux ' . F::pct($kpi['Taux_Marge']) . ' (' . F::points($ecartMarge) . ')', 'tendance' => $ecartMarge >= 0 ? 'hausse' : 'baisse']) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Factures', 'valeur' => F::nombre($kpi['NbFactures']),
        'detail' => 'Panier moyen ' . F::montantCourt($kpi['PanierMoyen']) . ' · ' . $kpi['NbClients'] . ' clients']) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Valeur du stock', 'valeur' => F::montantCourt($kpi['ValeurStock']),
        'classe' => $kpi['NbRuptures'] > 0 ? 'kpi-alerte' : '',
        'detail' => $kpi['NbRuptures'] . ' ruptures · ' . $kpi['NbSousMini'] . ' sous le mini',
        'lien' => '/stock?filtre=ALERTES' . ($depot ? '&depot=' . $depot : ''), 'lienTexte' => 'Réapprovisionner']) ?>
</section>

<?php if ($commentaire): ?>
    <section class="carte commentaire">
        <h2>Lecture automatique</h2>
        <ul><?php foreach ($commentaire as $phrase): ?><li><?= e($phrase) ?></li><?php endforeach ?></ul>
    </section>
<?php endif ?>

<div class="grille grille-2-1">
    <section class="carte">
        <div class="carte-entete"><h2>CA mensuel <?= e($annee) ?> vs <?= e($annee - 1) ?></h2><small>Factures de vente (types 6 et 7)</small></div>
        <div class="graphique"><canvas data-graphique="<?= e(json_encode($graph)) ?>" aria-label="CA mensuel"></canvas></div>
    </section>
    <section class="carte">
        <div class="carte-entete"><h2>Répartition par famille</h2></div>
        <div class="graphique"><canvas data-graphique="<?= e(json_encode($graphFamilles)) ?>" aria-label="CA par famille"></canvas></div>
    </section>
</div>

<div class="grille grille-2" style="margin-top:1.2rem">
    <section class="carte">
        <div class="carte-entete"><h2>Familles : CA, marge et évolution N-1</h2></div>
        <div class="tableau-conteneur"><table>
            <thead><tr><th>Famille</th><th class="nb">CA HT</th><th class="nb">Part</th><th class="nb">Taux marge</th><th class="nb">Évol. N-1</th></tr></thead>
            <tbody>
            <?php foreach ($familles as $f): $ev = (float) $f['CA_Ref'] > 0 ? 100 * ((float) $f['CA_HT'] - (float) $f['CA_Ref']) / (float) $f['CA_Ref'] : null; ?>
                <tr>
                    <td><?= e($f['FA_Intitule']) ?></td>
                    <td class="nb"><?= e(F::montantCourt($f['CA_HT'])) ?></td>
                    <td class="nb"><?= e(F::pct($f['Part_CA'])) ?></td>
                    <td class="nb"><?= e(F::pct((float) $f['CA_HT'] > 0 ? 100 * (float) $f['Marge_HT'] / (float) $f['CA_HT'] : 0)) ?></td>
                    <td class="nb" style="color:<?= $ev === null ? 'inherit' : ($ev >= 0 ? 'var(--succes)' : 'var(--danger)') ?>"><?= e(F::pct($ev, true)) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table></div>
    </section>

    <div class="pile">
        <?php if ($depots): ?>
        <section class="carte">
            <div class="carte-entete"><h2>Multi-sites</h2></div>
            <table>
                <thead><tr><th>Dépôt</th><th class="nb">CA HT</th><th class="nb">Marge</th><th class="nb">Évol. N-1</th></tr></thead>
                <tbody>
                <?php foreach ($depots as $d): $ev = (float) $d['CA_HT_N1'] > 0 ? 100 * ((float) $d['CA_HT'] - (float) $d['CA_HT_N1']) / (float) $d['CA_HT_N1'] : null; ?>
                    <tr>
                        <td><a href="/?<?= e(http_build_query($periode->enParametres() + ['depot' => $d['DE_No']])) ?>"><?= e($d['DE_Intitule']) ?></a><small><?= e($d['DE_Ville']) ?></small></td>
                        <td class="nb"><?= e(F::montantCourt($d['CA_HT'])) ?></td>
                        <td class="nb"><?= e(F::pct($d['Taux_Marge'])) ?></td>
                        <td class="nb"><?= e(F::pct($ev, true)) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </section>
        <?php endif ?>
        <section class="carte">
            <div class="carte-entete"><h2>Analyse ABC</h2><a href="/analyses/abc">Détail →</a></div>
            <ul class="barres-liste">
                <?php foreach ($abc as $c): ?>
                    <li><span><span class="badge badge-<?= e($c['Classe']) ?>">Classe <?= e($c['Classe']) ?></span> <small><?= e($c['NbArticles']) ?> articles (<?= e(F::pct($c['Pct_Articles'], false, 0)) ?>)</small></span>
                        <span class="jauge"><span style="width:<?= e(round((float) $c['Pct_CA'], 1)) ?>%"></span></span>
                        <span class="nb"><?= e(F::pct($c['Pct_CA'])) ?></span></li>
                <?php endforeach ?>
            </ul>
            <p class="doux" style="font-size:.8rem;margin:.6rem 0 0">Part du CA de la période portée par chaque classe.</p>
        </section>
    </div>
</div>

<div class="grille grille-2" style="margin-top:1.2rem">
    <section class="carte">
        <div class="carte-entete"><h2>Top clients et concentration</h2></div>
        <dl class="definitions" style="margin-bottom:.8rem">
            <dt>Top 5 / Top 10</dt><dd><?= e(F::pct($concentration['Part_Top5'] ?? 0)) ?> / <?= e(F::pct($concentration['Part_Top10'] ?? 0)) ?> du CA</dd>
            <dt>80 % du CA</dt><dd><?= e($concentration['NbClients80'] ?? 0) ?> clients sur <?= e($concentration['NbClients'] ?? 0) ?> (<?= e(F::pct($concentration['PctClients80'] ?? 0)) ?>)</dd>
            <dt>Indice HHI</dt><dd><?= e(F::nombre($concentration['IndiceHHI'] ?? 0)) ?> <small style="display:inline">(&lt; 1 500 : faible dépendance)</small></dd>
        </dl>
        <table>
            <thead><tr><th>#</th><th>Client</th><th class="nb">CA HT</th><th class="nb">Part</th><th class="nb">Cumul</th></tr></thead>
            <tbody>
            <?php foreach ($clients as $c): ?>
                <tr><td><?= e($c['Rang']) ?></td><td><?= e($c['CT_Intitule']) ?><small><?= e($c['CT_Num']) ?> · <?= e($c['CT_Ville']) ?></small></td>
                    <td class="nb"><?= e(F::montantCourt($c['CA_HT'])) ?></td><td class="nb"><?= e(F::pct($c['Part_CA'])) ?></td><td class="nb"><?= e(F::pct($c['Part_Cumulee'])) ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </section>
    <section class="carte">
        <div class="carte-entete"><h2>Couverture du stock</h2><a href="/analyses/stock">Rotation & Wilson →</a></div>
        <table>
            <thead><tr><th>Diagnostic</th><th class="nb">Lignes</th><th class="nb">Valeur</th><th>Part de la valeur</th></tr></thead>
            <tbody>
            <?php foreach ($couverture as $c):
                $cls = match ($c['Diagnostic']) { 'Rupture', 'Rupture imminente' => 'jauge-danger', 'Surstock', 'Dormant' => 'jauge-alerte', default => '' }; ?>
                <tr><td><?= e($c['Diagnostic']) ?></td><td class="nb"><?= e($c['NbLignes']) ?></td><td class="nb"><?= e(F::montantCourt($c['Valeur'])) ?></td>
                    <td><div class="jauge <?= e($cls) ?>"><span style="width:<?= e(round((float) $c['Pct_Valeur'], 1)) ?>%"></span></div><small><?= e(F::pct($c['Pct_Valeur'])) ?></small></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
        <p class="doux" style="font-size:.8rem">Couverture = stock / consommation moyenne des 90 derniers jours. Rupture imminente &lt; 7 jours, surstock &gt; 120 jours, dormant = aucune vente.</p>
    </section>
</div>
