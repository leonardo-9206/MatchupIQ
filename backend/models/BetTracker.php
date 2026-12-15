<?php
/**
 * BetTracker Domain Model (DTO)
 * Pure entity representing a tracked user bet pick and its joined prop/game context.
 * Contains zero database or PDO dependencies.
 */

class BetTracker
{
    public function __construct(
        public readonly int $betId,
        public readonly int $userId,
        public readonly int $propId,
        public readonly float $takenOdds,
        public readonly float $stakeAmount,
        public readonly string $status = 'pending',
        public readonly ?string $notes = null,
        public readonly ?string $createdAt = null,
        public readonly ?string $betType = null,
        public readonly ?float $lineOver = null,
        public readonly ?float $oddsOver = null,
        public readonly ?float $calculatedEdge = null,
        public readonly ?int $playerId = null,
        public readonly ?string $playerName = null,
        public readonly ?string $playerPosition = null,
        public readonly ?string $teamName = null,
        public readonly ?string $teamAbbreviation = null,
        public readonly ?string $opponentAbbreviation = null,
        public readonly ?string $bookmakerName = null,
        public readonly ?string $gameDate = null
    ) {}

    /**
     * Hydrates a BetTracker DTO from a relational database row.
     */
    public static function fromArray(array $row): self
    {
        return new self(
            betId: (int) ($row['bet_id'] ?? 0),
            userId: (int) ($row['user_id'] ?? 0),
            propId: (int) ($row['prop_id'] ?? 0),
            takenOdds: (float) ($row['taken_odds'] ?? 0.0),
            stakeAmount: (float) ($row['stake_amount'] ?? 0.0),
            status: (string) ($row['status'] ?? 'pending'),
            notes: isset($row['notes']) ? (string) $row['notes'] : null,
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
            betType: isset($row['bet_type']) ? (string) $row['bet_type'] : null,
            lineOver: isset($row['line_over']) ? (float) $row['line_over'] : null,
            oddsOver: isset($row['odds_over']) ? (float) $row['odds_over'] : null,
            calculatedEdge: isset($row['calculated_edge']) ? (float) $row['calculated_edge'] : null,
            playerId: isset($row['player_id']) ? (int) $row['player_id'] : null,
            playerName: isset($row['player_name']) ? (string) $row['player_name'] : null,
            playerPosition: isset($row['player_position']) ? (string) $row['player_position'] : null,
            teamName: isset($row['team_name']) ? (string) $row['team_name'] : null,
            teamAbbreviation: isset($row['team_abbreviation']) ? (string) $row['team_abbreviation'] : null,
            opponentAbbreviation: isset($row['opponent_abbreviation']) ? (string) $row['opponent_abbreviation'] : null,
            bookmakerName: isset($row['bookmaker_name']) ? (string) $row['bookmaker_name'] : null,
            gameDate: isset($row['game_date']) ? (string) $row['game_date'] : null
        );
    }

    /**
     * Serializes the BetTracker DTO to the JSON-compatible associative array contract.
     */
    public function toArray(): array
    {
        $data = [
            'bet_id'                => $this->betId,
            'user_id'               => $this->userId,
            'prop_id'               => $this->propId,
            'taken_odds'            => $this->takenOdds,
            'stake_amount'          => $this->stakeAmount,
            'status'                => $this->status,
            'notes'                 => $this->notes,
            'created_at'            => $this->createdAt,
            'bet_type'              => $this->betType,
            'line_over'             => $this->lineOver,
            'player_name'           => $this->playerName,
            'player_position'       => $this->playerPosition,
            'team_name'             => $this->teamName,
            'team_abbreviation'     => $this->teamAbbreviation,
            'opponent_abbreviation' => $this->opponentAbbreviation,
            'bookmaker_name'        => $this->bookmakerName,
        ];

        if ($this->oddsOver !== null) {
            $data['odds_over'] = $this->oddsOver;
        }
        if ($this->calculatedEdge !== null) {
            $data['calculated_edge'] = $this->calculatedEdge;
        }
        if ($this->playerId !== null) {
            $data['player_id'] = $this->playerId;
        }
        if ($this->gameDate !== null) {
            $data['game_date'] = $this->gameDate;
        }

        return $data;
    }
}
