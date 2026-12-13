<?php
/**
 * Coverage Domain Model (DTO)
 * Pure entity representing a player's Man vs Zone coverage split (`coverage_splits`).
 * Contains zero database or PDO dependencies.
 */

class Coverage
{
    public function __construct(
        public readonly int $splitId,
        public readonly int $playerId,
        public readonly string $coverageType,
        public readonly int $targets,
        public readonly int $receptions,
        public readonly float $catchRate
    ) {}

    /**
     * Hydrates a Coverage split DTO from a relational database row.
     */
    public static function fromArray(array $row): self
    {
        return new self(
            splitId: (int) ($row['split_id'] ?? 0),
            playerId: (int) ($row['player_id'] ?? 0),
            coverageType: (string) ($row['coverage_type'] ?? ''),
            targets: (int) ($row['targets'] ?? 0),
            receptions: (int) ($row['receptions'] ?? 0),
            catchRate: round((float) ($row['catch_rate'] ?? 0.0), 2)
        );
    }

    /**
     * Serializes the Coverage split DTO to an associative array.
     */
    public function toArray(): array
    {
        return [
            'split_id'      => $this->splitId,
            'player_id'     => $this->playerId,
            'coverage_type' => $this->coverageType,
            'targets'       => $this->targets,
            'receptions'    => $this->receptions,
            'catch_rate'    => $this->catchRate,
        ];
    }
}
