<?php

declare(strict_types=1);

namespace SagePilot\Security;

use SagePilot\Domain\Utilisateur;

/**
 * Contrôle d'accès par rôle (RBAC), avec une restriction de périmètre :
 * un magasinier ne voit et ne modifie que le stock de SON dépôt, quel que
 * soit le paramètre envoyé par le navigateur.
 */
final class Rbac
{

    /** @var array<string, list<string>> */
    private const MATRICE = [
        'ADMIN' => ['*'],
        'CONTROLEUR' => [
            Permission::DASHBOARD, Permission::ANALYSES, Permission::STOCK, Permission::ARTICLES,
            Permission::ARTICLES_MODIFIER, Permission::RAPPORTS, Permission::RAPPORTS_GENERER,
            Permission::TICKETS, Permission::TICKETS_CREER, Permission::WIKI, Permission::PROFIL,
        ],
        'MAGASINIER' => [
            Permission::STOCK, Permission::STOCK_SEUILS, Permission::ARTICLES,
            Permission::TICKETS, Permission::TICKETS_CREER, Permission::WIKI, Permission::PROFIL,
        ],
    ];

    public function peut(?Utilisateur $utilisateur, string $permission): bool
    {
        if ($utilisateur === null || !$utilisateur->actif) {
            return false;
        }
        $droits = self::MATRICE[$utilisateur->role->value] ?? [];

        return in_array('*', $droits, true) || in_array($permission, $droits, true);
    }

    /** @return list<string> */
    public function permissionsDe(Role $role): array
    {
        return self::MATRICE[$role->value];
    }

    /**
     * Dépôt effectivement autorisé : imposé pour un magasinier, libre (ou tous) sinon.
     */
    public function depotAutorise(Utilisateur $utilisateur, ?int $depotDemande): ?int
    {
        return $utilisateur->role === Role::Magasinier ? $utilisateur->depot : $depotDemande;
    }

    public function peutAgirSurDepot(Utilisateur $utilisateur, int $depot): bool
    {
        return $utilisateur->role !== Role::Magasinier || $utilisateur->depot === $depot;
    }

    /** Page d'accueil selon le rôle (le magasinier n'a pas accès aux chiffres financiers). */
    public function accueil(Utilisateur $utilisateur): string
    {
        return $this->peut($utilisateur, Permission::DASHBOARD) ? '/' : '/stock';
    }
}
