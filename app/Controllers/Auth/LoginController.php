<?php

namespace App\Controllers\Auth;

use App\Models\User;
use App\Controllers\Controller;

class LoginController extends Controller
{
    public function create()
    {
        $old = session_get_once('form', []);
        $errors = session_get_once('errors', []);

        $this->sendPage('auth/login', [
            'title' => 'Đăng nhập',
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function store()
    {
        $this->ensureValidCsrfToken('/login');

        $user_credentials = $this->filterUserCredentials($_POST);

        $errors = [];

        if (!$user_credentials['email']) {
            $errors['email'] = 'Invalid email or password.';
        } else {
            $user = (new User(DB()))->where('email', $user_credentials['email']);

            if ($user->id < 0) {
                $errors['email'] = 'Invalid email or password.';
            } elseif (AUTHGUARD()->login($user, $user_credentials)) {
                // Lưu thêm vào session để đảm bảo tên user luôn có sẵn cho layout
                $_SESSION['user'] = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                ];

                $_SESSION['messages'] = ['success' => 'Đăng nhập thành công'];
                redirect('/');
            } else {
                $errors['password'] = 'Invalid email or password.';
            }
        }

        $this->saveFormValues($_POST, ['password']);
        // Chuyển về trang login để hiển thị lỗi.
        $_SESSION['errors'] = $errors;
        redirect('/login');
    }
    public function destroy()
    {
        $this->ensureValidCsrfToken('/');

        AUTHGUARD()->logout();
        redirect('/login');
    }

    protected function filterUserCredentials(array $data)
    {
        return [
            'email' => trim($data['email'] ?? ''),
            'password' => $data['password'] ?? null
        ];
    }
}
