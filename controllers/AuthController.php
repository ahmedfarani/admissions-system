<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../models/User.php';

class AuthController extends Controller
{
    private User $user;

    public function __construct()
    {
        $database = new Database();
        $this->user = new User($database->getConnection());
    }

    public function register()
    {
        if (isset($_SESSION['user_id'])) {
            $this->redirectToDashboard();
        }

        $firstName = '';
        $lastName = '';
        $email = '';
        $error = '';
        $registered = false;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::checkFormToken();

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

    public function login()
    {
        $email = '';
        $error = '';

        if (isset($_SESSION['user_id'])) {
            $this->redirectToDashboard();
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::checkFormToken();

            $email = trim($this->input('email'));
            $password = $this->input('password');

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
                $error = 'Enter a valid email and password.';
            } else {
                $user = $this->user->findByEmail($email);

                if ($user && password_verify($password, $user['password_hash'])) {

                    session_regenerate_id(true);
                    unset($_SESSION['form_token']);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['role'] = $user['role'];

                    $this->redirectToDashboard();

                } else {
                    $error = 'Incorrect email or password.';
                }
            }
        }

        return [
            'email' => $email,
            'error' => $error
        ];
    }

    public static function logout()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ../../index.php');
            exit;
        }

        self::checkFormToken();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', time() - 3600,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        header('Location: ../../index.php');
        exit;
    }

    private function redirectToDashboard()
    {
        if ($_SESSION['role'] === 'admin') {
            header('Location: ../admin/dashboard.php');

        } elseif ($_SESSION['role'] === 'student') {
            header('Location: ../student/dashboard.php');

        } else {
            http_response_code(403);
            exit('Access denied.');
        }

        exit;
    }
}
