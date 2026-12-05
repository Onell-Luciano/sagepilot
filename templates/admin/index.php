<?php
use SagePilot\Service\Format as F;

/** @var array<string, mixed> $synthese */ /** @var array<string, mixed> $infos */ /** @var array<string, mixed> $taille */
$statut = (string) ($synthese['Statut'] ?? 'AUCUNE');
$classeStatut = ['OK' => 'kpi-ok', 'ALERTE' => 'kpi-danger', 'AUCUNE' => 'kpi-danger'][$statut] ?? '';
$uptime = (int) ($infos['UptimeMinutes'] ?? 0);
$graphCroissance = ['type' => 'bar', 'data' => [
    'labels' => array_map(static fn ($c) => F::date($c['Jour']), $croissance),
    'datasets' => [
        ['label' => 'Taille de la sauvegarde complète (Mo)', 'data' => array_map(static fn ($c) => $c['TailleFullMo'] === null ? null : (float) $c['TailleFullMo'], $croissance), 'backgroundColor' => '#0f766e', 'borderRadius' => 3],
        ['label' => 'Journal sauvegardé (Mo)', 'data' => array_map(static fn ($c) => (float) $c['JournalGenereMo'], $croissance), 'backgroundColor' => '#5eead4', 'borderRadius' => 3],
    ]]];
$candidats = array_filter($fragmentation, static fn ($f) => $f['Action'] !== 'AUCUNE');
?>
<div class="entete-page">
    <div>
        <h1>Admin &amp; santé de la base</h1>
        <p><?= e($infos['Edition'] ?? '') ?> · version <?= e($infos['Version'] ?? '') ?> <?= e($infos['MiseAJour'] ?? '') ?> · base <code>SAGE_DEMO</code> en récupération <?= e($infos['ModeRecuperation'] ?? '') ?></p>
    </div>
    <a class="bouton" href="/wiki/procedure-sauvegarde-restauration">Procédure de sauvegarde et restauration</a>
</div>

<section class="kpis">
    <?= $vue->partiel('kpi', ['libelle' => 'Dernière sauvegarde complète', 'classe' => $classeStatut,
        'valeur' => $synthese['DerniereFull'] ? F::heures($synthese['AgeFullHeures']) : 'Aucune',
        'detail' => $statut === 'OK' ? 'OK (seuil ' . (int) $synthese['SeuilHeures'] . ' h)' : 'ALERTE : plus de ' . (int) ($synthese['SeuilHeures'] ?? 24) . ' h sans sauvegarde complète']) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Dernier journal (LOG)', 'valeur' => $synthese['DerniereLog'] ? F::heures($synthese['AgeLogHeures']) : '—',
        'detail' => 'Perte de données max. (RPO) ≈ intervalle entre deux sauvegardes du journal']) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'RTO mesuré', 'valeur' => F::duree($synthese['DernierRtoMs'] ?? null),
        'detail' => $synthese['DernierTestRestauration'] ? 'Test du ' . F::date($synthese['DernierTestRestauration'], true) : 'Aucun test de restauration', 'classe' => $synthese['DernierRtoMs'] ? 'kpi-ok' : 'kpi-alerte']) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Limite Express (10 Go)', 'valeur' => F::pct($taille['PctLimiteExpress'] ?? 0, false, 2),
        'detail' => F::nombre($taille['DonneesUtiliseesMo'] ?? 0, 1) . ' Mo utilisés sur ' . F::nombre($taille['DonneesMo'] ?? 0) . ' Mo alloués']) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Instance', 'valeur' => $uptime >= 1440 ? intdiv($uptime, 1440) . ' j ' . intdiv($uptime % 1440, 60) . ' h' : intdiv($uptime, 60) . ' h ' . ($uptime % 60) . ' min',
        'detail' => 'Démarrée le ' . F::date($infos['DemarreLe'] ?? null, true)]) ?>
</section>

