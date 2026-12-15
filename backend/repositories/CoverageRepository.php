<?php
/**
 * CoverageRepository (PDO Implementation)
 * Queries offensive player performance splits against Man vs Zone defensive coverage (`coverage_splits`).
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Coverage.php';
require_once __DIR__ . '/CoverageRepositoryInterface.php';

class CoverageRepository implements CoverageRepositoryInterface
{
    private ?PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db;
    }

    private function getDb(): PDO
    {
        if ($this->db === null) {
            $this->db = Database::getInstance()->getConnection();
        }
        return $this->db;
    }

    /**
     * @return Coverage[]
     */
    public function getSplitsByPlayerId(int $playerId): array
    {
        $sql = "SELECT
                    split_id,
                    player_id,
                    coverage_type,
                    targets,
                    receptions,
                    CAST(catch_rate AS FLOAT) AS catch_rate
                FROM coverage_splits
                WHERE player_id = :player_id
                ORDER BY FIELD(coverage_type, 'man', 'zone')";

        $stmt = $this->getDb()->prepare($sql);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Coverage::class, 'fromArray'], $rows);
    }
}
