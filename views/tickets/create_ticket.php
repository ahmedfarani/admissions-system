<?php

session_start();

require_once __DIR__ . '/../../controllers/TicketController.php';

try {
    $ticketController = new TicketController();
    $result = $ticketController->create();

    $subject = $result['subject'];
    $category = $result['category'];
    $question = $result['question'];
    $error = $result['error'];
    $message = $result['message'];

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Could not create the ticket.');
}

$categoryLabels = [
        'registration' => 'Registration',
        'documents' => 'Documents',
        'general' => 'General Inquiry'
];

?>

<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../../public/css/style.css">
    <title>New Ticket</title>
</head>
<body>
<h1>New Ticket</h1>

<?php if ($message !== ''): ?>
    <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form method="post">
    <input type="hidden" name="token"
           value="<?= htmlspecialchars($_SESSION['create_ticket_token'], ENT_QUOTES, 'UTF-8') ?>">

    <p>
        <label for="subject">Subject</label>
        <input type="text" id="subject" name="subject" maxlength="150" required
               value="<?= htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') ?>">
    </p>

    <p>
        <label for="category">Category</label>
        <select id="category" name="category" required>
            <option value="">Select a category</option>

            <?php foreach (Ticket::CATEGORIES as $value): ?>
                <option value="<?= htmlspecialchars($value, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $category === $value ? 'selected' : '' ?>>
                    <?= htmlspecialchars($categoryLabels[$value], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>
        <label for="question">Question</label><br>
        <textarea id="question" name="question" rows="6" cols="50" required><?= htmlspecialchars($question, ENT_QUOTES, 'UTF-8') ?></textarea>
    </p>

    <button type="submit">Create Ticket</button>
</form>

<a href="../../public/student_dashboard.php">Back to dashboard</a>
</body>
</html>