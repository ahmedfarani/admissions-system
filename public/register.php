<?php

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/UserRepository.php';

$firstName = '';
$lastName = '';
$email = '';
$error = '';
$registered = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstNameInput = $_POST['first_name'] ?? '';
    $lastNameInput = $_POST['last_name'] ?? '';
    $emailInput = $_POST['email'] ?? '';
    $passwordInput = $_POST['password'] ?? '';

    $firstName = is_string($firstNameInput) ? trim($firstNameInput) : '';
    $lastName = is_string($lastNameInput) ? trim($lastNameInput) : '';
    $email = is_string($emailInput) ? trim($emailInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';

    if ($firstName === '' || $lastName === '') {
        $error = 'Enter your first and last name.';
    } elseif (mb_strlen($firstName, 'UTF-8') > 50 || mb_strlen($lastName, 'UTF-8') > 50) {
        $error = 'Each name must be 50 characters or fewer.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $error = 'Enter a valid email address of up to 100 characters.';
    } elseif (strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Use a password that is 8 to 72 bytes long and contains no null characters.';
    } else {
        try {
            $database = new Database();
            $userRepository = new UserRepository($database->getConnection());

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $registered = $userRepository->insertStudent($firstName, $lastName, $email, $passwordHash);

            if (!$registered) {
                $error = 'Could not create your account. Please try again.';
            }
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() === 1062) {
                $error = 'This email address is already registered.';
            } else {
                error_log($exception->getMessage());
                $error = 'Could not create your account. Please try again.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/style.css">
    <title>Student Registration</title>
</head>
<body>
<h1>Student Registration</h1>

<?php if ($registered): ?>
    <p>Your account was created successfully.</p>
<?php else: ?>
    <?php if ($error !== ''): ?>
        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post">
        <p>
            <label for="first_name">First name</label>
            <input type="text" id="first_name" name="first_name" maxlength="50"
                   autocomplete="given-name" required
                   value="<?= htmlspecialchars($firstName, ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <p>
            <label for="last_name">Last name</label>
            <input type="text" id="last_name" name="last_name" maxlength="50"
                   autocomplete="family-name" required
                   value="<?= htmlspecialchars($lastName, ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <p>
            <label for="email">Email address</label>
            <input type="email" id="email" name="email" maxlength="100"
                   autocomplete="email" required
                   value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <p>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" minlength="8"
                   autocomplete="new-password" required>
        </p>

        <button type="submit">Create account</button>
    </form>
<?php endif; ?>

<p><a href="index.php">Back to sign in</a></p>
</body>
</html>