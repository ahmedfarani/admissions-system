<?php

require_once __DIR__ . '/User.php';

class UserRepository
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public function insertStudent($firstName, $lastName, $email, $passwordHash)
    {
        $sql = "INSERT INTO users (first_name, last_name, email, password_hash)
                VALUES (?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ssss', $firstName, $lastName, $email, $passwordHash);

        $saved = $stmt->execute();
        $stmt->close();

        return $saved;
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOne('email', 's', $email);
    }

    public function findById(int $userId): ?User
    {
        return $this->findOne('id', 'i', $userId);
    }

    private function findOne(string $column, string $type, int|string $value): ?User
    {
        $sql = "SELECT id, first_name, last_name, email, role, password_hash
            FROM users
            WHERE {$column} = ?";

        $stmt = $this->conn->prepare($sql);

        try {
            $stmt->bind_param($type, $value);
            $stmt->execute();
            $stmt->bind_result($id, $firstName, $lastName, $email, $role, $passwordHash);

            if (!$stmt->fetch()) {
                return null;
            }

            return new User($id, $firstName, $lastName, $email, $role, $passwordHash);
        } finally {
            $stmt->close();
        }
    }

    public function updateProfile(
        int $userId,
        string $firstName,
        string $lastName,
        string $email
    ): void {
        $sql = "UPDATE users
            SET first_name = ?, last_name = ?, email = ?
            WHERE id = ?";

        $stmt = $this->conn->prepare($sql);

        try {
            $stmt->bind_param('sssi', $firstName, $lastName, $email, $userId);
            $stmt->execute();
        } finally {
            $stmt->close();
        }
    }
}