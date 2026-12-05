<?php

class Database
{
    private $conn;

    public function __construct()
    {
        require __DIR__ . '/../config/config.php';

        $this->conn = mysqli_connect($host, $user, $password, $dbname);

        if (!$this->conn) {
            die("Connection failed: " . mysqli_connect_error());
        }

        mysqli_set_charset($this->conn, "utf8mb4");
    }

    public function getConnection()
    {
        return $this->conn;
    }
}