<?php

declare(strict_types=1);

namespace SagePilot\Controller;

use SagePilot\Core\Contexte;
use SagePilot\Core\HttpException;
use SagePilot\Core\Request;
use SagePilot\Core\Response;
use SagePilot\Repository\ReferentielRepository;
use SagePilot\Repository\StockRepository;
use SagePilot\Security\Permission;

final class StockController extends Controller
{
    public function __construct(Contexte $ctx, private readonly StockRepository $stock, private readonly ReferentielRepository $referentiel)
    {
        parent::__construct($ctx);
    }

    public function index(Request $r): Response
    {
        $depot = $this->depot($r);
        $filtre = in_array($r->query('filtre'), ['ALERTES', 'SURSTOCK'], true) ? (string) $r->query('filtre') : 'TOUS';
        $recherche = $r->query('q');
        $lignes = $this->stock->etat($depot, $filtre, $recherche !== null ? mb_substr($recherche, 0, 69) : null);

        return $this->page('stock/index', 'État du stock', [
            'depot' => $depot, 'filtre' => $filtre, 'recherche' => $recherche, 'lignes' => $lignes,
            'listeDepots' => $this->referentiel->depots(),
            'depotImpose' => $this->utilisateur()->depot !== null && !$this->peut(Permission::DASHBOARD),
            'peutModifier' => $this->peut(Permission::STOCK_SEUILS),
        ]);
    }

    public function seuils(Request $r): Response
    {
        $depot = (int) $r->post('depot');
        // Le magasinier ne modifie que son propre dépôt, quoi qu'envoie le navigateur
        if (!$this->ctx->rbac->peutAgirSurDepot($this->utilisateur(), $depot)) {
            $this->ctx->journal->journaliser('ACCES_REFUSE', "Seuils du dépôt {$depot}", false);
            throw HttpException::interdit('Vous ne pouvez modifier que les seuils de votre dépôt.');
        }
        $ref = (string) $r->post('ref');
        $mini = filter_var($r->post('mini'), FILTER_VALIDATE_FLOAT);
        $maxi = filter_var($r->post('maxi'), FILTER_VALIDATE_FLOAT);
        $retour = '/stock?' . http_build_query(array_filter(['depot' => $r->post('retour_depot'), 'filtre' => $r->post('retour_filtre'), 'q' => $r->post('retour_q')]));
        if ($mini === false || $maxi === false) {
            return $this->rediriger($retour, 'erreur', 'Seuils invalides.');
        }
        try {
            $this->stock->modifierSeuils($ref, $depot, $mini, $maxi);
        } catch (\PDOException $e) {
            return $this->rediriger($retour, 'erreur', $this->messageSql($e));
        }

        return $this->rediriger($retour, 'succes', "Seuils de {$ref} mis à jour (tracés dans l'audit).");
    }
}