<?php if (is_array($resultat) && ($resultat['type'] ?? '') === 'maintenance' && $resultat['lignes']): ?>
    <section class="carte">
        <h2>Résultat de la maintenance</h2>
        <table><thead><tr><th>Table</th><th>Index</th><th>Action</th><th class="nb">Pages</th><th class="nb">Avant</th><th class="nb">Après</th><th class="nb">Durée</th><th>Message</th></tr></thead><tbody>
        <?php foreach ($resultat['lignes'] as $l): ?>
            <tr><td><?= e($l['TableNom']) ?></td><td class="mono"><?= e($l['IndexNom']) ?></td><td><span class="badge badge-info"><?= e($l['Action']) ?></span></td><td class="nb"><?= e($l['Pages']) ?></td>
                <td class="nb"><?= e(F::pct($l['FragAvant'])) ?></td><td class="nb"><?= e(F::pct($l['FragApres'])) ?></td><td class="nb"><?= e(F::duree($l['DureeMs'])) ?></td><td><?= e($l['Message']) ?></td></tr>
        <?php endforeach ?>
        </tbody></table>
    </section>
<?php endif ?>

<div class="grille grille-2">
    <section class="carte" id="sauvegardes">
        <div class="carte-entete"><h2>Sauvegardes</h2><small>source : <code>msdb.dbo.backupset</code></small></div>
        <div class="actions" style="margin-bottom:.8rem">
            <?php foreach (['FULL' => 'Complète', 'DIFF' => 'Différentielle', 'LOG' => 'Journal'] as $type => $lib): ?>
                <form method="post" action="/admin/sauvegarde" data-confirmer="Lancer une sauvegarde <?= e(mb_strtolower($lib)) ?> de SAGE_DEMO ?">
                    <?= $csrf->champ() ?><input type="hidden" name="type" value="<?= e($type) ?>">
                    <button class="bouton <?= $type === 'FULL' ? 'bouton-plein' : '' ?>" type="submit" data-attente="Sauvegarde…"><?= e($lib) ?></button>
                </form>
            <?php endforeach ?>
        </div>
        <p class="doux" style="font-size:.8rem;margin-top:0"><code>BACKUP … WITH CHECKSUM</code> puis <code>RESTORE VERIFYONLY</code>. Pas de compression : non disponible en édition Express.</p>
        <div class="tableau-conteneur tableau-haut" style="max-height:330px"><table>
            <thead><tr><th>Type</th><th>Terminée le</th><th class="nb">Durée</th><th class="nb">Taille</th><th>Contrôle</th><th>Fichier</th></tr></thead>
            <tbody>
            <?php foreach ($sauvegardes as $s): ?>
                <tr>
                    <td><span class="badge <?= $s['TypeSauvegarde'] === 'FULL' ? 'badge-ok' : ($s['TypeSauvegarde'] === 'DIFF' ? 'badge-info' : '') ?>"><?= e($s['TypeSauvegarde']) ?></span></td>
                    <td><?= e(F::date($s['backup_finish_date'], true)) ?></td>
                    <td class="nb"><?= (int) $s['DureeMs'] < 1000 ? '&lt; 1 s' : e(F::duree($s['DureeMs'])) ?></td>
                    <td class="nb"><?= e(F::nombre($s['TailleMo'], 1)) ?> Mo</td>
                    <td><?= $s['is_damaged'] ? '<span class="badge badge-danger">endommagée</span>' : ($s['has_backup_checksums'] ? '<span class="badge badge-ok">CHECKSUM</span>' : '<span class="badge">sans checksum</span>') ?></td>
                    <td class="mono" title="<?= e($s['Fichier']) ?>"><?= e(basename((string) $s['Fichier'])) ?></td>
                </tr>
            <?php endforeach ?>
            <?php if (!$sauvegardes): ?><tr><td colspan="6" class="vide">Aucune sauvegarde : lancez une sauvegarde complète.</td></tr><?php endif ?>
            </tbody>
        </table></div>
    </section>

    <section class="carte" id="restauration">
        <div class="carte-entete"><h2>Restauration testée</h2><small>une sauvegarde non testée n'est qu'une hypothèse</small></div>
        <form method="post" action="/admin/restauration-test" data-confirmer="Restaurer la dernière sauvegarde complète vérifiée dans SAGE_DEMO_TEST (la base de production n'est pas touchée) ?" style="margin-bottom:.8rem">
            <?= $csrf->champ() ?>
            <button class="bouton bouton-plein" type="submit" data-attente="Restauration et CHECKDB en cours…">Tester la restauration dans SAGE_DEMO_TEST</button>
        </form>
        <p class="doux" style="font-size:.8rem;margin-top:0"><code>RESTORE … WITH MOVE, CHECKSUM</code> → <code>DBCC CHECKDB</code> → comptage des données. Le temps total est le RTO observé.</p>
        <table>
            <thead><tr><th>Date</th><th class="nb">Restauration</th><th class="nb">RTO total</th><th>CHECKDB</th><th class="nb">Lignes</th><th>Par</th></tr></thead>
            <tbody>
            <?php foreach ($restaurations as $t): ?>
                <tr>
                    <td><?= e(F::date($t['TR_Debut'], true)) ?></td>
                    <td class="nb"><?= e(F::duree($t['TR_DureeRestaurationMs'])) ?></td>
                    <td class="nb"><strong><?= e(F::duree($t['TR_DureeTotaleMs'])) ?></strong></td>
                    <td><?= $t['TR_CheckDbOk'] ? '<span class="badge badge-ok">OK</span>' : '<span class="badge badge-danger" title="' . e($t['TR_Message']) . '">échec</span>' ?></td>
                    <td class="nb"><?= e(F::nombre($t['TR_NbLignes'])) ?></td>
                    <td><?= e($t['TR_Utilisateur']) ?></td>
                </tr>
            <?php endforeach ?>
            <?php if (!$restaurations): ?><tr><td colspan="6" class="vide">Aucun test de restauration.</td></tr><?php endif ?>
            </tbody>
        </table>
    </section>
