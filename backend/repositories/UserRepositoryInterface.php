<?php
/**
 * UserRepositoryInterface
 * Contract for user persistence operations.
 */

require_once __DIR__ . '/../models/User.php';

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?User;

    public function findById(int $userId): ?User;

    public function emailExists(string $email): bool;

    public function create(string $fullName, string $email, string $passwordHash, int $roleId = 2): int;
}
