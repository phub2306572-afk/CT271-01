<?php

namespace App\Controllers\Auth;

use App\Controllers\Controller;
use App\Models\User;

class RegisterController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    // GET /register
    public function create()
    {
        $data = [
            'old' => session_get_once('form', []),
            'errors' => session_get_once('errors', []),
        ];

        $this->sendPage('auth/register', $data);
    }

    // POST /register
    public function store()
    {
        $this->ensureValidCsrfToken('/register');

        $data = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'password' => (string) ($_POST['password'] ?? ''),
            'password_confirmation' => (string) ($_POST['password_confirmation'] ?? ''),
        ];

        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'Vui lòng nhập họ và tên';
        }
        if ($data['email'] === '') {
            $errors['email'] = 'Vui lòng nhập email';
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không hợp lệ';
        }

        if ($data['phone'] === '') {
            $errors['phone'] = 'Vui lòng nhập số điện thoại';
        } elseif (!preg_match('/^(0|\+84)[0-9]{9,10}$/', $data['phone'])) {
            $errors['phone'] = 'Số điện thoại không hợp lệ';
        }

        if ($data['password'] === '') {
            $errors['password'] = 'Vui lòng nhập mật khẩu';
        } elseif (strlen($data['password']) < 6) {
            $errors['password'] = 'Mật khẩu phải có ít nhất 6 ký tự';
        }
        if ($data['password'] !== $data['password_confirmation']) {
            $errors['password_confirmation'] = 'Mật khẩu xác nhận không khớp';
        }

        if (!empty($errors)) {
            $this->sendPage('auth/register', [
                'errors' => $errors,
                'old' => $data,
            ]);
            return;
        }

        // Lưu DB
        $user = new User(DB());
        $saved = $user->fill($data)->save();

        if (!$saved) {
            $errors['database'] = 'Không thể lưu dữ liệu. Vui lòng thử lại.';
            $this->sendPage('auth/register', [
                'errors' => $errors,
                'old' => $data,
            ]);
            return;
        }

        AUTHGUARD()->login($user, ['password' => $data['password']]);

        // Lưu thêm vào session để đảm bảo tên user luôn có sẵn cho layout
        $_SESSION['user'] = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ];

        $_SESSION['messages'] = ['success' => 'Đăng ký thành công'];

        redirect('/');
    }
}