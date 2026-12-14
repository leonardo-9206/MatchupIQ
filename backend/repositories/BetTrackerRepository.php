<?php
/**
 * BetTrackerRepository (PDO Implementation)
 * Encapsulates all database queries for `bet_tracker` with strict BOLA ownership filters
 * and relational game/opponent joins (`opponent_abbreviation`, `bet_type`, `line_over`, `player_position`).
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/BetTracker.php';
require_once __DIR__ . '/BetTrackerRepositoryInterface.php';

class BetTrackerRepository implements BetTrackerRepositoryInterface
{
    private const BASE_SELECT = "SELECT
                    b.bet_id,
                    b.user_id,
                    b.prop_id,
                    CAST(b.taken_odds AS FLOAT) AS taken_odds,
                    CAST(b.stake_amount AS FLOAT) AS stake_amount,
                    b.status,
                    b.notes,
                    b.created_at,
                    p.bet_type,
                    CAST(p.line_over AS FLOAT) AS line_over,
                    CAST(p.odds_over AS FLOAT) AS odds_over,
                    CAST(p.calculated_edge AS FLOAT) AS calculated_edge,
                    pl.player_id,
                    pl.name AS player_name,
                    pl.position AS player_position,
                    t.name AS team_name,
                    t.abbreviation AS team_abbreviation,
                    CASE
                        WHEN g.home_team_id = t.team_id THEN away_t.abbreviation
                        ELSE home_t.abbreviation
                    END AS opponent_abbreviation,
                    bm.name AS bookmaker_name,
                    g.game_date
                FROM bet_tracker b
                INNER JOIN props p ON b.prop_id = p.prop_id
                INNER JOIN players pl ON p.player_id = pl.player_id
                INNER JOIN teams t ON pl.team_id = t.team_id
                INNER JOIN bookmakers bm ON p.bookmaker_id = bm.bookmaker_id
                INNER JOIN games g ON p.game_id = g.game_id
                INNER JOIN teams home_t ON g.home_team_id = home_t.team_id
                INNER JOIN teams away_t ON g.away_team_id = away_t.team_id";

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
     * @return BetTracker[]
     */
    public function getByUserId(int $userId, ?string $statusFilter = null): array
    {
        $sql = self::BASE_SELECT . " WHERE b.user_id = :user_id";

        $validStatus = $statusFilter !== null && in_array($statusFilter, ['pending', 'won', 'lost', 'void'], true);
        if ($validStatus) {
            $sql .= " AND b.status = :status";
        }

        $sql .= " ORDER BY b.created_at DESC";

        $stmt = $this->getDb()->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);

        if ($validStatus) {
            $stmt->bindValue(':status', $statusFilter, PDO::PARAM_STR);
        }

        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map([BetTracker::class, 'fromArray'], $rows);
    }

    public function findByIdAndUser(int $betId, int $userId): ?BetTracker
    {
        $sql = self::BASE_SELECT . " WHERE b.bet_id = :bet_id AND b.user_id = :user_id LIMIT 1";

        $stmt = $this->getDb()->prepare($sql);
        $stmt->bindValue(':bet_id', $betId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? BetTracker::fromArray($row) : null;
    }

    public function create(int $userId, int $propId, float $takenOdds, float $stakeAmount, ?string $notes = null): int
    {
        $sql = "INSERT INTO bet_tracker (user_id, prop_id, taken_odds, stake_amount, status, notes, created_at)
                VALUES (:user_id, :prop_id, :taken_odds, :stake_amount, 'pending', :notes, NOW())";

        $db = $this->getDb();
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':prop_id', $propId, PDO::PARAM_INT);
        $stmt->bindValue(':taken_odds', $takenOdds);
        $stmt->bindValue(':stake_amount', $stakeAmount);
        $stmt->bindValue(':notes', $notes, $notes !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->execute();

        return (int) $db->lastInsertId();
    }

    /**
     * Partially or fully updates a bet's status and/or notes, strictly scoped to user_id (BOLA).
     *
     * @param array<string, mixed> $fields
     */
    public function update(int $betId, int $userId, array $fields): bool
    {
        $sets = [];
        $hasStatus = array_key_exists('status', $fields);
        $hasNotes = array_key_exists('notes', $fields);

        if ($hasStatus) {
            $sets[] = 'status = :status';
        }
        if ($hasNotes) {
            $sets[] = 'notes = :notes';
        }

        if (empty($sets)) {
            return false;
        }

        $sql = 'UPDATE bet_tracker SET ' . implode(', ', $sets) . ' WHERE bet_id = :bet_id AND user_id = :user_id';
        $stmt = $this->getDb()->prepare($sql);

        if ($hasStatus) {
            $stmt->bindValue(':status', (string) $fields['status'], PDO::PARAM_STR);
        }
        if ($hasNotes) {
            $notes = $fields['notes'];
            $stmt->bindValue(':notes', $notes, $notes !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);
        }

        $stmt->bindValue(':bet_id', $betId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }

    public function delete(int $betId, int $userId): bool
    {
        $sql = "DELETE FROM bet_tracker WHERE bet_id = :bet_id AND user_id = :user_id";
        $stmt = $this->getDb()->prepare($sql);
        $stmt->bindValue(':bet_id', $betId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->rowCount() > 0;
    }
}
