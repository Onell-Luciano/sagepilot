<?php /** @var list<string> $erreurs */ /** @var \SagePilot\Domain\Utilisateur $utilisateur */ ?>
<div class="entete-page">
    <div>
        <h1>Changer mon mot de passe</h1>
        <?php if ($utilisateur->doitChangerMotDePasse): ?>
            <p>Mot de passe provisoire : choisissez votre propre mot de passe pour continuer.</p>
        <?php endif ?>
    </div>
</div>
<section class="carte">
    <form method="post" action="/mot-de-passe" class="formulaire">
        <?= $csrf->champ() ?>
        <?php if ($erreurs): ?><div class="erreurs"><ul><?php foreach ($erreurs as $er): ?><li><?= e($er) ?></li><?php endforeach ?></ul></div><?php endif ?>
        <label class="champ">Mot de passe actuel <input type="password" name="actuel" required autocomplete="current-password"></label>
        <label class="champ">Nouveau mot de passe
            <input type="password" name="nouveau" required minlength="12" autocomplete="new-password">
            <span class="aide">12 caractères minimum, au moins 3 types parmi minuscules, majuscules, chiffres et symboles, sans votre identifiant.</span>
        </label>
        <label class="champ">Confirmation <input type="password" name="confirmation" required autocomplete="new-password"></label>
        <div><button class="bouton bouton-plein" type="submit">Enregistrer</button></div>
    </form>
</section>
