<?php

declare(strict_types=1);

namespace SagePilot\Repository;

final class StockRepository extends ProcedureRepository
{
    /** @return list<array<string, mixed>> */
    public function etat(?int $depot, string $filtre = 'TOUS', ?string $recherche = null): array
    {
        return $this->lignes('dbo.sp_Stock', ['DE_No' => $depot, 'Filtre' => $filtre, 'Recherche' => $recherche]);
    }

    /** @return list<array<string, mixed>> */
    public function sousMini(?int $depot): array
    {
        return $this->lignes('dbo.sp_StockSousMini', ['DE_No' => $depot]);
    }

    public function modifierSeuils(string $reference, int $depot, float $mini, float $maxi): void
    {
        $this->action('dbo.sp_Stock_ModifierSeuils', ['AR_Ref' => $reference, 'DE_No' => $depot, 'AS_QteMini' => (string) $mini, 'AS_QteMaxi' => (string) $maxi]);
    }
}
