<?php
/**
 * PropEnrichmentService
 * Handles Value Edge recalculation from real player_game_logs, real multi-bookmaker grouping
 * from database records, American odds formatting, recent 5-game trends, and Top-3 featured flagging.
 * Zero synthetic game logs, zero fabricated bookmaker offsets, zero hardcoded UI translations.
 */

require_once __DIR__ . '/EdgeCalculatorService.php';
require_once __DIR__ . '/../models/Prop.php';
require_once __DIR__ . '/../models/GameLog.php';
require_once __DIR__ . '/../repositories/GameLogRepository.php';

class PropEnrichmentService
{
    private EdgeCalculatorService $edgeCalculator;
    private GameLogRepositoryInterface $gameLogRepository;

    public function __construct(
        ?EdgeCalculatorService $edgeCalculator = null,
        ?GameLogRepositoryInterface $gameLogRepository = null
    ) {
        $this->edgeCalculator = $edgeCalculator ?? new EdgeCalculatorService();
        $this->gameLogRepository = $gameLogRepository ?? new GameLogRepository();
    }

    /**
     * Batch-enriches a collection of Prop DTOs/arrays using real DB game logs and real DB bookmaker rows.
     * Re-sorts enriched props by calculated_edge DESC and flags is_featured = true once for the true Top 3 players.
     *
     * @param array<int, Prop|array> $props
     * @return array<int, array<string, mixed>>
     */
    public function enrichPropsCollection(array $props): array
    {
        $rawProps = array_map(
            static fn($prop) => $prop instanceof Prop ? $prop->toArray() : $prop,
            $props
        );

        // Group real DB bookmaker offers by (player_id, bet_type)
        $groupedByMarket = [];
        foreach ($rawProps as $row) {
            $marketKey = ((int) ($row['player_id'] ?? 0)) . ':' . ((string) ($row['bet_type'] ?? ''));
            $groupedByMarket[$marketKey][] = $row;
        }

        // Pre-fetch game logs for all distinct players in batch to prevent N+1 latency
        $playerIds = array_column($rawProps, 'player_id');
        $batchLogs = !empty($playerIds) ? $this->gameLogRepository->getRecentLogsBatch($playerIds, 5) : [];

        $enrichedProps = [];
        foreach ($rawProps as $prop) {
            $marketKey = ((int) ($prop['player_id'] ?? 0)) . ':' . ((string) ($prop['bet_type'] ?? ''));
            $peerRows = $groupedByMarket[$marketKey] ?? [$prop];
            $enrichedProps[] = $this->enrichProp($prop, $batchLogs, $peerRows);
        }

        // Re-sort by dynamically recalculated calculated_edge DESC (tie-break by prop_id ASC)
        usort($enrichedProps, static function (array $a, array $b): int {
            $edgeCmp = ((float) ($b['calculated_edge'] ?? 0.0)) <=> ((float) ($a['calculated_edge'] ?? 0.0));
            if ($edgeCmp !== 0) {
                return $edgeCmp;
            }
            return ((int) ($a['prop_id'] ?? 0)) <=> ((int) ($b['prop_id'] ?? 0));
        });

        // Mark is_featured = true strictly once for the real Top 3 distinct players with positive Edge
        $featuredPlayerIds = [];
        foreach ($enrichedProps as &$enriched) {
            $pId = (int) ($enriched['player_id'] ?? 0);
            if (
                count($featuredPlayerIds) < 3 &&
                !in_array($pId, $featuredPlayerIds, true) &&
                (float) ($enriched['calculated_edge'] ?? 0.0) > 0.0
            ) {
                $enriched['is_featured'] = true;
                $featuredPlayerIds[] = $pId;
            } else {
                $enriched['is_featured'] = false;
            }
        }
        unset($enriched);

        return $enrichedProps;
    }

    /**
     * Enriches a single prop record with Edge analysis, American odds, real DB bookmaker comparisons,
     * and real 5-game trends (empty array + null streak when no logs exist).
     *
     * @param Prop|array $prop
     * @param array|null $batchLogs Pre-fetched logs indexed by [player_id][stat_type]
     * @param array<int, Prop|array>|null $peerProps Real DB rows sharing the same player_id & bet_type
     * @return array<string, mixed>
     */
    public function enrichProp(Prop|array $prop, ?array $batchLogs = null, ?array $peerProps = null): array
    {
        $propArr = $prop instanceof Prop ? $prop->toArray() : $prop;

        $playerAvg = (float) ($propArr['stat_average'] ?? 0.0);
        $playerId = (int) ($propArr['player_id'] ?? 0);
        $betType = (string) ($propArr['bet_type'] ?? '');

        $dbLogs = [];
        if ($playerId > 0 && $betType !== '') {
            if ($batchLogs !== null) {
                $dbLogs = $batchLogs[$playerId][$betType] ?? [];
            } else {
                $dbLogs = $this->gameLogRepository->getRecentLogsByPlayerAndStat($playerId, $betType, 5);
            }

            if (!empty($dbLogs)) {
                $vals = array_map(
                    static fn($log) => $log instanceof GameLog ? $log->statValue : (float) $log['stat_value'],
                    $dbLogs
                );
                $playerAvg = round(array_sum($vals) / count($vals), 2);
            }
        }

        $line = (float) ($propArr['line_over'] ?? 0.0);
        $odds = (float) ($propArr['odds_over'] ?? 1.90);
        $opposingRank = (int) ($propArr['opposing_defensive_rank'] ?? 16);

        $edgeAnalysis = $this->edgeCalculator->calculateEdge($playerAvg, $line, $odds, $opposingRank);
        $propArr['edge_analysis'] = $edgeAnalysis;

        $propArr['american_odds'] = $this->formatAmericanOdds($odds);
        $propArr['calculated_edge'] = (float) ($edgeAnalysis['calculated_edge'] ?? $propArr['calculated_edge'] ?? 0.0);
        $propArr['opponent_rank'] = $propArr['opponent_rank'] ?? $opposingRank;

        // Build real comparative bookmaker list exclusively from persisted DB rows
        $normalizedPeers = $peerProps !== null
            ? array_map(static fn($p) => $p instanceof Prop ? $p->toArray() : $p, $peerProps)
            : [$propArr];

        $bookmakersOdds = $this->buildRealBookmakersOdds($normalizedPeers);
        $propArr['bookmakers_odds'] = $bookmakersOdds;

        $bestBookmaker = $propArr['bookmaker_name'] ?? null;
        foreach ($bookmakersOdds as $bm) {
            if ($bm['is_best']) {
                $bestBookmaker = $bm['name'];
                break;
            }
        }
        $propArr['best_bookmaker'] = $bestBookmaker;

        // Build recent 5 games trend strictly from real DB logs
        $recentTrends = $this->buildRecentGamesTrend($propArr, $dbLogs);
        $propArr['recent_games'] = $recentTrends['recent_games'];
        $propArr['streak_hits'] = $recentTrends['streak_hits'];

        return $propArr;
    }

