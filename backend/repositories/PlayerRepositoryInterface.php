<?php
/**
 * PlayerRepositoryInterface
 * Contract for player catalog persistence operations.
 */

require_once __DIR__ . '/../models/Player.php';

interface PlayerRepositoryInterface
{
    /**
     * @return Player[]
     */
    public function getAll(): array;

    public function findById(int $playerId): ?Player;

    public function teamExists(int $teamId): bool;

    public function create(int $teamId, string $name, string $position, float $statAverage): Player;

    public function update(int $playerId, array $fields): ?Player;

    public function delete(int $playerId): bool;
}
