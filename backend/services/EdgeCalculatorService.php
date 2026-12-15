<?php
/**
 * Computes expected value (+EV / Value Edge) for player props by comparing
 * opponent-adjusted projections against implied market probability and tactical modifiers.
 */

class EdgeCalculatorService
{
    private const BASE_PROBABILITY = 50.0;
    private const SENSITIVITY_FACTOR = 45.0; // Scaling factor for projection deltas
    private const MAX_DEFENSIVE_ADJUSTMENT = 0.12; // +/- 12% maximum modifier based on defense
    private const MAX_TACTICAL_BOOST = 6.0; // +/- 6.0 percentage points max tactical scheme modifier

    /**
     * Computes Value Edge (+EV) for a prop line, market odds, opponent defensive rank, and optional tactical boost.
     */
    public function calculateEdge(
        float $playerAverage,
        float $line,
        float $odds,
        int $opposingDefensiveRank = 16,
        float $tacticalEdgeBoost = 0.0
    ): array {
        // Defensive rank clamped between 1 (best) and 32 (worst)
        $rank = max(1, min(32, $opposingDefensiveRank));

        // Calculate implied probability from market odds
        $impliedProbability = $this->calculateImpliedProbability($odds);

        // Calculate matchup multiplier based on opponent's defensive ranking
        // Ranks 17..32 yield > 1.0 (weaker defense, favorable matchup)
        // Ranks 1..16 yield < 1.0 (strong defense, unfavorable matchup)
        $defensiveDelta = ($rank - 16.5) / 15.5; // Normalized to range [-1.0, 1.0]
        $matchupMultiplier = 1.0 + ($defensiveDelta * self::MAX_DEFENSIVE_ADJUSTMENT);

        // Adjusted projected baseline stat
        $adjustedStatAverage = $playerAverage * $matchupMultiplier;

        // Projected probability of exceeding the line (Over)
        $projectedProbability = $this->estimateProjectedProbability($adjustedStatAverage, $line);

        // Expected Value Edge (+EV) including tactical scheme boost when applicable
        $calculatedEdge = round(($projectedProbability - $impliedProbability) + $tacticalEdgeBoost, 2);

        // Grade recommendation
        $recommendation = $this->determineRecommendation($calculatedEdge);

        return [
            'player_average'        => round($playerAverage, 2),
            'line'                  => round($line, 2),
            'odds'                  => round($odds, 2),
            'defensive_rank'        => $rank,
            'matchup_multiplier'    => round($matchupMultiplier, 4),
            'adjusted_projection'   => round($adjustedStatAverage, 2),
            'implied_probability'   => round($impliedProbability, 2),
            'projected_probability' => round($projectedProbability, 2),
            'tactical_edge_boost'   => round($tacticalEdgeBoost, 2),
            'calculated_edge'       => $calculatedEdge,
            'recommendation'        => $recommendation
        ];
    }

    /**
     * Computes the clamped tactical Edge boost (percentage points) from Man vs Zone matchup alignment.
     */
    public function calculateTacticalEdgeBoost(
        float $projectedCatchRate,
        float $overallCatchRate,
        float $schemeDifferential,
        string $tacticalAdvantage
    ): float {
        $catchRateDelta = ($projectedCatchRate - $overallCatchRate) * 1.5;

        $schemeBonus = 0.0;
        if ($tacticalAdvantage === 'FAVORABLE') {
            $schemeBonus = $schemeDifferential * 0.50;
        } elseif ($tacticalAdvantage === 'UNFAVORABLE') {
            $schemeBonus = -($schemeDifferential * 0.50);
        }

        $rawBoost = $catchRateDelta + $schemeBonus;
        $clampedBoost = max(-self::MAX_TACTICAL_BOOST, min(self::MAX_TACTICAL_BOOST, $rawBoost));

        return round($clampedBoost, 2);
    }

    /**
     * Converts market odds to percentage implied probability (0% - 100%).
     * Supports American negative odds (<= -100), Decimal odds (1.01..30.0), and American positive odds (>= +100).
     */
    public function calculateImpliedProbability(float $odds): float
    {
        // American negative odds (e.g. -110, -115, -250)
        if ($odds <= -100.0) {
            $absOdds = abs($odds);
            return ($absOdds / ($absOdds + 100.0)) * 100.0;
        }

        // Decimal odds (e.g. 1.91, 2.50)
        if ($odds >= 1.01 && $odds <= 30.0) {
            return (1.0 / $odds) * 100.0;
        }

        // American positive odds (e.g. +100, +150)
        if ($odds >= 100.0) {
            return (100.0 / ($odds + 100.0)) * 100.0;
        }

        // Reject invalid odds (0 or values between -99.99 and 1.00 or 30.01..99.99)
        return 50.0;
    }

    /**
     * Computes the modeled likelihood of the player hitting over the line.
     */
    private function estimateProjectedProbability(float $projectedAverage, float $line): float
    {
        if ($line <= 0.0) {
            return 50.0;
        }

        // Dampen volatility on very small lines (< 25 yards) to avoid exaggerated edges
        $effectiveSensitivity = ($line < 25.0) ? self::SENSITIVITY_FACTOR * max(0.25, ($line / 25.0)) : self::SENSITIVITY_FACTOR;
        $percentageDiff = ($projectedAverage - $line) / $line;
        $projected = self::BASE_PROBABILITY + ($percentageDiff * $effectiveSensitivity);

        // Clamp between realistic bounds (5% to 95%)
        return max(5.0, min(95.0, $projected));
    }

    /**
     * Categorizes the calculated edge into actionable betting intelligence tiers.
     */
    private function determineRecommendation(float $edge): string
    {
        if ($edge >= 12.0) {
            return 'HIGH_VALUE';     // Strong +EV play
        }
        if ($edge >= 5.0) {
            return 'MODERATE_VALUE'; // Solid edge
        }
        if ($edge > 0.0) {
            return 'SLIGHT_VALUE';   // Marginal edge
        }
        return 'NO_VALUE';           // Unfavorable market line
    }
}
