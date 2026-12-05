<?php

declare(strict_types=1);

namespace SagePilot\Service;

use DateTimeImmutable;
use SagePilot\Repository\AdminRepository;
use SagePilot\Repository\RapportRepository;
use SagePilot\Repository\TacheRepository;
use SagePilot\Repository\UtilisateurRepository;

/**
 * Remplace SQL Server Agent, absent de l'édition Express : exécute les
 * tâches planifiées (sauvegardes, maintenance, rapport CFO, alertes) et
 * trace chaque exécution dans SP_TACHE. Sous Windows, le même rôle est
 * tenu par le Planificateur de tâches + sqlcmd (docs/planification-windows.md).
 */
final class Planificateur
{
    public const UTILISATEUR = 'planificateur';

    /** @var array<string, Planification> */
    private array $planifications;

    public function __construct(
        private readonly TacheRepository $taches,
        private readonly BackupService $sauvegardes,
        private readonly AdminRepository $admin,
        private readonly ReportService $rapports,
        private readonly RapportRepository $historiqueRapports,
        private readonly UtilisateurRepository $utilisateurs,
        private readonly Mailer $mailer,
    ) {
        $this->planifications = [
            'SAUVEGARDE_FULL' => Planification::quotidien(2, 0),
            'SAUVEGARDE_LOG' => Planification::horaire(15),
            'MAINTENANCE_IDX' => Planification::hebdomadaire(7, 3, 0),
            'RAPPORT_CFO' => Planification::mensuel(1, 7, 0),
            'ALERTE_SAUVEGARDE' => Planification::horaire(45),
        ];
    }

    /** @return list<string> messages des tâches exécutées */
    public function executerTachesDues(DateTimeImmutable $maintenant): array
    {
        $journal = [];
        $taches = array_column($this->taches->liste(), null, 'TA_Code');
        // Ordre logique, pas alphabétique : sauvegardes d'abord, l'alerte de sauvegarde en dernier
        foreach (array_keys($this->planifications) as $code) {
            $tache = $taches[$code] ?? null;
            if ($tache === null) {
                continue;
            }
            $planif = $this->planifications[$code];
            $derniere = $tache['TA_DerniereExecution'] ? new DateTimeImmutable((string) $tache['TA_DerniereExecution']) : null;
            if (!(bool) $tache['TA_Actif'] || !$planif->estDue($maintenant, $derniere)) {
                continue;
            }
            $journal[] = $this->executer($code, $maintenant);
        }

        return $journal;
    }

    public function executer(string $code, DateTimeImmutable $maintenant): string
    {
        $this->taches->debut($code);
        try {
            [$ok, $message] = match ($code) {
                'SAUVEGARDE_FULL' => $this->sauvegarde('FULL'),
                'SAUVEGARDE_LOG' => $this->sauvegardeJournal(),
                'MAINTENANCE_IDX' => $this->maintenance(),
                'RAPPORT_CFO' => $this->rapportCfo($maintenant),
                'ALERTE_SAUVEGARDE' => $this->alerteSauvegarde(),
                default => [false, 'Tâche inconnue'],
            };
        } catch (\Throwable $e) {
            [$ok, $message] = [false, $e->getMessage()];
        }
        $this->taches->fin($code, $ok, $message);

        return sprintf('[%s] %s : %s', $ok ? 'OK' : 'ÉCHEC', $code, $message);
    }

    /** @return array{0: bool, 1: string} */
    private function sauvegarde(string $type): array
    {
        $r = $this->sauvegardes->sauvegarder($type, 'PLANIFIEE', self::UTILISATEUR);

        return [(bool) $r['SV_VerifOk'], (string) $r['SV_Message']];
    }

    /** @return array{0: bool, 1: string} */
    private function sauvegardeJournal(): array
    {
        // Sans sauvegarde complète, une sauvegarde du journal est impossible : on fait la complète d'abord
        if (($this->admin->syntheseSauvegardes()['DerniereFull'] ?? null) === null) {
            return $this->sauvegarde('FULL');
        }

        return $this->sauvegarde('LOG');
    }

    /** @return array{0: bool, 1: string} */
    private function maintenance(): array
    {
        $r = $this->sauvegardes->maintenance(self::UTILISATEUR);
        $echecs = array_filter($r, static fn (array $l) => $l['Message'] !== 'OK');

        return [$echecs === [], count($r) . ' index réorganisé(s) ou reconstruit(s)'];
    }

    /** @return array{0: bool, 1: string} */
    private function rapportCfo(DateTimeImmutable $maintenant): array
    {
        $mois = $maintenant->modify('first day of previous month')->format('Y-m');
        if ($this->historiqueRapports->existePlanifie(ReportService::TYPE_CFO, $mois)) {
            return [true, "Rapport {$mois} déjà généré"];
        }
        $r = $this->rapports->genererCfo($mois, 'PLANIFIEE', self::UTILISATEUR, true);

        return [true, $r['message']];
    }

    /** @return array{0: bool, 1: string} */
    private function alerteSauvegarde(): array
    {
        $s = $this->admin->syntheseSauvegardes();
        if (($s['Statut'] ?? '') === 'OK') {
            return [true, 'Dernière sauvegarde complète il y a ' . Format::heures($s['AgeFullHeures'])];
        }
        $admins = array_values(array_filter(array_map(
            static fn (array $u) => $u['UT_Role'] === 'ADMIN' && $u['UT_Actif'] ? (string) $u['UT_Email'] : null,
            $this->utilisateurs->liste(),
        )));
        $this->mailer->envoyer($admins, '⚠ SagePilot — aucune sauvegarde récente de SAGE_DEMO',
            sprintf('<p>La dernière sauvegarde complète date de <strong>%s</strong> (seuil : %d h).</p><p>Vérifiez le planificateur et l\'espace disque, puis lancez une sauvegarde depuis Admin &amp; santé.</p>',
                Format::date($s['DerniereFull'] ?? null, true), (int) ($s['SeuilHeures'] ?? 24)));

        return [false, 'Alerte envoyée aux administrateurs'];
    }
}
