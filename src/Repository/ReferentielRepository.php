<?php

declare(strict_types=1);

namespace SagePilot\Repository;

final class ReferentielRepository extends ProcedureRepository
{
    /** @var array<int, string>|null */
    private ?array $depots = null;

    /** @return array<int, string> DE_No => « Intitulé — Ville » */
    public function depots(): array
    {
        if ($this->depots === null) {
            $this->depots = [];
            foreach ($this->lignes('dbo.sp_Depots') as $d) {
                $this->depots[(int) $d['DE_No']] = $d['DE_Intitule'] . ' — ' . $d['DE_Ville'];
            }
        }

        return $this->depots;
    }

    /** @return array<string, string> */
    public function familles(): array
    {
        return array_column($this->lignes('dbo.sp_Familles'), 'FA_Intitule', 'FA_CodeFamille');
    }
}
