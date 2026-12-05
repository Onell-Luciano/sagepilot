<?php

declare(strict_types=1);

namespace SagePilot\Security;

use SagePilot\Domain\Utilisateur;
use SagePilot\Repository\JournalRepository;

/**
 * Journal des actions d'administration et de sécurité (connexions, échecs,
 * sauvegardes, restaurations, gestion des droits…). Complète l'audit des
 * données, fait par triggers côté SQL Server.
 */
final class AuditLogger
{
    private ?Utilisateur $utilisateur = null;
    private ?string $ip = null;
    /** Auteur des actions sans utilisateur connecté (ligne de commande, planificateur) */
    private string $auteurParDefaut = 'anonyme';

    public function __construct(private readonly JournalRepository $journal)
    {
    }

    public function contexte(?Utilisateur $utilisateur, ?string $ip): void
    {
        $this->utilisateur = $utilisateur;
        $this->ip = $ip;
    }

    /** Change l'utilisateur sans perdre l'adresse IP de la requête (après connexion). */
    public function definirUtilisateur(?Utilisateur $utilisateur): void
    {
        $this->utilisateur = $utilisateur;
    }

    public function definirAuteurParDefaut(string $auteur): void
    {
        $this->auteurParDefaut = $auteur;
    }

    public function journaliser(string $action, ?string $details = null, bool $succes = true, ?string $login = null): void
    {
        try {
            $this->journal->ecrire(
                $this->utilisateur?->id,
                $login ?? $this->utilisateur->login ?? $this->auteurParDefaut,
                $action,
                $details,
                $this->ip,
                $succes,
            );
        } catch (\Throwable $e) {
            // Le journal ne doit jamais bloquer l'action, mais l'incident est tracé côté serveur
            error_log('Journal indisponible : ' . $e->getMessage());
        }
    }
}
