<?php

declare(strict_types=1);

namespace SagePilot\Tests\Integration;

/**
 * Le modèle de sécurité de la base, vérifié avec les vrais comptes :
 * droits minimaux, cloisonnement app / admin / BI, signature de code.
 * 229 = permission refusée sur l'objet ; 1088 = objet introuvable ou sans droit.
 */
final class SecuriteSqlTest extends BaseDeDonneesTestCase
{
    public function testLeCompteApplicatifNePeutPasLireLesTables(): void
    {
        self::assertSame(229, self::codeErreur(fn () => self::app()->query('SELECT TOP 1 * FROM dbo.F_ARTICLE')));
        self::assertSame(229, self::codeErreur(fn () => self::app()->query('SELECT TOP 1 UT_MotDePasse FROM dbo.SP_UTILISATEUR')));
    }

    public function testLeCompteApplicatifNePeutPasEcrireDirectement(): void
    {
        self::assertSame(229, self::codeErreur(fn () => self::app()->exec("UPDATE dbo.F_ARTICLE SET AR_PrixVen = 1 WHERE AR_Ref = 'INFO-ECR-STD'")));
        self::assertSame(229, self::codeErreur(fn () => self::app()->exec('DELETE FROM dbo.SP_AUDIT_LOG')));
    }

    public function testLeCompteApplicatifExecuteLesProceduresPrevues(): void
    {
        $depots = self::app()->query('EXEC dbo.sp_Depots')->fetchAll();
        self::assertCount(4, $depots);
    }

    public function testLeCompteApplicatifNePeutPasAdministrer(): void
    {
        self::assertSame(229, self::codeErreur(fn () => self::app()->query('EXEC adm.sp_Infos')));
        self::assertSame(229, self::codeErreur(fn () => self::app()->query("EXEC adm.sp_Sauvegarder @Type = 'FULL', @Utilisateur = N'test'")));
    }

    public function testLeCompteAdminPasseParLesProceduresSigneesUniquement(): void
    {
        $infos = self::admin()->query('EXEC adm.sp_Infos')->fetch();
        self::assertSame(4, $infos['EngineEdition'], 'édition Express');
        // Hors procédure signée, aucun droit serveur ni lecture des tables
        self::assertSame(229, self::codeErreur(fn () => self::admin()->query('SELECT TOP 1 * FROM dbo.F_DOCLIGNE')));
        self::assertNotSame(0, self::codeErreur(fn () => self::admin()->exec("BACKUP DATABASE SAGE_DEMO TO DISK = N'/tmp/pirate.bak'")));
        // Sans VIEW SERVER STATE, un compte ne voit que sa propre session dans les DMV
        self::assertSame([], self::admin()->query('SELECT session_id FROM sys.dm_exec_sessions WHERE session_id <> @@SPID')->fetchAll());
    }

    public function testLeCompteBiNeVoitQueLeSchemaBi(): void
    {
        self::assertGreaterThan(0, (int) self::bi()->query('SELECT COUNT(*) FROM bi.vw_FaitVentes')->fetchColumn());
        self::assertSame(229, self::codeErreur(fn () => self::bi()->query('SELECT TOP 1 * FROM dbo.F_DOCLIGNE')));
        self::assertSame(229, self::codeErreur(fn () => self::bi()->query('EXEC dbo.sp_Depots')));
    }
}
