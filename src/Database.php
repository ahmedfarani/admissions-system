<?php

class Database
{
    private $conn;

    public function __construct()
    {
        require __DIR__ . '/../config/config.php';

        $this->conn = new mysqli($host, $user, $password, $dbname);

        if (!$this->conn) {
            die("Connection failed: " . mysqli_connect_error());
        }
    }

    public function getConnection()
    {
        return $this->conn;
    }
}