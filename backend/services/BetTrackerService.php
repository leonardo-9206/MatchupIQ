<?php
/**
 * BetTrackerService
 * Business-logic service for user bet tracking, BOLA-safe mutations,
 * and betting performance analytics (ROI, Win Rate, Net Profit).
 */

require_once __DIR__ . '/../repositories/BetTrackerRepository.php';
require_once __DIR__ . '/../repositories/PropRepository.php';

class BetTrackerService
{
    private BetTrackerRepositoryInterface $trackerRepository;
    private PropRepositoryInterface $propRepository;

    public function __construct(
        ?BetTrackerRepositoryInterface $trackerRepository = null,
        ?PropRepositoryInterface $propRepository = null
    ) {
        $this->trackerRepository = $trackerRepository ?? new BetTrackerRepository();
        $this->propRepository = $propRepository ?? new PropRepository();
    }

    /**
     * Retrieves the user's bets (optionally filtered by status) along with summary performance metrics.
     *
     * @return array{metrics: array<string, mixed>, total: int, bets: array<int, array<string, mixed>>}
     */
    public function getUserBetsWithMetrics(int $userId, ?string $statusFilter = null): array
    {
        $filteredBets = $this->trackerRepository->getByUserId($userId, $statusFilter);

        // Compute metrics across all user bets (avoid extra query when no filter is active)
        $allBets = ($statusFilter !== null && $statusFilter !== '')
            ? $this->trackerRepository->getByUserId($userId)
            : $filteredBets;

        $metrics = $this->calculatePerformanceMetrics($allBets);
        $serializedBets = array_map(static fn(BetTracker $bet) => $bet->toArray(), $filteredBets);

        return [
            'metrics' => $metrics,
            'total'   => count($serializedBets),
            'bets'    => $serializedBets,
        ];
    }

    /**
     * Computes ROI, Win Rate, Net Profit, and status distribution for an authenticated user.
     */
    public function getUserPerformanceMetrics(int $userId): array
    {
        $bets = $this->trackerRepository->getByUserId($userId);
        return $this->calculatePerformanceMetrics($bets);
    }

    /**
     * Pure calculation helper for betting performance metrics from BetTracker DTOs.
     *
     * @param BetTracker[] $bets
     */
    public function calculatePerformanceMetrics(array $bets): array
    {
        $totalBets = count($bets);
        $totalStaked = 0.0;
        $totalReturned = 0.0;
        $wonBets = 0;
        $lostBets = 0;
        $pendingBets = 0;
        $voidBets = 0;

        foreach ($bets as $bet) {
            $stake = $bet instanceof BetTracker ? $bet->stakeAmount : (float) $bet['stake_amount'];
            $odds = $bet instanceof BetTracker ? $bet->takenOdds : (float) $bet['taken_odds'];
            $status = $bet instanceof BetTracker ? $bet->status : (string) $bet['status'];

            if ($status === 'won') {
                $wonBets++;
                $totalStaked += $stake;
                $totalReturned += ($stake * $odds);
            } elseif ($status === 'lost') {
                $lostBets++;
                $totalStaked += $stake;
            } elseif ($status === 'pending') {
                $pendingBets++;
            } elseif ($status === 'void') {
                $voidBets++;
                // In void/push, the stake is refunded
                $totalStaked += $stake;
                $totalReturned += $stake;
            }
        }

        $settledBets = $wonBets + $lostBets;
        $netProfit = $totalReturned - $totalStaked;
        $winRate = $settledBets > 0 ? round(($wonBets / $settledBets) * 100.0, 2) : 0.0;
        $roi = $totalStaked > 0 ? round(($netProfit / $totalStaked) * 100.0, 2) : 0.0;

        return [
            'total_bets'     => $totalBets,
            'settled_bets'   => $settledBets,
            'won_bets'       => $wonBets,
            'lost_bets'      => $lostBets,
            'pending_bets'   => $pendingBets,
            'void_bets'      => $voidBets,
            'win_rate'       => $winRate,
            'total_staked'   => round($totalStaked, 2),
            'total_returned' => round($totalReturned, 2),
            'net_profit'     => round($netProfit, 2),
            'roi_percentage' => $roi,
        ];
    }

    /**
     * Checks whether the referenced prop exists before logging a bet.
     */
    public function propExists(int $propId): bool
    {
        return $this->propRepository->findById($propId) !== null;
    }

    /**
     * Logs a new bet for the authenticated user and returns the created DTO as array.
     */
    public function createBet(int $userId, int $propId, float $takenOdds, float $stakeAmount, ?string $notes = null): ?array
    {
        $betId = $this->trackerRepository->create($userId, $propId, $takenOdds, $stakeAmount, $notes);
        $created = $this->trackerRepository->findByIdAndUser($betId, $userId);
        return $created ? $created->toArray() : null;
    }

    /**
     * Partially or fully updates a bet owned by the authenticated user (BOLA enforced).
     * Preserves existing notes when only status is updated, and preserves status when only notes are updated.
     *
     * @param array<string, mixed> $fields Allowed keys: 'status', 'notes'
     */
    public function updateBet(int $userId, int $betId, array $fields): ?array
    {
        $existing = $this->trackerRepository->findByIdAndUser($betId, $userId);
        if (!$existing) {
            return null;
        }

        $updatePayload = [];
        if (array_key_exists('status', $fields)) {
            $updatePayload['status'] = (string) $fields['status'];
        }
        if (array_key_exists('notes', $fields)) {
            $updatePayload['notes'] = $fields['notes'];
        }

        if (!empty($updatePayload)) {
            $this->trackerRepository->update($betId, $userId, $updatePayload);
        }

        $updated = $this->trackerRepository->findByIdAndUser($betId, $userId);
        return $updated ? $updated->toArray() : null;
    }

    /**
     * Deletes a bet owned by the authenticated user (BOLA enforced).
     * Returns false if not found / not owned by user.
     */
    public function deleteBet(int $userId, int $betId): bool
    {
        $existing = $this->trackerRepository->findByIdAndUser($betId, $userId);
        if (!$existing) {
            return false;
        }

        return $this->trackerRepository->delete($betId, $userId);
    }
}
