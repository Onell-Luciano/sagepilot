<?php

declare(strict_types=1);

namespace SagePilot\Core;

use PDO;

/**
 * Deux connexions, deux comptes SQL à droits minimaux :
 *  - « app »   (sagepilot_app)   : EXECUTE sur dbo, aucune lecture directe des tables ;
 *  - « admin » (sagepilot_admin) : en plus EXECUTE sur le schéma adm (sauvegardes, santé…),
 *    ouverte uniquement quand un administrateur en a besoin.
 * Une injection SQL dans une page ordinaire ne pourrait donc jamais lancer une
 * restauration : le compte utilisé n'en a tout simplement pas le droit.
 */
final class Database
{
    /** @var array<string, PDO> */
    private array $connexions = [];
    private ?string $utilisateur = null;

    public function __construct(private readonly Config $config)
    {
    }

    /** Utilisateur applicatif transmis à SQL Server (SESSION_CONTEXT) pour l'audit par triggers. */
    public function definirUtilisateur(string $login): void
    {
        $this->utilisateur = $login;
        foreach ($this->connexions as $pdo) {
            $this->appliquerContexte($pdo);
        }
    }

    public function app(): PDO
    {
        return $this->connexions['app'] ??= $this->ouvrir('SAGEPILOT_APP_PASSWORD', 'sagepilot_app');
    }

    public function admin(): PDO
    {
        return $this->connexions['admin'] ??= $this->ouvrir('SAGEPILOT_ADMIN_PASSWORD', 'sagepilot_admin');
    }

    private function ouvrir(string $cleMotDePasse, string $login): PDO
    {
        $dsn = sprintf(
            // TrustServerCertificate : certificat auto-signé du conteneur ; en production, un vrai certificat
            'sqlsrv:Server=%s,%s;Database=%s;TrustServerCertificate=1;APP=SagePilot',
            $this->config->get('DB_HOST', 'db'),
            $this->config->get('DB_PORT', '1433'),
            $this->config->get('DB_NAME', 'SAGE_DEMO'),
        );
        $pdo = new PDO($dsn, $login, $this->config->get($cleMotDePasse), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE => true,
            PDO::SQLSRV_ATTR_QUERY_TIMEOUT => 120,
        ]);
        $this->appliquerContexte($pdo);

        return $pdo;
    }

    private function appliquerContexte(PDO $pdo): void
    {
        if ($this->utilisateur === null) {
            return;
        }
        $requete = $pdo->prepare("EXEC sys.sp_set_session_context @key = N'sp_login', @value = ?");
        $requete->execute([$this->utilisateur]);
    }
}
