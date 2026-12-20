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
require_once __DIR__ . '/../src/UserRepository.php';

$userId = (int) $_SESSION['user_id'];
$error = '';
$saved = $_SESSION['profile_saved'] ?? false;
unset($_SESSION['profile_saved']);

if (!isset($_SESSION['profile_token'])) {
    $_SESSION['profile_token'] = bin2hex(random_bytes(32));
}

try {
    $database = new Database();
    $userRepository = new UserRepository($database->getConnection());
    $account = $userRepository->findById($userId);
} catch (mysqli_sql_exception $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    exit('Could not load your profile. Please try again.');
}

if ($account === null) {
    http_response_code(404);
    exit('Account not found.');
}

$firstName = $account->getFirstName();
$lastName = $account->getLastName();
$email = $account->getEmail();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['profile_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['profile_token'], $token)) {
        http_response_code(403);
        exit('Invalid form token. Reopen your profile and try again.');
    }

    $firstNameInput = $_POST['first_name'] ?? '';
    $lastNameInput = $_POST['last_name'] ?? '';
    $emailInput = $_POST['email'] ?? '';

    $firstName = is_string($firstNameInput) ? trim($firstNameInput) : '';
    $lastName = is_string($lastNameInput) ? trim($lastNameInput) : '';
    $email = is_string($emailInput) ? trim($emailInput) : '';

    if ($firstName === '' || $lastName === '') {
        $error = 'Enter your first and last name.';
    } elseif (mb_strlen($firstName, 'UTF-8') > 50 || mb_strlen($lastName, 'UTF-8') > 50) {
        $error = 'Each name must be 50 characters or fewer.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $error = 'Enter a valid email address of up to 100 characters.';
    } else {
        try {
            $userRepository->updateProfile($userId, $firstName, $lastName, $email);

            $_SESSION['first_name'] = $firstName;
            $_SESSION['profile_saved'] = true;

            header('Location: profile.php', true, 303);
            exit;
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() === 1062) {
                $error = 'This email address is already registered.';
            } else {
                error_log($exception->getMessage());
                $error = 'Could not save your profile. Please try again.';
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
    <title>Edit Profile</title>
</head>
<body>
<p><a href="student_dashboard.php">Back to dashboard</a></p>
<h1>Edit Profile</h1>

<?php if ($saved): ?>
    <p>Your profile was updated successfully.</p>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <p><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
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