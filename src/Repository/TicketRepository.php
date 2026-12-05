<?php

declare(strict_types=1);

namespace SagePilot\Repository;

final class TicketRepository extends ProcedureRepository
{
    /** @return list<array<string, mixed>> */
    public function liste(?string $statut, ?int $depot, ?int $demandeur, ?string $categorie): array
    {
        return $this->lignes('dbo.sp_Ticket_Liste', ['Statut' => $statut, 'DE_No' => $depot, 'Demandeur' => $demandeur, 'Categorie' => $categorie]);
    }

    /** @return array<string, mixed>|null */
    public function detail(int $id): ?array
    {
        return $this->ligne('dbo.sp_Ticket_Detail', ['TK_Id' => $id]);
    }

    /** @return list<array<string, mixed>> */
    public function commentaires(int $id, bool $avecInternes): array
    {
        return $this->lignes('dbo.sp_Ticket_Commentaires', ['TK_Id' => $id, 'AvecInternes' => $avecInternes]);
    }

    /** @return array<string, mixed> */
    public function creer(string $titre, string $description, string $categorie, int $priorite, int $depot, int $demandeur): array
    {
        return $this->ligne('dbo.sp_Ticket_Creer', [
            'Titre' => $titre, 'Description' => $description, 'Categorie' => $categorie, 'Priorite' => $priorite, 'DE_No' => $depot, 'Demandeur' => $demandeur,
        ]) ?? [];
    }

    public function commenter(int $id, int $utilisateur, string $texte, bool $interne): void
    {
        $this->action('dbo.sp_Ticket_Commenter', ['TK_Id' => $id, 'UT_Id' => $utilisateur, 'Texte' => $texte, 'Interne' => $interne]);
    }

    public function changerStatut(int $id, string $statut, ?int $assigne, ?string $diagnostic): void
    {
        $this->action('dbo.sp_Ticket_ChangerStatut', ['TK_Id' => $id, 'Statut' => $statut, 'Assigne' => $assigne, 'Diagnostic' => $diagnostic]);
    }

    /** @return array<string, mixed> */
    public function kpi(int $jours = 90, ?int $depot = null): array
    {
        return $this->ligne('dbo.sp_Ticket_Kpi', ['Jours' => $jours, 'DE_No' => $depot]) ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function repartition(string $axe, int $jours = 90): array
    {
        return $this->lignes('dbo.sp_Ticket_KpiRepartition', ['Jours' => $jours, 'Axe' => $axe]);
    }
}
