<?php
/**
 * HeatmapEngine Service
 * Focused exclusively on NFL tactical field zones (rushing lanes and receiving zones)
 * and receiver route trees sourced strictly from database repositories.
 * Zero hardcoded player profiles or synthetic jitter generators.
 */

require_once __DIR__ . '/../models/Player.php';
require_once __DIR__ . '/../models/Heatmap.php';
require_once __DIR__ . '/../models/Route.php';
require_once __DIR__ . '/../repositories/RouteRepository.php';

class HeatmapEngine
{
    public const FIELD_ZONES = [
        'left_end',
        'left_tackle',
        'middle',
        'right_tackle',
        'right_end',
    ];

    public const ROUTE_TYPES = [
        'flat',
        'slant',
        'comeback',
        'curl',
        'out',
        'dig',
        'corner',
        'post',
        'go',
    ];

    private RouteRepositoryInterface $routeRepository;

    public function __construct(?RouteRepositoryInterface $routeRepository = null)
    {
        $this->routeRepository = $routeRepository ?? new RouteRepository();
    }

    /**
     * Builds the standardized tactical heatmap breakdown and summary metrics strictly from
     * database `player_heatmaps` rows. Returns empty zones if none exist (allowing 404).
     *
     * @param Player|array $player Player profile DTO or array
     * @param array<int, Heatmap|array> $zones Zone records from HeatmapRepository
     * @return array Standardized heatmap breakdown payload
     */
    public function buildHeatmapBreakdown(Player|array $player, array $zones = []): array
    {
        $playerArr = $player instanceof Player ? $player->toArray() : $player;
        $normalizedZones = array_map(
            static fn($zone) => $zone instanceof Heatmap ? $zone->toArray() : $zone,
            $zones
        );

        if (empty($normalizedZones)) {
            return [
                'player'  => $playerArr,
                'zones'   => [],
                'summary' => null,
            ];
        }

        $position = strtoupper((string) ($playerArr['position'] ?? 'RB'));
        $isReceiving = in_array($position, ['WR', 'TE'], true);
        $zoneCategory = $isReceiving ? 'receiving_zones' : 'rushing_lanes';

        $totalAttempts = 0;
        $totalYards = 0;
        $weightedSuccessSum = 0.0;
        $dominantZone = null;
        $maxAttempts = -1;
        $mostEfficientZone = null;
        $bestSuccessRate = -1.0;

        foreach ($normalizedZones as $zone) {
            $attempts = (int) $zone['attempts'];
            $yards = (int) $zone['yards_gained'];
            $successRate = (float) $zone['success_rate'];
            $fieldZone = (string) $zone['field_zone'];

            $totalAttempts += $attempts;
            $totalYards += $yards;
            $weightedSuccessSum += ($attempts * $successRate);

            if ($attempts > $maxAttempts) {
                $maxAttempts = $attempts;
                $dominantZone = $fieldZone;
            }
            if ($successRate > $bestSuccessRate) {
                $bestSuccessRate = $successRate;
                $mostEfficientZone = $fieldZone;
            }
        }

        $processedZones = [];
        foreach ($normalizedZones as $zone) {
            $attempts = (int) $zone['attempts'];
            $yards = (int) $zone['yards_gained'];
            $successRate = round((float) $zone['success_rate'], 2);

            $yardsPerAttempt = $attempts > 0 ? round($yards / $attempts, 2) : 0.0;
            $attemptShare = $totalAttempts > 0 ? round(($attempts / $totalAttempts) * 100, 2) : 0.0;

            $processedZones[] = [
                'heatmap_id'        => (int) $zone['heatmap_id'],
                'player_id'         => (int) $zone['player_id'],
                'field_zone'        => (string) $zone['field_zone'],
                'attempts'          => $attempts,
                'yards_gained'      => $yards,
                'success_rate'      => $successRate,
                'yards_per_attempt' => $yardsPerAttempt,
                'attempt_share'     => $attemptShare,
            ];
        }

        $overallYardsPerAttempt = $totalAttempts > 0 ? round($totalYards / $totalAttempts, 2) : 0.0;
        $overallSuccessRate = $totalAttempts > 0 ? round($weightedSuccessSum / $totalAttempts, 2) : 0.0;

        return [
            'player'  => $playerArr,
            'zones'   => $processedZones,
            'summary' => [
                'total_attempts'       => $totalAttempts,
                'total_yards'          => $totalYards,
                'yards_per_attempt'    => $overallYardsPerAttempt,
                'overall_success_rate' => $overallSuccessRate,
                'dominant_zone'        => $dominantZone,
                'most_efficient_zone'  => $mostEfficientZone,
                'zone_category'        => $zoneCategory,
            ],
        ];
    }