</div>

<section class="carte" id="index" style="margin-top:1.2rem">
    <div class="carte-entete">
        <h2>Fragmentation des index</h2>
        <form method="post" action="/admin/maintenance" data-confirmer="Lancer la maintenance (REORGANIZE entre 5 et 30 %, REBUILD au-delà, index de plus de 100 pages) ?">
            <?= $csrf->champ() ?><button class="bouton bouton-plein" type="submit" data-attente="Maintenance…">Maintenance automatique (<?= count($candidats) ?> index concerné<?= count($candidats) > 1 ? 's' : '' ?>)</button>
        </form>
    </div>
    <p class="doux" style="font-size:.8rem;margin-top:0">Seuils usuels : 5–30 % → <code>REORGANIZE</code> (en ligne) ; &gt; 30 % → <code>REBUILD</code> (hors ligne en Express : pas de <code>ONLINE = ON</code>). Sous 100 pages, la fragmentation n'a pas d'effet mesurable.</p>
    <div class="tableau-conteneur tableau-haut" style="max-height:360px"><table>
        <thead><tr><th>Table</th><th>Index</th><th>Type</th><th class="nb">Pages</th><th>Fragmentation</th><th>Action</th><th>Statistiques du</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($fragmentation as $f): $frag = (float) $f['FragmentationPct']; ?>
            <tr>
                <td><?= e($f['TableNom']) ?></td><td class="mono"><?= e($f['IndexNom']) ?></td><td><small><?= e($f['TypeIndex']) ?></small></td>
                <td class="nb"><?= e(F::nombre($f['Pages'])) ?></td>
                <td style="min-width:140px"><div class="jauge <?= $frag >= 30 ? 'jauge-danger' : ($frag >= 5 ? 'jauge-alerte' : '') ?>"><span style="width:<?= e(min(100, $frag)) ?>%"></span></div><small><?= e(F::pct($frag)) ?></small></td>
                <td><?= $f['Action'] === 'AUCUNE' ? '<span class="doux">—</span>' : '<span class="badge badge-' . ($f['Action'] === 'REBUILD' ? 'danger' : 'alerte') . '">' . e($f['Action']) . '</span>' ?></td>
                <td><small><?= e(F::date($f['StatistiquesDu'], true)) ?></small></td>
                <td><form method="post" action="/admin/maintenance" data-confirmer="Reconstruire l'index <?= e($f['IndexNom']) ?> ?">
                    <?= $csrf->champ() ?><input type="hidden" name="table" value="<?= e($f['TableNom']) ?>"><input type="hidden" name="index" value="<?= e($f['IndexNom']) ?>">
                    <button class="bouton bouton-petit" type="submit">REBUILD</button></form></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</section>

