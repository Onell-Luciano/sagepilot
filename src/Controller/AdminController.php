<?php

declare(strict_types=1);

namespace SagePilot\Controller;

use SagePilot\Core\Contexte;
use SagePilot\Core\HttpException;
use SagePilot\Core\Request;
use SagePilot\Core\Response;
use SagePilot\Repository\AdminRepository;
use SagePilot\Repository\TacheRepository;
use SagePilot\Service\BackupService;
use SagePilot\Service\Format;
use SagePilot\Service\Planificateur;

/** Module Admin & santé de la base. */
final class AdminController extends Controller
{
    public function __construct(
        Contexte $ctx,
        private readonly AdminRepository $admin,
        private readonly BackupService $sauvegardes,
        private readonly TacheRepository $taches,
        private readonly Planificateur $planificateur,
    ) {
        parent::__construct($ctx);
    }

    public function index(Request $r): Response
    {
        $tri = in_array($r->query('tri'), ['CPU', 'LECTURES', 'TOTAL'], true) ? (string) $r->query('tri') : 'TEMPS';
        $resultat = $this->ctx->session->get('resultat_admin');
        $this->ctx->session->supprimer('resultat_admin');

        return $this->page('admin/index', 'Admin & santé de la base', [
            'infos' => $this->admin->infos(),
            'synthese' => $this->admin->syntheseSauvegardes(),
            'sauvegardes' => $this->admin->sauvegardes(25),
            'historique' => $this->admin->historiqueSauvegardes(10),
            'restaurations' => $this->admin->historiqueRestaurations(6),
            'fragmentation' => $this->admin->fragmentation(),
            'fichiers' => $this->admin->fichiers(),
            'taille' => $this->admin->taille(),
            'tables' => $this->admin->tables(),
            'croissance' => $this->admin->croissance(),
            'requetes' => $this->admin->requetesCouteuses($tri),
            'tri' => $tri,
            'sessions' => $this->admin->sessions(),
            'taches' => $this->taches->liste(),
            'resultat' => $resultat,
        ]);
    }

    public function sauvegarder(Request $r): Response
    {
        $type = (string) $r->post('type', 'FULL');
        if (!in_array($type, BackupService::TYPES, true)) {
            throw new HttpException(400, 'Type de sauvegarde inconnu.');
        }
        $res = $this->sauvegardes->sauvegarder($type, 'MANUELLE', $this->utilisateur()->login);
        $ok = (bool) $res['SV_VerifOk'];

        return $this->rediriger('/admin#sauvegardes', $ok ? 'succes' : 'erreur', $ok
            ? sprintf('Sauvegarde %s vérifiée en %s (%s) : %s', $type, Format::duree((int) $res['SV_DureeMs']), Format::octets((int) $res['SV_TailleOctets']), basename((string) $res['SV_Fichier']))
            : (string) $res['SV_Message']);
    }

    public function restaurer(Request $r): Response
    {
        try {
            $res = $this->sauvegardes->testerRestauration($this->utilisateur()->login);
        } catch (\PDOException $e) {
            return $this->rediriger('/admin#restauration', 'erreur', $this->messageSql($e));
        }
        $ok = (bool) $res['TR_CheckDbOk'];

        return $this->rediriger('/admin#restauration', $ok ? 'succes' : 'erreur', $ok
            ? sprintf('Restauration testée dans SAGE_DEMO_TEST : RTO mesuré %s, DBCC CHECKDB sans erreur, %s lignes de documents.', Format::duree((int) $res['TR_DureeTotaleMs']), Format::nombre($res['TR_NbLignes']))
            : (string) $res['TR_Message']);
    }

    public function maintenance(Request $r): Response
    {
        $table = $r->post('table') ?: null;
        $index = $r->post('index') ?: null;
        try {
            $res = $this->sauvegardes->maintenance($this->utilisateur()->login, $table, $index, $index !== null);
        } catch (\PDOException $e) {
            return $this->rediriger('/admin#index', 'erreur', $this->messageSql($e));
        }
        $this->ctx->session->set('resultat_admin', ['type' => 'maintenance', 'lignes' => $res]);

        return $this->rediriger('/admin#index', 'succes', $res === []
            ? 'Aucun index ne dépasse les seuils de fragmentation : rien à faire.'
            : count($res) . ' index traité(s), détail ci-dessous.');
    }

    public function lancerTache(Request $r): Response
    {
        $code = $r->attribut('code');
        if (!in_array($code, array_column($this->taches->liste(), 'TA_Code'), true)) {
            throw HttpException::introuvable('Tâche inconnue.');
        }
        $message = $this->planificateur->executer($code, new \DateTimeImmutable());
        $this->ctx->journal->journaliser('TACHE_MANUELLE', $message);

        return $this->rediriger('/admin#taches', str_starts_with($message, '[OK]') ? 'succes' : 'erreur', $message);
    }
}
