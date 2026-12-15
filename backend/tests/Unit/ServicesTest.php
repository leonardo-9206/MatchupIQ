<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../services/EdgeCalculatorService.php';
require_once __DIR__ . '/../../services/CoverageService.php';
require_once __DIR__ . '/../../services/HeatmapEngine.php';
require_once __DIR__ . '/../../services/BetTrackerService.php';
require_once __DIR__ . '/../../services/PropEnrichmentService.php';
require_once __DIR__ . '/../../repositories/BetTrackerRepository.php';
require_once __DIR__ . '/../../repositories/PropRepository.php';
require_once __DIR__ . '/../../repositories/GameLogRepository.php';
require_once __DIR__ . '/../../repositories/RouteRepository.php';

final class ServicesTest extends TestCase
{
    public function testEdgeCalculatorHandlesDecimalNegativeAndPositiveAmericanOddsAndTiers(): void
    {
        $calc = new EdgeCalculatorService();

        // Implied probability: negative American, decimal, positive American, invalid bounds
        $this->assertEqualsWithDelta(52.38, $calc->calculateImpliedProbability(-110.0), 0.05);
        $this->assertEqualsWithDelta(53.49, $calc->calculateImpliedProbability(-115.0), 0.05);
        $this->assertEqualsWithDelta(52.36, $calc->calculateImpliedProbability(1.91), 0.05);
        $this->assertEqualsWithDelta(40.0, $calc->calculateImpliedProbability(150.0), 0.05);
        $this->assertSame(50.0, $calc->calculateImpliedProbability(0.0));
        $this->assertSame(50.0, $calc->calculateImpliedProbability(-50.0));
        $this->assertSame(50.0, $calc->calculateImpliedProbability(50.0));

        // Recommendation tiers + defensive clamping + small line dampening
        $high = $calc->calculateEdge(320.0, 220.0, 2.10, 40, 2.0);
        $this->assertSame('HIGH_VALUE', $high['recommendation']);
        $this->assertSame(32, $high['defensive_rank']);

        $moderate = $calc->calculateEdge(285.0, 260.0, 1.95, 22);
        $this->assertSame('MODERATE_VALUE', $moderate['recommendation']);

        $slight = $calc->calculateEdge(268.0, 265.0, 2.0, 17);
        $this->assertSame('SLIGHT_VALUE', $slight['recommendation']);

        $noVal = $calc->calculateEdge(180.0, 260.0, 1.80, 0);
        $this->assertSame('NO_VALUE', $noVal['recommendation']);
        $this->assertSame(1, $noVal['defensive_rank']);

        // Small line & zero line edge cases
        $smallLine = $calc->calculateEdge(2.5, 1.5, 2.0, 16);
        $this->assertGreaterThan(50.0, $smallLine['projected_probability']);
        $zeroLine = $calc->calculateEdge(100.0, 0.0, 2.0, 16);
        $this->assertSame(50.0, $zeroLine['projected_probability']);

        // Tactical edge boost clamping (FAVORABLE / UNFAVORABLE / NEUTRAL)
        $this->assertSame(6.0, $calc->calculateTacticalEdgeBoost(90.0, 70.0, 20.0, 'FAVORABLE'));
        $this->assertSame(-6.0, $calc->calculateTacticalEdgeBoost(50.0, 75.0, 20.0, 'UNFAVORABLE'));
        $this->assertSame(0.0, $calc->calculateTacticalEdgeBoost(75.0, 75.0, 10.0, 'NEUTRAL'));
    }

