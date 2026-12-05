<?php

declare(strict_types=1);

namespace SagePilot\Security;

enum Role: string
{
    case Admin = 'ADMIN';
    case Controleur = 'CONTROLEUR';
    case Magasinier = 'MAGASINIER';

    public function libelle(): string
    {
        return match ($this) {
            self::Admin => 'Administrateur',
            self::Controleur => 'Contrôleur de gestion',
            self::Magasinier => 'Magasinier',
        };
    }
}
