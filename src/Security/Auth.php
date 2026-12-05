<?php

declare(strict_types=1);

namespace SagePilot\Security;

use SagePilot\Core\Session;
use SagePilot\Domain\Utilisateur;
use SagePilot\Repository\UtilisateurRepository;

/**
 * Authentification : password_verify (Argon2id), verrouillage après 5 échecs,
 * message d'erreur identique que le compte existe ou non, temps de réponse
 * constant (vérification d'un hash factice si le compte n'existe pas).
 */
final class Auth
{
    public const MESSAGE_ECHEC = 'Identifiant ou mot de passe incorrect.';
    private const CLE_SESSION = 'utilisateur_id';

    private ?Utilisateur $courant = null;
    private bool $charge = false;

    public function __construct(
        private readonly UtilisateurRepository $utilisateurs,
        private readonly Session $session,
        private readonly CsrfToken $csrf,
        private readonly AuditLogger $journal,
        private readonly PasswordPolicy $politique,
    ) {
    }

    /** @return string|null message d'erreur, null si la connexion réussit */
    public function connecter(string $login, string $motDePasse): ?string
    {
        $ligne = $login === '' ? null : $this->utilisateurs->parLogin($login);
        $hash = is_array($ligne) ? (string) $ligne['UT_MotDePasse'] : '';

        // Hash factice : même coût de calcul quand le compte n'existe pas (pas d'énumération par le temps)
        $valide = password_verify($motDePasse, $hash !== '' && $hash !== '!' ? $hash : $this->hashFactice());

        if ($ligne === null) {
            $this->journal->journaliser('CONNEXION', 'Identifiant inconnu', false, $login);

            return self::MESSAGE_ECHEC;
        }

        $id = (int) $ligne['UT_Id'];
        $verrou = $ligne['UT_VerrouilleJusqua'] ? new \DateTimeImmutable((string) $ligne['UT_VerrouilleJusqua']) : null;
        if ($verrou !== null && $verrou > new \DateTimeImmutable()) {
            $this->journal->journaliser('CONNEXION', 'Tentative sur compte verrouillé', false, $login);

            return sprintf('Compte temporairement verrouillé après plusieurs échecs. Réessayez après %s ou contactez le support.', $verrou->format('H:i'));
        }
        if (!(bool) $ligne['UT_Actif']) {
            $this->journal->journaliser('CONNEXION', 'Compte désactivé', false, $login);

            return self::MESSAGE_ECHEC;
        }
        if (!$valide || $hash === '!') {
            $etat = $this->utilisateurs->connexionEchouee($id);
            $verrouille = !empty($etat['UT_VerrouilleJusqua']);
            $this->journal->journaliser('CONNEXION', 'Mot de passe incorrect' . ($verrouille ? ' — compte verrouillé 15 min' : ''), false, $login);

            return self::MESSAGE_ECHEC;
        }

        // Rehachage transparent si l'algorithme ou le coût par défaut a évolué
        if (password_needs_rehash($hash, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT)) {
            $this->utilisateurs->changerMotDePasse($id, $this->politique->hacher($motDePasse), (bool) $ligne['UT_DoitChangerMdp']);
        }

        $this->session->regenerer();          // anti fixation de session
        $this->csrf->renouveler();
        $this->session->set(self::CLE_SESSION, $id);
        $this->utilisateurs->connexionReussie($id);
        $this->charge = false;
        $this->journal->definirUtilisateur($this->utilisateur());
        $this->journal->journaliser('CONNEXION', null, true, $login);

        return null;
    }

    public function deconnecter(): void
    {
        $this->journal->journaliser('DECONNEXION');
        $this->session->detruire();
        $this->courant = null;
    }

    /** Utilisateur connecté, relu en base à chaque requête : un compte désactivé est déconnecté aussitôt. */
    public function utilisateur(): ?Utilisateur
    {
        if (!$this->charge) {
            $this->charge = true;
            $id = $this->session->get(self::CLE_SESSION);
            $ligne = is_int($id) ? $this->utilisateurs->parId($id) : null;
            $this->courant = $ligne !== null && (bool) $ligne['UT_Actif'] ? Utilisateur::depuisLigne($ligne) : null;
            if ($this->courant === null && $id !== null) {
                $this->session->supprimer(self::CLE_SESSION);
            }
        }

        return $this->courant;
    }

    public function verifierMotDePasseActuel(int $id, string $motDePasse): bool
    {
        $ligne = $this->utilisateurs->parId($id);

        return $ligne !== null && password_verify($motDePasse, (string) $ligne['UT_MotDePasse']);
    }

    private function hashFactice(): string
    {
        static $hash = null;

        return $hash ??= password_hash('factice-' . bin2hex(random_bytes(8)), defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
    }
}
