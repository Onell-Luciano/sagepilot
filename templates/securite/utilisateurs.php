<?php
use SagePilot\Security\Role;
use SagePilot\Service\Format as F;

?>
<div class="entete-page">
    <div><h1>Utilisateurs et droits</h1><p>Trois profils : Administrateur, Contrôleur de gestion, Magasinier (limité à son dépôt).</p></div>
    <div class="actions"><a class="bouton" href="/securite/droits">Matrice des droits</a><a class="bouton bouton-plein" href="/securite/utilisateurs/nouveau">Nouveau compte</a></div>
</div>
<?php if (is_array($motDePasseTemporaire)): ?>
    <div class="encadre encadre-alerte" style="margin-bottom:1.2rem">
        <strong>Mot de passe provisoire de <code><?= e($motDePasseTemporaire[0]) ?></code> :</strong>
        <code style="font-size:1rem;user-select:all"><?= e($motDePasseTemporaire[1]) ?></code><br>
        <small>Affiché une seule fois, jamais stocké en clair. À transmettre par un canal séparé ; il devra être changé à la première connexion.</small>
    </div>
<?php endif ?>
<section class="kpis">
    <?= $vue->partiel('kpi', ['libelle' => 'Comptes actifs', 'valeur' => (string) ($synthese['ComptesActifs'] ?? 0)]) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Connexions (7 j)', 'valeur' => (string) ($synthese['Connexions7j'] ?? 0)]) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Échecs de connexion (7 j)', 'valeur' => (string) ($synthese['Echecs7j'] ?? 0), 'classe' => ($synthese['Echecs7j'] ?? 0) > 10 ? 'kpi-alerte' : '', 'lien' => '/securite/audit?echecs=1', 'lienTexte' => 'Voir']) ?>
    <?= $vue->partiel('kpi', ['libelle' => 'Comptes verrouillés', 'valeur' => (string) ($synthese['ComptesVerrouilles'] ?? 0), 'classe' => ($synthese['ComptesVerrouilles'] ?? 0) > 0 ? 'kpi-danger' : '']) ?>
</section>
<section class="carte">
    <div class="tableau-conteneur"><table>
        <thead><tr><th>Identifiant</th><th>Nom</th><th>Rôle</th><th>Dépôt</th><th>État</th><th>Dernière connexion</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($utilisateurs as $u):
            $verrouille = $u['UT_VerrouilleJusqua'] && new DateTimeImmutable((string) $u['UT_VerrouilleJusqua']) > new DateTimeImmutable(); ?>
            <tr>
                <td class="mono"><a href="/securite/utilisateurs/<?= e($u['UT_Id']) ?>"><?= e($u['UT_Login']) ?></a></td>
                <td><?= e($u['UT_NomComplet']) ?><small><?= e($u['UT_Email']) ?></small></td>
                <td><?= e(Role::from($u['UT_Role'])->libelle()) ?></td>
                <td><?= e($u['DE_Intitule'] ?? '—') ?></td>
                <td>
                    <?= $u['UT_Actif'] ? '<span class="badge badge-ok">Actif</span>' : '<span class="badge">Désactivé</span>' ?>
                    <?= $verrouille ? '<span class="badge badge-danger">Verrouillé</span>' : '' ?>
                    <?= $u['UT_DoitChangerMdp'] ? '<span class="badge badge-alerte">Mdp provisoire</span>' : '' ?>
                    <?= $u['UT_EchecsConnexion'] > 0 && !$verrouille ? '<small>' . e($u['UT_EchecsConnexion']) . ' échec(s)</small>' : '' ?>
                </td>
                <td><?= e(F::date($u['UT_DerniereConnexion'], true)) ?></td>
                <td class="nb">
                    <?php if ($verrouille): ?>
                        <form class="en-ligne" method="post" action="/securite/utilisateurs/<?= e($u['UT_Id']) ?>/deverrouiller"><?= $csrf->champ() ?><button class="bouton bouton-petit" type="submit">Déverrouiller</button></form>
                    <?php endif ?>
                    <form class="en-ligne" method="post" action="/securite/utilisateurs/<?= e($u['UT_Id']) ?>/mot-de-passe" data-confirmer="Réinitialiser le mot de passe de <?= e($u['UT_Login']) ?> ?"><?= $csrf->champ() ?><button class="bouton bouton-petit" type="submit">Réinit. mdp</button></form>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table></div>
</section>
