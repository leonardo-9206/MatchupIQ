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

    /**
     * Updates one or more allowed fields ('status', 'notes') on a bet owned by $userId.
     *
     * @param array<string, mixed> $fields
     */
    public function update(int $betId, int $userId, array $fields): bool;

    public function delete(int $betId, int $userId): bool;
}
