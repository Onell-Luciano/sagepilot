<?php
/** @var ?array<string, mixed> $existant */ /** @var array<string, mixed> $saisie */
$v = static fn (string $cle, $defaut = '') => $saisie[$cle] ?? $defaut;
$action = $existant ? '/securite/utilisateurs/' . $existant['UT_Id'] : '/securite/utilisateurs';
?>
<div class="entete-page">
    <div><h1><?= $existant ? 'Compte ' . e($existant['UT_Login']) : 'Nouveau compte' ?></h1>
        <p><?= $existant ? 'Les modifications de rôle et de dépôt sont tracées dans l\'audit.' : 'Un mot de passe provisoire aléatoire sera généré et affiché une seule fois.' ?></p></div>
    <a class="bouton" href="/securite/utilisateurs">← Utilisateurs</a>
</div>
<section class="carte">
    <form method="post" action="<?= e($action) ?>" class="formulaire">
        <?= $csrf->champ() ?>
        <?php if ($erreurs): ?><div class="erreurs"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach ?></ul></div><?php endif ?>
        <div class="ligne-champs">
            <label class="champ">Identifiant
                <input type="text" name="login" value="<?= e($v('UT_Login')) ?>" <?= $existant ? 'disabled' : 'required' ?> pattern="[a-z][a-z0-9.\-]{2,49}" maxlength="50">
                <span class="aide">ex. mag.toliara — non modifiable ensuite</span>
            </label>
            <label class="champ">Nom complet <input type="text" name="nom" value="<?= e($v('UT_NomComplet')) ?>" required maxlength="100"></label>
        </div>
        <label class="champ">E-mail <input type="email" name="email" value="<?= e($v('UT_Email')) ?>" required maxlength="150"></label>
        <div class="ligne-champs">
            <label class="champ">Rôle
                <select name="role" required>
                    <option value="">— Choisir —</option>
                    <?php foreach ($roles as $role): ?><option value="<?= e($role->value) ?>" <?= $v('UT_Role') === $role->value ? 'selected' : '' ?>><?= e($role->libelle()) ?></option><?php endforeach ?>
                </select>
            </label>
            <label class="champ" data-depot-magasinier>Dépôt (magasinier)
                <select name="depot">
                    <option value="">—</option>
                    <?php foreach ($listeDepots as $no => $lib): ?><option value="<?= e($no) ?>" <?= (int) $v('DE_No', 0) === $no ? 'selected' : '' ?>><?= e($lib) ?></option><?php endforeach ?>
                </select>
                <span class="aide">Le magasinier ne voit et ne modifie que ce dépôt.</span>
            </label>
        </div>
        <?php if ($existant): ?>
            <label class="champ" style="flex-direction:row;align-items:center;gap:.5rem">
                <input type="hidden" name="actif" value="0"><input type="checkbox" name="actif" value="1" <?= $v('UT_Actif', true) ? 'checked' : '' ?>> Compte actif
            </label>
        <?php endif ?>
        <div><button class="bouton bouton-plein" type="submit"><?= $existant ? 'Enregistrer' : 'Créer le compte' ?></button></div>
    </form>
</section>
