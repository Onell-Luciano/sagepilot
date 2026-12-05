<?php

declare(strict_types=1);

namespace SagePilot\Repository;

use PDO;

/**
 * Administration et santé de la base : procédures du schéma adm, signées
 * par certificat. Utilise la connexion « admin », la seule autorisée à
 * les exécuter.
 */
final class AdminRepository extends ProcedureRepository
{
    protected function pdo(): PDO
    {
        return $this->db->admin();
    }

    /** @return array<string, mixed> */
    public function infos(): array
    {
        return $this->ligne('adm.sp_Infos') ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function sauvegardes(int $top = 30): array
    {
        return $this->lignes('adm.sp_EtatSauvegardes', ['Top' => $top]);
    }

    /** @return array<string, mixed> */
    public function syntheseSauvegardes(): array
    {
        return $this->ligne('adm.sp_SyntheseSauvegardes') ?? [];
    }

    /** @return array<string, mixed> */
    public function sauvegarder(string $type, string $origine, string $utilisateur): array
    {
        return $this->ligne('adm.sp_Sauvegarder', ['Type' => $type, 'Origine' => $origine, 'Utilisateur' => $utilisateur]) ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function historiqueSauvegardes(int $top = 15): array
    {
        return $this->lignes('adm.sp_HistoriqueSauvegardesApp', ['Top' => $top]);
    }

    /** @return array<string, mixed> */
    public function testerRestauration(string $utilisateur, bool $supprimer = false): array
    {
        return $this->ligne('adm.sp_TestRestauration', ['Utilisateur' => $utilisateur, 'Supprimer' => $supprimer]) ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function historiqueRestaurations(int $top = 10): array
    {
        return $this->lignes('adm.sp_HistoriqueTestsRestauration', ['Top' => $top]);
    }

    /** @return list<array<string, mixed>> */
    public function fragmentation(int $pagesMin = 100): array
    {
        return $this->lignes('adm.sp_Fragmentation', ['PagesMin' => $pagesMin]);
    }

    /** @return list<array<string, mixed>> */
    public function maintenance(string $utilisateur, ?string $table = null, ?string $index = null, bool $forcer = false, int $pagesMin = 100): array
    {
        return $this->lignes('adm.sp_MaintenanceIndex', [
            'Utilisateur' => $utilisateur, 'Table' => $table, 'Index' => $index, 'Forcer' => $forcer, 'PagesMin' => $pagesMin,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function fichiers(): array
    {
        return $this->lignes('adm.sp_FichiersBase');
    }

    /** @return array<string, mixed> */
    public function taille(): array
    {
        return $this->ligne('adm.sp_TailleSynthese') ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function tables(): array
    {
        return $this->lignes('adm.sp_TablesVolumineuses');
    }

    /** @return list<array<string, mixed>> */
    public function croissance(int $jours = 60): array
    {
        return $this->lignes('adm.sp_Croissance', ['Jours' => $jours]);
    }

    /** @return list<array<string, mixed>> */
    public function requetesCouteuses(string $tri = 'TEMPS', int $top = 10): array
    {
        return $this->lignes('adm.sp_RequetesCouteuses', ['Top' => $top, 'Tri' => $tri]);
    }

    /** @return list<array<string, mixed>> */
    public function sessions(): array
    {
        return $this->lignes('adm.sp_Sessions');
    }
}
