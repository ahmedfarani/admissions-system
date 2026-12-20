<?php

abstract class Controller
{
    protected function input($name)
    {
        $value = $_POST[$name] ?? '';
        return is_string($value) ? $value : '';
    }

    protected function requireRole($role)
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ../../index.php');
            exit;
        }

        if (($_SESSION['role'] ?? '') !== $role) {
            http_response_code(403);
            exit('Access denied.');
        }
    }

    public static function formToken()
    {
        if (!isset($_SESSION['form_token'])) {
            $_SESSION['form_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['form_token'];
    }

    protected static function checkFormToken()
    {
        $token = $_POST['form_token'] ?? '';
        if (!is_string($token) || !hash_equals(self::formToken(), $token)) {
            http_response_code(403);
            exit('Invalid form token. Reload the page and try again.');
        }
    }
}
