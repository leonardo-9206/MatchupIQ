<?php
/**
 * RouteRepositoryInterface
 * Contract for retrieving NFL NextGenStats route tree profiles by player.
 */

interface RouteRepositoryInterface
{
    /**
     * Retrieves raw route tree records for a player.
     *
     * @param int $playerId
     * @param array|null $player Optional player metadata used for NFL skill-position synthesis
     * @return array<int, array<string, mixed>>
     */
    public function getRoutesByPlayerId(int $playerId, ?array $player = null): array;
}
