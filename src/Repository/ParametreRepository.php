<?php

declare(strict_types=1);

namespace SagePilot\Repository;

final class ParametreRepository extends ProcedureRepository
{
    /** @return list<array<string, mixed>> */
    public function liste(): array
    {
        return $this->lignes('dbo.sp_Parametre_Liste');
    }

    public function valeur(string $cle, string $defaut = ''): string
    {
        foreach ($this->liste() as $p) {
            if ($p['PA_Cle'] === $cle) {
                return (string) $p['PA_Valeur'];
            }
        }

        return $defaut;
    }

    public function ecrire(string $cle, string $valeur): void
    {
        $this->action('dbo.sp_Parametre_Ecrire', ['Cle' => $cle, 'Valeur' => $valeur]);
    }
}
