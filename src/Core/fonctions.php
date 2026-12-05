<?php

declare(strict_types=1);

/** Échappement HTML : obligatoire pour toute valeur affichée dans un gabarit. */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
