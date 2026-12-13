<?php
/**
 * Team Domain Model (DTO)
 * Pure entity representing a sports franchise/team (`teams`).
 * Contains zero database or PDO dependencies.
 */

class Team
{
    public function __construct(
        public readonly int $teamId,
        public readonly int $sportId,
        public readonly string $name,
        public readonly string $abbreviation,
        public readonly int $defensiveRank,
        public readonly ?string $sportName = null
    ) {}

    /**
     * Hydrates a Team DTO from a relational database row.
     */
    public static function fromArray(array $row): self
    {
        return new self(
            teamId: (int) ($row['team_id'] ?? 0),
            sportId: (int) ($row['sport_id'] ?? 0),
            name: (string) ($row['name'] ?? ''),
            abbreviation: (string) ($row['abbreviation'] ?? ''),
            defensiveRank: (int) ($row['defensive_rank'] ?? 16),
            sportName: isset($row['sport_name']) ? (string) $row['sport_name'] : null
        );
    }

    /**
     * Serializes the Team DTO to an associative array.
     */
    public function toArray(): array
    {
        return [
            'team_id'        => $this->teamId,
            'sport_id'       => $this->sportId,
            'sport_name'     => $this->sportName,
            'name'           => $this->name,
            'abbreviation'   => $this->abbreviation,
            'defensive_rank' => $this->defensiveRank,
        ];
    }
}
