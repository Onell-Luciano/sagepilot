<?php

declare(strict_types=1);

namespace SagePilot\Tests\Unit;

use DateTimeImmutable as D;
use PHPUnit\Framework\TestCase;
use SagePilot\Service\Planification;

final class PlanificationTest extends TestCase
{
    public function testQuotidienAvantEtApresLHeure(): void
    {
        $p = Planification::quotidien(2, 0);
        self::assertEquals(new D('2026-12-04 02:00'), $p->derniereEcheance(new D('2026-12-05 01:59')));
        self::assertEquals(new D('2026-12-05 02:00'), $p->derniereEcheance(new D('2026-12-05 02:00')));
    }

    public function testEstDueSiEcheanceManquee(): void
    {
        $p = Planification::quotidien(2, 0);
        self::assertTrue($p->estDue(new D('2026-12-05 09:00'), new D('2026-12-04 02:00')), 'redémarrage après 02:00 : rattrapage');
        self::assertFalse($p->estDue(new D('2026-12-05 09:00'), new D('2026-12-05 02:00:05')));
        self::assertTrue($p->estDue(new D('2026-12-05 09:00'), null), 'jamais exécutée');
    }

    public function testHoraire(): void
    {
        $p = Planification::horaire(15);
        self::assertEquals(new D('2026-12-05 09:15'), $p->derniereEcheance(new D('2026-12-05 09:40')));
        self::assertEquals(new D('2026-12-05 08:15'), $p->derniereEcheance(new D('2026-12-05 09:10')));
    }

    public function testHebdomadaireLeDimanche(): void
    {
        $p = Planification::hebdomadaire(7, 3, 0);    // 2026-12-06 est un dimanche
        self::assertEquals(new D('2026-11-29 03:00'), $p->derniereEcheance(new D('2026-12-05 12:00')));
        self::assertEquals(new D('2026-12-06 03:00'), $p->derniereEcheance(new D('2026-12-06 03:30')));
    }

    public function testMensuelLePremier(): void
    {
        $p = Planification::mensuel(1, 7, 0);
        self::assertEquals(new D('2026-12-01 07:00'), $p->derniereEcheance(new D('2026-12-05 12:00')));
        self::assertEquals(new D('2026-11-01 07:00'), $p->derniereEcheance(new D('2026-12-01 06:59')));
    }
}
