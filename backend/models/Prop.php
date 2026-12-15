<?php
/**
 * Prop Domain Model (DTO)
 * Pure entity representing a betting player prop and its associated matchup metadata.
 * Contains zero database or PDO dependencies.
 */

class Prop
{
    public function __construct(
        public readonly int $propId,
        public readonly int $playerId,
        public readonly int $bookmakerId,
        public readonly int $gameId,
        public readonly string $betType,
        public readonly float $lineOver,
        public readonly float $oddsOver,
        public readonly float $oddsUnder,
        public readonly float $calculatedEdge = 0.0,
        public readonly ?string $updatedAt = null,
        public readonly ?string $playerName = null,
        public readonly ?string $playerPosition = null,
        public readonly ?float $statAverage = null,
        public readonly ?int $teamId = null,
        public readonly ?string $teamName = null,
        public readonly ?string $teamAbbreviation = null,
        public readonly ?int $teamDefensiveRank = null,
        public readonly ?int $opposingDefensiveRank = null,
        public readonly ?string $opponentName = null,
        public readonly ?string $opponentAbbreviation = null,
        public readonly ?string $bookmakerName = null,
        public readonly ?string $gameDate = null,
        public readonly ?string $sportName = null,
        public readonly ?string $sportSlug = null
    ) {}

    /**
     * Hydrates a Prop DTO from a relational database row.
     */
    public static function fromArray(array $row): self
    {
        $opposingRank = isset($row['opposing_defensive_rank'])
            ? (int) $row['opposing_defensive_rank']
            : (isset($row['opponent_rank']) ? (int) $row['opponent_rank'] : null);

        return new self(
            propId: (int) ($row['prop_id'] ?? 0),
            playerId: (int) ($row['player_id'] ?? 0),
            bookmakerId: (int) ($row['bookmaker_id'] ?? 0),
            gameId: (int) ($row['game_id'] ?? 0),
            betType: (string) ($row['bet_type'] ?? ''),
            lineOver: (float) ($row['line_over'] ?? 0.0),
            oddsOver: (float) ($row['odds_over'] ?? 0.0),
            oddsUnder: (float) ($row['odds_under'] ?? 0.0),
            calculatedEdge: (float) ($row['calculated_edge'] ?? 0.0),
            updatedAt: isset($row['updated_at']) ? (string) $row['updated_at'] : null,
            playerName: isset($row['player_name']) ? (string) $row['player_name'] : null,
            playerPosition: isset($row['player_position']) ? (string) $row['player_position'] : null,
            statAverage: isset($row['stat_average']) ? (float) $row['stat_average'] : null,
            teamId: isset($row['team_id']) ? (int) $row['team_id'] : null,
            teamName: isset($row['team_name']) ? (string) $row['team_name'] : null,
            teamAbbreviation: isset($row['team_abbreviation']) ? (string) $row['team_abbreviation'] : null,
            teamDefensiveRank: isset($row['team_defensive_rank']) ? (int) $row['team_defensive_rank'] : null,
            opposingDefensiveRank: $opposingRank,
            opponentName: isset($row['opponent_name']) ? (string) $row['opponent_name'] : null,
            opponentAbbreviation: isset($row['opponent_abbreviation']) ? (string) $row['opponent_abbreviation'] : null,
            bookmakerName: isset($row['bookmaker_name']) ? (string) $row['bookmaker_name'] : null,
            gameDate: isset($row['game_date']) ? (string) $row['game_date'] : null,
            sportName: isset($row['sport_name']) ? (string) $row['sport_name'] : null,
            sportSlug: isset($row['sport_slug']) ? (string) $row['sport_slug'] : null
        );
    }

    /**
     * Serializes the Prop DTO to the JSON-compatible associative array contract.
     */
    public function toArray(): array
    {
        return [
            'prop_id'                 => $this->propId,
            'bet_type'                => $this->betType,
            'line_over'               => $this->lineOver,
            'odds_over'               => $this->oddsOver,
            'odds_under'              => $this->oddsUnder,
            'calculated_edge'         => $this->calculatedEdge,
            'updated_at'              => $this->updatedAt,
            'player_id'               => $this->playerId,
            'player_name'             => $this->playerName,
            'player_position'         => $this->playerPosition,
            'stat_average'            => $this->statAverage,
            'team_id'                 => $this->teamId,
            'team_name'               => $this->teamName,
            'team_abbreviation'       => $this->teamAbbreviation,
            'team_defensive_rank'     => $this->teamDefensiveRank,
            'opposing_defensive_rank' => $this->opposingDefensiveRank,
            'opponent_name'           => $this->opponentName,
            'opponent_rank'           => $this->opposingDefensiveRank,
            'opponent_abbreviation'   => $this->opponentAbbreviation,
            'bookmaker_id'            => $this->bookmakerId,
            'bookmaker_name'          => $this->bookmakerName,
            'game_id'                 => $this->gameId,
            'game_date'               => $this->gameDate,
            'sport_name'              => $this->sportName,
            'sport_slug'              => $this->sportSlug,
        ];
    }
}
