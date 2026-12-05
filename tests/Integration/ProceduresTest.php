<?php

declare(strict_types=1);

namespace SagePilot\Tests\Integration;

final class ProceduresTest extends BaseDeDonneesTestCase
{
    public function testAnalyseAbcCoherente(): void
    {
        $lignes = self::app()->query("EXEC dbo.sp_AnalyseABC @DateDebut = '2025-01-01', @DateFin = '2025-12-31'")->fetchAll();
        self::assertNotEmpty($lignes);
        self::assertSame('A', $lignes[0]['Classe'], 'le premier article est toujours en A');
        self::assertEqualsWithDelta(100.0, array_sum(array_column($lignes, 'Part_CA')), 0.5);
        self::assertEqualsWithDelta(100.0, (float) end($lignes)['PctCumul'], 0.01);
        // Classes ordonnées : jamais un A après un B, ni un B après un C
        $ordre = implode('', array_column($lignes, 'Classe'));
        self::assertMatchesRegularExpression('/^A+B+C+$/', $ordre);
    }

    public function testKpiExcluentDevisEtCommandes(): void
    {
        $kpi = self::app()->query("EXEC dbo.sp_KPI_Periode @Debut = '2025-01-01', @Fin = '2025-12-31'")->fetch();
        $mensuel = self::app()->query('EXEC dbo.sp_CA_Mensuel @Annee = 2025')->fetchAll();
        self::assertEqualsWithDelta((float) $kpi['CA_HT'], array_sum(array_column($mensuel, 'CA_HT')), 1.0, 'KPI annuel = somme des 12 mois');
        self::assertGreaterThan(0, (float) $kpi['Taux_Marge']);
    }

    public function testFormuleDeWilson(): void
    {
        $eoq = self::app()->query('EXEC dbo.sp_EOQ_Wilson')->fetchAll();
        $l = $eoq[0];
        $article = self::app()->query("EXEC dbo.sp_Article_Detail @AR_Ref = N'{$l['AR_Ref']}'")->fetch();
        $attendu = (int) ceil(sqrt(2 * (float) $l['DemandeAnnuelle'] * 150000 / (0.20 * (float) $article['AR_PrixAch'])));
        self::assertEqualsWithDelta($attendu, (int) $l['QteEconomique'], 1);
    }

    public function testErreurMetierLeveeParThrow(): void
    {
        self::assertSame(50001, self::codeErreur(fn () => self::app()->query("EXEC dbo.sp_KPI_Periode @Debut = '2026-12-31', @Fin = '2026-01-01'")->fetchAll()));
        self::assertSame(50301, self::codeErreur(fn () => self::app()->exec("EXEC dbo.sp_Stock_ModifierSeuils @AR_Ref = N'INFO-ECR-STD', @DE_No = 1, @AS_QteMini = 10, @AS_QteMaxi = 5")));
    }

    public function testAuditParTriggerAvecUtilisateurApplicatif(): void
    {
        $pdo = self::app();
        $pdo->exec("EXEC sys.sp_set_session_context @key = N'sp_login', @value = N'test.phpunit'");
        $stock = $pdo->query("EXEC dbo.sp_Article_Stock @AR_Ref = N'INFO-ECR-STD', @DE_No = 3")->fetch();
        $mini = (float) $stock['AS_QteMini'];
        $maxi = (float) $stock['AS_QteMaxi'];
        $pdo->exec("EXEC dbo.sp_Stock_ModifierSeuils @AR_Ref = N'INFO-ECR-STD', @DE_No = 3, @AS_QteMini = " . ($mini + 1) . ", @AS_QteMaxi = " . ($maxi + 1));
        $pdo->exec("EXEC dbo.sp_Stock_ModifierSeuils @AR_Ref = N'INFO-ECR-STD', @DE_No = 3, @AS_QteMini = {$mini}, @AS_QteMaxi = {$maxi}");

        $audit = $pdo->query("EXEC dbo.sp_Audit_Liste @Debut = '" . date('Y-m-d') . "', @Fin = '" . date('Y-m-d') . "', @Table = N'F_ARTSTOCK', @Utilisateur = N'test.phpunit', @Top = 2")->fetchAll();
        self::assertCount(2, $audit);
        self::assertSame('sagepilot_app', $audit[0]['AU_LoginSql'], 'le compte SQL réel est conservé');
        self::assertSame(['AS_QteMini' => $mini], array_intersect_key(json_decode((string) $audit[0]['AU_Apres'], true), ['AS_QteMini' => 0]));
    }
}
