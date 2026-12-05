<?php

declare(strict_types=1);

namespace SagePilot\Core;

/** Lecture de la configuration depuis l'environnement (fichier .env chargé par Docker). */
final class Config
{
    /** @param array<string, string> $valeurs */
    public function __construct(private readonly array $valeurs)
    {
    }

    public static function depuisEnvironnement(): self
    {
        $valeurs = getenv();

        return new self(is_array($valeurs) ? $valeurs : []);
    }

    public function get(string $cle, string $defaut = ''): string
    {
        $valeur = $this->valeurs[$cle] ?? '';

        return $valeur === '' ? $defaut : $valeur;
    }

    public function int(string $cle, int $defaut): int
    {
        $valeur = filter_var($this->get($cle), FILTER_VALIDATE_INT);

        return $valeur === false ? $defaut : $valeur;
    }

    public function estDemo(): bool
    {
        return $this->get('APP_ENV', 'demo') === 'demo';
    }
}
