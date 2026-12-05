<?php

declare(strict_types=1);

namespace SagePilot\Controller;

use SagePilot\Core\Contexte;
use SagePilot\Core\HttpException;
use SagePilot\Core\Request;
use SagePilot\Core\Response;
use SagePilot\Repository\JournalRepository;
use SagePilot\Repository\ReferentielRepository;
use SagePilot\Repository\UtilisateurRepository;
use SagePilot\Security\PasswordPolicy;
use SagePilot\Security\Permission;
use SagePilot\Security\Role;

/** Module Sécurité & audit : comptes, droits, traçabilité. */
final class SecuriteController extends Controller
{
    public function __construct(
        Contexte $ctx,
        private readonly UtilisateurRepository $utilisateurs,
        private readonly JournalRepository $journalRepo,
        private readonly ReferentielRepository $referentiel,
        private readonly PasswordPolicy $politique,
    ) {
        parent::__construct($ctx);
    }

    public function utilisateurs(Request $r): Response
    {
        return $this->page('securite/utilisateurs', 'Utilisateurs et droits', [
            'utilisateurs' => $this->utilisateurs->liste(),
            'synthese' => $this->journalRepo->synthese(),
            'motDePasseTemporaire' => $this->lireUneFois('mdp_temporaire'),
        ]);
    }

    public function nouveau(Request $r): Response
    {
        return $this->formulaire(null, [], []);
    }

    public function fiche(Request $r): Response
    {
        $u = $this->utilisateurs->parId((int) $r->attribut('id')) ?? throw HttpException::introuvable('Utilisateur introuvable.');

        return $this->formulaire($u, $u, []);
    }

    public function creer(Request $r): Response
    {
        $saisie = $this->saisie($r);
        $erreurs = $this->valider($saisie, true);
        if ($erreurs === []) {
            $temporaire = $this->motDePasseTemporaire();
            try {
                $id = $this->utilisateurs->creer($saisie['UT_Login'], $saisie['UT_NomComplet'], $saisie['UT_Email'],
                    $this->politique->hacher($temporaire), $saisie['UT_Role'], $saisie['DE_No']);
                $this->ctx->journal->journaliser('UTILISATEUR_CREATION', "{$saisie['UT_Login']} ({$saisie['UT_Role']})");
                $this->ctx->session->set('mdp_temporaire', [$saisie['UT_Login'], $temporaire]);

                return $this->rediriger('/securite/utilisateurs', 'succes', "Compte {$saisie['UT_Login']} créé (n° {$id}).");
            } catch (\PDOException $e) {
                $erreurs[] = $this->messageSql($e);
            }
        }

        return $this->formulaire(null, $saisie, $erreurs);
    }

    public function modifier(Request $r): Response
    {
        $id = (int) $r->attribut('id');
        $existant = $this->utilisateurs->parId($id) ?? throw HttpException::introuvable('Utilisateur introuvable.');
        $saisie = $this->saisie($r) + ['UT_Login' => $existant['UT_Login']];
        $saisie['UT_Login'] = $existant['UT_Login'];
        $erreurs = $this->valider($saisie, false);
        if ($id === $this->utilisateur()->id && ($saisie['UT_Role'] !== 'ADMIN' || !$saisie['UT_Actif'])) {
            $erreurs[] = 'Vous ne pouvez pas retirer vos propres droits d\'administrateur ni désactiver votre compte.';
        }
        if ($erreurs === []) {
            try {
                $this->utilisateurs->modifier($id, $saisie['UT_NomComplet'], $saisie['UT_Email'], $saisie['UT_Role'], $saisie['DE_No'], $saisie['UT_Actif']);
                $this->ctx->journal->journaliser('UTILISATEUR_MODIFICATION', sprintf('%s : rôle %s, %s', $existant['UT_Login'], $saisie['UT_Role'], $saisie['UT_Actif'] ? 'actif' : 'désactivé'));

                return $this->rediriger('/securite/utilisateurs', 'succes', "Compte {$existant['UT_Login']} mis à jour.");
            } catch (\PDOException $e) {
                $erreurs[] = $this->messageSql($e);
            }
        }

        return $this->formulaire($existant, $saisie, $erreurs);
    }

    public function reinitialiser(Request $r): Response
    {
        $u = $this->utilisateurs->parId((int) $r->attribut('id')) ?? throw HttpException::introuvable('Utilisateur introuvable.');
        $temporaire = $this->motDePasseTemporaire();
        $this->utilisateurs->changerMotDePasse((int) $u['UT_Id'], $this->politique->hacher($temporaire), true);
        $this->ctx->journal->journaliser('MOT_DE_PASSE_REINITIALISE', (string) $u['UT_Login']);
        $this->ctx->session->set('mdp_temporaire', [(string) $u['UT_Login'], $temporaire]);

        return $this->rediriger('/securite/utilisateurs', 'succes', "Mot de passe de {$u['UT_Login']} réinitialisé : il devra le changer à la connexion.");
    }

