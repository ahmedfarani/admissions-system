<?php

session_start();

require_once __DIR__ . '/../../controllers/TicketController.php';

try {
    $ticketController = new TicketController();
    $result = $ticketController->show();

    $ticket = $result['ticket'];
    $ticketId = $result['ticketId'];
    $replies = $result['replies'];
    $replyToken = $result['replyToken'];
    $replyError = $result['replyError'];
    $replyMessage = $result['replyMessage'];
    $isAdmin = $result['isAdmin'];
    $closeLogWarning = $result['warning'];

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Could not load or update the ticket.');
}

$dashboard = $isAdmin
        ? '../admin/dashboard.php'
        : '../student/dashboard.php';

require __DIR__ . '/../labels.php';

?>

<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <title>Ticket #<?= $ticketId ?></title>
</head>
<body>

<p>
    <a href="<?= $dashboard ?>">Back to dashboard</a>
</p>

<h1>
    Ticket #<?= $ticketId ?>:
    <?= htmlspecialchars($ticket['subject'], ENT_QUOTES, 'UTF-8') ?>
</h1>

<dl>
    <dt>Category</dt>
    <dd>
        <?= htmlspecialchars($categoryLabels[$ticket['category']]) ?>
    </dd>

    <dt>Status</dt>
    <dd>
        <?= htmlspecialchars($statusLabels[$ticket['status']]) ?>
    </dd>

    <dt>Created at</dt>
    <dd>
        <?= htmlspecialchars($ticket['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?>
    </dd>
</dl>

<h2>Original Question</h2>

<p dir="auto">
    <?= nl2br(htmlspecialchars($ticket['question'], ENT_QUOTES, 'UTF-8')) ?>
</p>

<h2>Replies</h2>

<?php if ($replies === []): ?>

    <p>No replies yet.</p>

<?php else: ?>

    <?php foreach ($replies as $reply): ?>

        <article class="<?= $reply['role'] === 'admin' ? 'admissions' : 'student' ?>">

            <p>
                <strong>
                    <?= htmlspecialchars($reply['first_name'] . ' ' . $reply['last_name']) ?>
                </strong>

                (<?= $reply['role'] === 'admin' ? 'Admissions' : 'Student' ?>)

                · <?= htmlspecialchars($reply['created_at'] ?? '') ?>
            </p>

            <p dir="auto">
                <?= nl2br(htmlspecialchars($reply['message'])) ?>
            </p>

        </article>

    <?php endforeach; ?>

<?php endif; ?>

<?php if ($replyError !== ''): ?>

    <p class="error" role="alert">
        <?= htmlspecialchars($replyError, ENT_QUOTES, 'UTF-8') ?>
    </p>

<?php endif; ?>

<?php if ($ticket['status'] === 'closed'): ?>

    <p class="notice">This ticket is closed.</p>

<?php else: ?>

    <h2>Add Reply</h2>

    <form method="post">

        <input type="hidden"
               name="reply_token"
               value="<?= htmlspecialchars($replyToken, ENT_QUOTES, 'UTF-8') ?>">

        <p>
            <label for="message">Your reply</label><br>

            <textarea dir="auto"
                      id="message"
                      name="message"
                      rows="5"
                      maxlength="2000"
                      required><?= htmlspecialchars($replyMessage, ENT_QUOTES, 'UTF-8') ?></textarea>
        </p>

        <button type="submit" name="action" value="reply">
            Send Reply
        </button>

        <?php if ($isAdmin): ?>

            <button type="submit" name="action" value="reply_close">
                Reply and Close
            </button>

        <?php endif; ?>

    </form>

<?php endif; ?>

<?php if ($closeLogWarning !== ''): ?>

    <p class="error" role="alert">
        <?= htmlspecialchars($closeLogWarning, ENT_QUOTES, 'UTF-8') ?>
    </p>

<?php endif; ?>

<?php if ($isAdmin && $ticket['status'] !== 'closed'): ?>

    <form class="close-form" method="post">

        <input type="hidden"
               name="reply_token"
               value="<?= htmlspecialchars($replyToken, ENT_QUOTES, 'UTF-8') ?>">

        <button type="submit" name="action" value="close">
            Close Ticket
        </button>

    </form>

<?php endif; ?>

</body>
</html>