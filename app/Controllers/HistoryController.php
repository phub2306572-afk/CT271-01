<?php

namespace App\Controllers;

use PDO;

final class HistoryController extends Controller
{
    private function isAdminUser(): bool
    {
        $user = AUTHGUARD()->user();
        $email = is_object($user) ? (string) ($user->email ?? '') : '';
        $adminEmail = (string) ($_ENV['ADMIN_EMAIL'] ?? 'admin@ct271.local');

        return $email !== '' && strcasecmp($email, $adminEmail) === 0;
    }

    public function borrow(): void
    {
        if (!AUTHGUARD()->isUserLoggedIn()) {
            $_SESSION['messages']['error'] = 'Vui lòng đăng nhập để xem lịch sử mượn.';
            redirect('/');
        }

        if ($this->isAdminUser()) {
            $_SESSION['messages']['error'] = 'Tài khoản admin không sử dụng lịch sử mượn/trả.';
            redirect('/admin');
        }

        $pdo = DB();
        if (!($pdo instanceof PDO)) {
            $_SESSION['messages']['error'] = 'Không thể kết nối CSDL.';
            redirect('/');
        }

        $user = AUTHGUARD()->user();
        $userId = is_object($user) ? (int) ($user->id ?? 0) : 0;

        $items = [];
        if ($userId > 0) {
            try {
                $statement = $pdo->prepare(
                    'SELECT br.id, br.status, br.requested_at AS borrowed_at, br.reviewed_at, br.admin_note,
                        br.approved_at, br.due_at, br.return_requested_at, br.return_note, br.return_admin_note, br.returned_at,
                            b.title AS book_title, c.name AS category_name
                     FROM borrow_requests br
                     INNER JOIN books b ON b.id = br.book_id
                     INNER JOIN categories c ON c.id = b.category_id
                     WHERE br.user_id = :user_id
                     ORDER BY br.id DESC'
                );
                $statement->execute(['user_id' => $userId]);
                $items = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $exception) {
                $_SESSION['messages']['error'] = 'Chức năng lịch sử mượn chưa sẵn sàng: ' . $exception->getMessage();
                $items = [];
            }
        }

        $this->sendPage('history/borrow', [
            'title' => 'Lịch sử mượn',
            'items' => $items,
        ]);
    }

    public function returnHistory(): void
    {
        if (!AUTHGUARD()->isUserLoggedIn()) {
            $_SESSION['messages']['error'] = 'Vui lòng đăng nhập để xem lịch sử trả.';
            redirect('/');
        }

        if ($this->isAdminUser()) {
            $_SESSION['messages']['error'] = 'Tài khoản admin không sử dụng lịch sử mượn/trả.';
            redirect('/admin');
        }

        $pdo = DB();
        if (!($pdo instanceof PDO)) {
            $_SESSION['messages']['error'] = 'Không thể kết nối CSDL.';
            redirect('/');
        }

        $user = AUTHGUARD()->user();
        $userId = is_object($user) ? (int) ($user->id ?? 0) : 0;

        $items = [];
        if ($userId > 0) {
            try {
                $statement = $pdo->prepare(
                    'SELECT br.id, br.status, br.approved_at, br.due_at, br.return_requested_at, br.return_note,
                            br.return_admin_note, br.returned_at,
                            b.title AS book_title, c.name AS category_name
                     FROM borrow_requests br
                     INNER JOIN books b ON b.id = br.book_id
                     INNER JOIN categories c ON c.id = b.category_id
                     WHERE br.user_id = :user_id
                       AND br.status = :status
                     ORDER BY br.id DESC'
                );
                $statement->execute([
                    'user_id' => $userId,
                    'status' => 'approved',
                ]);
                $items = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $exception) {
                $_SESSION['messages']['error'] = 'Chức năng lịch sử trả chưa sẵn sàng: ' . $exception->getMessage();
                $items = [];
            }
        }

        $this->sendPage('history/return', [
            'title' => 'Lịch sử trả',
            'items' => $items,
        ]);
    }

    public function requestReturn(string $id): void
    {
        if (!AUTHGUARD()->isUserLoggedIn()) {
            $_SESSION['messages']['error'] = 'Vui lòng đăng nhập để thực hiện thao tác trả sách.';
            redirect('/login');
        }

        if ($this->isAdminUser()) {
            $_SESSION['messages']['error'] = 'Tài khoản admin không sử dụng lịch sử mượn/trả.';
            redirect('/admin');
        }

        $_SESSION['messages']['info'] = 'Để trả sách, vui lòng mang sách đến gặp nhân viên thư viện. Nhân viên sẽ xác nhận việc trả sách cho bạn.';
        redirect('/lich-su-muon');
    }
}
