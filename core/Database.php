<?php

class Database
{
    private mysqli $conn;

    public function __construct()
    {
        require __DIR__ . '/../config/config.php';
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        $this->conn = new mysqli($host, $user, $password, $dbname);
    }

    public function getConnection(): mysqli
    {
        return $this->conn;
    }
}
