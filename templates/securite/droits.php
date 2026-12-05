<?php
/** @var array<string, string> $permissions */ /** @var list<\SagePilot\Security\Role> $roles */
$libelles = [
    'dashboard.voir' => 'Tableau de bord financier', 'analyses.voir' => 'Analyses (ABC, rotation, fournisseurs)',
    'stock.voir' => 'Consulter le stock', 'stock.seuils' => 'Modifier les seuils mini / maxi',
    'articles.voir' => 'Consulter les articles', 'articles.modifier' => 'Modifier prix et articles',
    'rapports.voir' => 'Consulter les rapports', 'rapports.generer' => 'Générer / envoyer un rapport CFO',
    'admin.sante' => 'Santé de la base', 'admin.sauvegarde' => 'Sauvegarder / tester une restauration', 'admin.maintenance' => 'Maintenance des index',
    'securite.utilisateurs' => 'Gérer les comptes', 'securite.audit' => 'Consulter l\'audit',
    'tickets.voir' => 'Voir ses tickets', 'tickets.creer' => 'Signaler une anomalie', 'tickets.traiter' => 'Traiter tous les tickets (support)',
    'wiki.voir' => 'Lire le wiki', 'wiki.editer' => 'Modifier le wiki', 'profil' => 'Gérer son mot de passe',
];
?>
<div class="entete-page">
    <div><h1>Matrice des droits</h1><p>Défense en profondeur : les droits applicatifs (RBAC) et les droits SQL sont indépendants.</p></div>
    <a class="bouton" href="/securite/utilisateurs">← Utilisateurs</a>
</div>
<div class="grille grille-2-1">
    <section class="carte">
        <h2>Couche application : RBAC</h2>
        <table class="matrice">
            <thead><tr><th>Permission</th><?php foreach ($roles as $r): ?><th><?= e($r->libelle()) ?></th><?php endforeach ?></tr></thead>
            <tbody>
            <?php foreach ($permissions as $p): ?>
                <tr><td><?= e($libelles[$p] ?? $p) ?><small class="mono"><?= e($p) ?></small></td>
                    <?php foreach ($roles as $r): ?><td><?= in_array('*', $rbac->permissionsDe($r), true) || in_array($p, $rbac->permissionsDe($r), true) ? '<span class="coche">✓</span>' : '<span class="doux">—</span>' ?></td><?php endforeach ?></tr>
            <?php endforeach ?>
            </tbody>
        </table>
        <p class="doux" style="font-size:.82rem">En plus : un magasinier est limité à son dépôt côté serveur, quel que soit le paramètre envoyé par le navigateur, et un utilisateur ne voit que ses propres tickets.</p>
    </section>
    <div class="pile">
        <section class="carte">
            <h2>Couche base : comptes SQL</h2>
            <table>
                <thead><tr><th>Compte</th><th>Droits</th></tr></thead>
                <tbody>
                    <tr><td class="mono">sagepilot_app</td><td><code>EXECUTE</code> sur <code>dbo</code>, <code>DENY SELECT/INSERT/UPDATE/DELETE</code> : aucune lecture directe des tables</td></tr>
                    <tr><td class="mono">sagepilot_admin</td><td>idem + <code>EXECUTE</code> sur <code>adm</code> (administration), ouvert seulement par le module Admin</td></tr>
                    <tr><td class="mono">sagepilot_bi</td><td><code>SELECT</code> sur le schéma <code>bi</code> (vues Power BI) uniquement</td></tr>
                    <tr><td class="mono">cert_SagePilotAdmin</td><td>certificat qui signe les procédures <code>adm</code> : BACKUP, RESTORE, DMV. Seul le code signé porte ces droits.</td></tr>
                </tbody>
            </table>
        </section>
        <section class="carte encadre">
            <h2>Pourquoi deux couches ?</h2>
            <p style="font-size:.88rem;margin:0">Si une page avait une faille (injection SQL…), l'attaquant n'obtiendrait que les droits du compte <code>sagepilot_app</code> : exécuter des procédures prévues, sans lire une table, sans sauvegarder ni restaurer. Aucun compte n'est <code>sysadmin</code>.</p>
        </section>
    </div>
</div>
