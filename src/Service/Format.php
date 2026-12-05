<?php

declare(strict_types=1);

namespace SagePilot\Service;

/** Mise en forme française : montants en ariary, pourcentages, dates, durées. */
final class Format
{
    private const MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    private const MOIS_LONGS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    private const ESPACE = "\u{202F}";

    public static function montant(float|int|string|null $v): string
    {
        return number_format((float) $v, 0, ',', self::ESPACE) . "\u{00A0}Ar";
    }

    /** 12,4 M Ar — pour les cartes KPI */
    public static function montantCourt(float|int|string|null $v): string
    {
        $v = (float) $v;

        return match (true) {
            abs($v) >= 1e9 => number_format($v / 1e9, 2, ',', self::ESPACE) . "\u{00A0}Md\u{00A0}Ar",
            abs($v) >= 1e6 => number_format($v / 1e6, 1, ',', self::ESPACE) . "\u{00A0}M\u{00A0}Ar",
            default => self::montant($v),
        };
    }

    public static function nombre(float|int|string|null $v, int $decimales = 0): string
    {
        return number_format((float) $v, $decimales, ',', self::ESPACE);
    }

    public static function pct(float|int|string|null $v, bool $signe = false, int $decimales = 1): string
    {
        if ($v === null || $v === '') {
            return '—';
        }
        $texte = number_format((float) $v, $decimales, ',', self::ESPACE) . "\u{00A0}%";

        return $signe && (float) $v > 0 ? '+' . $texte : $texte;
    }

    /** Écart en points de pourcentage : +0,4 pt */
    public static function points(float $v): string
    {
        return ($v > 0 ? '+' : '') . number_format($v, 1, ',', self::ESPACE) . "\u{00A0}pt";
    }

    public static function date(\DateTimeInterface|string|null $d, bool $heure = false): string
    {
        if ($d === null || $d === '') {
            return '—';
        }
        $date = is_string($d) ? new \DateTimeImmutable($d) : $d;

        return $date->format($heure ? 'd/m/Y H:i' : 'd/m/Y');
    }

    public static function mois(int $n): string
    {
        return self::MOIS[$n - 1] ?? '';
    }

    public static function moisLong(\DateTimeInterface $d): string
    {
        return self::MOIS_LONGS[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
    }

    public static function duree(int|float|null $ms): string
    {
        if ($ms === null) {
            return '—';
        }

        return $ms < 1000 ? self::nombre($ms) . "\u{00A0}ms" : number_format($ms / 1000, 1, ',', '') . "\u{00A0}s";
    }

    public static function heures(float|int|string|null $h): string
    {
        if ($h === null || $h === '') {
            return '—';
        }
        $h = (float) $h;

        return $h < 48 ? number_format($h, 1, ',', '') . "\u{00A0}h" : number_format($h / 24, 1, ',', '') . "\u{00A0}j";
    }

    public static function octets(int|float|null $o): string
    {
        if ($o === null) {
            return '—';
        }

        return match (true) {
            $o >= 1073741824 => number_format($o / 1073741824, 2, ',', '') . "\u{00A0}Go",
            $o >= 1048576 => number_format($o / 1048576, 1, ',', '') . "\u{00A0}Mo",
            default => number_format($o / 1024, 0, ',', '') . "\u{00A0}Ko",
        };
    }
}
