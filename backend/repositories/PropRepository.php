<?php
/**
 * PropRepository (PDO Implementation)
 * Encapsulates relational queries for player props, odds, teams, and matchups.
 * Shares BASE_SELECT between getAll() and findById() with zero duplicated CASE WHEN columns.
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Prop.php';
require_once __DIR__ . '/PropRepositoryInterface.php';

class PropRepository implements PropRepositoryInterface
{
    private const BASE_SELECT = "SELECT
                    p.prop_id,
                    p.bet_type,
                    CAST(p.line_over AS FLOAT) AS line_over,
                    CAST(p.odds_over AS FLOAT) AS odds_over,
                    CAST(p.odds_under AS FLOAT) AS odds_under,
                    CAST(p.calculated_edge AS FLOAT) AS calculated_edge,
                    p.updated_at,
                    pl.player_id,
                    pl.name AS player_name,
                    pl.position AS player_position,
                    CAST(pl.stat_average AS FLOAT) AS stat_average,
                    t.team_id,
                    t.name AS team_name,
                    t.abbreviation AS team_abbreviation,
                    t.defensive_rank AS team_defensive_rank,
                    CASE
                        WHEN g.home_team_id = t.team_id THEN away_t.defensive_rank
                        ELSE home_t.defensive_rank
                    END AS opposing_defensive_rank,
                    CASE
                        WHEN g.home_team_id = t.team_id THEN away_t.name
                        ELSE home_t.name
                    END AS opponent_name,
                    CASE
                        WHEN g.home_team_id = t.team_id THEN away_t.abbreviation
                        ELSE home_t.abbreviation
                    END AS opponent_abbreviation,
                    b.bookmaker_id,
                    b.name AS bookmaker_name,
                    g.game_id,
                    g.game_date,
                    s.name AS sport_name,
                    s.slug AS sport_slug
                FROM props p
                INNER JOIN players pl ON p.player_id = pl.player_id
                INNER JOIN teams t ON pl.team_id = t.team_id
                INNER JOIN sports s ON t.sport_id = s.sport_id
                INNER JOIN bookmakers b ON p.bookmaker_id = b.bookmaker_id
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
     * @return Prop[]
     */
    public function getAll(?string $sportSlug = null, int $limit = 50): array
    {
        $sql = self::BASE_SELECT;

        if ($sportSlug !== null && $sportSlug !== '') {
            $sql .= " WHERE s.slug = :sport_slug";
        }

        $sql .= " ORDER BY p.calculated_edge DESC, p.updated_at DESC LIMIT :limit";

        $stmt = $this->getDb()->prepare($sql);

        if ($sportSlug !== null && $sportSlug !== '') {
            $stmt->bindValue(':sport_slug', $sportSlug, PDO::PARAM_STR);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Prop::class, 'fromArray'], $rows);
    }

    public function findById(int $propId): ?Prop
    {
        $sql = self::BASE_SELECT . " WHERE p.prop_id = :prop_id LIMIT 1";

        $stmt = $this->getDb()->prepare($sql);
        $stmt->bindValue(':prop_id', $propId, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? Prop::fromArray($row) : null;
    }

    /**
     * @return Prop[]
     */
    public function findByPlayerAndBetType(int $playerId, string $betType): array
    {
        $sql = self::BASE_SELECT . " WHERE p.player_id = :player_id AND p.bet_type = :bet_type ORDER BY p.odds_over DESC";

        $stmt = $this->getDb()->prepare($sql);
        $stmt->bindValue(':player_id', $playerId, PDO::PARAM_INT);
        $stmt->bindValue(':bet_type', $betType, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map([Prop::class, 'fromArray'], $rows);
    }

    public function updateCalculatedEdge(int $propId, float $calculatedEdge): bool
    {
        $sql = "UPDATE props SET calculated_edge = :calculated_edge WHERE prop_id = :prop_id";
        $stmt = $this->getDb()->prepare($sql);
        $stmt->bindValue(':calculated_edge', $calculatedEdge);
        $stmt->bindValue(':prop_id', $propId, PDO::PARAM_INT);
        return $stmt->execute();
    }
}
