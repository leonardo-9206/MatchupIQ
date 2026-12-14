<?php
/**
 * RouteRepositoryInterface
 * Contract for persisted NFL receiver route tree queries (`player_routes`).
 */

require_once __DIR__ . '/../models/Route.php';

interface RouteRepositoryInterface
{
    /**
     * Retrieves persisted route tree records for a specific player.
     *
     * @param int $playerId
     * @return Route[]
     */
    public function getRoutesByPlayerId(int $playerId): array;
}
