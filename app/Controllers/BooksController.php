<?php

namespace App\Controllers;

use PDO;

final class BooksController extends Controller
{
    public function index(): void
    {
        $categoryConfigs = $this->getCategoryConfigs();
        $pdo = DB();

        $q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $category = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';

        $books = $this->fetchBooks($pdo, $categoryConfigs, $category);
        $filtered = $this->filterBooksByQuery($books, $q);

        $perPage = 12;
        $total = count($filtered);
        $totalPages = (int) max(1, (int) ceil($total / $perPage));

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * $perPage;
        $pageBooks = array_slice($filtered, $offset, $perPage);

        $this->sendPage('books', [
            'title' => 'Tất cả sách',
            'books' => $pageBooks,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'totalPages' => $totalPages,
            'q' => $q,
            'category' => $category,
            'basePath' => '/sach',
        ]);
    }

    public function category(string $slug): void
    {
        $slug = trim($slug);
        $categories = $this->getCategoryConfigs();

        if (!isset($categories[$slug])) {
            $this->sendNotFound();
            return;
        }

        $pdo = DB();
        $config = $categories[$slug];

        $q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $books = $this->fetchBooks($pdo, $categories, $slug);
        $filteredBooks = $this->filterBooksByQuery($books, $q);

        $perPage = 12;
        $total = count($filteredBooks);
        $totalPages = (int) max(1, (int) ceil($total / $perPage));

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        if ($page < 1) {
            $page = 1;
        }
        if ($page > $totalPages) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * $perPage;
        $pageBooks = array_slice($filteredBooks, $offset, $perPage);

        $this->sendPage($config['view'], [
            'title' => 'Thể loại: ' . $config['name'],
            'books' => $pageBooks,
            'page' => $page,
            'perPage' => $perPage,
            'total' => $total,
            'totalPages' => $totalPages,
            'q' => $q,
            'basePath' => '/the-loai/' . $slug,
        ]);
    }

    public function detail(string $slug, string $id): void
    {
        $slug = trim($slug);
        $categories = $this->getCategoryConfigs();

        if (!isset($categories[$slug])) {
            $this->sendNotFound();
            return;
        }

        $bookId = (int) $id;
        if ($bookId < 1) {
            $this->sendNotFound();
            return;
        }

        $pdo = DB();
        $config = $categories[$slug];
        $book = $this->fetchBookById($pdo, $bookId, $slug);

        if ($book === null) {
            $this->sendNotFound();
            return;
        }

        $displayImage = $config['fallbackCover'];
        if (!empty($book['image']) && is_string($book['image'])) {
            $displayImage = $book['image'];
        }

        $borrowRequest = null;
        if (AUTHGUARD()->isUserLoggedIn()) {
            $user = AUTHGUARD()->user();
            $userId = is_object($user) ? (int) ($user->id ?? 0) : 0;
            if ($userId > 0) {
                $borrowRequest = $this->fetchBorrowRequestForUser($pdo, $userId, $bookId);
            }
        }

        $this->sendPage('books/detail', [
            'title' => $book['title'] ?? 'Chi tiết sách',
            'book' => $book,
            'categoryName' => $config['name'],
            'backPath' => '/the-loai/' . $slug,
            'displayImage' => $displayImage,
            'borrowRequest' => $borrowRequest,
        ]);
    }