    /**
     * Delegates arbitrary custom Value Edge computation to EdgeCalculatorService.
     */
    public function calculateCustomEdge(float $playerAverage, float $line, float $odds, int $opposingRank = 16): array
    {
        return $this->edgeCalculator->calculateEdge($playerAverage, $line, $odds, $opposingRank);
    }

    /**
     * Converts decimal odds to standard American odds string (+120 / -110).
     */
    public function formatAmericanOdds(float $decimalOdds): string
    {
        if ($decimalOdds >= 2.0) {
            return '+' . round(($decimalOdds - 1.0) * 100);
        }

        if ($decimalOdds > 1.0) {
            return '-' . round(100 / ($decimalOdds - 1.0));
        }

        return '-110';
    }

    /**
     * Constructs the 5-game recent trend and hit rate strictly from real `player_game_logs`.
     * Returns empty array and null streak_hits when no database logs exist (zero synthetic fallback).
     *
     * @param array $prop
     * @param array<int, GameLog|array>|null $dbLogs
     * @return array{recent_games: array<int, array<string, mixed>>, streak_hits: ?string}
     */
    private function buildRecentGamesTrend(array $prop, ?array $dbLogs = null): array
    {
        $playerId = (int) ($prop['player_id'] ?? 0);
        $betType = (string) ($prop['bet_type'] ?? '');
        $line = (float) ($prop['line_over'] ?? 0.0);

        if ($dbLogs === null && $playerId > 0 && $betType !== '') {
            $dbLogs = $this->gameLogRepository->getRecentLogsByPlayerAndStat($playerId, $betType, 5);
        }

        if (empty($dbLogs)) {
            return [
                'recent_games' => [],
                'streak_hits'  => null,
            ];
        }

        $recentGames = [];
        $hits = 0;

        foreach ($dbLogs as $log) {
            $val = $log instanceof GameLog ? $log->statValue : (float) $log['stat_value'];
            $isHome = $log instanceof GameLog ? $log->isHome : !empty($log['is_home']);
            $oppAbbr = $log instanceof GameLog ? $log->opponentAbbr : ($log['opponent_abbr'] ?? 'OPP');
            $prefix = $isHome ? 'vs ' : '@ ';
            $opponent = $prefix . ($oppAbbr !== '' ? $oppAbbr : 'OPP');
            $hit = $val >= $line;
            if ($hit) {
                $hits++;
            }

            $recentGames[] = [
                'game'  => $opponent,
                'value' => round($val, 1),
                'hit'   => $hit,
            ];
        }

        $totalGames = count($recentGames);

        return [
            'recent_games' => $recentGames,
            'streak_hits'  => "{$hits}/{$totalGames}",
        ];
    }

    /**
     * Groups real database bookmaker rows for the same player & bet_type without fabricating houses or offsets.
     *
     * @param array<int, array<string, mixed>> $peerRows
     * @return array<int, array<string, mixed>>
     */
    private function buildRealBookmakersOdds(array $peerRows): array
    {
        $byBookmaker = [];

        foreach ($peerRows as $row) {
            $bmName = trim((string) ($row['bookmaker_name'] ?? ''));
            if ($bmName === '') {
                continue;
            }

            $decOver = round((float) ($row['odds_over'] ?? 0.0), 2);
            $decUnder = round((float) ($row['odds_under'] ?? 0.0), 2);
            $line = round((float) ($row['line_over'] ?? 0.0), 2);

            // Deduplicate by bookmaker name, keeping the best available decimal odds
            if (!isset($byBookmaker[$bmName]) || $decOver > $byBookmaker[$bmName]['decimal']) {
                $byBookmaker[$bmName] = [
                    'bookmaker_id' => (int) ($row['bookmaker_id'] ?? 0),
                    'name'         => $bmName,
                    'line'         => $line,
                    'decimal'      => $decOver,
                    'over'         => $this->formatAmericanOdds($decOver),
                    'under'        => $this->formatAmericanOdds($decUnder),
                    'is_best'      => false,
                ];
            }
        }

        $results = array_values($byBookmaker);
        if (empty($results)) {
            return [];
        }

        $maxDec = max(array_column($results, 'decimal'));
        foreach ($results as &$res) {
            if ($res['decimal'] === $maxDec) {
                $res['is_best'] = true;
                break;
            }
        }
        unset($res);

        return $results;
    }
}
