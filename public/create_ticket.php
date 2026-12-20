<?php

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
require_once __DIR__ . '/../core/Logger.php';

if (!isset($_SESSION['create_ticket_token'])) {
    $_SESSION['create_ticket_token'] = bin2hex(random_bytes(32));
}

$message = $_SESSION['ticket_creation_message'] ?? '';
unset($_SESSION['ticket_creation_message']);

$subject = '';
$category = '';
$question = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = $_POST['subject'] ?? '';
    $category = $_POST['category'] ?? '';
    $question = $_POST['question'] ?? '';
    $token = $_POST['token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['create_ticket_token'], $token)) {
        http_response_code(403);
        exit('This form has expired. Open the New Ticket page and try again.');
    }

    if (!is_string($subject) || !is_string($category) || !is_string($question)) {
        http_response_code(400);
        exit('Invalid form data.');
    }

    try {
        $studentId = (int) $_SESSION['user_id'];
        $ticket = Ticket::open($studentId, $subject, $category, $question);

        $database = new Database();
        $ticketRepository = new TicketRepository($database->getConnection());
        $ticketId = $ticketRepository->insert($ticket);

        $message = "Ticket #{$ticketId} was created successfully.";

        try {
            $logger = new Logger();
            $logger->logOpened($ticketId, $studentId);
        } catch (RuntimeException $exception) {
            $message = "Ticket #{$ticketId} was created. Log error: " . $exception->getMessage();
        }

        $_SESSION['ticket_creation_message'] = $message;
        unset($_SESSION['create_ticket_token']);

        header('Location: create_ticket.php', true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (mysqli_sql_exception $exception) {
        error_log($exception->getMessage());
        $error = 'Could not create the ticket. Please try again.';
    }
}

$categoryLabels = [
    'registration' => 'Registration',
    'documents' => 'Documents',
    'general' => 'General Inquiry',
];
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/style.css">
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

<p><a href="student_dashboard.php">Back to dashboard</a></p>
</body>
</html>