    public function registerBorrow(string $slug, string $id): void
    {
        $slug = trim($slug);
        $bookId = (int) $id;
        $redirectPath = '/the-loai/' . rawurlencode($slug) . '/' . $bookId;

        if ($bookId < 1) {
            $_SESSION['messages']['error'] = 'Sách không hợp lệ.';
            redirect('/sach');
        }

        if (!AUTHGUARD()->isUserLoggedIn()) {
            $_SESSION['messages']['error'] = 'Vui lòng đăng nhập để đăng ký mượn sách.';
            redirect('/login');
        }

        $this->ensureValidCsrfToken($redirectPath);

        $categories = $this->getCategoryConfigs();
        if (!isset($categories[$slug])) {
            $_SESSION['messages']['error'] = 'Thể loại không hợp lệ.';
            redirect('/sach');
        }

        $pdo = DB();
        if (!($pdo instanceof PDO)) {
            $_SESSION['messages']['error'] = 'Không thể kết nối CSDL.';
            redirect($redirectPath);
        }

        $book = $this->fetchBookById($pdo, $bookId, $slug);
        if ($book === null) {
            $_SESSION['messages']['error'] = 'Không tìm thấy sách để đăng ký mượn.';
            redirect($redirectPath);
        }

        $user = AUTHGUARD()->user();
        $userId = is_object($user) ? (int) ($user->id ?? 0) : 0;
        if ($userId < 1) {
            $_SESSION['messages']['error'] = 'Không xác định được người dùng.';
            redirect('/login');
        }

        $existing = $this->fetchBorrowRequestForUser($pdo, $userId, $bookId);
        if (is_array($existing)) {
            $status = (string) ($existing['status'] ?? '');
            if ($status === 'pending') {
                $_SESSION['messages']['error'] = 'Bạn đã đăng ký mượn sách này và đang chờ duyệt.';
                redirect('/lich-su-muon');
            }
            if ($status === 'approved') {
                $_SESSION['messages']['success'] = 'Yêu cầu mượn sách này đã được duyệt trước đó.';
                redirect('/lich-su-muon');
            }
        }

        $note = trim((string) ($_POST['request_note'] ?? ''));

        try {
            $statement = $pdo->prepare(
                'INSERT INTO borrow_requests (user_id, book_id, status, request_note, requested_at, created_at, updated_at)
                 VALUES (:user_id, :book_id, :status, :request_note, now(), now(), now())'
            );
            $statement->execute([
                'user_id' => $userId,
                'book_id' => $bookId,
                'status' => 'pending',
                'request_note' => $note === '' ? null : $note,
            ]);

            $bookTitle = (string) ($book['title'] ?? 'Sách');
            $detailUrl = '/the-loai/' . rawurlencode($slug) . '/' . $bookId;
            try {
                push_notification(
                    $pdo,
                    $userId,
                    'Đăng ký mượn thành công',
                    'Bạn đã đăng ký mượn "' . $bookTitle . '". Yêu cầu đang chờ admin duyệt.',
                    'success',
                    '/lich-su-muon'
                );
                $this->notifyAdminsAboutBorrowRequest($pdo, $userId, $bookTitle, $detailUrl);
            } catch (\Throwable $exception) {
                // Ignore notification failures to keep borrow registration successful.
            }

            $_SESSION['messages']['success'] = 'Đăng ký mượn sách thành công. Vui lòng theo dõi trạng thái trong lịch sử mượn.';
            redirect('/lich-su-muon');
        } catch (\Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể đăng ký mượn sách: ' . $exception->getMessage();
            redirect($redirectPath);
        }
    }

    /**
     * @return array<string, array{name: string, view: string, fallbackCover: string}>
     */
    private function getCategoryConfigs(): array
    {
        return [
            'van-hoc' => [
                'name' => 'Văn học',
                'view' => 'van-hoc/vanhoc',
                'fallbackCover' => '/img/books/01.svg',
            ],
            'tieu-thuyet' => [
                'name' => 'Tiểu thuyết',
                'view' => 'tieu-thuyet/tieuthuyet',
                'fallbackCover' => '/img/books/02.svg',
            ],
            'tinh-cam' => [
                'name' => 'Tình cảm',
                'view' => 'tinh-cam/tinhcam',
                'fallbackCover' => '/img/books/03.svg',
            ],
            'tam-ly' => [
                'name' => 'Tâm lý',
                'view' => 'tam-ly/tamly',
                'fallbackCover' => '/img/books/04.svg',
            ],
            'hu-cau' => [
                'name' => 'Hư cấu',
                'view' => 'hu-cau/hucau',
                'fallbackCover' => '/img/books/05.svg',
            ],
            'lich-su' => [
                'name' => 'Lịch sử',
                'view' => 'lich-su/lichsu',
                'fallbackCover' => '/img/books/06.svg',
            ],
            'khoa-hoc' => [
                'name' => 'Khoa học',
                'view' => 'khoa-hoc/khoahoc',
                'fallbackCover' => '/img/books/07.svg',
            ],
            'truyen-ngan' => [
                'name' => 'Truyện ngắn',
                'view' => 'truyen-ngan/truyenngan',
                'fallbackCover' => '/img/books/08.svg',
            ],
            'kinh-di' => [
                'name' => 'Kinh dị',
                'view' => 'kinh-di/kinhdi',
                'fallbackCover' => '/img/books/01.svg',
            ],
        ];
    }

