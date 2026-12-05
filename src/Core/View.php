<?php

declare(strict_types=1);

namespace SagePilot\Core;

/**
 * Gabarits PHP natifs. Chaque valeur affichée passe par e().
 * Les variables globales (utilisateur, rbac, csrf, flashs…) sont injectées
 * par l'application dans toutes les vues.
 */
final class View
{
    /** @var array<string, mixed> */
    private array $globales = [];

    public function __construct(private readonly string $dossier)
    {
    }

    public function partager(string $cle, mixed $valeur): void
    {
        $this->globales[$cle] = $valeur;
    }

    /** @param array<string, mixed> $donnees */
    public function rendre(string $gabarit, array $donnees = [], ?string $miseEnPage = 'mise-en-page'): string
    {
        $donnees += $this->globales;
        $contenu = $this->inclure($gabarit, $donnees);

        return $miseEnPage === null ? $contenu : $this->inclure($miseEnPage, ['contenu' => $contenu] + $donnees);
    }

    /** @param array<string, mixed> $donnees */
    public function partiel(string $gabarit, array $donnees = []): string
    {
        return $this->inclure('partiels/' . $gabarit, $donnees + $this->globales);
    }

    /** @param array<string, mixed> $__donnees */
    private function inclure(string $__gabarit, array $__donnees): string
    {
        $__fichier = "{$this->dossier}/{$__gabarit}.php";
        if (!is_file($__fichier)) {
            throw new \RuntimeException("Gabarit introuvable : {$__gabarit}");
        }
        if (array_key_exists('vue', $__donnees) && !$__donnees['vue'] instanceof self) {
            throw new \LogicException("La variable « vue » est réservée à l'objet View dans les gabarits.");
        }
        $vue = $this;
        extract($__donnees, EXTR_SKIP);
        ob_start();
        try {
            require $__fichier;

            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
