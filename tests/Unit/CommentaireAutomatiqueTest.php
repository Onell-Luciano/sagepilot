<?php

declare(strict_types=1);

namespace SagePilot\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SagePilot\Service\CommentaireAutomatique;

final class CommentaireAutomatiqueTest extends TestCase
{
    private CommentaireAutomatique $c;

    /** @var list<array<string, mixed>> */
    private array $familles = [
        ['FA_Intitule' => 'Informatique', 'CA_HT' => 600, 'CA_Ref' => 480, 'Ecart' => 120],
        ['FA_Intitule' => 'Mobilier de bureau', 'CA_HT' => 200, 'CA_Ref' => 220, 'Ecart' => -20],
        ['FA_Intitule' => 'Réseau', 'CA_HT' => 320, 'CA_Ref' => 300, 'Ecart' => 20],
    ];

    protected function setUp(): void
    {
        $this->c = new CommentaireAutomatique();
    }

    public function testHausseAvecFamilleMotrice(): void
    {
        $phrases = $this->c->rediger(['CA_HT' => 1120, 'Taux_Marge' => 26.5], ['CA_HT' => 1000, 'Taux_Marge' => 26.4], $this->familles);
        self::assertStringStartsWith('Chiffre d\'affaires en hausse de 12,0', $phrases[0]);
        self::assertStringContainsString('porté par la famille Informatique', $phrases[0]);
        self::assertStringContainsString('Taux de marge stable', $phrases[1]);
    }

    public function testBaisseAttribueeALaFamilleQuiRecule(): void
    {
        $phrases = $this->c->rediger(['CA_HT' => 900], ['CA_HT' => 1000], $this->familles);
        self::assertStringContainsString('en baisse de 10,0', $phrases[0]);
        self::assertStringContainsString('pénalisé par la famille Mobilier de bureau', $phrases[0]);
    }

    public function testVariationFaibleEstStable(): void
    {
        self::assertSame('stable', $this->c->sens(1.5));
        self::assertSame('hausse', $this->c->sens(2.0));
        self::assertSame('baisse', $this->c->sens(-7.3));
        self::assertStringStartsWith('Chiffre d\'affaires stable', $this->c->rediger(['CA_HT' => 1010], ['CA_HT' => 1000], $this->familles)[0]);
    }

    public function testBaisseDeMargeSignalee(): void
    {
        $phrases = $this->c->rediger(['CA_HT' => 1000, 'Taux_Marge' => 24.0], ['CA_HT' => 1000, 'Taux_Marge' => 26.0], []);
        self::assertStringContainsString('−2,0', str_replace('-', '−', $phrases[1]));
        self::assertStringContainsString('à surveiller', $phrases[1]);
    }

    public function testAlertesDeStock(): void
    {
        $phrases = $this->c->rediger(['CA_HT' => 0], ['CA_HT' => 0], [], 'M-1', ['NbRuptures' => 1, 'NbSousMini' => 12]);
        self::assertSame('Stock : 1 rupture et 12 articles sous le seuil minimum à réapprovisionner.', end($phrases));
    }

    public function testSansReference(): void
    {
        self::assertStringContainsString('sans point de comparaison', $this->c->rediger(['CA_HT' => 5e6], ['CA_HT' => 0], [])[0]);
    }
}
