<?php
/**
 * Player Domain Model (DTO)
 * Pure entity representing an athlete and their joined team/sport metadata (`players`).
 * Contains zero database or PDO dependencies.
 */

class Player
{
    public function __construct(
        public readonly int $playerId,
        public readonly int $teamId,
        public readonly string $name,
        public readonly string $position,
        public readonly float $statAverage,
        public readonly ?string $teamName = null,
        public readonly ?string $teamAbbreviation = null,
        public readonly ?int $defensiveRank = null,
        public readonly ?int $sportId = null,
        public readonly ?string $sportName = null,
        public readonly ?string $sportSlug = null
    ) {}

    /**
     * Hydrates a Player DTO from a relational database row.
     */
    public static function fromArray(array $row): self
    {
        return new self(
            playerId: (int) ($row['player_id'] ?? 0),
            teamId: (int) ($row['team_id'] ?? 0),
            name: (string) ($row['name'] ?? ''),
            position: (string) ($row['position'] ?? ''),
            statAverage: round((float) ($row['stat_average'] ?? 0.0), 2),
            teamName: isset($row['team_name']) ? (string) $row['team_name'] : null,
            teamAbbreviation: isset($row['team_abbreviation']) ? (string) $row['team_abbreviation'] : null,
            defensiveRank: isset($row['defensive_rank']) ? (int) $row['defensive_rank'] : null,
            sportId: isset($row['sport_id']) ? (int) $row['sport_id'] : null,
            sportName: isset($row['sport_name']) ? (string) $row['sport_name'] : null,
            sportSlug: isset($row['sport_slug']) ? (string) $row['sport_slug'] : null
        );
    }

    /**
     * Serializes the Player DTO to an associative array.
     */
    public function toArray(): array
    {
        $data = [
            'player_id'         => $this->playerId,
            'team_id'           => $this->teamId,
            'team_name'         => $this->teamName,
            'team_abbreviation' => $this->teamAbbreviation,
            'sport_name'        => $this->sportName,
            'name'              => $this->name,
            'position'          => $this->position,
            'stat_average'      => $this->statAverage,
        ];

        if ($this->defensiveRank !== null) {
            $data['defensive_rank'] = $this->defensiveRank;
        }
        if ($this->sportId !== null) {
            $data['sport_id'] = $this->sportId;
        }
        if ($this->sportSlug !== null) {
            $data['sport_slug'] = $this->sportSlug;
        }

        return $data;
    }
}
