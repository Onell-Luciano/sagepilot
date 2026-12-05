<?php

declare(strict_types=1);

namespace SagePilot\Controller;

use SagePilot\Core\Contexte;
use SagePilot\Core\HttpException;
use SagePilot\Core\Request;
use SagePilot\Core\Response;
use SagePilot\Domain\CategorieTicket;
use SagePilot\Domain\StatutTicket;
use SagePilot\Repository\ReferentielRepository;
use SagePilot\Repository\TicketRepository;
use SagePilot\Repository\UtilisateurRepository;
use SagePilot\Security\Permission;

/** Helpdesk multi-sites : signalement, diagnostic, résolution, KPI. */
final class TicketController extends Controller
{
    public function __construct(
        Contexte $ctx,
        private readonly TicketRepository $tickets,
        private readonly ReferentielRepository $referentiel,
        private readonly UtilisateurRepository $utilisateurs,
    ) {
        parent::__construct($ctx);
    }

    public function liste(Request $r): Response
    {
        $support = $this->peut(Permission::TICKETS_TRAITER);
        $statut = in_array($r->query('statut'), ['ACTIFS', 'OUVERT', 'EN_COURS', 'RESOLU', 'CLOS'], true) ? (string) $r->query('statut') : ($r->query('statut') === 'TOUS' ? null : 'ACTIFS');
        $categorie = CategorieTicket::tryFrom((string) $r->query('categorie'))?->value;

        return $this->page('tickets/liste', 'Helpdesk', [
            'tickets' => $this->tickets->liste($statut, $support ? $r->queryInt('depot') : null, $support ? null : $this->utilisateur()->id, $categorie),
            'statut' => $statut ?? 'TOUS', 'categorie' => $categorie, 'depot' => $r->queryInt('depot'),
            'support' => $support,
            'kpi' => $this->tickets->kpi(90),
            'parCategorie' => $support ? $this->tickets->repartition('CATEGORIE') : [],
            'parSite' => $support ? $this->tickets->repartition('SITE') : [],
            'listeDepots' => $this->referentiel->depots(),
        ]);
    }

    public function nouveau(Request $r): Response
    {
        return $this->formulaire([], []);
    }

    public function creer(Request $r): Response
    {
        $u = $this->utilisateur();
        $saisie = [
            'titre' => mb_substr((string) $r->post('titre'), 0, 150),
            'description' => (string) $r->post('description'),
            'categorie' => CategorieTicket::tryFrom((string) $r->post('categorie'))?->value,
            'priorite' => in_array((int) $r->post('priorite'), [1, 2, 3], true) ? (int) $r->post('priorite') : 2,
            // Un magasinier signale toujours depuis son site
            'depot' => $u->depot ?? (int) $r->post('depot'),
        ];
        $erreurs = [];
        if (mb_strlen(trim($saisie['titre'])) < 5) {
            $erreurs[] = 'Décrivez le problème en quelques mots (5 caractères minimum).';
        }
        if (mb_strlen(trim($saisie['description'])) < 10) {
            $erreurs[] = 'Ajoutez une description : ce qui se passe, depuis quand, le message d\'erreur éventuel.';
        }
        if ($saisie['categorie'] === null) {
            $erreurs[] = 'Choisissez une catégorie.';
        }
        if (!isset($this->referentiel->depots()[$saisie['depot']])) {
            $erreurs[] = 'Choisissez le site concerné.';
        }
        if ($erreurs !== []) {
            return $this->formulaire($saisie, $erreurs);
        }
        $t = $this->tickets->creer($saisie['titre'], $saisie['description'], (string) $saisie['categorie'], $saisie['priorite'], $saisie['depot'], $u->id);

        return $this->rediriger('/tickets/' . (int) $t['TK_Id'], 'succes', "Ticket {$t['TK_Numero']} créé. Le support est notifié.");
    }

    public function fiche(Request $r): Response
    {
        $ticket = $this->ticketAutorise((int) $r->attribut('id'));
        $support = $this->peut(Permission::TICKETS_TRAITER);
        $statut = StatutTicket::from((string) $ticket['TK_Statut']);

        return $this->page('tickets/fiche', $ticket['TK_Numero'] . ' — ' . $ticket['TK_Titre'], [
            'ticket' => $ticket, 'statut' => $statut, 'support' => $support,
            'commentaires' => $this->tickets->commentaires((int) $ticket['TK_Id'], $support),
            'equipe' => $support ? $this->utilisateurs->support() : [],
        ]);
    }

    public function commenter(Request $r): Response
    {
        $ticket = $this->ticketAutorise((int) $r->attribut('id'));
        $texte = trim((string) $r->post('texte'));
        if ($texte === '') {
            return $this->rediriger('/tickets/' . $ticket['TK_Id'], 'erreur', 'Le commentaire est vide.');
        }
        $interne = $r->post('interne') === '1' && $this->peut(Permission::TICKETS_TRAITER);
        $this->tickets->commenter((int) $ticket['TK_Id'], $this->utilisateur()->id, mb_substr($texte, 0, 4000), $interne);

        return $this->rediriger('/tickets/' . $ticket['TK_Id'], 'succes', $interne ? 'Note interne ajoutée.' : 'Commentaire ajouté.');
    }

    public function statut(Request $r): Response
    {
        $ticket = $this->ticketAutorise((int) $r->attribut('id'));
        $actuel = StatutTicket::from((string) $ticket['TK_Statut']);
        $cible = StatutTicket::tryFrom((string) $r->post('statut')) ?? throw new HttpException(400, 'Statut inconnu.');
        if ($cible !== $actuel && !$actuel->peutPasserA($cible)) {
            return $this->rediriger('/tickets/' . $ticket['TK_Id'], 'erreur', "Transition impossible : {$actuel->libelle()} → {$cible->libelle()}.");
        }
        $assigne = filter_var($r->post('assigne'), FILTER_VALIDATE_INT);
        try {
            $this->tickets->changerStatut((int) $ticket['TK_Id'], $cible->value, $assigne === false ? $this->utilisateur()->id : $assigne, $r->post('diagnostic'));
        } catch (\PDOException $e) {
            return $this->rediriger('/tickets/' . $ticket['TK_Id'], 'erreur', $this->messageSql($e));
        }
        $this->ctx->journal->journaliser('TICKET_STATUT', "{$ticket['TK_Numero']} : {$actuel->value} → {$cible->value}");

        return $this->rediriger('/tickets/' . $ticket['TK_Id'], 'succes', "Ticket passé au statut « {$cible->libelle()} ».");
    }

    /** @return array<string, mixed> */
    private function ticketAutorise(int $id): array
    {
        $ticket = $this->tickets->detail($id) ?? throw HttpException::introuvable('Ticket introuvable.');
        // Hors support, on ne voit que ses propres tickets (pas d'IDOR en changeant l'URL)
        if (!$this->peut(Permission::TICKETS_TRAITER) && (int) $ticket['TK_Demandeur'] !== $this->utilisateur()->id) {
            throw HttpException::introuvable('Ticket introuvable.');
        }

        return $ticket;
    }

    /**
     * @param array<string, mixed> $saisie
     * @param list<string>         $erreurs
     */
    private function formulaire(array $saisie, array $erreurs): Response
    {
        return $this->page('tickets/nouveau', 'Signaler une anomalie', [
            'saisie' => $saisie, 'erreurs' => $erreurs, 'categories' => CategorieTicket::cases(),
            'listeDepots' => $this->referentiel->depots(), 'depotImpose' => $this->utilisateur()->depot,
        ]);
    }
}
