<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$role = $_SESSION['role'] ?? '';

if ($role !== 'student' && $role !== 'admin') {
    http_response_code(403);
    exit('Access denied.');
}

$isAdmin = $role === 'admin';
$userId = (int)$_SESSION['user_id'];
$dashboard = $isAdmin ? '../views/admin/dashboard.php' : '../views/student/dashboard.php';
$closeLogWarning = $_SESSION['close_log_warning'] ?? '';
unset($_SESSION['close_log_warning']);

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../src/TicketRepository.php';
require_once __DIR__ . '/../src/TicketReplyRepository.php';

$ticketId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
]);

if ($ticketId === null || $ticketId === false) {
    http_response_code(400);
    exit('Invalid ticket ID.');
}

$replyMessage = '';
$replyError = '';

if (!isset($_SESSION['reply_token'])) {
    $_SESSION['reply_token'] = bin2hex(random_bytes(32));
}

try {
    $database = new Database();
    $conn = $database->getConnection();

    $ticketRepository = new TicketRepository($conn);
    $ticket = $isAdmin
            ? $ticketRepository->findForAdmissions($ticketId)
            : $ticketRepository->findForStudent($ticketId, $userId);

    if ($ticket === null) {
        http_response_code(404);
        exit('Ticket not found.');
    }

    $replyRepository = new TicketReplyRepository($conn);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['reply_token'] ?? '';

        if (!is_string($token) || !hash_equals($_SESSION['reply_token'], $token)) {
            http_response_code(403);
            exit('Invalid form token. Reopen the ticket and try again.');
        }

        $messageInput = $_POST['message'] ?? '';
        $replyMessage = is_string($messageInput) ? trim($messageInput) : '';

        if ($ticket['status'] === 'closed') {
            $replyError = 'This ticket no longer accepts replies.';
        } elseif ($replyMessage === '') {
            $replyError = 'Enter a reply.';
        } elseif (mb_strlen($replyMessage, 'UTF-8') > 2000) {
            $replyError = 'Your reply must be 2,000 characters or fewer.';
        } else {
            $saved = $isAdmin
                    ? $replyRepository->insertAdmissionsReply($ticketId, $userId, $replyMessage)
                    : $replyRepository->insertStudentReply($ticketId, $userId, $replyMessage);

            if ($saved) {
                header('Location: ticket.php?id=' . $ticketId, true, 303);
                exit;
            }

            $replyError = 'This ticket no longer accepts replies.';
            $ticket = $isAdmin
                    ? $ticketRepository->findForAdmissions($ticketId)
                    : $ticketRepository->findForStudent($ticketId, $userId);

            if ($ticket === null) {
                http_response_code(404);
                exit('Ticket not found.');
            }
        }
    }

    $replies = $replyRepository->findByTicketId($ticketId);
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    exit('Could not load or update the ticket. Please try again.');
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
    <title>Ticket #<?= $ticketId ?></title>
</head>
<body>
<p><a href="<?= $dashboard ?>">Back to dashboard</a></p>

<h1>Ticket #<?= $ticketId ?>:
    <?= htmlspecialchars($ticket['subject'], ENT_QUOTES, 'UTF-8') ?>
</h1>

<dl>
    <dt>Category</dt>
    <dd><?= htmlspecialchars($categoryLabels[$ticket['category']], ENT_QUOTES, 'UTF-8') ?></dd>

    <dt>Status</dt>
    <dd><?= htmlspecialchars($statusLabels[$ticket['status']], ENT_QUOTES, 'UTF-8') ?></dd>

    <dt>Created at</dt>
    <dd><?= htmlspecialchars($ticket['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></dd>
</dl>

<h2>Original Question</h2>
<p><?= nl2br(htmlspecialchars($ticket['question'], ENT_QUOTES, 'UTF-8')) ?></p>

<h2>Replies</h2>

<?php if ($replies === []): ?>
    <p>No replies yet.</p>
<?php else: ?>
    <?php foreach ($replies as $entry): ?>
        <?php $reply = $entry['reply']; ?>

        <article>
            <p>
                <strong><?= htmlspecialchars($entry['author_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                · <?= htmlspecialchars($reply->getCreatedAt() ?? '', ENT_QUOTES, 'UTF-8') ?>
            </p>

            <p><?= nl2br(htmlspecialchars($reply->getMessage(), ENT_QUOTES, 'UTF-8')) ?></p>
        </article>
    <?php endforeach; ?>
<?php endif; ?>

<?php if ($replyError !== ''): ?>
    <p><?= htmlspecialchars($replyError, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($ticket['status'] === 'closed'): ?>
    <p>This ticket is closed.</p>
<?php else: ?>
    <h2>Add Reply</h2>

    <form method="post">
        <input type="hidden" name="reply_token"
               value="<?= htmlspecialchars($_SESSION['reply_token'], ENT_QUOTES, 'UTF-8') ?>">

        <p>
            <label for="message">Your reply</label><br>
            <textarea id="message" name="message" rows="5" maxlength="2000"
                      required><?= htmlspecialchars($replyMessage, ENT_QUOTES, 'UTF-8') ?></textarea>
        </p>

        <button type="submit">Send Reply</button>
    </form>
<?php endif; ?>

<?php if ($closeLogWarning !== ''): ?>
    <p><?= htmlspecialchars($closeLogWarning, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($isAdmin && $ticket['status'] !== 'closed'): ?>
    <form method="post" action="close_ticket.php">
        <input type="hidden" name="ticket_id" value="<?= $ticketId ?>">
        <input type="hidden" name="reply_token"
               value="<?= htmlspecialchars($_SESSION['reply_token'], ENT_QUOTES, 'UTF-8') ?>">

        <button type="submit">Close Ticket</button>
    </form>
<?php endif; ?>
</body>
</html>