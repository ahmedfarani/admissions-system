<?php

/**
 * @return void
 */
function extracted(): void
{
    session_start();

    if (!isset($_SESSION['user_id'])) {
        header('Location: ../index.php');
        exit;
    }

    if (($_SESSION['role'] ?? '') !== 'student') {
        http_response_code(403);
        exit('This page is for students only.');
    }

    require_once __DIR__ . '/../core/Database.php';
    require_once __DIR__ . '/../src/TicketRepository.php';
}

extracted();

$tickets = [];
$ticketLoadError = '';

try {
    $database = new Database();
    $ticketRepository = new TicketRepository($database->getConnection());
    $tickets = $ticketRepository->findByStudentId((int)$_SESSION['user_id']);
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    $ticketLoadError = 'Could not load your tickets. Please try again.';
}

$categoryLabels = [
        'registration' => 'Registration',
        'documents' => 'Documents',
        'general' => 'General Inquiry',
];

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
    <title>Student Dashboard</title>
</head>
<body>
<h1>Student Dashboard</h1>

<p>Welcome, <?= htmlspecialchars($_SESSION['first_name'], ENT_QUOTES, 'UTF-8') ?>.</p>
<a href="../views/tickets/create_ticket.php">New Ticket</a>
<a href="../views/student/profile.php">My Profile</a>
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
                    <a href="ticket.php?id=<?= (int)$ticket['id'] ?>">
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

<form method="post" action="../views/auth/logout.php">
    <button type="submit">Sign out</button>
</form>
</body>
</html>