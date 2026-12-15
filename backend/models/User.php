<?php
/**
 * User Domain Model (DTO)
 * Pure entity representing an authenticated system user and their assigned role.
 * Contains zero database or PDO dependencies.
 */

class User
{
    public function __construct(
        public readonly int $userId,
        public readonly int $roleId,
        public readonly string $fullName,
        public readonly string $email,
        public readonly string $roleName = 'user',
        public readonly ?string $passwordHash = null,
        public readonly ?string $createdAt = null
    ) {}

    /**
     * Hydrates a User DTO from a relational database row.
     */
    public static function fromArray(array $row): self
    {
        return new self(
            userId: (int) ($row['user_id'] ?? 0),
            roleId: (int) ($row['role_id'] ?? 2),
            fullName: (string) ($row['full_name'] ?? ''),
            email: (string) ($row['email'] ?? ''),
            roleName: (string) ($row['role_name'] ?? 'user'),
            passwordHash: isset($row['password_hash']) ? (string) $row['password_hash'] : null,
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null
        );
    }

    /**
     * Serializes the public user fields to an array (never exposes password_hash).
     */
    public function toArray(): array
    {
        $data = [
            'user_id'   => $this->userId,
            'full_name' => $this->fullName,
            'email'     => $this->email,
            'role_name' => $this->roleName,
        ];

        if ($this->createdAt !== null) {
            $data['created_at'] = $this->createdAt;
        }

        return $data;
    }
}