<div class="grille grille-2">
    <section class="carte">
        <h2>Volumétrie</h2>
        <table>
            <thead><tr><th>Fichier</th><th>Type</th><th class="nb">Taille</th><th class="nb">Utilisé</th><th class="nb">Croissance</th></tr></thead>
            <tbody>
            <?php foreach ($fichiers as $f): ?>
                <tr><td class="mono"><?= e($f['NomLogique']) ?><small><?= e($f['Chemin']) ?></small></td><td><?= e($f['TypeFichier']) ?></td>
                    <td class="nb"><?= e(F::nombre($f['TailleMo'], 1)) ?> Mo</td><td class="nb"><?= e(F::nombre($f['UtiliseMo'], 1)) ?> Mo</td><td class="nb"><?= e($f['Croissance']) ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
        <dl class="definitions" style="margin-top:.9rem">
            <dt>Journal utilisé</dt><dd><?= e(F::pct($taille['JournalUtilisePct'] ?? 0)) ?> de <?= e(F::nombre($taille['JournalMo'] ?? 0)) ?> Mo</dd>
            <dt>Attente de réutilisation</dt><dd><code><?= e($taille['AttenteJournal'] ?? '') ?></code> <small style="display:inline"><?= ($taille['AttenteJournal'] ?? '') === 'LOG_BACKUP' ? '— le journal attend une sauvegarde LOG' : '' ?></small></dd>
        </dl>
        <h3>Tables les plus volumineuses</h3>
        <table>
            <thead><tr><th>Table</th><th class="nb">Lignes</th><th class="nb">Réservé</th><th class="nb">dont index</th></tr></thead>
            <tbody><?php foreach ($tables as $t): ?><tr><td><?= e($t['SchemaNom'] . '.' . $t['TableNom']) ?></td><td class="nb"><?= e(F::nombre($t['NbLignes'])) ?></td><td class="nb"><?= e(F::nombre($t['ReserveMo'], 1)) ?> Mo</td><td class="nb"><?= e(F::nombre($t['IndexMo'], 1)) ?> Mo</td></tr><?php endforeach ?></tbody>
        </table>
    </section>
    <div class="pile">
        <section class="carte">
            <h2>Croissance (60 jours)</h2>
            <div class="graphique graphique-petit"><canvas data-format="nombre" data-graphique="<?= e(json_encode($graphCroissance)) ?>"></canvas></div>
        </section>
        <section class="carte" id="taches">
            <div class="carte-entete"><h2>Tâches planifiées</h2><small>Express n'a pas de SQL Server Agent</small></div>
            <table>
                <thead><tr><th>Tâche</th><th>Planification</th><th>Dernière exécution</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($taches as $t): $s = $t['TA_Statut']; ?>
                    <tr>
                        <td><span class="statut-point <?= $s === 'OK' ? 'ok' : ($s === 'ECHEC' ? 'danger' : 'alerte') ?>"></span><?= e($t['TA_Libelle']) ?><small title="<?= e($t['TA_Message']) ?>"><?= e(mb_strimwidth((string) $t['TA_Message'], 0, 70, '…')) ?></small></td>
                        <td><small><?= e($t['TA_Planification']) ?></small></td>
                        <td><small><?= e(F::date($t['TA_DerniereExecution'], true)) ?></small></td>
                        <td><form method="post" action="/admin/taches/<?= e($t['TA_Code']) ?>" data-confirmer="Exécuter maintenant : <?= e($t['TA_Libelle']) ?> ?"><?= $csrf->champ() ?><button class="bouton bouton-petit" type="submit" data-attente="…">Lancer</button></form></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
            <p class="doux" style="font-size:.8rem">Exécutées par le conteneur <code>planificateur</code> (<code>bin/sagepilot planificateur</code>). Sous Windows : Planificateur de tâches + <code>sqlcmd</code>, voir le wiki.</p>
        </section>
    </div>
