<?php

declare(strict_types=1);

namespace SagePilot\Core;

/**
 * Session durcie : cookie HttpOnly + SameSite=Strict (+ Secure en HTTPS),
 * identifiant régénéré à la connexion (anti fixation), expiration après
 * 30 minutes d'inactivité.
 */
final class Session
{
    private const INACTIVITE_MAX = 1800;

    public function demarrer(bool $https): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name('SAGEPILOT');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
        session_start();

        $derniere = $_SESSION['_derniere_activite'] ?? null;
        if (is_int($derniere) && time() - $derniere > self::INACTIVITE_MAX) {
            $this->detruire();
            session_start();
            $_SESSION['_flash'][] = ['info', 'Votre session a expiré après 30 minutes d\'inactivité.'];
        }
        $_SESSION['_derniere_activite'] = time();
    }

    public function regenerer(): void
    {
        session_regenerate_id(true);
    }

    public function get(string $cle, mixed $defaut = null): mixed
    {
        return $_SESSION[$cle] ?? $defaut;
    }

    public function set(string $cle, mixed $valeur): void
    {
        $_SESSION[$cle] = $valeur;
    }

    public function supprimer(string $cle): void
    {
        unset($_SESSION[$cle]);
    }

    public function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = [$type, $message];
    }

    /** @return list<array{0: string, 1: string}> */
    public function lireFlashs(): array
    {
        $flashs = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return is_array($flashs) ? array_values($flashs) : [];
    }

    public function detruire(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $p = session_get_cookie_params();
            setcookie(session_name() ?: 'SAGEPILOT', '', ['expires' => time() - 3600, 'path' => $p['path'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Strict']);
            session_destroy();
        }
    }
}
