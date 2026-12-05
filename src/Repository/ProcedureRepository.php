<?php

declare(strict_types=1);

namespace SagePilot\Repository;

use PDO;
use SagePilot\Core\Database;

/**
 * Base des dépôts : l'application ne fait QUE des appels de procédures
 * stockées, en requêtes préparées à paramètres nommés. Le compte SQL n'a
 * de toute façon pas le droit de lire les tables directement.
 */
abstract class ProcedureRepository
{
    public function __construct(protected readonly Database $db)
    {
    }

    /** Connexion utilisée par ce dépôt (le compte applicatif par défaut). */
    protected function pdo(): PDO
    {
        return $this->db->app();
    }

    /**
     * @param array<string, scalar|null> $params  nom du paramètre T-SQL (sans @) => valeur
     * @return list<array<string, mixed>>
     */
    protected function lignes(string $procedure, array $params = []): array
    {
        $requete = $this->executer($procedure, $params);
        // Avancer jusqu'au premier jeu de résultats (les messages de BACKUP/RESTORE en précèdent parfois)
        do {
            if ($requete->columnCount() > 0) {
                return $requete->fetchAll();
            }
        } while ($requete->nextRowset());

        return [];
    }

    /**
     * @param array<string, scalar|null> $params
     * @return array<string, mixed>|null
     */
    protected function ligne(string $procedure, array $params = []): ?array
    {
        return $this->lignes($procedure, $params)[0] ?? null;
    }

    /** @param array<string, scalar|null> $params */
    protected function action(string $procedure, array $params = []): void
    {
        $requete = $this->executer($procedure, $params);
        while ($requete->nextRowset()) {
            // consommer tous les résultats pour que les erreurs éventuelles remontent
        }
    }

    /** @param array<string, scalar|null> $params */
    private function executer(string $procedure, array $params): \PDOStatement
    {
        if (!preg_match('/^(dbo|adm)\.sp_\w+$/', $procedure)) {
            throw new \InvalidArgumentException("Nom de procédure refusé : {$procedure}");
        }
        $affectations = array_map(static fn (string $nom): string => "@{$nom} = :{$nom}", array_keys($params));
        $requete = $this->pdo()->prepare(trim("SET NOCOUNT ON; EXEC {$procedure} " . implode(', ', $affectations)));
        foreach ($params as $nom => $valeur) {
            $requete->bindValue(":{$nom}", is_bool($valeur) ? (int) $valeur : $valeur, match (true) {
                $valeur === null => PDO::PARAM_NULL,
                is_int($valeur), is_bool($valeur) => PDO::PARAM_INT,
                default => PDO::PARAM_STR,
            });
        }
        $requete->execute();

        return $requete;
    }
}
