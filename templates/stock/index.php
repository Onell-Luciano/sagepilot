<?php
use SagePilot\Service\Format as F;

/** @var \SagePilot\Core\View $vue */ /** @var \SagePilot\Domain\Utilisateur $utilisateur */
$badge = ['Rupture' => 'danger', 'Sous le minimum' => 'alerte', 'Surstock' => 'info', 'Normal' => 'ok'];
$valeur = array_sum(array_column($lignes, 'AS_MontSto'));
$extra = '<label>Statut <select name="filtre">'
    . '<option value="TOUS"' . ($filtre === 'TOUS' ? ' selected' : '') . '>Tous</option>'
    . '<option value="ALERTES"' . ($filtre === 'ALERTES' ? ' selected' : '') . '>Ruptures et sous le mini</option>'
    . '<option value="SURSTOCK"' . ($filtre === 'SURSTOCK' ? ' selected' : '') . '>Surstock</option></select></label>'
    . '<label>Recherche <input type="search" name="q" value="' . e($recherche ?? '') . '" placeholder="Référence ou désignation"></label>';
?>
<div class="entete-page">
    <div>
        <h1>État du stock</h1>
        <p><?= count($lignes) ?> ligne(s) · valeur <?= e(F::montant($valeur)) ?>
            <?php if ($utilisateur->role === \SagePilot\Security\Role::Magasinier): ?> · périmètre limité à votre dépôt : <strong><?= e($utilisateur->depotLibelle) ?></strong><?php endif ?></p>
    </div>
</div>
<?= $vue->partiel('filtres', ['action' => '/stock', 'depot' => $depot, 'listeDepots' => $listeDepots, 'extra' => $extra]) ?>

<section class="carte">
    <div class="tableau-conteneur"><table>
        <thead><tr><th>Article</th><th>Dépôt</th><th class="nb">En stock</th><th class="nb">Mini</th><th class="nb">Maxi</th><th class="nb">Valeur</th><th>Statut</th><th class="nb">À commander</th><?php if ($peutModifier): ?><th></th><?php endif ?></tr></thead>
        <tbody>
        <?php foreach ($lignes as $i => $l): ?>
            <tr>
                <td><a href="/articles/<?= e(rawurlencode($l['AR_Ref'])) ?>"><?= e($l['AR_Design']) ?></a><small><?= e($l['AR_Ref']) ?> · <?= e($l['FA_Intitule']) ?></small></td>
                <td><?= e($l['DE_Intitule']) ?></td>
                <td class="nb"><?= e(F::nombre($l['AS_QteSto'])) ?></td>
                <td class="nb"><?= e(F::nombre($l['AS_QteMini'])) ?></td>
                <td class="nb"><?= e(F::nombre($l['AS_QteMaxi'])) ?></td>
                <td class="nb"><?= e(F::montant($l['AS_MontSto'])) ?></td>
                <td><span class="badge badge-<?= e($badge[$l['Statut']] ?? '') ?>"><?= e($l['Statut']) ?></span></td>
                <td class="nb"><?= $l['QteACommander'] > 0 ? e(F::nombre($l['QteACommander'])) : '—' ?></td>
                <?php if ($peutModifier): ?>
                <td>
                    <?php if ($rbac->peutAgirSurDepot($utilisateur, (int) $l['DE_No'])): ?>
                        <button type="button" class="bouton bouton-petit" data-ouvrir="seuils-<?= $i ?>">Seuils</button>
                        <form id="seuils-<?= $i ?>" hidden method="post" action="/stock/seuils" style="margin-top:.4rem;display:flex;gap:.3rem;align-items:center">
                            <?= $csrf->champ() ?>
                            <input type="hidden" name="ref" value="<?= e($l['AR_Ref']) ?>">
                            <input type="hidden" name="depot" value="<?= e($l['DE_No']) ?>">
                            <input type="hidden" name="retour_depot" value="<?= e($depot) ?>"><input type="hidden" name="retour_filtre" value="<?= e($filtre) ?>"><input type="hidden" name="retour_q" value="<?= e($recherche) ?>">
                            <input type="number" name="mini" value="<?= e((float) $l['AS_QteMini']) ?>" min="0" step="1" style="width:5rem" aria-label="Mini">
                            <input type="number" name="maxi" value="<?= e((float) $l['AS_QteMaxi']) ?>" min="0" step="1" style="width:5rem" aria-label="Maxi">
                            <button class="bouton bouton-plein bouton-petit" type="submit">OK</button>
                        </form>
                    <?php endif ?>
                </td>
                <?php endif ?>
            </tr>
        <?php endforeach ?>
        <?php if (!$lignes): ?><tr><td colspan="9" class="vide">Aucune ligne.</td></tr><?php endif ?>
        </tbody>
    </table></div>
</section>
