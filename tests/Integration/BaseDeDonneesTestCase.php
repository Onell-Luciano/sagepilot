<?php

declare(strict_types=1);

namespace SagePilot\Tests\Integration;

use PDO;
use PHPUnit\Framework\TestCase;
use SagePilot\Core\Config;

/** Tests contre la vraie base SAGE_DEMO, avec les vrais comptes SQL de l'application. */
abstract class BaseDeDonneesTestCase extends TestCase
{
    protected static function connexion(string $login, string $cleMotDePasse): PDO
    {
        $c = Config::depuisEnvironnement();
        if ($c->get($cleMotDePasse) === '') {
            self::markTestSkipped('Base non configurée (lancer les tests dans le conteneur app).');
        }

        return new PDO(
            sprintf('sqlsrv:Server=%s,%s;Database=SAGE_DEMO;TrustServerCertificate=1', $c->get('DB_HOST', 'db'), $c->get('DB_PORT', '1433')),
            $login,
            $c->get($cleMotDePasse),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE => true],
        );
    }

    protected static function app(): PDO
    {
        return self::connexion('sagepilot_app', 'SAGEPILOT_APP_PASSWORD');
    }

    protected static function admin(): PDO
    {
        return self::connexion('sagepilot_admin', 'SAGEPILOT_ADMIN_PASSWORD');
    }

    protected static function bi(): PDO
    {
        return self::connexion('sagepilot_bi', 'SAGEPILOT_BI_PASSWORD');
    }

    protected static function codeErreur(callable $f): int
    {
        try {
            $f();
        } catch (\PDOException $e) {
            return (int) ($e->errorInfo[1] ?? 0);
        }

        return 0;
    }
}
