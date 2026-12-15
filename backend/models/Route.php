<?php
/**
 * Route Domain Model (DTO)
 * Pure entity representing an NFL receiver route tree row (`player_routes`).
 * Contains zero database or PDO dependencies.
 */

class Route
{
    public function __construct(
        public readonly int $routeId,
        public readonly int $playerId,
        public readonly string $routeType,
        public readonly int $targets,
        public readonly int $receptions,
        public readonly int $yardsGained,
        public readonly float $catchRate
    ) {}

    /**
     * Hydrates a Route DTO from a relational database row.
     */
    public static function fromArray(array $row): self
    {
        return new self(
            routeId: (int) ($row['route_id'] ?? 0),
            playerId: (int) ($row['player_id'] ?? 0),
            routeType: (string) ($row['route_type'] ?? ''),
            targets: (int) ($row['targets'] ?? 0),
            receptions: (int) ($row['receptions'] ?? 0),
            yardsGained: (int) ($row['yards_gained'] ?? 0),
            catchRate: round((float) ($row['catch_rate'] ?? 0.0), 2)
        );
    }

    /**
     * Serializes the Route DTO to an associative array.
     */
    public function toArray(): array
    {
        return [
            'route_id'     => $this->routeId,
            'player_id'    => $this->playerId,
            'route_type'   => $this->routeType,
            'targets'      => $this->targets,
            'receptions'   => $this->receptions,
            'yards_gained' => $this->yardsGained,
            'catch_rate'   => $this->catchRate,
        ];
    }
}
