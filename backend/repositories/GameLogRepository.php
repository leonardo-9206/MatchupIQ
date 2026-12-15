<?php
/**
 * GameLogRepository (PDO Implementation)
 * Encapsulates single and batch queries for historical `player_game_logs`.
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/GameLog.php';
require_once __DIR__ . '/GameLogRepositoryInterface.php';

class GameLogRepository implements GameLogRepositoryInterface
{
    private ?PDO $db;
    private array $tableExistsCache = [];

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
     * @return GameLog[]
     */
    public function getRecentLogsByPlayerAndStat(int $playerId, string $statType, int $limit = 5): array
    {
        if (!$this->tableExists('player_game_logs')) {
            return [];
        }

        $sql = "SELECT
                    log_id,
                    player_id,
                    opponent_abbr,
                    stat_type,
                    CAST(stat_value AS FLOAT) AS stat_value,
                    game_date,
                    is_home
                FROM player_game_logs
                WHERE player_id = :player_id AND stat_type = :stat_type
                ORDER BY game_date DESC
                LIMIT :limit";

        $stmt = $this->getDb()->prepare($sql);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->bindValue(':stat_type', $statType, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([GameLog::class, 'fromArray'], $rows);
    }

    /**
     * @param int[] $playerIds
     * @return array<int, array<string, GameLog[]>>
     */
    public function getRecentLogsBatch(array $playerIds, int $limitPerPlayer = 5): array
    {
        $playerIds = array_values(array_unique(array_filter(array_map('intval', $playerIds), fn($id) => $id > 0)));
        if (empty($playerIds) || !$this->tableExists('player_game_logs')) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($playerIds), '?'));
        $db = $this->getDb();

        try {
            $sql = "
                WITH ranked_logs AS (
                    SELECT
                        log_id,
                        player_id,
                        opponent_abbr,
                        stat_type,
                        CAST(stat_value AS FLOAT) AS stat_value,
                        game_date,
                        is_home,
                        ROW_NUMBER() OVER (PARTITION BY player_id, stat_type ORDER BY game_date DESC) AS rn
                    FROM player_game_logs
                    WHERE player_id IN ($placeholders)
                )
                SELECT log_id, player_id, opponent_abbr, stat_type, stat_value, game_date, is_home
                FROM ranked_logs
                WHERE rn <= ?
                ORDER BY player_id, stat_type, game_date DESC
            ";

            $stmt = $db->prepare($sql);
            $stmt->execute(array_merge($playerIds, [$limitPerPlayer]));
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $sql = "
                SELECT
                    log_id,
                    player_id,
                    opponent_abbr,
                    stat_type,
                    CAST(stat_value AS FLOAT) AS stat_value,
                    game_date,
                    is_home
                FROM player_game_logs
                WHERE player_id IN ($placeholders)
                ORDER BY player_id, stat_type, game_date DESC
            ";
            $stmt = $db->prepare($sql);
            $stmt->execute($playerIds);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $grouped = [];
        foreach ($rows as $row) {
            $log = GameLog::fromArray($row);
            $pId = $log->playerId;
            $sType = $log->statType;

            if (!isset($grouped[$pId][$sType])) {
                $grouped[$pId][$sType] = [];
            }

            if (count($grouped[$pId][$sType]) < $limitPerPlayer) {
                $grouped[$pId][$sType][] = $log;
            }
        }

        return $grouped;
    }

    public function tableExists(string $tableName): bool
    {
        if (isset($this->tableExistsCache[$tableName])) {
            return $this->tableExistsCache[$tableName];
        }

        try {
            $db = $this->getDb();
            if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
                $stmt = $db->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = :table_name LIMIT 1");
            } else {
                $stmt = $db->prepare(
                    "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :table_name LIMIT 1"
                );
            }
            $stmt->bindValue(':table_name', $tableName, PDO::PARAM_STR);
            $stmt->execute();
            return $this->tableExistsCache[$tableName] = (bool) $stmt->fetchColumn();
        } catch (Throwable $e) {
            return $this->tableExistsCache[$tableName] = false;
        }
    }
}
