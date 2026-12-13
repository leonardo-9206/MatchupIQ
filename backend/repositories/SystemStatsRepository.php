<?php
/**
 * SystemStatsRepository (PDO Implementation)
 * Encapsulates all database telemetry queries previously living in AdminController.
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/SystemStatsRepositoryInterface.php';

class SystemStatsRepository implements SystemStatsRepositoryInterface
{
    private const MONITORED_TABLES = [
        'users',
        'players',
        'teams',
        'games',
        'props',
        'bet_tracker',
        'player_game_logs',
        'player_heatmaps',
        'coverage_splits',
    ];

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

    public function measurePingMs(): float
    {
        $db = $this->getDb();
        $pingStart = microtime(true);
        $db->query("SELECT 1")->fetchColumn();
        return round((microtime(true) - $pingStart) * 1000, 2);
    }

    /**
     * @return array<string, int>
     */
    public function getTableRowCounts(): array
    {
        $db = $this->getDb();
        $counts = [];

        foreach (self::MONITORED_TABLES as $table) {
            $counts[$table] = (int) $db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
        }

        return $counts;
    }

    /**
     * @return array{active: bool, fetched_at: ?string, expires_at: ?string}
     */
    public function getLatestOddsCacheStatus(): array
    {
        $stmt = $this->getDb()->query("SELECT fetched_at, expires_at FROM odds_cache ORDER BY fetched_at DESC LIMIT 1");
        $latestCache = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'active'     => !empty($latestCache),
            'fetched_at' => $latestCache['fetched_at'] ?? null,
            'expires_at' => $latestCache['expires_at'] ?? null,
        ];
    }

    public function getLatestGameLogDate(): ?string
    {
        $stmt = $this->getDb()->query("SELECT MAX(game_date) AS latest_game FROM player_game_logs");
        $latestLog = $stmt->fetch(PDO::FETCH_ASSOC);

        return $latestLog['latest_game'] ?? null;
    }
}
