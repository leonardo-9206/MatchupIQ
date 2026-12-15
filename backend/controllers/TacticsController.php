<?php
/**
 * HTTP controller for NFL tactical analytics: field heatmaps, coverage splits, and route trees.
 */

require_once __DIR__ . '/../repositories/PlayerRepository.php';
require_once __DIR__ . '/../repositories/HeatmapRepository.php';
require_once __DIR__ . '/../repositories/CoverageRepository.php';
require_once __DIR__ . '/../services/HeatmapEngine.php';
require_once __DIR__ . '/../services/CoverageService.php';
require_once __DIR__ . '/../config/Response.php';

class TacticsController
{
    private PlayerRepositoryInterface $playerRepository;
    private HeatmapRepositoryInterface $heatmapRepository;
    private CoverageRepositoryInterface $coverageRepository;
    private HeatmapEngine $heatmapEngine;
    private CoverageService $coverageService;

    public function __construct(
        ?PlayerRepositoryInterface $playerRepository = null,
        ?HeatmapRepositoryInterface $heatmapRepository = null,
        ?CoverageRepositoryInterface $coverageRepository = null,
        ?HeatmapEngine $heatmapEngine = null,
        ?CoverageService $coverageService = null
    ) {
        $this->playerRepository = $playerRepository ?? new PlayerRepository();
        $this->heatmapRepository = $heatmapRepository ?? new HeatmapRepository();
        $this->coverageRepository = $coverageRepository ?? new CoverageRepository();
        $this->heatmapEngine = $heatmapEngine ?? new HeatmapEngine();
        $this->coverageService = $coverageService ?? new CoverageService();
    }

    /**
     * Returns the 5-zone tactical heatmap breakdown (rushing lanes for RB/QB, receiving zones for WR/TE).
     * GET /api/tactics/heatmap.php?player_id=3
     */
    public function heatmap(): void
    {
        $playerId = isset($_GET['player_id']) ? filter_var($_GET['player_id'], FILTER_VALIDATE_INT) : false;

        if ($playerId === false || $playerId === null || $playerId <= 0) {
            Response::error('A valid positive integer "player_id" parameter is required.', 400);
        }

        try {
            $player = $this->playerRepository->findById((int) $playerId);
            if (!$player) {
                Response::error('Player not found.', 404);
            }

            $zones = $this->heatmapRepository->getZonesByPlayerId((int) $playerId);
            $breakdown = $this->heatmapEngine->buildHeatmapBreakdown($player, $zones);

            if (empty($breakdown['zones'])) {
                Response::error('No tactical heatmap data found for the specified player.', 404);
            }

            Response::success('Player heatmap data retrieved successfully.', $breakdown, 200);
        } catch (ResponseSentException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log('TacticsController Heatmap Error: ' . $e->getMessage());
            Response::error('Failed to retrieve player heatmap data.', 500);
        }
    }

    /**
     * Returns the Man vs Zone coverage performance breakdown and matchup projection for a given NFL player.
     * Supports optional `opponent_zone_rate` or `zone_rate` parameter (0-100, default 70.0).
     * GET /api/tactics/coverage.php?player_id=2&opponent_zone_rate=80
     */
    public function coverage(): void
    {
        $playerId = isset($_GET['player_id']) ? filter_var($_GET['player_id'], FILTER_VALIDATE_INT) : false;

        if ($playerId === false || $playerId === null || $playerId <= 0) {
            Response::error('A valid positive integer "player_id" parameter is required.', 400);
        }

        $opponentZoneRate = 70.0;
        $rawZoneRate = $_GET['opponent_zone_rate'] ?? $_GET['zone_rate'] ?? null;
        if ($rawZoneRate !== null && $rawZoneRate !== '') {
            if (!is_numeric($rawZoneRate)) {
                Response::error('Parameter "opponent_zone_rate" must be a numeric percentage between 0 and 100.', 400);
            }
            $parsedZoneRate = (float) $rawZoneRate;
            if ($parsedZoneRate < 0.0 || $parsedZoneRate > 100.0) {
                Response::error('Parameter "opponent_zone_rate" must be between 0 and 100.', 400);
            }
            $opponentZoneRate = $parsedZoneRate;
        }

        try {
            $player = $this->playerRepository->findById((int) $playerId);
            if (!$player) {
                Response::error('Player not found.', 404);
            }

            $splits = $this->coverageRepository->getSplitsByPlayerId((int) $playerId);
            $breakdown = $this->coverageService->buildCoverageBreakdown($player, $splits, $opponentZoneRate);

            if (empty($breakdown['splits'])) {
                Response::error('No coverage split data found for the specified player.', 404);
            }

            Response::success('Player coverage splits retrieved successfully.', $breakdown, 200);
        } catch (ResponseSentException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log('TacticsController Coverage Error: ' . $e->getMessage());
            Response::error('Failed to retrieve player coverage splits.', 500);
        }
    }

    /**
     * Returns the NFL NextGenStats route tree breakdown for a given skill player.
     * GET /api/tactics/routes.php?player_id=2
     */
    public function routes(): void
    {
        $playerId = isset($_GET['player_id']) ? filter_var($_GET['player_id'], FILTER_VALIDATE_INT) : false;

        if ($playerId === false || $playerId === null || $playerId <= 0) {
            Response::error('A valid positive integer "player_id" parameter is required.', 400);
        }

        try {
            $player = $this->playerRepository->findById((int) $playerId);
            if (!$player) {
                Response::error('Player not found.', 404);
            }

            $breakdown = $this->heatmapEngine->buildRouteTreeBreakdown($player);
            if (empty($breakdown['routes'])) {
                Response::error('No route tree data found for the specified player.', 404);
            }

            Response::success('Player route tree data retrieved successfully.', $breakdown, 200);
        } catch (ResponseSentException $e) {
            throw $e;
        } catch (Throwable $e) {
            error_log('TacticsController Routes Error: ' . $e->getMessage());
            Response::error('Failed to retrieve player route tree data.', 500);
        }
    }
}
