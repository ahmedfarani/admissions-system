<?php

session_start();

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../src/UserRepository.php';

if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'student') {
    header('Location: student_dashboard.php');
    exit;
}

if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin') {
    header('Location: admin_dashboard.php');
    exit;
}
$email = '';
$error = '';

if (!isset($_SESSION['user_id']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!is_string($email) || !is_string($password)) {
        $email = '';
        $error = 'Enter your email address and password.';
    } else {
        $email = trim($email);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 || $password === '') {
            $error = 'Enter a valid email address and your password.';
        } else {
            try {
                $database = new Database();
                $userRepository = new UserRepository($database->getConnection());
                $account = $userRepository->findByEmail($email);

                if ($account === null || !$account->verifyPassword($password)) {
                    $error = 'Incorrect email address or password.';
                } else {
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $account->getId();
                    $_SESSION['first_name'] = $account->getFirstName();
                    $_SESSION['role'] = $account->getRole();

                    header('Location: index.php', true, 303);
                    exit;
                }
            } catch (mysqli_sql_exception $exception) {
                error_log($exception->getMessage());
                $error = 'Could not sign in. Please try again.';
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
    <title>Admissions Inquiry System</title>
</head>
<body>
<h1>Admissions Inquiry System</h1>

<?php if (isset($_SESSION['user_id'])): ?>
    <p>Welcome, <?= htmlspecialchars($_SESSION['first_name'], ENT_QUOTES, 'UTF-8') ?>.</p>

    <form method="post" action="logout.php">
        <button type="submit">Sign out</button>
    </form>
<?php else: ?>
    <h2>Sign in</h2>

    <?php if ($error !== ''): ?>
        <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post">
        <p>
            <label for="email">Email address</label>
            <input type="email" id="email" name="email" maxlength="100"
                   autocomplete="username" required
                   value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <p>
            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   autocomplete="current-password" required>
        </p>

        <button type="submit">Sign in</button>
    </form>

    <a href="../views/auth/register.php">Create a student account</a>
<?php endif; ?>
</body>
</html>