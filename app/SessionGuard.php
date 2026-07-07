<?php

namespace App;

use App\Models\User;

class SessionGuard
{
    protected $user;
    protected $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function login(User $user, array $credentials)
    {
        $verified = password_verify($credentials['password'], $user->password);

        if ($verified) {
            $_SESSION['user_id'] = $user->id;
        }

        return $verified;
    }

    public function user()
    {
        if (!$this->user && $this->isUserLoggedIn()) {
            $this->user = (new User($this->pdo))
                ->where('id', $_SESSION['user_id']); // hoặc ->first()

            // Nếu session user_id tồn tại nhưng không tìm được user thực tế, logout để tránh trạng thái "đã login" sai.
            if ($this->user->id < 0) {
                $this->logout();
                return null;
            }
        }

        return $this->user;
    }

    public function logout()
    {
        $this->user = null;
        session_unset();
        session_regenerate_id(true);
    }

    public function isUserLoggedIn()
    {
        return isset($_SESSION['user_id']);
    }
}