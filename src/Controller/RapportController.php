<?php

declare(strict_types=1);

namespace SagePilot\Controller;

use SagePilot\Core\Contexte;
use SagePilot\Core\HttpException;
use SagePilot\Core\Request;
use SagePilot\Core\Response;
use SagePilot\Repository\ParametreRepository;
use SagePilot\Repository\RapportRepository;
use SagePilot\Service\ReportService;

final class RapportController extends Controller
{
    public function __construct(
        Contexte $ctx,
        private readonly ReportService $service,
        private readonly RapportRepository $rapports,
        private readonly ParametreRepository $parametres,
    ) {
        parent::__construct($ctx);
    }

    public function index(Request $r): Response
    {
        return $this->page('rapports/index', 'Éditions pilotées', [
            'rapports' => $this->rapports->liste(),
            'moisDefaut' => (new \DateTimeImmutable('first day of previous month'))->format('Y-m'),
            'destinataires' => $this->parametres->valeur('CFO_DESTINATAIRES'),
        ]);
    }

    /** Aperçu HTML du rapport CFO (mêmes données que le PDF) */
    public function apercu(Request $r): Response
    {
        $mois = $this->mois($r->query('mois'));

        return $this->page('rapports/apercu', 'Aperçu — rapport CFO', $this->service->donneesCfo($mois));
    }

    public function generer(Request $r): Response
    {
        $mois = $this->mois($r->post('mois'));
        $envoyer = $r->post('envoyer') === '1';
        $destinataires = null;
        if ($envoyer && trim((string) $r->post('destinataires')) !== '') {
            $destinataires = array_values(array_filter(array_map('trim', explode(',', (string) $r->post('destinataires')))));
            foreach ($destinataires as $d) {
                if (filter_var($d, FILTER_VALIDATE_EMAIL) === false) {
                    return $this->rediriger('/rapports', 'erreur', "Adresse e-mail invalide : {$d}");
                }
            }
        }
        $resultat = $this->service->genererCfo($mois, 'MANUELLE', $this->utilisateur()->login, $envoyer, $destinataires);

        return $this->rediriger('/rapports', $envoyer && !$resultat['envoye'] ? 'erreur' : 'succes', $resultat['message']);
    }

    public function telecharger(Request $r): Response
    {
        $rapport = $this->rapports->detail((int) $r->attribut('id')) ?? throw HttpException::introuvable('Rapport introuvable.');
        $contenu = $this->service->contenu((string) $rapport['RP_Fichier']) ?? throw HttpException::introuvable('Fichier du rapport introuvable.');
        $this->ctx->journal->journaliser('RAPPORT_TELECHARGE', (string) $rapport['RP_Fichier']);

        return Response::fichier($contenu, 'application/pdf', (string) $rapport['RP_Fichier'], $r->query('voir') === '1');
    }

    private function mois(?string $mois): string
    {
        $mois ??= (new \DateTimeImmutable('first day of previous month'))->format('Y-m');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mois) || $mois > date('Y-m')) {
            throw new HttpException(400, 'Mois invalide.');
        }

        return $mois;
    }
}
