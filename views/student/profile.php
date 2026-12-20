<?php

session_start();

require_once __DIR__ . '/../../controllers/UserController.php';

try {
    $userController = new UserController();
    $result = $userController->profile();

    $firstName = $result['firstName'];
    $lastName = $result['lastName'];
    $email = $result['email'];
    $error = $result['error'];
    $saved = $result['saved'];

} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Could not load your profile.');
}

?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <title>Edit Profile</title>
</head>
<body>
<a href="dashboard.php">Back to dashboard</a>
<h1>Edit Profile</h1>

<?php if ($saved): ?>
    <p class="notice">Your profile was updated successfully.</p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form method="post">
    <input type="hidden" name="profile_token"
           value="<?= htmlspecialchars($_SESSION['profile_token'], ENT_QUOTES, 'UTF-8') ?>">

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

    <button type="submit">Save Changes</button>
</form>
</body>
</html>
