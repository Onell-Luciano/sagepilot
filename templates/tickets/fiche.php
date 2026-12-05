<?php
use SagePilot\Domain\CategorieTicket;
use SagePilot\Service\Format as F;

/** @var array<string, mixed> $ticket */ /** @var \SagePilot\Domain\StatutTicket $statut */
$resolutionH = $ticket['TK_Resolution'] ? (strtotime((string) $ticket['TK_Resolution']) - strtotime((string) $ticket['TK_Creation'])) / 3600 : null;
$cible = [1 => 4, 2 => 24, 3 => 72][(int) $ticket['TK_Priorite']];
?>
<div class="entete-page">
    <div>
        <h1><span class="mono"><?= e($ticket['TK_Numero']) ?></span> — <?= e($ticket['TK_Titre']) ?></h1>
        <p><span class="badge badge-<?= e($ticket['TK_Statut']) ?>"><?= e($statut->libelle()) ?></span>
           <span class="badge badge-P<?= e($ticket['TK_Priorite']) ?>">P<?= e($ticket['TK_Priorite']) ?></span>
           <?= e(CategorieTicket::from($ticket['TK_Categorie'])->libelle()) ?> · <?= e($ticket['DE_Intitule']) ?> · ouvert par <?= e($ticket['Demandeur']) ?> le <?= e(F::date($ticket['TK_Creation'], true)) ?></p>
    </div>
    <a class="bouton" href="/tickets">← Helpdesk</a>
</div>
<div class="grille grille-2-1">
    <div class="pile">
        <section class="carte"><h2>Description</h2><p class="texte-pre" style="margin:0"><?= e($ticket['TK_Description']) ?></p></section>
        <?php if ($ticket['TK_Diagnostic']): ?>
            <section class="carte commentaire"><h2>Diagnostic et solution</h2><p class="texte-pre" style="margin:0"><?= e($ticket['TK_Diagnostic']) ?></p></section>
        <?php endif ?>
        <section class="carte">
            <h2>Échanges</h2>
            <ol class="fil">
                <?php foreach ($commentaires as $c): ?>
                    <li class="<?= $c['TC_Interne'] ? 'interne' : '' ?>">
                        <div class="meta"><strong><?= e($c['UT_NomComplet']) ?></strong> · <?= e(F::date($c['TC_Date'], true)) ?><?= $c['TC_Interne'] ? ' · note interne (support)' : '' ?></div>
                        <div class="texte-pre"><?= e($c['TC_Texte']) ?></div>
                    </li>
                <?php endforeach ?>
                <?php if (!$commentaires): ?><li class="doux">Pas encore d'échange.</li><?php endif ?>
            </ol>
            <form method="post" action="/tickets/<?= e($ticket['TK_Id']) ?>/commentaire" class="formulaire" style="margin-top:1rem;max-width:none">
                <?= $csrf->champ() ?>
                <textarea name="texte" required placeholder="Ajouter une information, une question, une réponse…"></textarea>
                <div class="actions">
                    <button class="bouton" type="submit">Commenter</button>
                    <?php if ($support): ?><label class="doux" style="font-size:.85rem"><input type="checkbox" name="interne" value="1"> Note interne (invisible du demandeur)</label><?php endif ?>
                </div>
            </form>
        </section>
    </div>
    <div class="pile">
        <section class="carte">
            <h2>Suivi</h2>
            <dl class="definitions">
                <dt>Créé</dt><dd><?= e(F::date($ticket['TK_Creation'], true)) ?></dd>
                <dt>Pris en charge</dt><dd><?= e(F::date($ticket['TK_PriseEnCharge'], true)) ?></dd>
                <dt>Résolu</dt><dd><?= e(F::date($ticket['TK_Resolution'], true)) ?></dd>
                <dt>Délai</dt><dd><?= $resolutionH === null ? '—' : e(F::heures($resolutionH)) . ($resolutionH <= $cible ? ' <span class="badge badge-ok">dans la cible</span>' : ' <span class="badge badge-danger">hors cible</span>') ?></dd>
                <dt>Cible P<?= e($ticket['TK_Priorite']) ?></dt><dd><?= e($cible) ?> h</dd>
                <dt>Assigné à</dt><dd><?= e($ticket['Assigne'] ?? '—') ?></dd>
            </dl>
        </section>
        <?php if ($support): ?>
        <section class="carte">
            <h2>Traiter</h2>
            <form method="post" action="/tickets/<?= e($ticket['TK_Id']) ?>/statut" class="formulaire">
                <?= $csrf->champ() ?>
                <label class="champ">Nouveau statut
                    <select name="statut">
                        <?php foreach ($statut->transitions() as $s): ?><option value="<?= e($s->value) ?>"><?= e($s->libelle()) ?></option><?php endforeach ?>
                    </select></label>
                <label class="champ">Assigné à
                    <select name="assigne"><?php foreach ($equipe as $m): ?><option value="<?= e($m['UT_Id']) ?>" <?= (int) ($ticket['TK_Assigne'] ?? $utilisateur->id) === (int) $m['UT_Id'] ? 'selected' : '' ?>><?= e($m['UT_NomComplet']) ?></option><?php endforeach ?></select></label>
                <label class="champ">Diagnostic / solution <span class="aide">obligatoire pour résoudre</span>
                    <textarea name="diagnostic"><?= e($ticket['TK_Diagnostic']) ?></textarea></label>
                <div><button class="bouton bouton-plein" type="submit">Mettre à jour</button></div>
            </form>
        </section>
        <?php endif ?>
    </div>
</div>
