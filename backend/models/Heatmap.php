<?php
/**
 * Heatmap Domain Model (DTO)
 * Pure entity representing a single offensive field zone metric (`player_heatmaps`).
 * Contains zero database or PDO dependencies.
 */

class Heatmap
{
    public function __construct(
        public readonly int $heatmapId,
        public readonly int $playerId,
        public readonly string $fieldZone,
        public readonly int $attempts,
        public readonly int $yardsGained,
        public readonly float $successRate
    ) {}

    /**
     * Hydrates a Heatmap zone DTO from a relational database row.
     */
    public static function fromArray(array $row): self
    {
        return new self(
            heatmapId: (int) ($row['heatmap_id'] ?? 0),
            playerId: (int) ($row['player_id'] ?? 0),
            fieldZone: (string) ($row['field_zone'] ?? ''),
            attempts: (int) ($row['attempts'] ?? 0),
            yardsGained: (int) ($row['yards_gained'] ?? 0),
            successRate: round((float) ($row['success_rate'] ?? 0.0), 2)
        );
    }

    /**
     * Serializes the Heatmap zone DTO to an associative array.
     */
    public function toArray(): array
    {
        return [
            'heatmap_id'   => $this->heatmapId,
            'player_id'    => $this->playerId,
            'field_zone'   => $this->fieldZone,
            'attempts'     => $this->attempts,
            'yards_gained' => $this->yardsGained,
            'success_rate' => $this->successRate,
        ];
    }
}
