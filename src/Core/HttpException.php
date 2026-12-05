<?php

declare(strict_types=1);

namespace SagePilot\Core;

/** Erreur à présenter à l'utilisateur avec un statut HTTP (403, 404…). */
final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $statut, string $message)
    {
        parent::__construct($message, $statut);
    }

    public static function introuvable(string $quoi = 'Page introuvable.'): self
    {
        return new self(404, $quoi);
    }

    public static function interdit(string $message = 'Vous n\'avez pas les droits pour cette action.'): self
    {
        return new self(403, $message);
    }
}
