<?php
use SagePilot\Service\Format as F;

/** @var \SagePilot\Domain\Periode $periode */
?>
<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;color:#111827;max-width:620px">
    <div style="border-bottom:3px solid #0f766e;padding-bottom:8px;margin-bottom:14px">
        <strong style="font-size:18px;color:#0b1f2a">Rapport mensuel CFO — <?= e(F::moisLong($periode->debut)) ?></strong>
    </div>
    <p>Bonjour,</p>
    <p>Voici la synthèse du mois. Le rapport complet est joint au format PDF.</p>
    <table cellpadding="6" style="border-collapse:collapse;width:100%;margin:10px 0">
        <tr style="background:#f0fdfa"><td>Chiffre d'affaires HT</td><td align="right"><strong><?= e(F::montant($kpi['CA_HT'])) ?></strong></td></tr>
        <tr><td>Marge brute</td><td align="right"><?= e(F::montant($kpi['Marge_HT'])) ?> (<?= e(F::pct($kpi['Taux_Marge'])) ?>)</td></tr>
        <tr style="background:#f0fdfa"><td>Évolution vs même mois N-1</td><td align="right"><?= e(F::pct($kpi['Evolution_CA'], true)) ?></td></tr>
        <tr><td>Factures</td><td align="right"><?= e(F::nombre($kpi['NbFactures'])) ?></td></tr>
    </table>
    <p><strong>Commentaire de gestion</strong></p>
    <ul><?php foreach ($commentaire as $c): ?><li><?= e($c) ?></li><?php endforeach ?></ul>
    <p style="color:#6b7280;font-size:12px">Message envoyé automatiquement par SagePilot (planificateur). Données fictives de démonstration.</p>
</div>
