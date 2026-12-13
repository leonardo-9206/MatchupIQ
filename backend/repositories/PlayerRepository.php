<?php
/**
 * PlayerRepository (PDO Implementation)
 * Unified persistence layer for the `players` table used by AdminController and TacticsController.
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Player.php';
require_once __DIR__ . '/PlayerRepositoryInterface.php';

class PlayerRepository implements PlayerRepositoryInterface
{
    private const BASE_SELECT = "SELECT
                    p.player_id,
                    p.team_id,
                    t.name AS team_name,
                    t.abbreviation AS team_abbreviation,
                    t.defensive_rank,
                    s.sport_id,
                    s.name AS sport_name,
                    s.slug AS sport_slug,
                    p.name,
                    p.position,
                    CAST(p.stat_average AS FLOAT) AS stat_average
                FROM players p
                INNER JOIN teams t ON p.team_id = t.team_id
                INNER JOIN sports s ON t.sport_id = s.sport_id";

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
     * @return Player[]
     */
    public function getAll(): array
    {
        $sql = self::BASE_SELECT . " ORDER BY p.player_id DESC";
        $stmt = $this->getDb()->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map([Player::class, 'fromArray'], $rows);
    }

    public function findById(int $playerId): ?Player
    {
        $sql = self::BASE_SELECT . " WHERE p.player_id = :player_id LIMIT 1";
        $stmt = $this->getDb()->prepare($sql);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Player::fromArray($row) : null;
    }

    public function teamExists(int $teamId): bool
    {
        $stmt = $this->getDb()->prepare("SELECT 1 FROM teams WHERE team_id = :team_id LIMIT 1");
        $stmt->bindValue(':team_id', $teamId, PDO::PARAM_INT);
        $stmt->execute();

        return (bool) $stmt->fetchColumn();
    }

    public function create(int $teamId, string $name, string $position, float $statAverage): Player
    {
        $sql = "INSERT INTO players (team_id, name, position, stat_average)
                VALUES (:team_id, :name, :position, :stat_average)";

        $db = $this->getDb();
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':team_id', $teamId, PDO::PARAM_INT);
        $stmt->bindValue(':name', trim($name), PDO::PARAM_STR);
        $stmt->bindValue(':position', strtoupper(trim($position)), PDO::PARAM_STR);
        $stmt->bindValue(':stat_average', number_format($statAverage, 2, '.', ''), PDO::PARAM_STR);
        $stmt->execute();

        $newId = (int) $db->lastInsertId();
        return $this->findById($newId) ?? new Player(
            playerId: $newId,
            teamId: $teamId,
            name: trim($name),
            position: strtoupper(trim($position)),
            statAverage: round($statAverage, 2)
        );
    }

    public function update(int $playerId, array $fields): ?Player
    {
        $existing = $this->findById($playerId);
        if (!$existing) {
            return null;
        }

        $sets = [];
        $params = [':player_id' => $playerId];

        if (isset($fields['team_id'])) {
            $sets[] = 'team_id = :team_id';
            $params[':team_id'] = (int) $fields['team_id'];
        }
        if (isset($fields['name'])) {
            $sets[] = 'name = :name';
            $params[':name'] = trim((string) $fields['name']);
        }
        if (isset($fields['position'])) {
            $sets[] = 'position = :position';
            $params[':position'] = strtoupper(trim((string) $fields['position']));
        }
        if (isset($fields['stat_average'])) {
            $sets[] = 'stat_average = :stat_average';
            $params[':stat_average'] = number_format((float) $fields['stat_average'], 2, '.', '');
        }

        if (!empty($sets)) {
            $sql = 'UPDATE players SET ' . implode(', ', $sets) . ' WHERE player_id = :player_id';
            $stmt = $this->getDb()->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->execute();
        }

        return $this->findById($playerId);
    }

    public function delete(int $playerId): bool
    {
        $stmt = $this->getDb()->prepare("DELETE FROM players WHERE player_id = :player_id");
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}
