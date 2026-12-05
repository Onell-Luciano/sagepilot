<?php

declare(strict_types=1);

namespace SagePilot\Controller;

use SagePilot\Core\Contexte;
use SagePilot\Core\Request;
use SagePilot\Core\Response;
use SagePilot\Repository\ReferentielRepository;
use SagePilot\Security\Permission;
use SagePilot\Service\KpiService;

final class DashboardController extends Controller
{
    public function __construct(Contexte $ctx, private readonly KpiService $kpi, private readonly ReferentielRepository $referentiel)
    {
        parent::__construct($ctx);
    }

    public function index(Request $r): Response
    {
        if (!$this->peut(Permission::DASHBOARD)) {
            return $this->rediriger($this->ctx->rbac->accueil($this->utilisateur()));
        }
        $periode = $this->periode($r);
        $depot = $this->depot($r);

        return $this->page('dashboard/index', 'Tableau de bord décisionnel', [
            'periode' => $periode,
            'depot' => $depot,
            'listeDepots' => $this->referentiel->depots(),
        ] + $this->kpi->tableauDeBord($periode, $depot));
    }
}