    public function testCoverageServiceCoversFavorableUnfavorableNeutralAndEmpty(): void
    {
        $service = new CoverageService(new EdgeCalculatorService());
        $player = Player::fromArray(['player_id' => 2, 'team_id' => 1, 'name' => 'Kelce', 'position' => 'TE', 'stat_average' => 72.0]);

        $empty = $service->buildCoverageBreakdown($player, []);
        $this->assertSame([], $empty['splits']);
        $this->assertNull($empty['summary']);

        $splits = [
            Coverage::fromArray(['split_id' => 1, 'player_id' => 2, 'coverage_type' => 'man', 'targets' => 35, 'receptions' => 24, 'catch_rate' => 68.57]),
            Coverage::fromArray(['split_id' => 2, 'player_id' => 2, 'coverage_type' => 'zone', 'targets' => 65, 'receptions' => 54, 'catch_rate' => 83.08]),
        ];

        $fav = $service->buildCoverageBreakdown($player, $splits, 80.0);
        $this->assertSame('zone', $fav['summary']['preferred_scheme']);
        $this->assertSame('FAVORABLE', $fav['summary']['tactical_advantage']);

        $unfav = $service->buildCoverageBreakdown($player, $splits, 20.0);
        $this->assertSame('UNFAVORABLE', $unfav['summary']['tactical_advantage']);

        $equalSplits = [
            ['split_id' => 3, 'player_id' => 2, 'coverage_type' => 'man', 'targets' => 50, 'receptions' => 35, 'catch_rate' => 70.0],
            ['split_id' => 4, 'player_id' => 2, 'coverage_type' => 'zone', 'targets' => 50, 'receptions' => 35, 'catch_rate' => 70.0],
        ];
        $neutral = $service->buildCoverageBreakdown($player, $equalSplits, 50.0);
        $this->assertSame('NEUTRAL', $neutral['summary']['tactical_advantage']);
    }

    public function testHeatmapEngineBuildsRushingReceivingRouteTreeAndEmptyBreakdowns(): void
    {
        $db = TestDbFactory::createSeededSqlite();
        $engine = new HeatmapEngine(new RouteRepository($db));

        $rb = Player::fromArray(['player_id' => 3, 'team_id' => 1, 'name' => 'Pacheco', 'position' => 'RB', 'stat_average' => 74.0]);
        $emptyHm = $engine->buildHeatmapBreakdown($rb, []);
        $this->assertNull($emptyHm['summary']);

        $zones = [
            Heatmap::fromArray(['heatmap_id' => 1, 'player_id' => 3, 'field_zone' => 'left_end', 'attempts' => 10, 'yards_gained' => 50, 'success_rate' => 50.0]),
            Heatmap::fromArray(['heatmap_id' => 2, 'player_id' => 3, 'field_zone' => 'middle', 'attempts' => 40, 'yards_gained' => 220, 'success_rate' => 65.0]),
        ];
        $rbHm = $engine->buildHeatmapBreakdown($rb, $zones);
        $this->assertSame('rushing_lanes', $rbHm['summary']['zone_category']);
        $this->assertSame('middle', $rbHm['summary']['dominant_zone']);

        $wr = ['player_id' => 2, 'name' => 'Kelce', 'position' => 'TE'];
        $wrHm = $engine->buildHeatmapBreakdown($wr, $zones);
        $this->assertSame('receiving_zones', $wrHm['summary']['zone_category']);

        $routes = $engine->buildRouteTreeBreakdown($wr);
        $this->assertSame('dig', $routes['summary']['primary_route']);
        $this->assertSame('slant', $routes['summary']['most_efficient_route']);

        $noRoutes = $engine->buildRouteTreeBreakdown(['player_id' => 999, 'name' => 'None', 'position' => 'WR']);
        $this->assertSame([], $noRoutes['routes']);
        $this->assertNull($noRoutes['summary']);
    }

