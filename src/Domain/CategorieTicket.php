<?php

declare(strict_types=1);

namespace SagePilot\Domain;

enum CategorieTicket: string
{
    case Sage = 'SAGE';
    case Materiel = 'MATERIEL';
    case Reseau = 'RESEAU';
    case Impression = 'IMPRESSION';
    case Droits = 'DROITS';
    case Autre = 'AUTRE';

    public function libelle(): string
    {
        return match ($this) {
            self::Sage => 'Gestion commerciale',
            self::Materiel => 'Matériel',
            self::Reseau => 'Réseau / VPN',
            self::Impression => 'Impression',
            self::Droits => 'Comptes et droits',
            self::Autre => 'Autre demande',
        };
    }
}
