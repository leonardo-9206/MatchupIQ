<?php
/**
 * GameLog Domain Model (DTO)
 * Pure entity representing a single historical player game log entry (`player_game_logs`).
 * Contains zero database or PDO dependencies.
 */

class GameLog
{
    public function __construct(
        public readonly int $logId,
        public readonly int $playerId,
        public readonly string $opponentAbbr,
        public readonly string $statType,
        public readonly float $statValue,
        public readonly string $gameDate,
        public readonly bool $isHome = true
    ) {}

    /**
     * Hydrates a GameLog DTO from a relational database row.
     */
    public static function fromArray(array $row): self
    {
        return new self(
            logId: (int) ($row['log_id'] ?? 0),
            playerId: (int) ($row['player_id'] ?? 0),
            opponentAbbr: (string) ($row['opponent_abbr'] ?? ''),
            statType: (string) ($row['stat_type'] ?? ''),
            statValue: (float) ($row['stat_value'] ?? 0.0),
            gameDate: (string) ($row['game_date'] ?? ''),
            isHome: !empty($row['is_home'])
        );
    }

    /**
     * Serializes the GameLog DTO to an associative array.
     */
    public function toArray(): array
    {
        return [
            'log_id'        => $this->logId,
            'player_id'     => $this->playerId,
            'opponent_abbr' => $this->opponentAbbr,
            'stat_type'     => $this->statType,
            'stat_value'    => $this->statValue,
            'game_date'     => $this->gameDate,
            'is_home'       => $this->isHome ? 1 : 0,
        ];
    }
}
