<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('This action is for Admissions staff only.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

$token = $_POST['reply_token'] ?? '';
$sessionToken = $_SESSION['reply_token'] ?? '';

if ($sessionToken === '' || !is_string($token) || !hash_equals($sessionToken, $token)) {
    http_response_code(403);
    exit('Invalid form token. Reopen the ticket and try again.');
}

$ticketId = filter_input(INPUT_POST, 'ticket_id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($ticketId === null || $ticketId === false) {
    http_response_code(400);
    exit('Invalid ticket ID.');
}

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../src/TicketRepository.php';
require_once __DIR__ . '/../core/Logger.php';

try {
    $database = new Database();
    $ticketRepository = new TicketRepository($database->getConnection());
    $closed = $ticketRepository->close($ticketId);
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    exit('Could not close the ticket. Please try again.');
}

if ($closed) {
    try {
        $logger = new Logger();
        $logger->logClosed($ticketId, (int) $_SESSION['user_id']);
    } catch (RuntimeException $exception) {
        error_log("Could not log CLOSED for ticket #{$ticketId}: " . $exception->getMessage());
        $_SESSION['close_log_warning'] = 'The ticket was closed, but its activity could not be logged.';
    }
}

header('Location: ticket.php?id=' . $ticketId, true, 303);
exit;