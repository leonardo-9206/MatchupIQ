<?php
/**
 * BetTrackerRepositoryInterface
 * Contract for user bet tracker persistence operations with BOLA ownership scoping.
 */

require_once __DIR__ . '/../models/BetTracker.php';

interface BetTrackerRepositoryInterface
{
    /**
     * @return BetTracker[]
     */
    public function getByUserId(int $userId, ?string $statusFilter = null): array;

    public function findByIdAndUser(int $betId, int $userId): ?BetTracker;

    public function create(int $userId, int $propId, float $takenOdds, float $stakeAmount, ?string $notes = null): int;

    public function update(int $betId, int $userId, string $status, ?string $notes = null): bool;

    public function delete(int $betId, int $userId): bool;
}
