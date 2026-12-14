<?php
/**
 * PropRepositoryInterface
 * Contract for player prop persistence operations.
 */

require_once __DIR__ . '/../models/Prop.php';

interface PropRepositoryInterface
{
    /**
     * @return Prop[]
     */
    public function getAll(?string $sportSlug = null, int $limit = 50): array;

    public function findById(int $propId): ?Prop;

    /**
     * @return Prop[]
     */
    public function findByPlayerAndBetType(int $playerId, string $betType): array;

    public function updateCalculatedEdge(int $propId, float $calculatedEdge): bool;
}
