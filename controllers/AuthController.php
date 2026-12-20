<?php

require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/User.php';

class AuthController
{
    private User $user;

    public function __construct()
    {
        $database = new Database();
        $this->user = new User($database->getConnection());
    }

    public function register()
    {
        $firstName = '';
        $lastName = '';
        $email = '';
        $error = '';
        $registered = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $firstName = trim($this->input('first_name'));
            $lastName = trim($this->input('last_name'));
            $email = trim($this->input('email'));
            $password = $this->input('password');

            if ($firstName === '' || $lastName === '') {
                $error = 'Enter your first and last name.';

            } elseif (mb_strlen($firstName) > 50 || mb_strlen($lastName) > 50) {
                $error = 'Each name must be 50 characters or fewer.';

            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
                $error = 'Enter a valid email address.';

            } elseif (strlen($password) < 8 || strlen($password) > 72
                || str_contains($password, "\0")) {
                $error = 'Enter a valid password of 8 to 72 bytes.';

            } else {
                try {
                    $registered = $this->user->register(
                        $firstName, $lastName, $email, $password
                    );

                    if (!$registered) {
                        $error = 'Could not create your account.';
                    }

                } catch (mysqli_sql_exception $e) {
                    if ($e->getCode() === 1062) {
                        $error = 'This email address is already registered.';
                    } else {
                        error_log($e->getMessage());
                        $error = 'Could not create your account.';
                    }
                }
            }
        }

        return [
            'firstName' => $firstName,
            'lastName' => $lastName,
            'email' => $email,
            'error' => $error,
            'registered' => $registered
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