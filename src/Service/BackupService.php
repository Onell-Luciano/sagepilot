<?php

declare(strict_types=1);

namespace SagePilot\Service;

use SagePilot\Repository\AdminRepository;
use SagePilot\Security\AuditLogger;

/** Sauvegardes, tests de restauration et maintenance, avec journalisation. */
final class BackupService
{
    public const TYPES = ['FULL', 'DIFF', 'LOG'];

    public function __construct(private readonly AdminRepository $admin, private readonly AuditLogger $journal)
    {
    }

    /** @return array<string, mixed> */
    public function sauvegarder(string $type, string $origine, string $utilisateur): array
    {
        if (!in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException('Type de sauvegarde inconnu.');
        }
        $r = $this->admin->sauvegarder($type, $origine, $utilisateur);
        $ok = (bool) ($r['SV_VerifOk'] ?? false);
        $this->journal->journaliser('SAUVEGARDE', sprintf('%s %s — %s', $type, $origine, $ok ? basename((string) $r['SV_Fichier']) : (string) ($r['SV_Message'] ?? 'échec')), $ok);

        return $r;
    }

    /** @return array<string, mixed> */
    public function testerRestauration(string $utilisateur): array
    {
        $r = $this->admin->testerRestauration($utilisateur);
        $ok = (bool) ($r['TR_CheckDbOk'] ?? false);
        $this->journal->journaliser('RESTAURATION_TEST', $ok
            ? sprintf('RTO %s, CHECKDB OK, %d lignes', Format::duree((int) $r['TR_DureeTotaleMs']), (int) $r['TR_NbLignes'])
            : (string) ($r['TR_Message'] ?? 'échec'), $ok);

        return $r;
    }

    /** @return list<array<string, mixed>> */
    public function maintenance(string $utilisateur, ?string $table = null, ?string $index = null, bool $forcer = false): array
    {
        $r = $this->admin->maintenance($utilisateur, $table, $index, $forcer);
        $echecs = array_filter($r, static fn (array $l) => $l['Message'] !== 'OK');
        $this->journal->journaliser('MAINTENANCE_INDEX', sprintf('%d index traité(s)%s', count($r),
            $index ? " ({$table}.{$index})" : ''), $echecs === []);

        return $r;
    }
}
