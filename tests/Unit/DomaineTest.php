<?php

declare(strict_types=1);

namespace SagePilot\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SagePilot\Core\HttpException;
use SagePilot\Core\Router;
use SagePilot\Core\Session;
use SagePilot\Domain\Article;
use SagePilot\Domain\StatutTicket;
use SagePilot\Security\CsrfToken;
use SagePilot\Service\Format;
use SagePilot\Service\GraphiqueSvg;

final class DomaineTest extends TestCase
{
    public function testArticleRefuseLaVenteAPerte(): void
    {
        $a = new Article('INFO-ECR-STD', 'Écran', 900000, 720000, false);
        self::assertContains('Le prix de vente est inférieur au prix d\'achat (vente à perte).', $a->erreurs());
        self::assertSame([], (new Article('X', 'Écran', 500000, 720000, false))->erreurs());
        self::assertSame(30.56, (new Article('X', 'Écran', 500000, 720000, false))->tauxMarge());
    }

    public function testTransitionsDesTickets(): void
    {
        self::assertTrue(StatutTicket::Ouvert->peutPasserA(StatutTicket::EnCours));
        self::assertTrue(StatutTicket::Resolu->peutPasserA(StatutTicket::EnCours), 'réouverture');
        self::assertFalse(StatutTicket::Ouvert->peutPasserA(StatutTicket::Clos), 'on ne clôt pas sans résoudre');
        self::assertFalse(StatutTicket::Clos->peutPasserA(StatutTicket::Resolu));
    }

    public function testRouteurParametresEtErreurs(): void
    {
        $r = (new Router())->get('/tickets/{id}', [self::class, 'x'])->post('/tickets', [self::class, 'y']);
        [$route, $params] = $r->trouver('GET', '/tickets/42');
        self::assertSame(['id' => '42'], $params);
        self::assertSame('GET', $route->methode);
        try {
            $r->trouver('GET', '/tickets');
            self::fail('405 attendu');
        } catch (HttpException $e) {
            self::assertSame(405, $e->statut);
        }
        $this->expectExceptionCode(404);
        $r->trouver('GET', '/inconnu');
    }

    public function testJetonCsrf(): void
    {
        $_SESSION = [];
        $csrf = new CsrfToken(new Session());
        $jeton = $csrf->jeton();
        self::assertSame(64, strlen($jeton));
        self::assertTrue($csrf->verifier($jeton));
        self::assertFalse($csrf->verifier('faux'));
        self::assertFalse($csrf->verifier(null));
        $csrf->renouveler();
        self::assertFalse($csrf->verifier($jeton), 'renouvelé à la connexion');
    }

    public function testFormats(): void
    {
        self::assertSame("1\u{202F}234\u{202F}567\u{00A0}Ar", Format::montant(1234567));
        self::assertSame("26,99\u{00A0}Md\u{00A0}Ar", Format::montantCourt(26_985_026_950));
        self::assertSame("+8,3\u{00A0}%", Format::pct(8.33, true));
        self::assertSame('—', Format::pct(null));
        self::assertSame("3,7\u{00A0}s", Format::duree(3700));
        self::assertSame("2,0\u{00A0}j", Format::heures(48));
    }

    public function testPasDeGraduationRond(): void
    {
        self::assertSame(200.0, GraphiqueSvg::pasRond(170));
        self::assertSame(500_000_000.0, GraphiqueSvg::pasRond(310_000_000));
        self::assertStringStartsWith('data:image/svg+xml;base64,', GraphiqueSvg::dataUri(GraphiqueSvg::barres(['a'], [1.0])));
    }
}
