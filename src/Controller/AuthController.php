<?php

declare(strict_types=1);

namespace SagePilot\Controller;

use SagePilot\Core\Contexte;
use SagePilot\Core\Request;
use SagePilot\Core\Response;
use SagePilot\Repository\UtilisateurRepository;
use SagePilot\Security\PasswordPolicy;

final class AuthController extends Controller
{
    public function __construct(Contexte $ctx, private readonly UtilisateurRepository $utilisateurs, private readonly PasswordPolicy $politique)
    {
        parent::__construct($ctx);
    }

    public function formulaire(Request $r): Response
    {
        if (($u = $this->ctx->auth->utilisateur()) !== null) {
            return $this->rediriger($this->ctx->rbac->accueil($u));
        }

        return Response::html($this->ctx->vue->rendre('auth/connexion', ['titre' => 'Connexion', 'retour' => $r->query('retour'), 'login' => ''], null));
    }

    public function connexion(Request $r): Response
    {
        $login = (string) $r->post('login', '');
        $erreur = $this->ctx->auth->connecter($login, (string) $r->post('mot_de_passe', ''));
        if ($erreur !== null) {
            return Response::html($this->ctx->vue->rendre('auth/connexion', ['titre' => 'Connexion', 'erreur' => $erreur, 'login' => $login, 'retour' => $r->post('retour')], null), 401);
        }
        $u = $this->utilisateur();
        $retour = (string) $r->post('retour', '');
        // Redirection interne uniquement (pas d'open redirect vers un autre site)
        $cible = preg_match('#^/(?!/)[\w\-/]*$#', $retour) ? $retour : $this->ctx->rbac->accueil($u);

        return $this->rediriger($cible, 'succes', 'Bienvenue, ' . $u->nomComplet . '.');
    }

    public function deconnexion(Request $r): Response
    {
        $this->ctx->auth->deconnecter();

        return Response::redirection('/connexion');
    }

    public function formulaireMotDePasse(Request $r): Response
    {
        return $this->page('auth/mot-de-passe', 'Changer mon mot de passe', ['erreurs' => []]);
    }

    public function changerMotDePasse(Request $r): Response
    {
        $u = $this->utilisateur();
        $actuel = (string) $r->post('actuel', '');
        $nouveau = (string) $r->post('nouveau', '');
        $erreurs = [];
        if (!$this->ctx->auth->verifierMotDePasseActuel($u->id, $actuel)) {
            $erreurs[] = 'Le mot de passe actuel est incorrect.';
        }
        if ($nouveau !== (string) $r->post('confirmation', '')) {
            $erreurs[] = 'La confirmation ne correspond pas au nouveau mot de passe.';
        }
        if ($nouveau === $actuel) {
            $erreurs[] = 'Le nouveau mot de passe doit être différent de l\'actuel.';
        }
        $problemes = $this->politique->verifier($nouveau, $u->login);
        if ($problemes !== []) {
            $erreurs[] = 'Le mot de passe doit contenir ' . implode(', ', $problemes) . '.';
        }
        if ($erreurs !== []) {
            return $this->page('auth/mot-de-passe', 'Changer mon mot de passe', ['erreurs' => $erreurs]);
        }
        $this->utilisateurs->changerMotDePasse($u->id, $this->politique->hacher($nouveau), false);
        $this->ctx->session->regenerer();
        $this->ctx->journal->journaliser('MOT_DE_PASSE_CHANGE');

        return $this->rediriger($this->ctx->rbac->accueil($u), 'succes', 'Mot de passe modifié.');
    }
}
