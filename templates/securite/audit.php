<?php
use SagePilot\Service\Format as F;

/** @var \SagePilot\Domain\Periode $periode */
$base = $periode->enParametres();
$diff = static function (?string $avant, ?string $apres): array {
    $a = $avant ? (json_decode($avant, true) ?: []) : [];
    $b = $apres ? (json_decode($apres, true) ?: []) : [];
    $lignes = [];
    foreach (array_unique(array_merge(array_keys($a), array_keys($b))) as $cle) {
        $va = $a[$cle] ?? null;
        $vb = $b[$cle] ?? null;
        if ($va !== $vb) {
            $lignes[] = [$cle, $va, $vb];
        }
    }

    return $lignes;
};
?>
<div class="entete-page">
    <div><h1>Audit et traçabilité</h1><p>Qui a fait quoi, quand, depuis où. Deux sources complémentaires.</p></div>
</div>
<nav class="onglets">
    <a href="/securite/audit?<?= e(http_build_query($base + ['vue' => 'journal'])) ?>" <?= $onglet === 'journal' ? 'aria-current="page"' : '' ?>>Journal d'administration (application)</a>
    <a href="/securite/audit?<?= e(http_build_query($base + ['vue' => 'donnees'])) ?>" <?= $onglet === 'donnees' ? 'aria-current="page"' : '' ?>>Modifications de données (triggers SQL)</a>
</nav>

<?php if ($onglet === 'journal'): ?>
<form class="filtres" method="get" action="/securite/audit">
    <input type="hidden" name="vue" value="journal">
    <label>Du <input type="date" name="debut" value="<?= e($base['debut']) ?>"></label>
    <label>au <input type="date" name="fin" value="<?= e($base['fin']) ?>"></label>
    <label>Action <select name="action"><option value="">Toutes</option><?php foreach ($actions as $a): ?><option <?= $filtres['action'] === $a ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach ?></select></label>
    <label>Utilisateur <input type="text" name="login" value="<?= e($filtres['login']) ?>"></label>
    <label class="case"><input type="checkbox" name="echecs" value="1" <?= $filtres['echecs'] ? 'checked' : '' ?>> Échecs seulement</label>
    <button class="bouton" type="submit">Filtrer</button>
</form>
<section class="carte">
    <div class="tableau-conteneur tableau-haut"><table>
        <thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Détails</th><th>IP</th><th>Résultat</th></tr></thead>
        <tbody>
        <?php foreach ($journal as $j): ?>
            <tr><td><?= e(F::date($j['JA_Date'], true)) ?></td><td class="mono"><?= e($j['JA_Login']) ?></td><td><span class="badge"><?= e($j['JA_Action']) ?></span></td>
                <td><?= e($j['JA_Details']) ?></td><td class="mono"><?= e($j['JA_Ip']) ?></td>
                <td><?= $j['JA_Succes'] ? '<span class="badge badge-ok">OK</span>' : '<span class="badge badge-danger">Échec</span>' ?></td></tr>
        <?php endforeach ?>
        <?php if (!$journal): ?><tr><td colspan="6" class="vide">Aucun événement sur la période.</td></tr><?php endif ?>
        </tbody>
    </table></div>
</section>
<?php else: ?>
<form class="filtres" method="get" action="/securite/audit">
    <input type="hidden" name="vue" value="donnees">
    <label>Du <input type="date" name="debut" value="<?= e($base['debut']) ?>"></label>
    <label>au <input type="date" name="fin" value="<?= e($base['fin']) ?>"></label>
    <label>Table <select name="table"><option value="">Toutes</option><?php foreach (['F_ARTICLE', 'F_ARTSTOCK', 'F_COMPTET', 'SP_UTILISATEUR', 'SP_PARAMETRE'] as $t): ?><option <?= $filtres['table'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach ?></select></label>
    <label>Auteur <input type="text" name="auteur" value="<?= e($filtres['auteur']) ?>"></label>
    <button class="bouton" type="submit">Filtrer</button>
</form>
<section class="carte">
    <p class="doux" style="font-size:.82rem;margin-top:0">Alimenté par les triggers <code>trg_Audit_*</code> : une ligne par ligne modifiée, état avant / après en JSON. L'auteur est l'utilisateur applicatif transmis par <code>SESSION_CONTEXT</code> ; le compte SQL réel est aussi conservé. Le hash des mots de passe n'est jamais copié.</p>
    <div class="tableau-conteneur tableau-haut"><table>
        <thead><tr><th>Date</th><th>Auteur</th><th>Table</th><th>Action</th><th>Clé</th><th>Changements</th></tr></thead>
        <tbody>
        <?php foreach ($audit as $a): $changements = $diff($a['AU_Avant'], $a['AU_Apres']); ?>
            <tr><td><?= e(F::date($a['AU_Date'], true)) ?></td><td class="mono"><?= e($a['AU_Utilisateur']) ?><small>via <?= e($a['AU_LoginSql']) ?></small></td>
                <td class="mono"><?= e($a['AU_Table']) ?></td><td><span class="badge badge-<?= $a['AU_Action'] === 'DELETE' ? 'danger' : ($a['AU_Action'] === 'INSERT' ? 'ok' : 'info') ?>"><?= e($a['AU_Action']) ?></span></td>
                <td class="mono"><?= e($a['AU_Cle']) ?></td>
                <td><?php foreach (array_slice($changements, 0, 6) as [$cle, $va, $vb]): ?>
                    <div style="font-size:.8rem"><code><?= e($cle) ?></code> : <span style="color:var(--danger);text-decoration:line-through"><?= $va === null ? '—' : e(is_scalar($va) ? (string) $va : json_encode($va)) ?></span> → <strong><?= $vb === null ? '—' : e(is_scalar($vb) ? (string) $vb : json_encode($vb)) ?></strong></div>
                <?php endforeach ?></td></tr>
        <?php endforeach ?>
        <?php if (!$audit): ?><tr><td colspan="6" class="vide">Aucune modification sur la période. Modifiez un prix d'article ou un seuil de stock pour voir l'audit fonctionner.</td></tr><?php endif ?>
        </tbody>
    </table></div>
</section>
<?php endif ?>
