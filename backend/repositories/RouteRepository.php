<?php
/**
 * RouteRepository (PDO Implementation)
 * Queries persisted NFL receiver route tree rows from `player_routes`.
 * Zero hardcoded player profiles or synthetic jitter generation.
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Route.php';
require_once __DIR__ . '/RouteRepositoryInterface.php';

class RouteRepository implements RouteRepositoryInterface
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
     * @return Route[]
     */
    public function getRoutesByPlayerId(int $playerId): array
    {
        $sql = "SELECT
                    route_id,
                    player_id,
                    route_type,
                    targets,
                    receptions,
                    yards_gained,
                    CAST(catch_rate AS FLOAT) AS catch_rate
                FROM player_routes
                WHERE player_id = :player_id
                ORDER BY targets DESC, route_id ASC";

        $stmt = $this->getDb()->prepare($sql);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Route::class, 'fromArray'], $rows);
    }
}
