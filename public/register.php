<?php

require_once __DIR__ . '/../controllers/AuthController.php';

try {
    $authController = new AuthController();
    $authController->register();

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo 'Database connection failed.';
}