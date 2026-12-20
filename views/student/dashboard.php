<?php

session_start();

require_once __DIR__ . '/../../controllers/TicketController.php';

$tickets = [];
$ticketLoadError = '';

try {
    $ticketController = new TicketController();
    $tickets = $ticketController->studentDashboard();

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $ticketLoadError = 'Could not load your tickets.';
}

$categoryLabels = [
        'registration' => 'Registration',
        'documents' => 'Documents',
        'general' => 'General Inquiry'
];

$statusLabels = [
        'open' => 'Open',
        'in_progress' => 'In Progress',
        'closed' => 'Closed'
];

?>

<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../../public/css/style.css">
    <title>Student Dashboard</title>
</head>
<body>
<h1>Student Dashboard</h1>

<p>Welcome, <?= htmlspecialchars($_SESSION['first_name'], ENT_QUOTES, 'UTF-8') ?>.</p>
<a href="../tickets/create_ticket.php">New Ticket</a>
<a href="profile.php">My Profile</a>
<h2>My Tickets</h2>

<?php if ($ticketLoadError !== ''): ?>
    <p><?= htmlspecialchars($ticketLoadError, ENT_QUOTES, 'UTF-8') ?></p>
<?php elseif ($tickets === []): ?>
    <p>You have no tickets yet.</p>
<?php else: ?>
    <table>
        <thead>
        <tr>
            <th>Ticket ID</th>
            <th>Subject</th>
            <th>Category</th>
            <th>Status</th>
            <th>Created at</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($tickets as $ticket): ?>
            <tr>
                <td>
                    <a href="../../public/ticket.php?id=<?= (int)$ticket['id'] ?>">
                        #<?= (int)$ticket['id'] ?>
                    </a>
                </td>
                <td><?= htmlspecialchars($ticket['subject'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($categoryLabels[$ticket['category']], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($statusLabels[$ticket['status']], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($ticket['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<form method="post" action="../auth/logout.php">
    <button type="submit">Sign out</button>
</form>
</body>
</html>