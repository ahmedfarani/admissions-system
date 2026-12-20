<?php

session_start();

require_once __DIR__ . '/../../controllers/AuthController.php';

try {
    $authController = new AuthController();
    $result = $authController->register();

    $firstName = $result['firstName'];
    $lastName = $result['lastName'];
    $email = $result['email'];
    $error = $result['error'];
    $registered = $result['registered'];

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Database connection failed.');
}

?>

<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <title>Student Registration</title>
</head>
<body class="auth">
<h1>Student Registration</h1>

<?php if ($registered): ?>
    <p class="notice">Your account was created successfully.</p>
<?php else: ?>
    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="form_token" value="<?= Controller::formToken() ?>">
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

<p><a href="login.php">Back to sign in</a></p>
</body>
</html>
