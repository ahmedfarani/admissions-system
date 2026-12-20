<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('This page is for Admissions staff only.');
}

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../src/TicketRepository.php';

$tickets = [];
$ticketLoadError = '';

try {
    $database = new Database();
    $ticketRepository = new TicketRepository($database->getConnection());
    $tickets = $ticketRepository->findAllForAdmissions();
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    $ticketLoadError = 'Could not load tickets. Please try again.';
}

$statusLabels = [
        'open' => 'Open',
        'in_progress' => 'In Progress',
        'closed' => 'Closed',
];
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/style.css">
    <title>Admissions Dashboard</title>
</head>
<body>
<h1>Admissions Dashboard</h1>

<p>Welcome, <?= htmlspecialchars($_SESSION['first_name'], ENT_QUOTES, 'UTF-8') ?>.</p>

<h2>All Tickets</h2>

<?php if ($ticketLoadError !== ''): ?>
    <p><?= htmlspecialchars($ticketLoadError, ENT_QUOTES, 'UTF-8') ?></p>
<?php elseif ($tickets === []): ?>
    <p>No tickets yet.</p>
<?php else: ?>
    <table>
        <thead>
        <tr>
            <th>Ticket ID</th>
            <th>Student</th>
            <th>Subject</th>
            <th>Created at</th>
            <th>Status</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($tickets as $ticket): ?>
            <?php $studentName = $ticket['first_name'] . ' ' . $ticket['last_name']; ?>
            <tr>
                <td>
                    <a href="ticket.php?id=<?= (int)$ticket['id'] ?>">
                        #<?= (int)$ticket['id'] ?>
                    </a>
                </td>
                <td><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($ticket['subject'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($ticket['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($statusLabels[$ticket['status']], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<form method="post" action="../views/auth/logout.php">
    <button type="submit">Sign out</button>
</form>
</body>
</html>