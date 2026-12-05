<?php

declare(strict_types=1);

namespace SagePilot\Repository;

final class RapportRepository extends ProcedureRepository
{
    public function enregistrer(string $type, string $periode, string $fichier, ?string $destinataires, bool $envoye, string $origine, string $utilisateur, ?string $message): int
    {
        $ligne = $this->ligne('dbo.sp_Rapport_Enregistrer', [
            'Type' => $type, 'Periode' => $periode, 'Fichier' => $fichier, 'Destinataires' => $destinataires,
            'Envoye' => $envoye, 'Origine' => $origine, 'Utilisateur' => $utilisateur, 'Message' => $message,
        ]);

        return (int) ($ligne['RP_Id'] ?? 0);
    }

    /** @return list<array<string, mixed>> */
    public function liste(): array
    {
        return $this->lignes('dbo.sp_Rapport_Liste');
    }

    /** @return array<string, mixed>|null */
    public function detail(int $id): ?array
    {
        return $this->ligne('dbo.sp_Rapport_Detail', ['RP_Id' => $id]);
    }

    public function existePlanifie(string $type, string $periode): bool
    {
        return (int) ($this->ligne('dbo.sp_Rapport_Existe', ['Type' => $type, 'Periode' => $periode])['Nb'] ?? 0) > 0;
    }
}
