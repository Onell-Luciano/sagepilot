<?php
/** @var string $action */ /** @var ?\SagePilot\Domain\Periode $periode */ /** @var ?int $depot */
/** @var array<int, string> $listeDepots */ /** @var ?\SagePilot\Domain\Utilisateur $utilisateur */
$avecPeriode = isset($periode);
$depotImpose = $utilisateur?->role === \SagePilot\Security\Role::Magasinier;
?>
<form class="filtres" method="get" action="<?= e($action) ?>">
    <?php foreach (($caches ?? []) as $nom => $valeur): ?>
        <input type="hidden" name="<?= e($nom) ?>" value="<?= e($valeur) ?>">
    <?php endforeach ?>
    <?php if ($avecPeriode): ?>
        <label>Du <input type="date" name="debut" value="<?= e($periode->debut->format('Y-m-d')) ?>"></label>
        <label>au <input type="date" name="fin" value="<?= e($periode->fin->format('Y-m-d')) ?>"></label>
    <?php endif ?>
    <?php if (isset($listeDepots)): ?>
        <label>Dépôt
            <select name="depot" <?= $depotImpose ? 'disabled' : '' ?>>
                <option value="">Tous les dépôts</option>
                <?php foreach ($listeDepots as $no => $libelle): ?>
                    <option value="<?= e($no) ?>" <?= ($depot ?? null) === $no ? 'selected' : '' ?>><?= e($libelle) ?></option>
                <?php endforeach ?>
            </select>
        </label>
    <?php endif ?>
    <?= $extra ?? '' ?>
    <button class="bouton" type="submit">Appliquer</button>
</form>
