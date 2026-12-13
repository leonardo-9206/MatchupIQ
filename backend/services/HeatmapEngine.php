<?php
/**
 * HeatmapEngine Service
 * Focused exclusively on NFL tactical field zones (rushing lanes and receiving zones)
 * and receiver route trees (delegating raw route data to RouteRepositoryInterface).
 * Defensive coverage analysis lives in CoverageService.php.
 */

require_once __DIR__ . '/../models/Player.php';
require_once __DIR__ . '/../models/Heatmap.php';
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
     * Builds the standardized tactical heatmap breakdown and summary metrics for a ball-carrier (RB/QB)
     * or pass-catcher (WR/TE receiving zones).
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
            $normalizedZones = $this->getSynchronizedZonesProfile($playerArr);
        }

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
     * Builds the NFL NextGenStats route tree breakdown for a skill player.
     *
     * @param Player|array $player Player profile DTO or array
     * @return array Standardized route tree payload { player, routes, summary }
     */
    public function buildRouteTreeBreakdown(Player|array $player): array
    {
        $playerArr = $player instanceof Player ? $player->toArray() : $player;
        $playerId = (int) ($playerArr['player_id'] ?? 0);
        $rawRoutes = $this->routeRepository->getRoutesByPlayerId($playerId, $playerArr);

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

    /**
     * Synthesizes a 5-zone tactical profile (rushing lanes for RB/QB, aerial receiving zones for WR/TE)
     * when database rows have not yet been generated for a valid NFL skill athlete.
     */
    private function getSynchronizedZonesProfile(array $player): array
    {
        $sportSlug = strtolower((string) ($player['sport_slug'] ?? 'nfl'));
        $position = strtoupper((string) ($player['position'] ?? ''));
        if ($sportSlug !== 'nfl' || !in_array($position, ['RB', 'QB', 'WR', 'TE'], true)) {
            return [];
        }

        $playerId = (int) ($player['player_id'] ?? 0);
        $avg = (float) ($player['stat_average'] ?? 0.0);
        if ($avg <= 0.0) {
            $avg = ($position === 'QB' ? 245.0 : ($position === 'RB' ? 65.0 : ($position === 'WR' ? 60.0 : 45.0)));
        }

        $seasonYards = round($avg * 12);

        if ($position === 'WR') {
            $zonesConfig = [
                'left_end'     => ['att_pct' => 0.22, 'yds_pct' => 0.24, 'rate' => 69.50],
                'left_tackle'  => ['att_pct' => 0.18, 'yds_pct' => 0.19, 'rate' => 74.80],
                'middle'       => ['att_pct' => 0.20, 'yds_pct' => 0.16, 'rate' => 79.60],
                'right_tackle' => ['att_pct' => 0.19, 'yds_pct' => 0.19, 'rate' => 76.20],
                'right_end'    => ['att_pct' => 0.21, 'yds_pct' => 0.22, 'rate' => 71.40],
            ];
            $seasonAttempts = max(12, round($seasonYards / 8.8));
        } elseif ($position === 'TE') {
            $zonesConfig = [
                'left_end'     => ['att_pct' => 0.11, 'yds_pct' => 0.10, 'rate' => 68.20],
                'left_tackle'  => ['att_pct' => 0.24, 'yds_pct' => 0.25, 'rate' => 77.40],
                'middle'       => ['att_pct' => 0.32, 'yds_pct' => 0.31, 'rate' => 82.50],
                'right_tackle' => ['att_pct' => 0.22, 'yds_pct' => 0.23, 'rate' => 75.80],
                'right_end'    => ['att_pct' => 0.11, 'yds_pct' => 0.11, 'rate' => 67.90],
            ];
            $seasonAttempts = max(12, round($seasonYards / 7.8));
        } else {
            $zonesConfig = [
                'left_end'     => ['att_pct' => 0.12, 'yds_pct' => 0.14, 'rate' => 58.50],
                'left_tackle'  => ['att_pct' => 0.22, 'yds_pct' => 0.23, 'rate' => 63.20],
                'middle'       => ['att_pct' => 0.35, 'yds_pct' => 0.31, 'rate' => 54.80],
                'right_tackle' => ['att_pct' => 0.20, 'yds_pct' => 0.21, 'rate' => 61.40],
                'right_end'    => ['att_pct' => 0.11, 'yds_pct' => 0.11, 'rate' => 52.00],
            ];
            $seasonAttempts = max(10, round($seasonYards / ($position === 'QB' ? 5.2 : 4.4)));
        }

        $generated = [];
        $zoneIdx = 1;
        foreach ($zonesConfig as $zone => $cfg) {
            $att = max(1, (int) round($seasonAttempts * $cfg['att_pct']));
            $yds = max(1, (int) round($seasonYards * $cfg['yds_pct']));
            $jitter = ((($playerId * 5) + ($zoneIdx * 9)) % 7) - 3;
            $rate = round($cfg['rate'] + ($jitter * 0.65), 2);
            if (in_array($position, ['WR', 'TE'], true)) {
                $rate = max(65.00, min(85.00, $rate));
            } else {
                $rate = max(48.00, min(75.00, $rate));
            }

            $generated[] = [
                'heatmap_id'   => ($playerId * 10) + $zoneIdx,
                'player_id'    => $playerId,
                'field_zone'   => $zone,
                'attempts'     => $att,
                'yards_gained' => $yds,
                'success_rate' => $rate,
            ];
            $zoneIdx++;
        }

        return $generated;
    }
}
