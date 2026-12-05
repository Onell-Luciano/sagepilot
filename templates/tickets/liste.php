<?php
use SagePilot\Domain\CategorieTicket;
use SagePilot\Domain\StatutTicket;
use SagePilot\Service\Format as F;

$statuts = ['ACTIFS' => 'Ouverts et en cours', 'OUVERT' => 'Ouverts', 'EN_COURS' => 'En cours', 'RESOLU' => 'Résolus', 'CLOS' => 'Clos', 'TOUS' => 'Tous'];
?>
<div class="entete-page">
    <div><h1>Helpdesk</h1><p><?= $support ? 'Tous les sites · cibles de résolution : P1 4 h, P2 24 h, P3 72 h' : 'Vos demandes au support informatique' ?></p></div>
    <a class="bouton bouton-plein" href="/tickets/nouveau">Signaler une anomalie</a>
</div>
<?php if ($support): ?>
<section class="kpis">
    <?= $vue->partiel('kpi', ['libelle' => 'Ouverts', 'valeur' => (string) ($kpi['Ouverts'] ?? 0), 'classe' => ($kpi['Ouverts'] ?? 0) > 0 ? 'kpi-alerte' : '']) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'En cours', 'valeur' => (string) ($kpi['EnCours'] ?? 0)]) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Délai moyen de résolution', 'valeur' => F::heures($kpi['DelaiResolutionH'] ?? null), 'detail' => 'Prise en charge : ' . F::heures($kpi['DelaiPriseEnChargeH'] ?? null) . ' · ' . ($kpi['ResolusPeriode'] ?? 0) . ' tickets sur 90 j']) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Résolus dans les cibles', 'valeur' => F::pct($kpi['PctDansLesCibles'] ?? null), 'classe' => (float) ($kpi['PctDansLesCibles'] ?? 0) >= 80 ? 'kpi-ok' : 'kpi-alerte']) ?>
</section>
<?php endif ?>

<form class="filtres" method="get" action="/tickets">
    <label>Statut <select name="statut"><?php foreach ($statuts as $code => $lib): ?><option value="<?= e($code) ?>" <?= $statut === $code ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach ?></select></label>
    <label>Catégorie <select name="categorie"><option value="">Toutes</option><?php foreach (CategorieTicket::cases() as $c): ?><option value="<?= e($c->value) ?>" <?= $categorie === $c->value ? 'selected' : '' ?>><?= e($c->libelle()) ?></option><?php endforeach ?></select></label>
    <?php if ($support): ?>
        <label>Site <select name="depot"><option value="">Tous</option><?php foreach ($listeDepots as $no => $lib): ?><option value="<?= e($no) ?>" <?= $depot === $no ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach ?></select></label>
    <?php endif ?>
    <button class="bouton" type="submit">Filtrer</button>
</form>

<div class="grille <?= $support ? 'grille-2-1' : '' ?>">
    <section class="carte">
        <div class="tableau-conteneur"><table>
            <thead><tr><th>Ticket</th><th>Objet</th><th>Site</th><th>Priorité</th><th>Statut</th><th>Assigné</th><th class="nb">Âge / délai</th></tr></thead>
            <tbody>
            <?php foreach ($tickets as $t): $depasse = (float) $t['AgeHeures'] > (float) $t['CibleHeures']; ?>
                <tr>
                    <td class="mono"><a href="/tickets/<?= e($t['TK_Id']) ?>"><?= e($t['TK_Numero']) ?></a></td>
                    <td><a href="/tickets/<?= e($t['TK_Id']) ?>"><?= e($t['TK_Titre']) ?></a><small><?= e(CategorieTicket::from($t['TK_Categorie'])->libelle()) ?> · <?= e($t['Demandeur']) ?></small></td>
                    <td><?= e($t['DE_Intitule']) ?></td>
                    <td><span class="badge badge-P<?= e($t['TK_Priorite']) ?>">P<?= e($t['TK_Priorite']) ?></span></td>
                    <td><span class="badge badge-<?= e($t['TK_Statut']) ?>"><?= e(StatutTicket::from($t['TK_Statut'])->libelle()) ?></span></td>
                    <td><?= e($t['Assigne'] ?? '—') ?></td>
                    <td class="nb" style="color:<?= $depasse ? 'var(--danger)' : 'inherit' ?>" title="Cible <?= e($t['CibleHeures']) ?> h"><?= e(F::heures($t['AgeHeures'])) ?></td>
                </tr>
            <?php endforeach ?>
            <?php if (!$tickets): ?><tr><td colspan="7" class="vide">Aucun ticket.</td></tr><?php endif ?>
            </tbody>
        </table></div>
    </section>
    <?php if ($support): ?>
    <div class="pile">
        <section class="carte"><h2>Par catégorie (90 j)</h2>
            <table><thead><tr><th>Catégorie</th><th class="nb">Tickets</th><th class="nb">Délai moyen</th></tr></thead><tbody>
            <?php foreach ($parCategorie as $c): ?><tr><td><?= e(CategorieTicket::tryFrom($c['Libelle'])?->libelle() ?? $c['Libelle']) ?></td><td class="nb"><?= e($c['NbTickets']) ?></td><td class="nb"><?= e(F::heures($c['DelaiResolutionH'])) ?></td></tr><?php endforeach ?>
            </tbody></table></section>
        <section class="carte"><h2>Par site (90 j)</h2>
            <table><thead><tr><th>Site</th><th class="nb">Tickets</th><th class="nb">Délai moyen</th></tr></thead><tbody>
            <?php foreach ($parSite as $c): ?><tr><td><?= e($c['Libelle']) ?></td><td class="nb"><?= e($c['NbTickets']) ?></td><td class="nb"><?= e(F::heures($c['DelaiResolutionH'])) ?></td></tr><?php endforeach ?>
            </tbody></table></section>
    </div>
    <?php endif ?>
</div>