    public function testBetTrackerServiceCrudBolaAndPerformanceMetrics(): void
    {
        $db = TestDbFactory::createSeededSqlite();
        $service = new BetTrackerService(new BetTrackerRepository($db), new PropRepository($db));

        $this->assertTrue($service->propExists(1));
        $this->assertFalse($service->propExists(999));

        $bet1 = $service->createBet(2, 1, 2.0, 100.0, 'First note');
        $this->assertNotNull($bet1);
        $bet2 = $service->createBet(2, 3, 1.9, 50.0, null);
        $bet3 = $service->createBet(2, 4, 2.1, 50.0, 'Void bet');
        $bet4 = $service->createBet(2, 1, 1.95, 200.0, 'Still pending');

        // Status-only update preserves notes; notes-only preserves status
        $updated1 = $service->updateBet(2, $bet1['bet_id'], ['status' => 'won']);
        $this->assertSame('won', $updated1['status']);
        $this->assertSame('First note', $updated1['notes']);

        $updatedNotes = $service->updateBet(2, $bet1['bet_id'], ['notes' => 'Updated note']);
        $this->assertSame('won', $updatedNotes['status']);
        $this->assertSame('Updated note', $updatedNotes['notes']);

        $service->updateBet(2, $bet2['bet_id'], ['status' => 'lost']);
        $service->updateBet(2, $bet3['bet_id'], ['status' => 'void']);

        // Ownership isolation: user 1 cannot update or delete user 2's bet
        $this->assertNull($service->updateBet(1, $bet1['bet_id'], ['status' => 'lost']));
        $this->assertFalse($service->deleteBet(1, $bet1['bet_id']));

        // Metrics: settled staked = 100 + 50 + 50 = 200; returned = 200 + 0 + 50 = 250; profit = 50; ROI = 25%
        $metrics = $service->getUserPerformanceMetrics(2);
        $this->assertSame(4, $metrics['total_bets']);
        $this->assertSame(1, $metrics['won_bets']);
        $this->assertSame(1, $metrics['lost_bets']);
        $this->assertSame(1, $metrics['pending_bets']);
        $this->assertSame(1, $metrics['void_bets']);
        $this->assertSame(200.0, $metrics['total_staked']);
        $this->assertSame(50.0, $metrics['net_profit']);
        $this->assertSame(25.0, $metrics['roi_percentage']);

        $filtered = $service->getUserBetsWithMetrics(2, 'pending');
        $this->assertSame(1, $filtered['total']);
        $this->assertSame(4, $filtered['metrics']['total_bets']);

        $this->assertTrue($service->deleteBet(2, $bet4['bet_id']));
    }

    public function testPropEnrichmentServiceGroupsRealBookmakersUsesLogsAndMarksTop3(): void
    {
        $db = TestDbFactory::createSeededSqlite();
        $propRepo = new PropRepository($db);
        $service = new PropEnrichmentService(new EdgeCalculatorService(), new GameLogRepository($db));

        $props = $propRepo->getAll(null, 50);
        $enriched = $service->enrichPropsCollection($props);

        // 4 raw DB rows consolidate into 3 unique (player_id, bet_type) markets (Mahomes has 2 bookmakers merged into 1 row)
        $this->assertCount(3, $enriched);
        // Sorted descending by calculated_edge
        $this->assertGreaterThanOrEqual($enriched[1]['calculated_edge'], $enriched[0]['calculated_edge']);

        // Patrick Mahomes has 2 real bookmaker rows (DraftKings + FanDuel) and 3 real DB game logs
        $mahomesProp = null;
        $henryProp = null;
        foreach ($enriched as $p) {
            if ($p['player_id'] === 1 && $mahomesProp === null) {
                $mahomesProp = $p;
            }
            if ($p['player_id'] === 5) {
                $henryProp = $p;
            }
        }

        $this->assertCount(2, $mahomesProp['bookmakers_odds']);
        $this->assertSame('FanDuel', $mahomesProp['best_bookmaker']);
        $this->assertCount(3, $mahomesProp['recent_games']);
        $this->assertSame('3/3', $mahomesProp['streak_hits']);

        // Henry Martin has no game logs -> strictly empty array & null streak (no synthetic fallback)
        $this->assertSame([], $henryProp['recent_games']);
        $this->assertNull($henryProp['streak_hits']);

        // Single prop enrichment + American odds formatting + custom edge
        $single = $service->enrichProp($props[0]);
        $this->assertSame('+102', $single['american_odds']);
        $this->assertSame('-105', $service->formatAmericanOdds(1.95));
        $this->assertSame('+150', $service->formatAmericanOdds(2.5));
        $this->assertSame('-110', $service->formatAmericanOdds(0.5));
        $custom = $service->calculateCustomEdge(280.0, 260.0, 1.95, 20);
        $this->assertArrayHasKey('calculated_edge', $custom);
    }
}