    public function deverrouiller(Request $r): Response
    {
        $u = $this->utilisateurs->parId((int) $r->attribut('id')) ?? throw HttpException::introuvable('Utilisateur introuvable.');
        $this->utilisateurs->deverrouiller((int) $u['UT_Id']);
        $this->ctx->journal->journaliser('UTILISATEUR_DEVERROUILLAGE', (string) $u['UT_Login']);

        return $this->rediriger('/securite/utilisateurs', 'succes', "Compte {$u['UT_Login']} déverrouillé.");
    }

    public function audit(Request $r): Response
    {
        $periode = $r->query('debut') === null
            ? new \SagePilot\Domain\Periode(new \DateTimeImmutable('today -30 days'), new \DateTimeImmutable('today'))
            : $this->periode($r);
        $onglet = $r->query('vue') === 'donnees' ? 'donnees' : 'journal';

        return $this->page('securite/audit', 'Audit et traçabilité', [
            'periode' => $periode, 'onglet' => $onglet,
            'journal' => $onglet === 'journal' ? $this->journalRepo->liste($periode, $r->query('action'), $r->query('login'), $r->query('echecs') === '1') : [],
            'actions' => $this->journalRepo->actions(),
            'audit' => $onglet === 'donnees' ? $this->journalRepo->audit($periode, $r->query('table'), $r->query('auteur')) : [],
            'filtres' => ['action' => $r->query('action'), 'login' => $r->query('login'), 'echecs' => $r->query('echecs') === '1',
                          'table' => $r->query('table'), 'auteur' => $r->query('auteur')],
            'synthese' => $this->journalRepo->synthese(),
        ]);
    }

    /** Matrice des droits : RBAC applicatif + comptes SQL (défense en profondeur) */
    public function droits(Request $r): Response
    {
        $ref = new \ReflectionClass(Permission::class);

        return $this->page('securite/droits', 'Matrice des droits', [
            'permissions' => $ref->getConstants(),
            'roles' => Role::cases(),
        ]);
    }

    /**
     * @param array<string, mixed>|null $existant
     * @param array<string, mixed>      $saisie
     * @param list<string>              $erreurs
     */
    private function formulaire(?array $existant, array $saisie, array $erreurs): Response
    {
        return $this->page('securite/utilisateur', $existant ? 'Compte ' . $existant['UT_Login'] : 'Nouveau compte', [
            'existant' => $existant, 'saisie' => $saisie, 'erreurs' => $erreurs,
            'roles' => Role::cases(), 'listeDepots' => $this->referentiel->depots(),
        ]);
    }

    /** @return array{UT_Login: string, UT_NomComplet: string, UT_Email: string, UT_Role: string, DE_No: ?int, UT_Actif: bool} */
    private function saisie(Request $r): array
    {
        $role = Role::tryFrom((string) $r->post('role'))->value ?? '';

        return [
            'UT_Login' => mb_strtolower((string) $r->post('login', '')),
            'UT_NomComplet' => (string) $r->post('nom', ''),
            'UT_Email' => (string) $r->post('email', ''),
            'UT_Role' => $role,
            'DE_No' => $role === 'MAGASINIER' && filter_var($r->post('depot'), FILTER_VALIDATE_INT) !== false ? (int) $r->post('depot') : null,
            'UT_Actif' => $r->post('actif', '1') === '1',
        ];
    }

    /**
     * @param array<string, mixed> $s
     * @return list<string>
     */
    private function valider(array $s, bool $creation): array
    {
        $erreurs = [];
        if ($creation && !preg_match('/^[a-z][a-z0-9.\-]{2,49}$/', (string) $s['UT_Login'])) {
            $erreurs[] = 'Identifiant : 3 à 50 caractères, lettres minuscules, chiffres, point ou tiret.';
        }
        if (trim((string) $s['UT_NomComplet']) === '') {
            $erreurs[] = 'Le nom complet est obligatoire.';
        }
        if (filter_var($s['UT_Email'], FILTER_VALIDATE_EMAIL) === false) {
            $erreurs[] = 'Adresse e-mail invalide.';
        }
        if ($s['UT_Role'] === '') {
            $erreurs[] = 'Choisissez un rôle.';
        }
        if ($s['UT_Role'] === 'MAGASINIER' && ($s['DE_No'] === null || !isset($this->referentiel->depots()[$s['DE_No']]))) {
            $erreurs[] = 'Un magasinier doit être rattaché à un dépôt.';
        }

        return $erreurs;
    }

    private function motDePasseTemporaire(): string
    {
        // 16 caractères aléatoires, respectant la politique (minuscule, majuscule, chiffre, symbole)
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $mdp = '';
        for ($i = 0; $i < 13; $i++) {
            $mdp .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $mdp . ['#', '!', '@', '%'][random_int(0, 3)] . random_int(2, 9) . 'k';
    }

    private function lireUneFois(string $cle): mixed
    {
        $v = $this->ctx->session->get($cle);
        $this->ctx->session->supprimer($cle);

        return $v;
    }
}
