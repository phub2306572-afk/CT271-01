<?php

namespace App\Controllers;

use League\Plates\Engine;
class Controller
{
    protected $view;
    protected $auth;
    public function __construct()
    {
        $this->view = new Engine(ROOTDIR . 'app/Views');

        if (!isset($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        global $AUTHGUARD;
        $this->auth = $AUTHGUARD;
    }

    protected function isValidCsrfToken(?string $token): bool
    {
        if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
            return false;
        }

        if (!is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($_SESSION['csrf'], $token);
    }

    protected function ensureValidCsrfToken(string $redirectTo = '/'): void
    {
        $token = $_POST['csrf_token'] ?? null;
        if ($this->isValidCsrfToken($token)) {
            return;
        }

        $_SESSION['messages']['error'] = 'CSRF token không hợp lệ hoặc đã hết hạn.';
        redirect($redirectTo);
    }

    public function sendPage($page, array $data = [])
    {
        exit($this->view->render($page, $data));
    }

    // Lưu các giá trị của form được cho trong $data vào $_SESSION 
    protected function saveFormValues(array $data, array $except = [])
    {
        $form = [];
        foreach ($data as $key => $value) {
            if (!in_array($key, $except, true)) {
                $form[$key] = $value;
            }
        }
        $_SESSION['form'] = $form;
    }

    protected function getSavedFormValues()
    {
        return session_get_once('form', []);
    }
    public function sendNotFound()
{
    http_response_code(404);
    $this->sendPage('errors/404');
    }


}