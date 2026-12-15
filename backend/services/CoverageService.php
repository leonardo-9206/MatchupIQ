<?php
/**
 * CoverageService
 * Dedicated business-logic service for NFL Man vs Zone defensive coverage analytics,
 * matchup catch-rate projections, tactical advantage classification, and Value Edge boost (HU-11).
 * Uses strictly persisted `coverage_splits` rows (zero hardcoded presets or synthetic generation).
 */

require_once __DIR__ . '/EdgeCalculatorService.php';
require_once __DIR__ . '/../models/Player.php';
require_once __DIR__ . '/../models/Coverage.php';

class CoverageService
{
    public const COVERAGE_SCHEMES = [
        'man',
        'zone',
    ];

    private EdgeCalculatorService $edgeCalculator;

    public function __construct(?EdgeCalculatorService $edgeCalculator = null)
    {
        $this->edgeCalculator = $edgeCalculator ?? new EdgeCalculatorService();
    }

    /**
     * Builds the standardized Man vs Zone coverage breakdown strictly from persisted
     * `coverage_splits` rows. Returns empty splits when none exist (allowing 404).
     *
     * @param Player|array $player Player profile DTO or associative array
     * @param array<int, Coverage|array> $splits Coverage splits from CoverageRepository
     * @param float $opponentZoneRate Opponent defense Zone coverage usage percentage (0-100, default 70.0)
     * @return array Standardized coverage breakdown payload
     */
    public function buildCoverageBreakdown(Player|array $player, array $splits, float $opponentZoneRate = 70.0): array
    {
        $playerArr = $player instanceof Player ? $player->toArray() : $player;
        $normalizedSplits = array_map(
            static fn($split) => $split instanceof Coverage ? $split->toArray() : $split,
            $splits
        );

        if (empty($normalizedSplits)) {
            return [
                'player'  => $playerArr,
                'splits'  => [],
                'summary' => null,
            ];
        }

        $opponentZoneRate = round(max(0.0, min(100.0, $opponentZoneRate)), 2);
        $opponentManRate = round(100.0 - $opponentZoneRate, 2);

        $totalTargets = 0;
        $totalReceptions = 0;
        $preferredScheme = null;
        $bestCatchRate = -1.0;
        $manCatchRate = 0.0;
        $zoneCatchRate = 0.0;

        foreach ($normalizedSplits as $split) {
            $targets = (int) $split['targets'];
            $receptions = (int) $split['receptions'];
            $catchRate = (float) $split['catch_rate'];
            $scheme = (string) $split['coverage_type'];

            $totalTargets += $targets;
            $totalReceptions += $receptions;

            if ($scheme === 'man') {
                $manCatchRate = $catchRate;
            } elseif ($scheme === 'zone') {
                $zoneCatchRate = $catchRate;
            }

            if ($catchRate > $bestCatchRate) {
                $bestCatchRate = $catchRate;
                $preferredScheme = $scheme;
            }
        }

        $processedSplits = [];
        foreach ($normalizedSplits as $split) {
            $targets = (int) $split['targets'];
            $receptions = (int) $split['receptions'];
            $catchRate = round((float) $split['catch_rate'], 2);
            $targetShare = $totalTargets > 0 ? round(($targets / $totalTargets) * 100, 2) : 0.0;

            $processedSplits[] = [
                'split_id'      => (int) $split['split_id'],
                'player_id'     => (int) $split['player_id'],
                'coverage_type' => (string) $split['coverage_type'],
                'targets'       => $targets,
                'receptions'    => $receptions,
                'catch_rate'    => $catchRate,
                'target_share'  => $targetShare,
            ];
        }

        $overallCatchRate = $totalTargets > 0 ? round(($totalReceptions / $totalTargets) * 100, 2) : 0.0;
        $schemeDifferential = round(abs($zoneCatchRate - $manCatchRate), 2);
        $projectedCatchRate = round(
            (($manCatchRate * $opponentManRate) + ($zoneCatchRate * $opponentZoneRate)) / 100.0,
            2
        );

        $tacticalAdvantage = $this->evaluateTacticalAdvantage(
            $opponentZoneRate,
            $opponentManRate,
            $preferredScheme,
            $projectedCatchRate,
            $overallCatchRate
        );

        $tacticalEdgeBoost = $this->edgeCalculator->calculateTacticalEdgeBoost(
            $projectedCatchRate,
            $overallCatchRate,
            $schemeDifferential,
            $tacticalAdvantage
        );

        return [
            'player'  => $playerArr,
            'splits'  => $processedSplits,
            'summary' => [
                'total_targets'        => $totalTargets,
                'total_receptions'     => $totalReceptions,
                'overall_catch_rate'   => $overallCatchRate,
                'preferred_scheme'     => $preferredScheme,
                'opponent_zone_rate'   => $opponentZoneRate,
                'opponent_man_rate'    => $opponentManRate,
                'scheme_differential'  => $schemeDifferential,
                'projected_catch_rate' => $projectedCatchRate,
                'tactical_advantage'   => $tacticalAdvantage,
                'tactical_edge_boost'  => $tacticalEdgeBoost,
            ],
        ];
    }

    /**
     * Classifies matchup tactical advantage based on opponent scheme tendencies vs player preference.
     */
    private function evaluateTacticalAdvantage(
        float $opponentZoneRate,
        float $opponentManRate,
        ?string $preferredScheme,
        float $projectedCatchRate,
        float $overallCatchRate
    ): string {
        $opponentPrimaryScheme = $opponentZoneRate >= 55.0 ? 'zone' : ($opponentManRate >= 55.0 ? 'man' : 'balanced');

        if (
            ($opponentPrimaryScheme !== 'balanced' && $opponentPrimaryScheme === $preferredScheme) ||
            $projectedCatchRate > $overallCatchRate
        ) {
            return 'FAVORABLE';
        }

        if (
            ($opponentPrimaryScheme !== 'balanced' && $preferredScheme !== null && $opponentPrimaryScheme !== $preferredScheme) ||
            $projectedCatchRate < $overallCatchRate
        ) {
            return 'UNFAVORABLE';
        }

        return 'NEUTRAL';
    }
}
