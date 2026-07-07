<?php

namespace App\Controllers\Api;

use App\Models\User;
use PDO;

final class UsersController
{
    private function json(int $status, array $data): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function pdoOr503(): PDO
    {
        $pdo = DB();
        if (!($pdo instanceof PDO)) {
            $this->json(503, [
                'ok' => false,
                'error' => 'DB chưa sẵn sàng. Kiểm tra cấu hình .env (DB_HOST/DB_NAME/DB_USER/DB_PASS).',
            ]);
        }

        return $pdo;
    }

    public function index(): void
    {
        $pdo = $this->pdoOr503();

        $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 20;
        if ($limit < 1) {
            $limit = 1;
        }
        if ($limit > 100) {
            $limit = 100;
        }

        $statement = $pdo->prepare('SELECT id, name, email, phone FROM users ORDER BY id DESC LIMIT :limit');
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        $users = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $this->json(200, [
            'ok' => true,
            'count' => count($users),
            'users' => $users,
        ]);
    }

    public function store(): void
    {
        $pdo = $this->pdoOr503();

        $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
        $payload = [];

        if (is_string($contentType) && str_contains(strtolower($contentType), 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw ?: '', true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        } else {
            $payload = $_POST;
        }

        $data = [
            'name' => isset($payload['name']) && is_string($payload['name']) ? trim($payload['name']) : '',
            'email' => isset($payload['email']) && is_string($payload['email']) ? trim($payload['email']) : '',
            'phone' => isset($payload['phone']) && is_string($payload['phone']) ? trim($payload['phone']) : '',
            'password' => isset($payload['password']) && is_string($payload['password']) ? (string) $payload['password'] : '',
            'password_confirmation' => isset($payload['password_confirmation']) && is_string($payload['password_confirmation'])
                ? (string) $payload['password_confirmation']
                : (isset($payload['passwordConfirmation']) && is_string($payload['passwordConfirmation'])
                    ? (string) $payload['passwordConfirmation']
                    : ''),
        ];

        $errors = [];
        if ($data['name'] === '') {
            $errors['name'] = 'Vui lòng nhập họ tên.';
        }
        if ($data['email'] === '') {
            $errors['email'] = 'Vui lòng nhập email.';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không hợp lệ.';
        }
        if ($data['phone'] === '') {
            $errors['phone'] = 'Vui lòng nhập số điện thoại.';
        } elseif (!preg_match('/^(0|\+84)[0-9]{9,10}$/', $data['phone'])) {
            $errors['phone'] = 'Số điện thoại không hợp lệ.';
        }
        if ($data['password'] === '') {
            $errors['password'] = 'Vui lòng nhập mật khẩu.';
        } elseif (strlen($data['password']) < 6) {
            $errors['password'] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        }
        if ($data['password_confirmation'] === '') {
            $errors['password_confirmation'] = 'Vui lòng nhập lại mật khẩu.';
        } elseif ($data['password'] !== $data['password_confirmation']) {
            $errors['password_confirmation'] = 'Mật khẩu nhập lại không khớp.';
        }

        if (!$errors) {
            $check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
            $check->execute(['email' => $data['email']]);
            if ((int) $check->fetchColumn() > 0) {
                $errors['email'] = 'Email đã được sử dụng.';
            }
        }

        if ($errors) {
            $this->json(422, [
                'ok' => false,
                'errors' => $errors,
            ]);
        }

        $user = new User($pdo);
        $saved = $user->fill($data)->save();
        if (!$saved) {
            $this->json(500, [
                'ok' => false,
                'error' => 'Không thể lưu user vào DB.',
            ]);
        }

        $this->json(201, [
            'ok' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ],
        ]);
    }
}
