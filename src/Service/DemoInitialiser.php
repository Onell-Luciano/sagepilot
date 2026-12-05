<?php

declare(strict_types=1);

namespace SagePilot\Service;

use SagePilot\Repository\UtilisateurRepository;
use SagePilot\Security\PasswordPolicy;

/**
 * Mode démonstration : donne aux comptes créés par le script SQL (mot de
 * passe inutilisable « ! ») un mot de passe de démonstration, haché ici
 * avec password_hash(). Aucun hash n'est écrit en dur dans le dépôt.
 */
final class DemoInitialiser
{
    /** Mots de passe de démonstration, publiés dans le README : à changer hors démo. */
    public const MOTS_DE_PASSE = [
        'ADMIN' => 'Admin#Demo2026',
        'CONTROLEUR' => 'Controle#Demo2026',
        'MAGASINIER' => 'Magasin#Demo2026',
    ];

    public function __construct(private readonly UtilisateurRepository $utilisateurs, private readonly PasswordPolicy $politique)
    {
    }

    /** @return list<string> comptes initialisés */
    public function initialiser(): array
    {
        $faits = [];
        foreach ($this->utilisateurs->sansMotDePasse() as $u) {
            $mdp = self::MOTS_DE_PASSE[$u['UT_Role']] ?? null;
            if ($mdp !== null) {
                $this->utilisateurs->changerMotDePasse((int) $u['UT_Id'], $this->politique->hacher($mdp), false);
                $faits[] = (string) $u['UT_Login'];
            }
        }

        return $faits;
    }
}
