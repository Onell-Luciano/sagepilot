<?php

declare(strict_types=1);

namespace SagePilot\Security;

/**
 * Politique de mot de passe : la longueur d'abord (recommandation ANSSI / NIST),
 * de la variété, et pas de mot de passe dérivé de l'identifiant.
 */
final class PasswordPolicy
{
    public const LONGUEUR_MIN = 12;

    /** Mots de passe trop courants, refusés même s'ils respectent les règles. */
    private const INTERDITS = ['motdepasse123', 'password1234', 'azertyuiop12', 'sagepilot2026', 'administrateur'];

    /** @return list<string> liste des problèmes (vide si le mot de passe est accepté) */
    public function verifier(string $motDePasse, string $login = ''): array
    {
        $erreurs = [];
        if (mb_strlen($motDePasse) < self::LONGUEUR_MIN) {
            $erreurs[] = sprintf('au moins %d caractères', self::LONGUEUR_MIN);
        }
        $classes = (int) preg_match('/[a-z]/', $motDePasse) + (int) preg_match('/[A-Z]/', $motDePasse)
                 + (int) preg_match('/\d/', $motDePasse) + (int) preg_match('/[^a-zA-Z\d]/', $motDePasse);
        if ($classes < 3) {
            $erreurs[] = 'au moins 3 types de caractères parmi minuscules, majuscules, chiffres et symboles';
        }
        if ($login !== '' && mb_stripos($motDePasse, $login) !== false) {
            $erreurs[] = 'ne pas contenir l\'identifiant';
        }
        if (in_array(mb_strtolower($motDePasse), self::INTERDITS, true)) {
            $erreurs[] = 'ne pas être un mot de passe courant';
        }

        return $erreurs;
    }

    public function hacher(string $motDePasse): string
    {
        return password_hash($motDePasse, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
    }
}