</div>

<section class="carte">
    <div class="carte-entete">
        <h2>Requêtes les plus coûteuses</h2>
        <nav class="onglets" style="margin:0;border:0">
            <?php foreach (['TEMPS' => 'Temps moyen', 'CPU' => 'CPU', 'LECTURES' => 'Lectures', 'TOTAL' => 'Temps cumulé'] as $cle => $lib): ?>
                <a href="/admin?tri=<?= e($cle) ?>#requetes" <?= $tri === $cle ? 'aria-current="page"' : '' ?>><?= e($lib) ?></a>
            <?php endforeach ?>
        </nav>
    </div>
    <p class="doux" style="font-size:.8rem;margin-top:0" id="requetes"><code>sys.dm_exec_query_stats</code> + <code>sys.dm_exec_sql_text</code>, filtré sur SAGE_DEMO. Remis à zéro au redémarrage de l'instance.</p>
    <div class="tableau-conteneur"><table>
        <thead><tr><th class="nb">Moy. (ms)</th><th class="nb">CPU (ms)</th><th class="nb">Lectures</th><th class="nb">Exéc.</th><th>Objet</th><th>Requête</th></tr></thead>
        <tbody>
        <?php foreach ($requetes as $q): ?>
            <tr><td class="nb"><?= e(F::nombre($q['TempsMoyenMs'], 1)) ?></td><td class="nb"><?= e(F::nombre($q['CpuMoyenMs'], 1)) ?></td><td class="nb"><?= e(F::nombre($q['LecturesMoyennes'])) ?></td><td class="nb"><?= e(F::nombre($q['Executions'])) ?></td>
                <td class="mono"><?= e($q['Objet'] ?? 'ad hoc') ?></td><td><code style="white-space:pre-wrap;font-size:.75rem"><?= e(mb_strimwidth(preg_replace('/\s+/', ' ', (string) $q['Requete']) ?? '', 0, 220, '…')) ?></code></td></tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</section>

<section class="carte">
    <h2>Connexions actives sur SAGE_DEMO</h2>
    <table>
        <thead><tr><th>Compte SQL</th><th>Application</th><th>Poste</th><th class="nb">Sessions</th><th>Dernière activité</th></tr></thead>
        <tbody><?php foreach ($sessions as $s): ?><tr><td class="mono"><?= e($s['Login']) ?></td><td><?= e($s['Programme']) ?></td><td><?= e($s['Poste']) ?></td><td class="nb"><?= e($s['NbSessions']) ?></td><td><?= e(F::date($s['DerniereActivite'], true)) ?></td></tr><?php endforeach ?></tbody>
    </table>
    <p class="doux" style="font-size:.8rem">L'application utilise <code>sagepilot_app</code> (EXECUTE seul) et n'ouvre <code>sagepilot_admin</code> que sur cette page : aucun compte n'est <code>sysadmin</code>.</p>
</section>
