<?php

declare(strict_types=1);

namespace SagePilot\Service;

use SagePilot\Domain\Periode;
use SagePilot\Repository\KpiRepository;

/** Assemble les données du tableau de bord décisionnel. */
final class KpiService
{
    public function __construct(private readonly KpiRepository $kpi, private readonly CommentaireAutomatique $commentaire)
    {
    }

    /** @return array<string, mixed> */
    public function tableauDeBord(Periode $p, ?int $depot): array
    {
        $kpi = $this->kpi->kpi($p, $depot);
        $annee = (int) $p->fin->format('Y');
        $familles = $this->kpi->caFamille($p, $p->anneePrecedente(), $depot);

        return [
            'kpi' => $kpi,
            'annee' => $annee,
            'mensuel' => $this->kpi->caMensuel($annee, $depot),
            'familles' => $familles,
            'depots' => $depot === null ? $this->kpi->caDepot($p) : [],
            'clients' => $this->kpi->topClients($p, $depot, 8),
            'concentration' => $this->kpi->concentration($p, $depot),
            'abc' => $this->kpi->abcSynthese($p, $depot),
            'couverture' => $this->kpi->rotationSynthese($depot),
            'commentaire' => $this->commentaire->rediger(
                $kpi,
                ['CA_HT' => $kpi['CA_HT_N1'] ?? 0, 'Taux_Marge' => $kpi['Taux_Marge_N1'] ?? null],
                $familles,
                'N-1',
                $kpi,
            ),
        ];
    }
}
