<?php

declare(strict_types=1);

namespace SagePilot\Controller;

use SagePilot\Core\Contexte;
use SagePilot\Core\Request;
use SagePilot\Core\Response;
use SagePilot\Domain\Periode;
use SagePilot\Repository\KpiRepository;
use SagePilot\Repository\ParametreRepository;
use SagePilot\Repository\ReferentielRepository;

final class AnalyseController extends Controller
{
    public function __construct(
        Contexte $ctx,
        private readonly KpiRepository $kpi,
        private readonly ReferentielRepository $referentiel,
        private readonly ParametreRepository $parametres,
    ) {
        parent::__construct($ctx);
    }

    public function abc(Request $r): Response
    {
        // Par défaut : 12 mois glissants, l'horizon habituel d'une analyse ABC
        $periode = $r->query('debut') === null
            ? new Periode(new \DateTimeImmutable('today -1 year +1 day'), new \DateTimeImmutable('today'))
            : $this->periode($r);
        $depot = $this->depot($r);
        $classe = in_array($r->query('classe'), ['A', 'B', 'C'], true) ? $r->query('classe') : null;
        $lignes = $this->kpi->abc($periode, $depot);

        return $this->page('analyses/abc', 'Analyse ABC des articles', [
            'periode' => $periode, 'depot' => $depot, 'listeDepots' => $this->referentiel->depots(), 'classe' => $classe,
            'synthese' => $this->kpi->abcSynthese($periode, $depot),
            'lignes' => $classe ? array_values(array_filter($lignes, static fn (array $l) => $l['Classe'] === $classe)) : $lignes,
            'courbe' => array_map(static fn (array $l) => ['x' => (int) $l['Rang'], 'y' => (float) $l['PctCumul']], $lignes),
        ]);
    }

    public function stock(Request $r): Response
    {
        $depot = $this->depot($r);
        $onglet = $r->query('vue') === 'eoq' ? 'eoq' : 'rotation';

        return $this->page('analyses/stock', 'Rotation du stock et quantité économique', [
            'depot' => $depot, 'listeDepots' => $this->referentiel->depots(), 'onglet' => $onglet,
            'synthese' => $this->kpi->rotationSynthese($depot),
            'rotation' => $onglet === 'rotation' ? $this->kpi->rotation($depot) : [],
            'eoq' => $onglet === 'eoq' ? $this->kpi->eoq($depot) : [],
            'coutCommande' => (float) $this->parametres->valeur('EOQ_COUT_COMMANDE', '150000'),
            'tauxPossession' => (float) $this->parametres->valeur('EOQ_TAUX_POSSESSION', '0.2'),
        ]);
    }

    public function fournisseurs(Request $r): Response
    {
        $periode = $r->query('debut') === null
            ? new Periode(new \DateTimeImmutable('today -1 year +1 day'), new \DateTimeImmutable('today'))
            : $this->periode($r);

        return $this->page('analyses/fournisseurs', 'Délais fournisseurs', [
            'periode' => $periode,
            'fournisseurs' => $this->kpi->delaisFournisseurs($periode),
            'attente' => $this->kpi->commandesEnAttente(),
        ]);
    }
}
