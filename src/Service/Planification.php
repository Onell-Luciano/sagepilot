<?php

declare(strict_types=1);

namespace SagePilot\Service;

use DateTimeImmutable;

/**
 * Règle de planification façon cron, réduite à l'essentiel. Une tâche est
 * « due » si sa dernière exécution précède la dernière échéance passée :
 * un redémarrage du planificateur rattrape donc une échéance manquée.
 */
final class Planification
{
    private function __construct(
        private readonly string $type,
        private readonly int $heure = 0,
        private readonly int $minute = 0,
        private readonly int $jour = 1,
    ) {
    }

    public static function horaire(int $minute = 0): self
    {
        return new self('horaire', 0, $minute);
    }

    public static function quotidien(int $heure, int $minute = 0): self
    {
        return new self('quotidien', $heure, $minute);
    }

    /** @param int $jourIso 1 = lundi … 7 = dimanche */
    public static function hebdomadaire(int $jourIso, int $heure, int $minute = 0): self
    {
        return new self('hebdomadaire', $heure, $minute, $jourIso);
    }

    public static function mensuel(int $jour, int $heure, int $minute = 0): self
    {
        return new self('mensuel', $heure, $minute, $jour);
    }

    public function derniereEcheance(DateTimeImmutable $maintenant): DateTimeImmutable
    {
        $base = $maintenant->setTime($this->heure, $this->minute);
        $echeance = match ($this->type) {
            'horaire' => $maintenant->setTime((int) $maintenant->format('G'), $this->minute),
            'quotidien' => $base,
            'hebdomadaire' => $base->modify('-' . (((int) $maintenant->format('N') - $this->jour + 7) % 7) . ' days'),
            'mensuel' => $base->setDate((int) $maintenant->format('Y'), (int) $maintenant->format('n'), $this->jour),
            default => throw new \LogicException('Planification inconnue'),
        };
        if ($echeance <= $maintenant) {
            return $echeance;
        }

        return match ($this->type) {
            'horaire' => $echeance->modify('-1 hour'),
            'quotidien' => $echeance->modify('-1 day'),
            'hebdomadaire' => $echeance->modify('-7 days'),
            'mensuel' => $echeance->modify('-1 month'),
        };
    }

    public function estDue(DateTimeImmutable $maintenant, ?DateTimeImmutable $derniereExecution): bool
    {
        return $derniereExecution === null || $derniereExecution < $this->derniereEcheance($maintenant);
    }
}
