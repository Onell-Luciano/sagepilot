<?php

declare(strict_types=1);

namespace SagePilot\Security;

use SagePilot\Core\Session;

/**
 * Jeton anti-CSRF par session (synchronizer token), vérifié en temps
 * constant sur chaque requête POST. Renouvelé à la connexion.
 */
final class CsrfToken
{
    private const CLE = '_csrf';

    public function __construct(private readonly Session $session)
    {
    }

    public function jeton(): string
    {
        $jeton = $this->session->get(self::CLE);
        if (!is_string($jeton) || strlen($jeton) !== 64) {
            $jeton = bin2hex(random_bytes(32));
            $this->session->set(self::CLE, $jeton);
        }

        return $jeton;
    }

    public function verifier(?string $soumis): bool
    {
        $attendu = $this->session->get(self::CLE);

        return is_string($attendu) && is_string($soumis) && $soumis !== '' && hash_equals($attendu, $soumis);
    }

    public function renouveler(): void
    {
        $this->session->set(self::CLE, bin2hex(random_bytes(32)));
    }

    public function champ(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars($this->jeton(), ENT_QUOTES) . '">';
    }
}
