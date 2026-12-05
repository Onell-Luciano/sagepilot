<?php
use SagePilot\Service\Format as F;

$pages = max(1, (int) ceil($total / 25));
$qs = static fn (int $p) => http_build_query(array_filter(['q' => $recherche, 'famille' => $famille, 'sommeil' => $sommeil ? '1' : null, 'page' => $p]));
?>
<div class="entete-page">
    <div><h1>Articles</h1><p><?= e($total) ?> article(s) · <code>F_ARTICLE</code>, pagination côté serveur (OFFSET / FETCH)</p></div>
</div>
<form class="filtres" method="get" action="/articles">
    <label>Recherche <input type="search" name="q" value="<?= e($recherche) ?>" placeholder="Référence ou désignation"></label>
    <label>Famille <select name="famille"><option value="">Toutes</option>
        <?php foreach ($familles as $code => $lib): ?><option value="<?= e($code) ?>" <?= $famille === $code ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach ?>
    </select></label>
    <label class="case"><input type="checkbox" name="sommeil" value="1" <?= $sommeil ? 'checked' : '' ?>> Inclure les articles en sommeil</label>
    <button class="bouton" type="submit">Filtrer</button>
</form>
<section class="carte">
    <div class="tableau-conteneur"><table>
        <thead><tr><th>Référence</th><th>Désignation</th><th>Famille</th><?php if ($voirPrix): ?><th class="nb">Prix achat</th><th class="nb">Prix vente</th><th class="nb">Marge cat.</th><?php endif ?><th class="nb">Stock total</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($lignes as $a): ?>
            <tr>
                <td class="mono"><a href="/articles/<?= e(rawurlencode($a['AR_Ref'])) ?>"><?= e($a['AR_Ref']) ?></a></td>
                <td><?= e($a['AR_Design']) ?></td>
                <td><?= e($a['FA_Intitule']) ?></td>
                <?php if ($voirPrix): ?>
                    <td class="nb"><?= e(F::montant($a['AR_PrixAch'])) ?></td>
                    <td class="nb"><?= e(F::montant($a['AR_PrixVen'])) ?></td>
                    <td class="nb"><?= e(F::pct($a['Taux_Marge_Catalogue'])) ?></td>
                <?php endif ?>
                <td class="nb"><?= e(F::nombre($a['QteSto'])) ?></td>
                <td><?= $a['AR_Sommeil'] ? '<span class="badge">En sommeil</span>' : '' ?></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$lignes): ?><tr><td colspan="8" class="vide">Aucun article.</td></tr><?php endif ?>
        </tbody>
    </table></div>
    <div class="pagination">
        <?php if ($page > 1): ?><a class="bouton bouton-petit" href="/articles?<?= e($qs($page - 1)) ?>">← Précédent</a><?php endif ?>
        <span>Page <?= e($page) ?> / <?= e($pages) ?></span>
        <?php if ($page < $pages): ?><a class="bouton bouton-petit" href="/articles?<?= e($qs($page + 1)) ?>">Suivant →</a><?php endif ?>
    </div>
</section>
