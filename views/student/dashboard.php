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

require __DIR__ . '/../labels.php';

?>

<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <title>Student Dashboard</title>
</head>
<body>
<h1>Student Dashboard</h1>

<p>Welcome, <?= htmlspecialchars($_SESSION['first_name'], ENT_QUOTES, 'UTF-8') ?>.</p>
<a class="button" href="../tickets/create_ticket.php">New Ticket</a>
<a class="profile" href="profile.php">My Profile</a>
<h2>My Tickets</h2>

<?php if ($ticketLoadError !== ''): ?>
    <p class="error" role="alert"><?= htmlspecialchars($ticketLoadError, ENT_QUOTES, 'UTF-8') ?></p>
<?php elseif ($tickets === []): ?>
    <p>You have no tickets yet.</p>
<?php else: ?>
    <div class="table-wrap">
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
                    <a href="../tickets/ticket.php?id=<?= (int)$ticket['id'] ?>">
                        #<?= (int)$ticket['id'] ?>
                    </a>
                </td>
                <td><?= htmlspecialchars($ticket['subject'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($categoryLabels[$ticket['category']], ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                    <span class="status <?= htmlspecialchars($ticket['status']) ?>">
                        <?= htmlspecialchars($statusLabels[$ticket['status']]) ?>
                    </span>
                </td>
                <td><?= htmlspecialchars($ticket['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
<?php endif; ?>

<form method="post" action="../auth/logout.php">
    <input type="hidden" name="form_token" value="<?= Controller::formToken() ?>">
    <button type="submit">Sign out</button>
</form>
</body>
</html>
