<?php /** @var int $statut */ /** @var string $message */ ?>
<section class="carte erreur-page">
    <p class="code-erreur"><?= e($statut) ?></p>
    <h1><?= e($statut === 403 ? 'Accès refusé' : ($statut === 404 ? 'Introuvable' : 'Un problème est survenu')) ?></h1>
    <p><?= e($message) ?></p>
    <p><a class="bouton" href="/">Retour à l'accueil</a></p>
</section>
