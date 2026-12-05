<?php

declare(strict_types=1);

namespace SagePilot\Repository;

use SagePilot\Domain\Periode;

final class JournalRepository extends ProcedureRepository
{
    public function ecrire(?int $utilisateurId, string $login, string $action, ?string $details, ?string $ip, bool $succes): void
    {
        $this->action('dbo.sp_Journal_Ecrire', [
            'UT_Id' => $utilisateurId, 'Login' => mb_substr($login, 0, 50), 'Action' => $action,
            'Details' => $details === null ? null : mb_substr($details, 0, 1000), 'Ip' => $ip, 'Succes' => $succes,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function liste(Periode $p, ?string $action, ?string $login, bool $echecsSeuls): array
    {
        return $this->lignes('dbo.sp_Journal_Liste', [
            'Debut' => $p->debut->format('Y-m-d'), 'Fin' => $p->fin->format('Y-m-d'), 'Action' => $action, 'Login' => $login, 'EchecsSeuls' => $echecsSeuls,
        ]);
    }

    /** @return list<string> */
    public function actions(): array
    {
        return array_column($this->lignes('dbo.sp_Journal_Actions'), 'JA_Action');
    }

    /** @return list<array<string, mixed>> */
    public function audit(Periode $p, ?string $table, ?string $utilisateur): array
    {
        return $this->lignes('dbo.sp_Audit_Liste', [
            'Debut' => $p->debut->format('Y-m-d'), 'Fin' => $p->fin->format('Y-m-d'), 'Table' => $table, 'Utilisateur' => $utilisateur,
        ]);
    }

    /** @return array<string, mixed> */
    public function synthese(): array
    {
        return $this->ligne('dbo.sp_Securite_Synthese') ?? [];
    }
}
