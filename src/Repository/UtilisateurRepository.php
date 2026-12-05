<?php

declare(strict_types=1);

namespace SagePilot\Repository;

final class UtilisateurRepository extends ProcedureRepository
{
    /** @return array<string, mixed>|null */
    public function parLogin(string $login): ?array
    {
        return $this->ligne('dbo.sp_Utilisateur_ParLogin', ['Login' => $login]);
    }

    /** @return array<string, mixed>|null */
    public function parId(int $id): ?array
    {
        return $this->ligne('dbo.sp_Utilisateur_ParId', ['UT_Id' => $id]);
    }

    /** @return list<array<string, mixed>> */
    public function liste(): array
    {
        return $this->lignes('dbo.sp_Utilisateur_Liste');
    }

    public function creer(string $login, string $nom, string $email, string $hash, string $role, ?int $depot): int
    {
        $ligne = $this->ligne('dbo.sp_Utilisateur_Creer', [
            'Login' => $login, 'NomComplet' => $nom, 'Email' => $email, 'MotDePasse' => $hash, 'Role' => $role, 'DE_No' => $depot,
        ]);

        return (int) ($ligne['UT_Id'] ?? 0);
    }

    public function modifier(int $id, string $nom, string $email, string $role, ?int $depot, bool $actif): void
    {
        $this->action('dbo.sp_Utilisateur_Modifier', ['UT_Id' => $id, 'NomComplet' => $nom, 'Email' => $email, 'Role' => $role, 'DE_No' => $depot, 'Actif' => $actif]);
    }

    public function changerMotDePasse(int $id, string $hash, bool $doitChanger): void
    {
        $this->action('dbo.sp_Utilisateur_ChangerMotDePasse', ['UT_Id' => $id, 'MotDePasse' => $hash, 'DoitChanger' => $doitChanger]);
    }

    public function connexionReussie(int $id): void
    {
        $this->action('dbo.sp_Utilisateur_ConnexionReussie', ['UT_Id' => $id]);
    }

    /** @return array<string, mixed>|null */
    public function connexionEchouee(int $id): ?array
    {
        return $this->ligne('dbo.sp_Utilisateur_ConnexionEchouee', ['UT_Id' => $id]);
    }

    public function deverrouiller(int $id): void
    {
        $this->action('dbo.sp_Utilisateur_Deverrouiller', ['UT_Id' => $id]);
    }

    /** @return list<array<string, mixed>> */
    public function sansMotDePasse(): array
    {
        return $this->lignes('dbo.sp_Utilisateur_SansMotDePasse');
    }

    /** @return list<array<string, mixed>> */
    public function support(): array
    {
        return $this->lignes('dbo.sp_Support_Liste');
    }
}
