<?php

declare(strict_types=1);

namespace SagePilot\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SagePilot\Domain\Utilisateur;
use SagePilot\Security\Permission as P;
use SagePilot\Security\Rbac;
use SagePilot\Security\Role;

final class RbacTest extends TestCase
{
    private Rbac $rbac;

    protected function setUp(): void
    {
        $this->rbac = new Rbac();
    }

    public static function utilisateur(Role $role, ?int $depot = null, bool $actif = true): Utilisateur
    {
        return new Utilisateur(1, 'u', 'Test Utilisateur', 'u@test.local', $role, $depot, null, $actif, false);
    }

    /** @return iterable<string, array{Role, string, bool}> */
    public static function matrice(): iterable
    {
        yield 'admin sauvegarde' => [Role::Admin, P::ADMIN_SAUVEGARDE, true];
        yield 'admin utilisateurs' => [Role::Admin, P::UTILISATEURS, true];
        yield 'contrôleur tableau de bord' => [Role::Controleur, P::DASHBOARD, true];
        yield 'contrôleur rapports' => [Role::Controleur, P::RAPPORTS_GENERER, true];
        yield 'contrôleur sans admin' => [Role::Controleur, P::ADMIN_SANTE, false];
        yield 'contrôleur sans gestion des comptes' => [Role::Controleur, P::UTILISATEURS, false];
        yield 'magasinier stock' => [Role::Magasinier, P::STOCK, true];
        yield 'magasinier seuils' => [Role::Magasinier, P::STOCK_SEUILS, true];
        yield 'magasinier sans chiffres financiers' => [Role::Magasinier, P::DASHBOARD, false];
        yield 'magasinier sans prix' => [Role::Magasinier, P::ARTICLES_MODIFIER, false];
        yield 'magasinier ne traite pas les tickets' => [Role::Magasinier, P::TICKETS_TRAITER, false];
    }

    #[DataProvider('matrice')]
    public function testMatriceDesDroits(Role $role, string $permission, bool $attendu): void
    {
        self::assertSame($attendu, $this->rbac->peut(self::utilisateur($role, $role === Role::Magasinier ? 2 : null), $permission));
    }

    public function testCompteDesactiveOuAbsentNaAucunDroit(): void
    {
        self::assertFalse($this->rbac->peut(self::utilisateur(Role::Admin, null, false), P::WIKI));
        self::assertFalse($this->rbac->peut(null, P::WIKI));
    }

    public function testLeDepotDuMagasinierEstImposeQuelQueSoitLeParametre(): void
    {
        $magasinier = self::utilisateur(Role::Magasinier, 2);
        self::assertSame(2, $this->rbac->depotAutorise($magasinier, 1));
        self::assertSame(2, $this->rbac->depotAutorise($magasinier, null));
        self::assertTrue($this->rbac->peutAgirSurDepot($magasinier, 2));
        self::assertFalse($this->rbac->peutAgirSurDepot($magasinier, 1));
    }

    public function testLesAutresRolesChoisissentLeurDepot(): void
    {
        $controleur = self::utilisateur(Role::Controleur);
        self::assertSame(3, $this->rbac->depotAutorise($controleur, 3));
        self::assertNull($this->rbac->depotAutorise($controleur, null));
        self::assertTrue($this->rbac->peutAgirSurDepot($controleur, 4));
    }

    public function testPageDAccueilSelonLeRole(): void
    {
        self::assertSame('/', $this->rbac->accueil(self::utilisateur(Role::Controleur)));
        self::assertSame('/stock', $this->rbac->accueil(self::utilisateur(Role::Magasinier, 1)));
    }
}