    /**
     * @param array<string, array{name: string, view: string, fallbackCover: string}> $categoryConfigs
     * @return array<int, array<string, mixed>>
     */
    private function fetchBooks($pdo, array $categoryConfigs, string $categorySlug = ''): array
    {
        if (!($pdo instanceof PDO)) {
            return [];
        }

        $sql = 'SELECT b.id, b.title, b.author, b.image_url, b.publisher, b.published_year, b.pages, b.supplier, b.description, b.weight_gram, b.size, b.format, b.stock, b.isbn, c.slug AS category_slug, c.name AS category_name
                FROM books b
                INNER JOIN categories c ON c.id = b.category_id';

        $params = [];
        if ($categorySlug !== '') {
            $sql .= ' WHERE c.slug = :category_slug';
            $params['category_slug'] = $categorySlug;
        }

        $sql .= ' ORDER BY b.id ASC';

        try {
            $statement = $pdo->prepare($sql);
            $statement->execute($params);
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $exception) {
            return [];
        }

        $books = [];
        foreach ($rows as $row) {
            $slug = (string) ($row['category_slug'] ?? '');
            $fallbackCover = $categoryConfigs[$slug]['fallbackCover'] ?? '/img/books/01.svg';
            $image = $this->normalizeImagePath($row['image_url'] ?? null, $fallbackCover);
            $bookId = (int) ($row['id'] ?? 0);

            if ($bookId < 1) {
                continue;
            }

            $books[] = [
                'id' => $bookId,
                'title' => (string) ($row['title'] ?? ''),
                'author' => (string) ($row['author'] ?? 'Khuyết danh'),
                'category' => (string) ($row['category_name'] ?? ''),
                'category_slug' => $slug,
                'image' => $image,
                'publisher' => $row['publisher'] ?? 'Chưa cập nhật',
                'published_year' => $row['published_year'] ?? null,
                'pages' => $row['pages'] ?? null,
                'supplier' => $row['supplier'] ?? 'Chưa cập nhật',
                'description' => $row['description'] ?? null,
                'weight_gram' => $row['weight_gram'] ?? null,
                'size' => $row['size'] ?? null,
                'format' => $row['format'] ?? null,
                'stock' => $row['stock'] ?? null,
                'isbn' => $row['isbn'] ?? null,
                'detail_url' => '/the-loai/' . $slug . '/' . $bookId,
            ];
        }

        return $books;
    }

    /**
     * @param array<int, array<string, mixed>> $books
     * @return array<int, array<string, mixed>>
     */
    private function filterBooksByQuery(array $books, string $q): array
    {
        if ($q === '') {
            return $books;
        }

        $needle = mb_strtolower($q);

        return array_values(array_filter($books, function (array $book) use ($needle): bool {
            $haystack = mb_strtolower(($book['title'] ?? '') . ' ' . ($book['author'] ?? ''));
            return str_contains($haystack, $needle);
        }));
    }

