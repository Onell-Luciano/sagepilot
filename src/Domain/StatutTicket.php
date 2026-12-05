<?php

declare(strict_types=1);

namespace SagePilot\Domain;

/** Cycle de vie d'un ticket, avec les transitions autorisées. */
enum StatutTicket: string
{
    case Ouvert = 'OUVERT';
    case EnCours = 'EN_COURS';
    case Resolu = 'RESOLU';
    case Clos = 'CLOS';

    public function libelle(): string
    {
        return match ($this) {
            self::Ouvert => 'Ouvert',
            self::EnCours => 'En cours',
            self::Resolu => 'Résolu',
            self::Clos => 'Clos',
        };
    }

    /** @return list<self> */
    public function transitions(): array
    {
        return match ($this) {
            self::Ouvert => [self::EnCours, self::Resolu],
            self::EnCours => [self::Resolu, self::Ouvert],
            self::Resolu => [self::Clos, self::EnCours],   // réouverture si la solution ne tient pas
            self::Clos => [self::EnCours],
        };
    }

    public function peutPasserA(self $cible): bool
    {
        return in_array($cible, $this->transitions(), true);
    }
}
