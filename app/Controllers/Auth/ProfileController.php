<?php

namespace App\Controllers\Auth;

use App\Controllers\Controller;

class ProfileController extends Controller
{
    public function edit()
    {
        if (!AUTHGUARD()->isUserLoggedIn()) {
            $_SESSION['messages']['error'] = 'Vui lòng đăng nhập để cập nhật tài khoản.';
            redirect('/');
        }

        $user = AUTHGUARD()->user();
        if (!$user || $user->id < 0) {
            $_SESSION['messages']['error'] = 'Không tìm thấy thông tin tài khoản.';
            redirect('/');
        }

        $old = session_get_once('form', []);
        $errors = session_get_once('errors', []);

        if (empty($old)) {
            $old = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
            ];
        }

        $this->sendPage('auth/profile', [
            'title' => 'Cập nhật tài khoản',
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function update()
    {
        if (!AUTHGUARD()->isUserLoggedIn()) {
            $_SESSION['messages']['error'] = 'Vui lòng đăng nhập để cập nhật tài khoản.';
            redirect('/');
        }

        $this->ensureValidCsrfToken('/profile');

        $user = AUTHGUARD()->user();
        if (!$user || $user->id < 0) {
            $_SESSION['messages']['error'] = 'Không tìm thấy thông tin tài khoản.';
            redirect('/');
        }

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $passwordConfirmation = (string)($_POST['password_confirmation'] ?? '');

        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Tên không được để trống';
        }

        if ($email === '') {
            $errors['email'] = 'Email không được để trống';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email không hợp lệ';
        } else {
            $stmt = DB()->prepare('select id from users where email = :email and id <> :id limit 1');
            $stmt->execute([
                'email' => $email,
                'id' => $user->id,
            ]);

            if ($stmt->fetch()) {
                $errors['email'] = 'Email đã được sử dụng';
            }
        }

        if ($phone === '') {
            $errors['phone'] = 'Số điện thoại không được để trống';
        } elseif (!preg_match('/^(0|\+84)[0-9]{9,10}$/', $phone)) {
            $errors['phone'] = 'Số điện thoại không hợp lệ';
        }

        if ($password !== '' || $passwordConfirmation !== '') {
            if (strlen($password) < 6) {
                $errors['password'] = 'Mật khẩu phải từ 6 ký tự';
            }

            if ($password !== $passwordConfirmation) {
                $errors['password_confirmation'] = 'Mật khẩu xác nhận không khớp';
            }
        }

        if (!empty($errors)) {
            $_SESSION['errors'] = $errors;
            $_SESSION['form'] = [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
            ];
            redirect('/profile');
        }

        $user->name = $name;
        $user->email = $email;
        $user->phone = $phone;

        if ($password !== '') {
            $user->password = password_hash($password, PASSWORD_DEFAULT);
        }

        if (!$user->save()) {
            $_SESSION['errors'] = ['database' => 'Không thể cập nhật dữ liệu. Vui lòng thử lại.'];
            $_SESSION['form'] = [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
            ];
            redirect('/profile');
        }

        $_SESSION['user'] = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
        ];

        $_SESSION['messages']['success'] = 'Cập nhật tài khoản thành công';
        redirect('/profile');
    }
}
