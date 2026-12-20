<?php

session_start();

require_once __DIR__ . '/../../controllers/AuthController.php';

try {
    $authController = new AuthController();
    $result = $authController->login();

    $email = $result['email'];
    $error = $result['error'];

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Could not sign in. Please try again.');
}

?>

<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <title>Admissions Inquiry System</title>
</head>
<body class="auth">
<h1>Admissions Inquiry System</h1>
<h2>Sign in</h2>

<?php if ($error !== ''): ?>
<p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form method="post">
        <input type="hidden" name="form_token" value="<?= Controller::formToken() ?>">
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

<p><a href="register.php">Create a student account</a></p>
</body>
</html>
