<?php
/**
 * HeatmapRepositoryInterface
 * Contract for tactical field zone persistence operations.
 */

require_once __DIR__ . '/../models/Heatmap.php';

interface HeatmapRepositoryInterface
{
    /**
     * @return Heatmap[]
     */
    public function getZonesByPlayerId(int $playerId): array;
}
