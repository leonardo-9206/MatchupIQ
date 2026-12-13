<?php
/**
 * RouteRepository (PDO / Curated NextGenStats DataSource Implementation)
 * Provides NFL NextGenStats route tree profiles for skill-position players.
 * Accepts optional PDO injection for future route-table persistence and testability.
 */

require_once __DIR__ . '/RouteRepositoryInterface.php';

class RouteRepository implements RouteRepositoryInterface
{
    private ?PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db;
    }

    /**
     * Retrieves curated or position-synthesized NFLverse / NextGenStats route profiles.
     *
     * @param int $playerId
     * @param array|null $player
     * @return array<int, array<string, mixed>>
     */
    public function getRoutesByPlayerId(int $playerId, ?array $player = null): array
    {
        $profiles = [
            // Travis Kelce (TE - Kansas City Chiefs)
            2 => [
                ['route_id' => 1, 'route_type' => 'flat',     'targets' => 9,  'receptions' => 8,  'yards_gained' => 52,  'catch_rate' => 88.89],
                ['route_id' => 2, 'route_type' => 'slant',    'targets' => 11, 'receptions' => 8,  'yards_gained' => 87,  'catch_rate' => 72.73],
                ['route_id' => 3, 'route_type' => 'comeback', 'targets' => 4,  'receptions' => 3,  'yards_gained' => 38,  'catch_rate' => 75.00],
                ['route_id' => 4, 'route_type' => 'curl',     'targets' => 16, 'receptions' => 13, 'yards_gained' => 141, 'catch_rate' => 81.25],
                ['route_id' => 5, 'route_type' => 'out',      'targets' => 10, 'receptions' => 7,  'yards_gained' => 76,  'catch_rate' => 70.00],
                ['route_id' => 6, 'route_type' => 'dig',      'targets' => 14, 'receptions' => 11, 'yards_gained' => 158, 'catch_rate' => 78.57],
                ['route_id' => 7, 'route_type' => 'corner',   'targets' => 6,  'receptions' => 3,  'yards_gained' => 61,  'catch_rate' => 50.00],
                ['route_id' => 8, 'route_type' => 'post',     'targets' => 8,  'receptions' => 5,  'yards_gained' => 109, 'catch_rate' => 62.50],
                ['route_id' => 9, 'route_type' => 'go',       'targets' => 5,  'receptions' => 2,  'yards_gained' => 58,  'catch_rate' => 40.00],
            ],
            // Isiah Pacheco (RB - Kansas City Chiefs)
            3 => [
                ['route_id' => 16, 'route_type' => 'flat',  'targets' => 16, 'receptions' => 14, 'yards_gained' => 104, 'catch_rate' => 87.50],
                ['route_id' => 17, 'route_type' => 'slant', 'targets' => 6,  'receptions' => 5,  'yards_gained' => 39,  'catch_rate' => 83.33],
                ['route_id' => 18, 'route_type' => 'curl',  'targets' => 5,  'receptions' => 4,  'yards_gained' => 28,  'catch_rate' => 80.00],
                ['route_id' => 19, 'route_type' => 'out',   'targets' => 6,  'receptions' => 4,  'yards_gained' => 31,  'catch_rate' => 66.67],
                ['route_id' => 20, 'route_type' => 'dig',   'targets' => 3,  'receptions' => 2,  'yards_gained' => 23,  'catch_rate' => 66.67],
            ],
            // Christian McCaffrey (RB - San Francisco 49ers)
            4 => [
                ['route_id' => 10, 'route_type' => 'flat',  'targets' => 22, 'receptions' => 19, 'yards_gained' => 148, 'catch_rate' => 86.36],
                ['route_id' => 11, 'route_type' => 'slant', 'targets' => 9,  'receptions' => 7,  'yards_gained' => 63,  'catch_rate' => 77.78],
                ['route_id' => 12, 'route_type' => 'curl',  'targets' => 6,  'receptions' => 5,  'yards_gained' => 41,  'catch_rate' => 83.33],
                ['route_id' => 13, 'route_type' => 'out',   'targets' => 8,  'receptions' => 6,  'yards_gained' => 44,  'catch_rate' => 75.00],
                ['route_id' => 14, 'route_type' => 'dig',   'targets' => 4,  'receptions' => 3,  'yards_gained' => 37,  'catch_rate' => 75.00],
                ['route_id' => 15, 'route_type' => 'go',    'targets' => 2,  'receptions' => 1,  'yards_gained' => 29,  'catch_rate' => 50.00],
            ],
        ];

        if (isset($profiles[$playerId])) {
            return $profiles[$playerId];
        }

        $sportSlug = strtolower((string) ($player['sport_slug'] ?? 'nfl'));
        $position = strtoupper((string) ($player['position'] ?? 'WR'));
        if ($sportSlug !== 'nfl' || !in_array($position, ['WR', 'TE', 'RB'], true)) {
            return [];
        }

        $statAvg = (float) ($player['stat_average'] ?? 55.0);

        if ($position === 'WR') {
            $routeTemplates = [
                ['type' => 'slant',    'share' => 0.18, 'base_rate' => 76.0, 'yds_per_rec' => 11.2],
                ['type' => 'curl',     'share' => 0.16, 'base_rate' => 74.0, 'yds_per_rec' => 10.5],
                ['type' => 'out',      'share' => 0.15, 'base_rate' => 69.0, 'yds_per_rec' => 9.8],
                ['type' => 'dig',      'share' => 0.14, 'base_rate' => 72.0, 'yds_per_rec' => 13.5],
                ['type' => 'go',       'share' => 0.12, 'base_rate' => 48.0, 'yds_per_rec' => 24.0],
                ['type' => 'post',     'share' => 0.10, 'base_rate' => 58.0, 'yds_per_rec' => 18.5],
                ['type' => 'corner',   'share' => 0.06, 'base_rate' => 54.0, 'yds_per_rec' => 17.0],
                ['type' => 'comeback', 'share' => 0.05, 'base_rate' => 67.0, 'yds_per_rec' => 12.0],
                ['type' => 'flat',     'share' => 0.04, 'base_rate' => 84.0, 'yds_per_rec' => 6.5],
            ];
            $totalBaseTargets = max(35, (int) round($statAvg * 0.95));
        } elseif ($position === 'TE') {
            $routeTemplates = [
                ['type' => 'curl',     'share' => 0.22, 'base_rate' => 79.0, 'yds_per_rec' => 9.5],
                ['type' => 'dig',      'share' => 0.18, 'base_rate' => 75.0, 'yds_per_rec' => 12.0],
                ['type' => 'flat',     'share' => 0.16, 'base_rate' => 86.0, 'yds_per_rec' => 6.2],
                ['type' => 'slant',    'share' => 0.15, 'base_rate' => 73.0, 'yds_per_rec' => 8.8],
                ['type' => 'out',      'share' => 0.12, 'base_rate' => 68.0, 'yds_per_rec' => 8.5],
                ['type' => 'post',     'share' => 0.08, 'base_rate' => 60.0, 'yds_per_rec' => 16.0],
                ['type' => 'corner',   'share' => 0.05, 'base_rate' => 52.0, 'yds_per_rec' => 14.5],
                ['type' => 'go',       'share' => 0.02, 'base_rate' => 45.0, 'yds_per_rec' => 20.0],
                ['type' => 'comeback', 'share' => 0.02, 'base_rate' => 64.0, 'yds_per_rec' => 10.5],
            ];
            $totalBaseTargets = max(25, (int) round($statAvg * 0.85));
        } else {
            $routeTemplates = [
                ['type' => 'flat',     'share' => 0.38, 'base_rate' => 86.0, 'yds_per_rec' => 6.8],
                ['type' => 'slant',    'share' => 0.20, 'base_rate' => 78.0, 'yds_per_rec' => 7.5],
                ['type' => 'curl',     'share' => 0.16, 'base_rate' => 80.0, 'yds_per_rec' => 6.2],
                ['type' => 'out',      'share' => 0.14, 'base_rate' => 72.0, 'yds_per_rec' => 7.0],
                ['type' => 'dig',      'share' => 0.08, 'base_rate' => 68.0, 'yds_per_rec' => 8.5],
                ['type' => 'go',       'share' => 0.04, 'base_rate' => 50.0, 'yds_per_rec' => 15.0],
            ];
            $totalBaseTargets = max(20, (int) round($statAvg * 0.50));
        }

        $generated = [];
        $rIdx = 1;
        foreach ($routeTemplates as $tmpl) {
            $targets = max(2, (int) round($totalBaseTargets * $tmpl['share']));
            $jitter = (($playerId * 7 + $rIdx * 13) % 11) - 5;
            $catchRate = round(max(40.0, min(95.0, $tmpl['base_rate'] + $jitter)), 2);
            $receptions = max(1, (int) round($targets * ($catchRate / 100.0)));
            $yards = max(5, (int) round($receptions * $tmpl['yds_per_rec']));

            $generated[] = [
                'route_id'     => ($playerId * 10) + $rIdx,
                'route_type'   => $tmpl['type'],
                'targets'      => $targets,
                'receptions'   => $receptions,
                'yards_gained' => $yards,
                'catch_rate'   => $catchRate,
            ];
            $rIdx++;
        }

        return $generated;
    }
}
