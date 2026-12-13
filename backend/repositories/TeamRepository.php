<?php
/**
 * TeamRepository (PDO Implementation)
 * Persistence layer for the `teams` table.
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Team.php';
require_once __DIR__ . '/TeamRepositoryInterface.php';

class TeamRepository implements TeamRepositoryInterface
{
    private const BASE_SELECT = "SELECT
                    t.team_id,
                    t.sport_id,
                    s.name AS sport_name,
                    t.name,
                    t.abbreviation,
                    t.defensive_rank
                FROM teams t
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
     * @return Team[]
     */
    public function getAll(): array
    {
        $sql = self::BASE_SELECT . " ORDER BY t.sport_id ASC, t.name ASC";
        $stmt = $this->getDb()->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map([Team::class, 'fromArray'], $rows);
    }

    public function findById(int $teamId): ?Team
    {
        $sql = self::BASE_SELECT . " WHERE t.team_id = :team_id LIMIT 1";
        $stmt = $this->getDb()->prepare($sql);
        $stmt->bindValue(':team_id', $teamId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Team::fromArray($row) : null;
    }

    public function sportExists(int $sportId): bool
    {
        $stmt = $this->getDb()->prepare("SELECT 1 FROM sports WHERE sport_id = :sport_id LIMIT 1");
        $stmt->bindValue(':sport_id', $sportId, PDO::PARAM_INT);
        $stmt->execute();

        return (bool) $stmt->fetchColumn();
    }

    public function create(int $sportId, string $name, string $abbreviation, int $defensiveRank): Team
    {
        $sql = "INSERT INTO teams (sport_id, name, abbreviation, defensive_rank)
                VALUES (:sport_id, :name, :abbreviation, :defensive_rank)";

        $db = $this->getDb();
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':sport_id', $sportId, PDO::PARAM_INT);
        $stmt->bindValue(':name', trim($name), PDO::PARAM_STR);
        $stmt->bindValue(':abbreviation', strtoupper(trim($abbreviation)), PDO::PARAM_STR);
        $stmt->bindValue(':defensive_rank', $defensiveRank, PDO::PARAM_INT);
        $stmt->execute();

        $newId = (int) $db->lastInsertId();
        return $this->findById($newId) ?? new Team(
            teamId: $newId,
            sportId: $sportId,
            name: trim($name),
            abbreviation: strtoupper(trim($abbreviation)),
            defensiveRank: $defensiveRank
        );
    }

    public function update(int $teamId, array $fields): ?Team
    {
        $existing = $this->findById($teamId);
        if (!$existing) {
            return null;
        }

        $sets = [];
        $params = [':team_id' => $teamId];

        if (isset($fields['sport_id'])) {
            $sets[] = 'sport_id = :sport_id';
            $params[':sport_id'] = (int) $fields['sport_id'];
        }
        if (isset($fields['name'])) {
            $sets[] = 'name = :name';
            $params[':name'] = trim((string) $fields['name']);
        }
        if (isset($fields['abbreviation'])) {
            $sets[] = 'abbreviation = :abbreviation';
            $params[':abbreviation'] = strtoupper(trim((string) $fields['abbreviation']));
        }
        if (isset($fields['defensive_rank'])) {
            $sets[] = 'defensive_rank = :defensive_rank';
            $params[':defensive_rank'] = (int) $fields['defensive_rank'];
        }

        if (!empty($sets)) {
            $sql = 'UPDATE teams SET ' . implode(', ', $sets) . ' WHERE team_id = :team_id';
            $stmt = $this->getDb()->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            $stmt->execute();
        }

        return $this->findById($teamId);
    }

    public function delete(int $teamId): bool
    {
        $stmt = $this->getDb()->prepare("DELETE FROM teams WHERE team_id = :team_id");
        $stmt->bindValue(':team_id', $teamId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}
