<?php
/**
 * GameLogRepositoryInterface
 * Contract for historical player game log persistence operations.
 */

require_once __DIR__ . '/../models/GameLog.php';

interface GameLogRepositoryInterface
{
    /**
     * @return GameLog[]
     */
    public function getRecentLogsByPlayerAndStat(int $playerId, string $statType, int $limit = 5): array;

    /**
     * @param int[] $playerIds
     * @return array<int, array<string, GameLog[]>>
     */
    public function getRecentLogsBatch(array $playerIds, int $limitPerPlayer = 5): array;

    public function tableExists(string $tableName): bool;
}