    private function fetchBookById($pdo, int $bookId, string $categorySlug): ?array
    {
        if (!($pdo instanceof PDO)) {
            return null;
        }

        $sql = 'SELECT b.id, b.title, b.author, b.image_url, b.publisher, b.published_year, b.pages, b.supplier, b.description, b.weight_gram, b.size, b.format, b.stock, b.isbn, c.slug AS category_slug, c.name AS category_name
                FROM books b
                INNER JOIN categories c ON c.id = b.category_id
                WHERE b.id = :book_id AND c.slug = :category_slug
                LIMIT 1';

        try {
            $statement = $pdo->prepare($sql);
            $statement->execute([
                'book_id' => $bookId,
                'category_slug' => $categorySlug,
            ]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);
        } catch (\Throwable $exception) {
            return null;
        }

        if (!$row) {
            return null;
        }

        $slug = (string) ($row['category_slug'] ?? '');
        $fallbackCover = $this->getCategoryConfigs()[$slug]['fallbackCover'] ?? '/img/books/01.svg';
        $image = $this->normalizeImagePath($row['image_url'] ?? null, $fallbackCover);

        return [
            'id' => (int) ($row['id'] ?? 0),
            'title' => (string) ($row['title'] ?? ''),
            'author' => (string) ($row['author'] ?? 'Khuyết danh'),
            'category' => (string) ($row['category_name'] ?? ''),
            'category_slug' => $slug,
            'image' => $image,
            'publisher' => $row['publisher'] ?? 'Chưa cập nhật',
            'published_year' => $row['published_year'] ?? null,
            'pages' => $row['pages'] ?? null,
            'supplier' => $row['supplier'] ?? 'Chưa cập nhật',
            'description' => $row['description'] ?? null,
            'weight_gram' => $row['weight_gram'] ?? null,
            'size' => $row['size'] ?? null,
            'format' => $row['format'] ?? null,
            'stock' => $row['stock'] ?? null,
            'isbn' => $row['isbn'] ?? null,
            'detail_url' => '/the-loai/' . $slug . '/' . (int) ($row['id'] ?? 0),
        ];
    }

    private function normalizeImagePath($rawImage, string $fallbackCover): string
    {
        if (!is_string($rawImage) || trim($rawImage) === '') {
            return $fallbackCover;
        }

        $image = trim($rawImage);

        // Use exactly what DB provides when it is a local image path.
        if (str_starts_with($image, '/img/')) {
            return $image;
        }

        return $fallbackCover;
    }

    private function fetchBorrowRequestForUser(PDO $pdo, int $userId, int $bookId): ?array
    {
        try {
            $statement = $pdo->prepare(
                'SELECT id, status, request_note, admin_note, requested_at, reviewed_at, approved_at
                 FROM borrow_requests
                 WHERE user_id = :user_id AND book_id = :book_id
                 ORDER BY id DESC
                 LIMIT 1'
            );
            $statement->execute([
                'user_id' => $userId,
                'book_id' => $bookId,
            ]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (\Throwable $exception) {
            return null;
        }
    }

    private function notifyAdminsAboutBorrowRequest(PDO $pdo, int $requestUserId, string $bookTitle, string $bookDetailUrl): void
    {
        $userName = 'Người dùng';
        try {
            $userStatement = $pdo->prepare('SELECT name, email FROM users WHERE id = :id LIMIT 1');
            $userStatement->execute(['id' => $requestUserId]);
            $userRow = $userStatement->fetch(PDO::FETCH_ASSOC);
            if ($userRow) {
                $userName = trim((string) ($userRow['name'] ?? ''));
                if ($userName === '') {
                    $userName = (string) ($userRow['email'] ?? 'Người dùng');
                }
            }
        } catch (\Throwable $exception) {
            $userName = 'Người dùng';
        }

        $adminEmail = (string) ($_ENV['ADMIN_EMAIL'] ?? 'admin@ct271.local');
        $adminStatement = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $adminStatement->execute(['email' => $adminEmail]);
        $admin = $adminStatement->fetch(PDO::FETCH_ASSOC);
        $adminId = (int) ($admin['id'] ?? 0);

        if ($adminId < 1) {
            return;
        }

        push_notification(
            $pdo,
            $adminId,
            'Có yêu cầu mượn mới',
            $userName . ' vừa đăng ký mượn sách "' . $bookTitle . '".',
            'warning',
            '/admin/borrows'
        );
    }
}
