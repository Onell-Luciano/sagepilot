<?php

declare(strict_types=1);

namespace SagePilot\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use SagePilot\Domain\Periode;

final class PeriodeTest extends TestCase
{
    public function testParDefautDuPremierJanvierAAujourdhui(): void
    {
        $p = Periode::depuisSaisie(null, null, new DateTimeImmutable('2026-12-05'));
        self::assertSame(['debut' => '2026-01-01', 'fin' => '2026-12-05'], $p->enParametres());
    }

    public function testDatesInvalidesIgnorees(): void
    {
        $p = Periode::depuisSaisie('2026-02-30', 'pas-une-date', new DateTimeImmutable('2026-06-15'));
        self::assertSame(['debut' => '2026-01-01', 'fin' => '2026-06-15'], $p->enParametres());
    }

    public function testBornesInverseesRemisesDansLOrdre(): void
    {
        self::assertSame(['debut' => '2026-03-01', 'fin' => '2026-05-31'], Periode::depuisSaisie('2026-05-31', '2026-03-01')->enParametres());
    }

    public function testMoisCompletEtMoisPrecedent(): void
    {
        $mars = Periode::mois('2024-03');
        self::assertSame(['debut' => '2024-03-01', 'fin' => '2024-03-31'], $mars->enParametres());
        self::assertSame(['debut' => '2024-02-01', 'fin' => '2024-02-29'], $mars->moisPrecedent()->enParametres(), 'année bissextile');
        self::assertSame(['debut' => '2023-03-01', 'fin' => '2023-03-31'], $mars->anneePrecedente()->enParametres());
    }

    public function testMoisInvalideRefuse(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Periode::mois('2026-13');
    }
}
