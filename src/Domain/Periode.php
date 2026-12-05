<?php

declare(strict_types=1);

namespace SagePilot\Domain;

use DateTimeImmutable;

/** Période d'analyse validée (objet-valeur immuable). */
final class Periode
{
    public function __construct(public readonly DateTimeImmutable $debut, public readonly DateTimeImmutable $fin)
    {
        if ($debut > $fin) {
            throw new \InvalidArgumentException('La date de début doit précéder la date de fin.');
        }
    }

    /** Par défaut : du 1er janvier de l'année à aujourd'hui. Dates invalides ignorées, bornes inversées remises dans l'ordre. */
    public static function depuisSaisie(?string $debut, ?string $fin, ?DateTimeImmutable $aujourdhui = null): self
    {
        $aujourdhui ??= new DateTimeImmutable('today');
        $d = self::date($debut) ?? $aujourdhui->setDate((int) $aujourdhui->format('Y'), 1, 1);
        $f = self::date($fin) ?? $aujourdhui;

        return $d <= $f ? new self($d, $f) : new self($f, $d);
    }

    /** Mois civil complet, à partir de « AAAA-MM ». */
    public static function mois(string $aaaaMm): self
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m', $aaaaMm);
        if ($d === false || $d->format('Y-m') !== $aaaaMm) {
            throw new \InvalidArgumentException("Mois invalide : {$aaaaMm} (attendu AAAA-MM).");
        }

        return new self($d, $d->modify('last day of this month'));
    }

    public function moisPrecedent(): self
    {
        $d = $this->debut->modify('first day of previous month');

        return new self($d, $d->modify('last day of this month'));
    }

    public function anneePrecedente(): self
    {
        return new self($this->debut->modify('-1 year'), $this->fin->modify('-1 year'));
    }

    public function libelle(): string
    {
        return $this->debut->format('d/m/Y') . ' – ' . $this->fin->format('d/m/Y');
    }

    /** @return array{debut: string, fin: string} */
    public function enParametres(): array
    {
        return ['debut' => $this->debut->format('Y-m-d'), 'fin' => $this->fin->format('Y-m-d')];
    }

    private static function date(?string $valeur): ?DateTimeImmutable
    {
        if ($valeur === null) {
            return null;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        return $d !== false && $d->format('Y-m-d') === $valeur ? $d : null;
    }
}
