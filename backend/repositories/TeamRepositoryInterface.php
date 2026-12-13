<?php
/**
 * TeamRepositoryInterface
 * Contract for team catalog persistence operations.
 */

require_once __DIR__ . '/../models/Team.php';

interface TeamRepositoryInterface
{
    /**
     * @return Team[]
     */
    public function getAll(): array;

    public function findById(int $teamId): ?Team;

    public function sportExists(int $sportId): bool;

    public function create(int $sportId, string $name, string $abbreviation, int $defensiveRank): Team;

    public function update(int $teamId, array $fields): ?Team;

    public function delete(int $teamId): bool;
}
