<?php

class User
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function register($firstName, $lastName, $email, $password)
    {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (first_name, last_name, email, password_hash)
            VALUES (?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssss", $firstName, $lastName, $email, $passwordHash);

        $result = $stmt->execute();
        $stmt->close();

        return $result;
    }

    public function findByEmail($email)
    {
        $sql = "SELECT id, first_name, last_name, email, password_hash, role
            FROM users WHERE email = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();

        return $user;
    }

    public function findById($id)
    {
        $sql = "SELECT id, first_name, last_name, email, role
            FROM users WHERE id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        $stmt->close();

        return $user;
    }

    public function updateProfile($id, $firstName, $lastName, $email)
    {
        $sql = "UPDATE users 
            SET first_name = ?, last_name = ?, email = ?
            WHERE id = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("sssi", $firstName, $lastName, $email, $id);

        $result = $stmt->execute();

        $stmt->close();

        return $result;
    }
}