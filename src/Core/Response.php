<?php

declare(strict_types=1);

namespace SagePilot\Core;

final class Response
{
    /** En-têtes de sécurité envoyés sur toutes les pages HTML. */
    private const SECURITE = [
        // Scripts et styles servis par l'application uniquement ; styles inline autorisés pour les jauges
        'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'",
        'X-Content-Type-Options' => 'nosniff',
        'X-Frame-Options' => 'DENY',
        'Referrer-Policy' => 'same-origin',
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        'Cache-Control' => 'no-store',
    ];

    /** @param array<string, string> $entetes */
    public function __construct(
        public readonly string $corps = '',
        public readonly int $statut = 200,
        public readonly array $entetes = [],
    ) {
    }

    public static function html(string $html, int $statut = 200): self
    {
        return new self($html, $statut, ['Content-Type' => 'text/html; charset=UTF-8'] + self::SECURITE);
    }

    public static function redirection(string $url): self
    {
        return new self('', 303, ['Location' => $url]);
    }

    public static function fichier(string $contenu, string $type, string $nom, bool $enLigne = false): self
    {
        return new self($contenu, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => ($enLigne ? 'inline' : 'attachment') . '; filename="' . addcslashes($nom, "\"\\") . '"',
            'Content-Length' => (string) strlen($contenu),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function envoyer(): void
    {
        http_response_code($this->statut);
        foreach ($this->entetes as $nom => $valeur) {
            header("{$nom}: {$valeur}");
        }
        echo $this->corps;
    }
}
