<?php

session_start();

require_once __DIR__ . '/../../controllers/TicketController.php';

$tickets = [];
$category = '';
$ticketLoadError = '';

try {
    $ticketController = new TicketController();
    $result = $ticketController->adminDashboard();

    $tickets = $result['tickets'];
    $category = $result['category'];

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    $ticketLoadError = 'Could not load tickets.';
}

require __DIR__ . '/../labels.php';

?>

<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <title>Admissions Dashboard</title>
</head>
<body>
<h1>Admissions Dashboard</h1>

<p>Welcome, <?= htmlspecialchars($_SESSION['first_name'], ENT_QUOTES, 'UTF-8') ?>.</p>

<h2>All Tickets</h2>
<form class="filter" method="get">
    <label for="category">Filter by Category</label>
    <select name="category" id="category">
        <option value="">All Categories</option>
        <?php foreach ($categoryLabels as $value => $label): ?>
            <option value="<?= $value ?>"
                    <?= $category === $value ? 'selected' : '' ?>>
                <?= $label ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Filter</button>
</form>

<?php if ($ticketLoadError !== ''): ?>
    <p class="error" role="alert"><?= htmlspecialchars($ticketLoadError, ENT_QUOTES, 'UTF-8') ?></p>
<?php elseif ($tickets === []): ?>
    <p>No tickets found.</p>
<?php else: ?>
    <div class="table-wrap">
    <table>
        <thead>
        <tr>
            <th>Ticket ID</th>
            <th>Student</th>
            <th>Subject</th>
            <th>Category</th>
            <th>Created at</th>
            <th>Status</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($tickets as $ticket): ?>
            <?php $studentName = $ticket['first_name'] . ' ' . $ticket['last_name']; ?>
            <tr>
                <td>
                    <a href="../tickets/ticket.php?id=<?= (int)$ticket['id'] ?>">
                        #<?= (int)$ticket['id'] ?>
                    </a>
                </td>
                <td><?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($ticket['subject'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($categoryLabels[$ticket['category']]) ?></td>
                <td><?= htmlspecialchars($ticket['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td>
                    <span class="status <?= htmlspecialchars($ticket['status']) ?>">
                        <?= htmlspecialchars($statusLabels[$ticket['status']]) ?>
                    </span>
                </td>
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