    /**
     * Builds the NFL NextGenStats route tree breakdown strictly from persisted `player_routes` rows.
     * Returns empty routes if none exist (allowing 404).
     *
     * @param Player|array $player Player profile DTO or array
     * @return array Standardized route tree payload { player, routes, summary }
     */
    public function buildRouteTreeBreakdown(Player|array $player): array
    {
        $playerArr = $player instanceof Player ? $player->toArray() : $player;
        $playerId = (int) ($playerArr['player_id'] ?? 0);
        $rawRoutes = array_map(
            static fn($route) => $route instanceof Route ? $route->toArray() : $route,
            $this->routeRepository->getRoutesByPlayerId($playerId)
        );

        if (empty($rawRoutes)) {
            return [
                'player'  => $playerArr,
                'routes'  => [],
                'summary' => null,
            ];
        }

        $totalTargets = 0;
        $totalReceptions = 0;
        $totalYards = 0;
        $primaryRoute = null;
        $maxTargets = -1;
        $mostEfficientRoute = null;
        $bestCatchRate = -1.0;

        foreach ($rawRoutes as $route) {
            $targets = (int) $route['targets'];
            $receptions = (int) $route['receptions'];
            $yards = (int) $route['yards_gained'];
            $catchRate = (float) $route['catch_rate'];
            $routeType = (string) $route['route_type'];

            $totalTargets += $targets;
            $totalReceptions += $receptions;
            $totalYards += $yards;

            if ($targets > $maxTargets) {
                $maxTargets = $targets;
                $primaryRoute = $routeType;
            }
            if ($catchRate > $bestCatchRate) {
                $bestCatchRate = $catchRate;
                $mostEfficientRoute = $routeType;
            }
        }

        $processedRoutes = [];
        foreach ($rawRoutes as $route) {
            $targets = (int) $route['targets'];
            $receptions = (int) $route['receptions'];
            $yards = (int) $route['yards_gained'];
            $catchRate = round((float) $route['catch_rate'], 2);
            $targetShare = $totalTargets > 0 ? round(($targets / $totalTargets) * 100.0, 2) : 0.0;
            $yardsPerTarget = $targets > 0 ? round($yards / $targets, 2) : 0.0;

            $processedRoutes[] = [
                'route_id'         => (int) $route['route_id'],
                'player_id'        => $playerId,
                'route_type'       => (string) $route['route_type'],
                'targets'          => $targets,
                'receptions'       => $receptions,
                'yards_gained'     => $yards,
                'catch_rate'       => $catchRate,
                'target_share'     => $targetShare,
                'yards_per_target' => $yardsPerTarget,
            ];
        }

        $overallCatchRate = $totalTargets > 0 ? round(($totalReceptions / $totalTargets) * 100.0, 2) : 0.0;
        $overallYardsPerTarget = $totalTargets > 0 ? round($totalYards / $totalTargets, 2) : 0.0;

        return [
            'player'  => $playerArr,
            'routes'  => $processedRoutes,
            'summary' => [
                'total_targets'        => $totalTargets,
                'total_receptions'     => $totalReceptions,
                'total_yards'          => $totalYards,
                'overall_catch_rate'   => $overallCatchRate,
                'yards_per_target'     => $overallYardsPerTarget,
                'primary_route'        => $primaryRoute,
                'most_efficient_route' => $mostEfficientRoute,
            ],
        ];
    }
}
