<?php
use SagePilot\Security\Permission as P;
use SagePilot\Service\Format as F;

?>
<div class="entete-page">
    <div>
        <h1>Éditions pilotées</h1>
        <p>Rapport mensuel CFO : généré automatiquement le 1er du mois à 07:00 par le planificateur, archivé et envoyé par e-mail.</p>
    </div>
</div>
<div class="grille grille-2-1">
    <section class="carte">
        <h2>Rapports générés</h2>
        <div class="tableau-conteneur"><table>
            <thead><tr><th>Période</th><th>Généré le</th><th>Origine</th><th>Envoi</th><th>Par</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rapports as $r): ?>
                <tr>
                    <td><strong><?= e(F::moisLong(new DateTimeImmutable($r['RP_Periode'] . '-01'))) ?></strong></td>
                    <td><?= e(F::date($r['RP_GenereLe'], true)) ?></td>
                    <td><span class="badge <?= $r['RP_Origine'] === 'PLANIFIEE' ? 'badge-info' : '' ?>"><?= $r['RP_Origine'] === 'PLANIFIEE' ? 'Automatique' : 'Manuel' ?></span></td>
                    <td><?= $r['RP_Envoye'] ? '<span class="badge badge-ok">Envoyé</span><small>' . e($r['RP_Destinataires']) . '</small>' : '<span class="doux">—</span>' ?></td>
                    <td><?= e($r['RP_Utilisateur']) ?></td>
                    <td class="nb"><a class="bouton bouton-petit" href="/rapports/<?= e($r['RP_Id']) ?>/pdf?voir=1" target="_blank" rel="noopener">Ouvrir</a>
                        <a class="bouton bouton-petit" href="/rapports/<?= e($r['RP_Id']) ?>/pdf">PDF</a></td>
                </tr>
            <?php endforeach ?>
            <?php if (!$rapports): ?><tr><td colspan="6" class="vide">Aucun rapport pour l'instant.</td></tr><?php endif ?>
            </tbody>
        </table></div>
    </section>
    <div class="pile">
        <?php if ($rbac->peut($utilisateur, P::RAPPORTS_GENERER)): ?>
        <section class="carte">
            <h2>Générer un rapport CFO</h2>
            <form method="post" action="/rapports/cfo" class="formulaire">
                <?= $csrf->champ() ?>
                <label class="champ">Mois <input type="month" name="mois" value="<?= e($moisDefaut) ?>" max="<?= e(date('Y-m')) ?>" required></label>
                <label class="champ" style="flex-direction:row;align-items:center;gap:.5rem"><input type="checkbox" name="envoyer" value="1"> Envoyer par e-mail</label>
                <label class="champ">Destinataires <input type="text" name="destinataires" placeholder="<?= e($destinataires) ?>">
                    <span class="aide">Vide = destinataires paramétrés (<?= e($destinataires) ?>). En démonstration, les e-mails arrivent dans Mailpit : http://localhost:8025</span></label>
                <div class="actions">
                    <button class="bouton bouton-plein" type="submit" data-attente="Génération…">Générer le PDF</button>
                    <a class="bouton" href="/rapports/apercu?mois=<?= e($moisDefaut) ?>">Aperçu à l'écran</a>
                </div>
            </form>
        </section>
        <?php endif ?>
        <section class="carte encadre">
            <h2>Contenu du rapport</h2>
            <ul style="margin:0;padding-left:1.1rem;font-size:.88rem">
                <li>KPI du mois vs M-1 et vs le même mois N-1</li>
                <li>Commentaire de gestion rédigé automatiquement</li>
                <li>Évolution du CA sur 13 mois glissants</li>
                <li>Familles (écarts vs M-1), dépôts, top clients et concentration</li>
                <li>Analyse ABC 12 mois, couverture du stock, articles à réapprovisionner</li>
                <li>Fournisseurs les moins ponctuels</li>
            </ul>
        </section>
    </div>
</div>
