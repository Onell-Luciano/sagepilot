<?php

declare(strict_types=1);

namespace SagePilot\Repository;

final class TacheRepository extends ProcedureRepository
{
    /** @return list<array<string, mixed>> */
    public function liste(): array
    {
        return $this->lignes('dbo.sp_Tache_Liste');
    }

    public function debut(string $code): void
    {
        $this->action('dbo.sp_Tache_Debut', ['Code' => $code]);
    }

    public function fin(string $code, bool $succes, ?string $message): void
    {
        $this->action('dbo.sp_Tache_Fin', ['Code' => $code, 'Statut' => $succes ? 'OK' : 'ECHEC', 'Message' => $message === null ? null : mb_substr($message, 0, 1000)]);
    }
}
