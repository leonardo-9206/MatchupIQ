<?php
/**
 * CoverageRepositoryInterface
 * Contract for defensive coverage split (Man vs Zone) persistence operations.
 */

require_once __DIR__ . '/../models/Coverage.php';

interface CoverageRepositoryInterface
{
    /**
     * @return Coverage[]
     */
    public function getSplitsByPlayerId(int $playerId): array;
}
