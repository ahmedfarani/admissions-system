<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/User.php';

class UserController
{
    private User $user;

    public function __construct()
    {
        $database = new Database();
        $this->user = new User($database->getConnection());
    }

    public function profile()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ../../index.php');
            exit;
        }

        if ($_SESSION['role'] !== 'student') {
            http_response_code(403);
            exit('Access denied.');
        }

        $id = $_SESSION['user_id'];
        $user = $this->user->findById($id);

        if (!$user) {
            exit('User not found.');
        }

        $firstName = $user['first_name'];
        $lastName = $user['last_name'];
        $email = $user['email'];

        $error = '';
        $saved = $_SESSION['profile_saved'] ?? false;
        unset($_SESSION['profile_saved']);

        if (!isset($_SESSION['profile_token'])) {
            $_SESSION['profile_token'] = bin2hex(random_bytes(32));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $token = $_POST['profile_token'] ?? '';

            if (!is_string($token) || !hash_equals($_SESSION['profile_token'], $token)) {
                http_response_code(403);
                exit('Invalid form token.');
            }

            $firstName = trim($this->input('first_name'));
            $lastName = trim($this->input('last_name'));
            $email = trim($this->input('email'));

            if ($firstName === '' || $lastName === '') {
                $error = 'Enter your first and last name.';

            } elseif (mb_strlen($firstName) > 50 || mb_strlen($lastName) > 50) {
                $error = 'Each name must be 50 characters or fewer.';

            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
                $error = 'Enter a valid email address.';

            } else {
                try {
                    $this->user->updateProfile($id, $firstName, $lastName, $email);

                    $_SESSION['first_name'] = $firstName;
                    $_SESSION['profile_saved'] = true;

                    header('Location: profile.php');
                    exit;

                } catch (mysqli_sql_exception $e) {
                    if ($e->getCode() === 1062) {
                        $error = 'This email address is already registered.';
                    } else {
                        error_log($e->getMessage());
                        $error = 'Could not update your profile.';
                    }
                }
            }
        }

        return [
            'firstName' => $firstName,
            'lastName' => $lastName,
            'email' => $email,
            'error' => $error,
            'saved' => $saved
        ];
    }

    private function input($name)
    {
        $value = $_POST[$name] ?? '';

        if (is_string($value)) {
            return $value;
        }

        return '';
    }
}