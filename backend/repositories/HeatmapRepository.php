<?php
/**
 * HeatmapRepository (PDO Implementation)
 * Queries tactical field zone records (`player_heatmaps`) exclusively.
 * Player lookup responsibility is delegated to PlayerRepository.
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Heatmap.php';
require_once __DIR__ . '/HeatmapRepositoryInterface.php';

class HeatmapRepository implements HeatmapRepositoryInterface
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
     * @return Heatmap[]
     */
    public function getZonesByPlayerId(int $playerId): array
    {
        $sql = "SELECT
                    heatmap_id,
                    player_id,
                    field_zone,
                    attempts,
                    yards_gained,
                    CAST(success_rate AS FLOAT) AS success_rate
                FROM player_heatmaps
                WHERE player_id = :player_id
                ORDER BY FIELD(field_zone, 'left_end', 'left_tackle', 'middle', 'right_tackle', 'right_end')";

        $stmt = $this->getDb()->prepare($sql);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Heatmap::class, 'fromArray'], $rows);
    }
}
