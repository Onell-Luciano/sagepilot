<?php

declare(strict_types=1);

namespace SagePilot\Domain;

use SagePilot\Security\Role;

final class Utilisateur
{
    public function __construct(
        public readonly int $id,
        public readonly string $login,
        public readonly string $nomComplet,
        public readonly string $email,
        public readonly Role $role,
        public readonly ?int $depot,
        public readonly ?string $depotLibelle,
        public readonly bool $actif,
        public readonly bool $doitChangerMotDePasse,
    ) {
    }

    /** @param array<string, mixed> $ligne */
    public static function depuisLigne(array $ligne): self
    {
        return new self(
            (int) $ligne['UT_Id'],
            (string) $ligne['UT_Login'],
            (string) $ligne['UT_NomComplet'],
            (string) $ligne['UT_Email'],
            Role::from((string) $ligne['UT_Role']),
            $ligne['DE_No'] === null ? null : (int) $ligne['DE_No'],
            isset($ligne['DE_Intitule']) ? (string) $ligne['DE_Intitule'] : null,
            (bool) $ligne['UT_Actif'],
            (bool) $ligne['UT_DoitChangerMdp'],
        );
    }

    public function initiales(): string
    {
        $mots = preg_split('/\s+/', trim($this->nomComplet)) ?: [];

        return mb_strtoupper(implode('', array_map(static fn (string $m) => mb_substr($m, 0, 1), array_slice($mots, 0, 2))));
    }
}
