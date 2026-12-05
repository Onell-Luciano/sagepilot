<?php

declare(strict_types=1);

namespace SagePilot\Repository;

use SagePilot\Domain\Periode;

/** Indicateurs du tableau de bord et analyses (procédures de sql/11_procedures_reporting.sql). */
final class KpiRepository extends ProcedureRepository
{
    /** @return array<string, mixed> */
    public function kpi(Periode $p, ?int $depot): array
    {
        return $this->ligne('dbo.sp_KPI_Periode', ['Debut' => $this->d($p->debut), 'Fin' => $this->d($p->fin), 'DE_No' => $depot]) ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function caMensuel(int $annee, ?int $depot): array
    {
        return $this->lignes('dbo.sp_CA_Mensuel', ['Annee' => $annee, 'DE_No' => $depot]);
    }

    /** @return list<array<string, mixed>> */
    public function ca13Mois(\DateTimeInterface $fin, ?int $depot): array
    {
        return $this->lignes('dbo.sp_CA_13Mois', ['Fin' => $this->d($fin), 'DE_No' => $depot]);
    }

    /** @return list<array<string, mixed>> */
    public function caFamille(Periode $p, ?Periode $reference, ?int $depot): array
    {
        return $this->lignes('dbo.sp_CA_Famille', [
            'Debut' => $this->d($p->debut), 'Fin' => $this->d($p->fin),
            'DebutRef' => $reference ? $this->d($reference->debut) : null, 'FinRef' => $reference ? $this->d($reference->fin) : null,
            'DE_No' => $depot,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function caDepot(Periode $p): array
    {
        return $this->lignes('dbo.sp_CA_Depot', ['Debut' => $this->d($p->debut), 'Fin' => $this->d($p->fin)]);
    }

    /** @return list<array<string, mixed>> */
    public function topClients(Periode $p, ?int $depot, int $top = 10): array
    {
        return $this->lignes('dbo.sp_Top_Clients', ['Debut' => $this->d($p->debut), 'Fin' => $this->d($p->fin), 'Top' => $top, 'DE_No' => $depot]);
    }

    /** @return array<string, mixed> */
    public function concentration(Periode $p, ?int $depot): array
    {
        return $this->ligne('dbo.sp_Concentration_Clients', ['Debut' => $this->d($p->debut), 'Fin' => $this->d($p->fin), 'DE_No' => $depot]) ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function abc(Periode $p, ?int $depot): array
    {
        return $this->lignes('dbo.sp_AnalyseABC', ['DateDebut' => $this->d($p->debut), 'DateFin' => $this->d($p->fin), 'DE_No' => $depot]);
    }

    /** @return list<array<string, mixed>> */
    public function abcSynthese(Periode $p, ?int $depot): array
    {
        return $this->lignes('dbo.sp_AnalyseABC_Synthese', ['DateDebut' => $this->d($p->debut), 'DateFin' => $this->d($p->fin), 'DE_No' => $depot]);
    }

    /** @return list<array<string, mixed>> */
    public function eoq(?int $depot): array
    {
        return $this->lignes('dbo.sp_EOQ_Wilson', ['DE_No' => $depot]);
    }

    /** @return list<array<string, mixed>> */
    public function rotation(?int $depot): array
    {
        return $this->lignes('dbo.sp_RotationStock', ['DE_No' => $depot]);
    }

    /** @return list<array<string, mixed>> */
    public function rotationSynthese(?int $depot): array
    {
        return $this->lignes('dbo.sp_RotationStock_Synthese', ['DE_No' => $depot]);
    }

    /** @return list<array<string, mixed>> */
    public function delaisFournisseurs(Periode $p): array
    {
        return $this->lignes('dbo.sp_DelaiFournisseur', ['Debut' => $this->d($p->debut), 'Fin' => $this->d($p->fin)]);
    }

    /** @return list<array<string, mixed>> */
    public function commandesEnAttente(): array
    {
        return $this->lignes('dbo.sp_CommandesEnAttente');
    }

    private function d(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d');
    }
}
