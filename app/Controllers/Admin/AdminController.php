<?php

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use PDO;
use Throwable;

final class AdminController extends Controller
{
    private ?array $shelfLetterByCategoryCache = null;

    private function normalizeBookText(mixed $value, string $default = ''): string
    {
        $text = trim((string) $value);
        return $text !== '' ? $text : $default;
    }

    private function normalizeNullableInt(mixed $value): ?int
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        return (int) $text;
    }

    private function buildNextIsbn(PDO $pdo, int $categoryId): string
    {
        $prefixDigits = '978';

        try {
            $prefixStatement = $pdo->prepare('SELECT isbn_prefix FROM categories WHERE id = :category_id LIMIT 1');
            $prefixStatement->execute(['category_id' => $categoryId]);
            $rawPrefix = (string) ($prefixStatement->fetchColumn() ?: '');
            $normalizedPrefix = preg_replace('/\D+/', '', $rawPrefix);
            if (is_string($normalizedPrefix) && $normalizedPrefix !== '') {
                $prefixDigits = $normalizedPrefix;
            }
        } catch (Throwable $exception) {
            // Keep fallback prefix when category lookup fails.
        }

        $targetWidth = max(12, strlen($prefixDigits) + 1);
        $suffixWidth = max(1, $targetWidth - strlen($prefixDigits));
        $candidate = $prefixDigits . str_pad('1', $suffixWidth, '0', STR_PAD_LEFT);
        $width = strlen($candidate);

        try {
            $statement = $pdo->prepare(
                "SELECT isbn
                 FROM books
                 WHERE category_id = :category_id
                   AND isbn ~ '^[0-9]+$'
                 ORDER BY LENGTH(isbn) DESC, isbn DESC
                 LIMIT 1"
            );
            $statement->execute(['category_id' => $categoryId]);
            $lastIsbn = (string) ($statement->fetchColumn() ?: '');

            if ($lastIsbn !== '') {
                $width = strlen($lastIsbn);
                $candidate = str_pad((string) (((int) $lastIsbn) + 1), $width, '0', STR_PAD_LEFT);
            }
        } catch (Throwable $exception) {
            // Use fallback candidate when previous ISBN cannot be read.
        }

        try {
            $check = $pdo->prepare('SELECT 1 FROM books WHERE isbn = :isbn LIMIT 1');
            while (true) {
                $check->execute(['isbn' => $candidate]);
                if ($check->fetchColumn() === false) {
                    return $candidate;
                }

                $candidate = str_pad((string) (((int) $candidate) + 1), $width, '0', STR_PAD_LEFT);
            }
        } catch (Throwable $exception) {
            return $candidate;
        }
    }

    private function categoryPrefixExists(PDO $pdo, string $isbnPrefix, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT id FROM categories WHERE isbn_prefix = :isbn_prefix';
        $params = ['isbn_prefix' => $isbnPrefix];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }
        $sql .= ' LIMIT 1';

        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        return $statement->fetchColumn() !== false;
    }

    private function slugifyCategory(string $text): string
    {
        $normalized = trim($text);
        if ($normalized === '') {
            return 'the-loai';
        }

        if (function_exists('iconv')) {
            $transliterated = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $normalized);
            if (is_string($transliterated) && $transliterated !== '') {
                $normalized = $transliterated;
            }
        }

        $normalized = strtolower($normalized);
        $normalized = preg_replace('/[^a-z0-9]+/', '-', $normalized) ?? '';
        $normalized = trim($normalized, '-');

        return $normalized !== '' ? $normalized : 'the-loai';
    }

    private function ensureUniqueCategorySlug(PDO $pdo, string $slug, ?int $ignoreId = null): string
    {
        $baseSlug = $this->slugifyCategory($slug);
        $candidate = $baseSlug;
        $suffix = 1;

        while (true) {
            $sql = 'SELECT id FROM categories WHERE slug = :slug';
            $params = ['slug' => $candidate];
            if ($ignoreId !== null) {
                $sql .= ' AND id <> :id';
                $params['id'] = $ignoreId;
            }
            $sql .= ' LIMIT 1';

            $statement = $pdo->prepare($sql);
            $statement->execute($params);
            $exists = $statement->fetchColumn();

            if ($exists === false) {
                return $candidate;
            }

            $suffix++;
            $candidate = $baseSlug . '-' . $suffix;
        }
    }

    private function normalizeShelfCode(mixed $value): string
    {
        $text = trim((string) $value);
        if ($text === '') {
            return '';
        }

        $normalized = preg_replace('/[^a-zA-Z0-9-]+/', '-', $text) ?? '';
        $normalized = trim($normalized, '-');

        return strtoupper($normalized);
    }

    private function getPreferredShelfSlugOrder(): array
    {
        return [
            'van-hoc',
            'tieu-thuyet',
            'truyen-ngan',
            'khoa-hoc',
            'kinh-di',
            'tinh-cam',
            'tam-ly',
            'hu-cau',
            'lich-su',
        ];
    }

    private function buildShelfLetterByCategory(PDO $pdo): array
    {
        if (is_array($this->shelfLetterByCategoryCache)) {
            return $this->shelfLetterByCategoryCache;
        }

        $rows = $pdo->query('SELECT id, slug FROM categories')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($rows === []) {
            $this->shelfLetterByCategoryCache = [];
            return [];
        }

        $preferred = $this->getPreferredShelfSlugOrder();
        $weights = array_flip($preferred);

        usort($rows, static function (array $left, array $right) use ($weights): int {
            $leftSlug = (string) ($left['slug'] ?? '');
            $rightSlug = (string) ($right['slug'] ?? '');

            $leftWeight = isset($weights[$leftSlug]) ? (int) $weights[$leftSlug] : PHP_INT_MAX;
            $rightWeight = isset($weights[$rightSlug]) ? (int) $weights[$rightSlug] : PHP_INT_MAX;

            if ($leftWeight !== $rightWeight) {
                return $leftWeight <=> $rightWeight;
            }

            return strcmp($leftSlug, $rightSlug);
        });

        $letters = range('A', 'Z');
        $map = [];
        foreach ($rows as $index => $row) {
            $categoryId = (int) ($row['id'] ?? 0);
            if ($categoryId < 1) {
                continue;
            }

            $map[$categoryId] = $letters[$index] ?? 'Z';
        }

        $this->shelfLetterByCategoryCache = $map;
        return $map;
    }

    private function buildShelfCodeByCategoryAndSlot(string $slot): string
    {
        $slotNumber = (int) $slot;
        if ($slotNumber < 1 || $slotNumber > 999) {
            $slotNumber = 1;
        }

        return str_pad((string) $slotNumber, 3, '0', STR_PAD_LEFT);
    }

    private function buildShelfAreaByCategory(PDO $pdo, int $categoryId): string
    {
        $map = $this->buildShelfLetterByCategory($pdo);
        $letter = $map[$categoryId] ?? 'Z';

        return 'Khu ' . $letter;
    }

    private function buildShelfNameByCategoryAndCode(PDO $pdo, int $categoryId, string $code): string
    {
        $map = $this->buildShelfLetterByCategory($pdo);
        $letter = $map[$categoryId] ?? 'Z';
        $slotNumber = (int) $code;
        if ($slotNumber < 1) {
            $slotNumber = 1;
        }

        return $letter . (string) $slotNumber;
    }

    private function normalizeShelfCodeByCategory(PDO $pdo, int $categoryId, mixed $value): string
    {
        $text = trim((string) $value);
        if ($text === '') {
            return '';
        }

        if (preg_match('/(\d{1,3})$/', $text, $matches) !== 1) {
            return '';
        }

        $slot = (string) $matches[1];
        return $this->buildShelfCodeByCategoryAndSlot($slot);
    }

    private function deriveShelfSlotFromIsbn(string $isbn): string
    {
        $digits = preg_replace('/\D+/', '', $isbn) ?? '';
        if ($digits === '') {
            return '1';
        }

        $lastDigit = (int) substr($digits, -1);
        if ($lastDigit === 0) {
            $lastDigit = 9;
        }

        if ($lastDigit < 1 || $lastDigit > 9) {
            $lastDigit = 1;
        }

        return (string) $lastDigit;
    }

    private function resolveShelfIdByCategoryAndIsbn(PDO $pdo, int $categoryId, string $isbn): int
    {
        $slot = $this->deriveShelfSlotFromIsbn($isbn);
        $code = $this->buildShelfCodeByCategoryAndSlot($slot);

        $statement = $pdo->prepare('SELECT id FROM shelves WHERE category_id = :category_id AND code = :code LIMIT 1');
        $statement->execute([
            'category_id' => $categoryId,
            'code' => $code,
        ]);
        $existingId = (int) ($statement->fetchColumn() ?: 0);
        if ($existingId > 0) {
            return $existingId;
        }

        $insert = $pdo->prepare(
            'INSERT INTO shelves (category_id, code, name, area, note, created_at)
             VALUES (:category_id, :code, :name, :area, :note, now())
             ON CONFLICT (category_id, code) DO UPDATE
             SET name = EXCLUDED.name,
                 area = EXCLUDED.area
             RETURNING id'
        );
        $insert->execute([
            'category_id' => $categoryId,
            'code' => $code,
            'name' => $this->buildShelfNameByCategoryAndCode($pdo, $categoryId, $code),
            'area' => $this->buildShelfAreaByCategory($pdo, $categoryId),
            'note' => 'Tự động gán theo ISBN và thể loại',
        ]);

        return (int) ($insert->fetchColumn() ?: 0);
    }

    private function ensureDefaultShelves(PDO $pdo): void
    {
        $prefixMap = $this->buildShelfLetterByCategory($pdo);
        if ($prefixMap === []) {
            return;
        }

        $legacyRename = $pdo->prepare(
            'UPDATE shelves
             SET code = :new_code,
                 name = :new_name
             WHERE category_id = :category_id
               AND code = :old_code
               AND NOT EXISTS (
                   SELECT 1 FROM shelves s2
                   WHERE s2.category_id = :category_id
                     AND s2.code = :new_code
               )'
        );

                $legacyShortRename = $pdo->prepare(
                        'UPDATE shelves
                         SET code = :new_code,
                                 name = :new_name
                         WHERE category_id = :category_id
                             AND code = :old_code
                             AND NOT EXISTS (
                                     SELECT 1 FROM shelves s2
                                     WHERE s2.category_id = :category_id
                                         AND s2.code = :new_code
                             )'
                );

        $statement = $pdo->prepare(
            'INSERT INTO shelves (category_id, code, name, area, note, created_at)
             VALUES (:category_id, :code, :name, :area, :note, now())
             ON CONFLICT (category_id, code) DO UPDATE
             SET name = EXCLUDED.name,
                 area = EXCLUDED.area'
        );

        foreach ($prefixMap as $categoryId => $prefix) {
            $categoryId = (int) $categoryId;

            for ($slot = 1; $slot <= 9; $slot++) {
                $slotText = (string) $slot;
                $code = $prefix . $slotText;
                $paddedCode = $this->buildShelfCodeByCategoryAndSlot($slotText);
                $legacyPaddedCode = $prefix . $paddedCode;

                // Migrate legacy numeric code (1..9) to letter-slot code (A1..I9) per category.
                $legacyRename->execute([
                    'category_id' => $categoryId,
                    'old_code' => $slotText,
                    'new_code' => $paddedCode,
                    'new_name' => $prefix . $slotText,
                ]);

                // Migrate old short code format (A1..I9) to padded code (A001..I009).
                $legacyShortRename->execute([
                    'category_id' => $categoryId,
                    'old_code' => $code,
                    'new_code' => $paddedCode,
                    'new_name' => $prefix . $slotText,
                ]);

                // Migrate old padded code format (A001..I009) to numeric padded format (001..009).
                $legacyShortRename->execute([
                    'category_id' => $categoryId,
                    'old_code' => $legacyPaddedCode,
                    'new_code' => $paddedCode,
                    'new_name' => $prefix . $slotText,
                ]);

                $statement->execute([
                    'category_id' => $categoryId,
                    'code' => $paddedCode,
                    'name' => $prefix . $slotText,
                    'area' => $this->buildShelfAreaByCategory($pdo, $categoryId),
                    'note' => 'Kệ mặc định theo thể loại',
                ]);
            }
        }
    }

    private function ensureShelfSchema(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS shelves (
                id BIGSERIAL PRIMARY KEY,
                category_id BIGINT NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
                code VARCHAR(50) NOT NULL,
                name VARCHAR(255) NOT NULL,
                area VARCHAR(100) NOT NULL DEFAULT \'Khu chung\',
                note TEXT,
                created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
                CONSTRAINT uq_shelves_category_code UNIQUE (category_id, code)
            )'
        );

        // Backward compatibility: older DB may already have shelves table without category_id.
        $pdo->exec('ALTER TABLE shelves ADD COLUMN IF NOT EXISTS category_id BIGINT');
        $pdo->exec('ALTER TABLE shelves ADD COLUMN IF NOT EXISTS code VARCHAR(50)');
        $pdo->exec('ALTER TABLE shelves ADD COLUMN IF NOT EXISTS name VARCHAR(255)');
        $pdo->exec("ALTER TABLE shelves ADD COLUMN IF NOT EXISTS area VARCHAR(100) NOT NULL DEFAULT 'Khu chung'");
        $pdo->exec('ALTER TABLE shelves ADD COLUMN IF NOT EXISTS note TEXT');
        $pdo->exec('ALTER TABLE shelves ADD COLUMN IF NOT EXISTS created_at TIMESTAMPTZ NOT NULL DEFAULT now()');

        // Try to infer category_id from existing book assignments first.
        $pdo->exec(
            'UPDATE shelves s
             SET category_id = x.category_id
             FROM (
                 SELECT shelf_id, MIN(category_id) AS category_id
                 FROM books
                 WHERE shelf_id IS NOT NULL
                 GROUP BY shelf_id
             ) AS x
             WHERE s.id = x.shelf_id
               AND s.category_id IS NULL'
        );

        // Final fallback: assign first category for any legacy shelf still missing category.
        $pdo->exec(
            'UPDATE shelves
             SET category_id = (
                 SELECT id FROM categories ORDER BY id ASC LIMIT 1
             )
             WHERE category_id IS NULL'
        );

        $pdo->exec("UPDATE shelves SET code = 'SHELF-' || id::text WHERE code IS NULL OR btrim(code) = ''");
        $pdo->exec("UPDATE shelves SET name = code WHERE name IS NULL OR btrim(name) = ''");
        $pdo->exec("UPDATE shelves SET area = 'Khu chung' WHERE area IS NULL OR btrim(area) = ''");

        $pdo->exec('ALTER TABLE shelves ALTER COLUMN code SET NOT NULL');
        $pdo->exec('ALTER TABLE shelves ALTER COLUMN name SET NOT NULL');

        // Legacy schema compatibility: old versions had code UNIQUE globally.
        // We now need uniqueness by (category_id, code), so remove old global unique first.
        $pdo->exec('ALTER TABLE shelves DROP CONSTRAINT IF EXISTS shelves_code_key');
        $pdo->exec('ALTER TABLE shelves DROP CONSTRAINT IF EXISTS uq_shelves_code');
        $pdo->exec('DROP INDEX IF EXISTS ux_shelves_code');
        $pdo->exec('DROP INDEX IF EXISTS uq_shelves_code');
        $pdo->exec('DROP INDEX IF EXISTS shelves_code_key');

        $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS ux_shelves_category_code ON shelves(category_id, code)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_shelves_category_id ON shelves(category_id)');
        $pdo->exec('ALTER TABLE books ADD COLUMN IF NOT EXISTS shelf_id BIGINT REFERENCES shelves(id) ON DELETE SET NULL');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_books_shelf_id ON books(shelf_id)');
    }

    private function shelfCodeExists(PDO $pdo, int $categoryId, string $code, ?int $ignoreId = null): bool
    {
        $sql = 'SELECT id FROM shelves WHERE category_id = :category_id AND code = :code';
        $params = [
            'category_id' => $categoryId,
            'code' => $code,
        ];

        if ($ignoreId !== null) {
            $sql .= ' AND id <> :id';
            $params['id'] = $ignoreId;
        }

        $sql .= ' LIMIT 1';

        $statement = $pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchColumn() !== false;
    }

    private function shelfBelongsToCategory(PDO $pdo, int $shelfId, int $categoryId): bool
    {
        $statement = $pdo->prepare('SELECT 1 FROM shelves WHERE id = :id AND category_id = :category_id LIMIT 1');
        $statement->execute([
            'id' => $shelfId,
            'category_id' => $categoryId,
        ]);

        return $statement->fetchColumn() !== false;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchShelves(PDO $pdo): array
    {
        $this->ensureShelfSchema($pdo);

        $sql = 'SELECT s.id, s.category_id, s.code, s.name, s.area, s.note, c.name AS category_name
            FROM shelves s
            INNER JOIN categories c ON c.id = s.category_id
            ORDER BY s.id ASC';

        return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function getSettingInt(PDO $pdo, string $key, int $defaultValue): int
    {
        try {
            $statement = $pdo->prepare('SELECT value FROM system_settings WHERE key = :key LIMIT 1');
            $statement->execute(['key' => $key]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return $defaultValue;
            }

            $value = (int) ($row['value'] ?? $defaultValue);
            return $value > 0 ? $value : $defaultValue;
        } catch (Throwable $exception) {
            return $defaultValue;
        }
    }

    private function adminEmail(): string
    {
        $email = $_ENV['ADMIN_EMAIL'] ?? 'admin@ct271.local';
        return is_string($email) && $email !== '' ? $email : 'admin@ct271.local';
    }

    private function requireAdmin(): ?PDO
    {
        if (!AUTHGUARD()->isUserLoggedIn()) {
            $_SESSION['messages']['error'] = 'Vui lòng đăng nhập tài khoản admin.';
            redirect('/login');
        }

        $user = AUTHGUARD()->user();
        $userEmail = is_object($user) ? (string) ($user->email ?? '') : '';
        if ($userEmail === '' || strcasecmp($userEmail, $this->adminEmail()) !== 0) {
            $_SESSION['messages']['error'] = 'Bạn không có quyền truy cập trang quản trị.';
            redirect('/');
        }

        $pdo = DB();
        if (!($pdo instanceof PDO)) {
            $_SESSION['messages']['error'] = 'Không thể kết nối CSDL.';
            redirect('/');
        }

        return $pdo;
    }

    public function dashboard(): void
    {
        $pdo = $this->requireAdmin();

        $stats = [
            'users' => 0,
            'authors' => 0,
            'books' => 0,
            'borrow_pending' => 0,
        ];

        $stats['users'] = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        $stats['authors'] = (int) $pdo->query('SELECT COUNT(*) FROM authors')->fetchColumn();
        $stats['books'] = (int) $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
        try {
            $stats['borrow_pending'] = (int) $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'pending'")->fetchColumn();
        } catch (Throwable $exception) {
            $stats['borrow_pending'] = 0;
        }

        $this->sendPage('admin/dashboard', [
            'title' => 'Quản trị hệ thống',
            'stats' => $stats,
            'adminEmail' => $this->adminEmail(),
        ]);
    }

    public function reports(): void
    {
        $pdo = $this->requireAdmin();

        $metrics = [
            'borrow_today' => 0,
            'borrow_week' => 0,
            'borrow_month' => 0,
            'active_users' => 0,
            'overdue_count' => 0,
        ];

        try {
            $metrics['borrow_today'] = (int) $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'approved' AND approved_at::date = current_date")->fetchColumn();
            $metrics['borrow_week'] = (int) $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'approved' AND approved_at >= date_trunc('week', now())")->fetchColumn();
            $metrics['borrow_month'] = (int) $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'approved' AND approved_at >= date_trunc('month', now())")->fetchColumn();
            $metrics['active_users'] = (int) $pdo->query("SELECT COUNT(DISTINCT user_id) FROM borrow_requests WHERE status = 'approved'")->fetchColumn();
            $metrics['overdue_count'] = (int) $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'approved' AND returned_at IS NULL AND due_at IS NOT NULL AND due_at < now()")->fetchColumn();
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể tải thống kê: ' . $exception->getMessage();
        }

        $topBooks = $pdo->query(
            "SELECT b.title, c.name AS category_name, COUNT(br.id) AS borrow_count
             FROM books b
             LEFT JOIN categories c ON c.id = b.category_id
             LEFT JOIN borrow_requests br ON br.book_id = b.id AND br.status = 'approved'
             GROUP BY b.id, c.name
             ORDER BY borrow_count DESC, b.title ASC
             LIMIT 10"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $neverBorrowed = $pdo->query(
            "SELECT b.id, b.title, b.author, c.name AS category_name
             FROM books b
             LEFT JOIN categories c ON c.id = b.category_id
             LEFT JOIN borrow_requests br ON br.book_id = b.id AND br.status = 'approved'
             WHERE br.id IS NULL
             ORDER BY b.id ASC
             LIMIT 10"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $topReaders = $pdo->query(
            "SELECT u.name, u.email, COUNT(br.id) AS borrow_count
             FROM users u
             INNER JOIN borrow_requests br ON br.user_id = u.id AND br.status = 'approved'
             GROUP BY u.id
             ORDER BY borrow_count DESC, u.name ASC
             LIMIT 10"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $overdueRows = $pdo->query(
            "SELECT br.id, u.name AS user_name, b.title AS book_title, br.due_at
             FROM borrow_requests br
             INNER JOIN users u ON u.id = br.user_id
             INNER JOIN books b ON b.id = br.book_id
             WHERE br.status = 'approved' AND br.returned_at IS NULL AND br.due_at IS NOT NULL AND br.due_at < now()
             ORDER BY br.due_at ASC
             LIMIT 10"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $borrowByDay = $pdo->query(
            "SELECT to_char(date_trunc('day', approved_at), 'DD/MM') AS day_label, COUNT(*) AS borrow_count
             FROM borrow_requests
             WHERE status = 'approved' AND approved_at >= now() - interval '14 days'
             GROUP BY date_trunc('day', approved_at)
             ORDER BY date_trunc('day', approved_at) ASC"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $this->sendPage('admin/reports', [
            'title' => 'Báo cáo hệ thống',
            'metrics' => $metrics,
            'topBooks' => $topBooks,
            'neverBorrowed' => $neverBorrowed,
            'topReaders' => $topReaders,
            'overdueRows' => $overdueRows,
            'borrowByDay' => $borrowByDay,
        ]);
    }

    public function settings(): void
    {
        $pdo = $this->requireAdmin();

        $this->sendPage('admin/settings', [
            'title' => 'Cài đặt hệ thống',
            'borrowDays' => $this->getSettingInt($pdo, 'borrow_days', 7),
            'lateFeePerDay' => $this->getSettingInt($pdo, 'late_fee_per_day', 0),
        ]);
    }

    public function settingsUpdate(): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureValidCsrfToken('/admin/settings');

        $borrowDays = (int) ($_POST['borrow_days'] ?? 7);
        $lateFeePerDay = (int) ($_POST['late_fee_per_day'] ?? 0);

        if ($borrowDays < 1) {
            $borrowDays = 1;
        }
        if ($borrowDays > 90) {
            $borrowDays = 90;
        }

        if ($lateFeePerDay < 0) {
            $lateFeePerDay = 0;
        }

        try {
            $statement = $pdo->prepare(
                'INSERT INTO system_settings (key, value, updated_at)
                 VALUES (:key, :value, now())
                 ON CONFLICT (key) DO UPDATE SET value = EXCLUDED.value, updated_at = now()'
            );

            $statement->execute(['key' => 'borrow_days', 'value' => (string) $borrowDays]);
            $statement->execute(['key' => 'late_fee_per_day', 'value' => (string) $lateFeePerDay]);

            $_SESSION['messages']['success'] = 'Đã cập nhật cài đặt hệ thống.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể cập nhật cài đặt: ' . $exception->getMessage();
        }

        redirect('/admin/settings');
    }

    public function categories(): void
    {
        $pdo = $this->requireAdmin();

        $rows = $pdo->query(
            'SELECT c.id, c.slug, c.name, c.isbn_prefix, c.created_at, COUNT(b.id) AS books_count
             FROM categories c
             LEFT JOIN books b ON b.category_id = c.id
             GROUP BY c.id
             ORDER BY c.name ASC'
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $editCategory = null;
        $editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
        if ($editId > 0) {
            $statement = $pdo->prepare('SELECT id, slug, name, isbn_prefix FROM categories WHERE id = :id LIMIT 1');
            $statement->execute(['id' => $editId]);
            $editCategory = $statement->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        $this->sendPage('admin/categories', [
            'title' => 'Quản lý thể loại',
            'categories' => $rows,
            'editCategory' => $editCategory,
        ]);
    }

    public function categoriesStore(): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureValidCsrfToken('/admin/categories');

        $name = trim((string) ($_POST['name'] ?? ''));
        $slugInput = trim((string) ($_POST['slug'] ?? ''));
        $isbnPrefixInput = trim((string) ($_POST['isbn_prefix'] ?? ''));
        $isbnPrefix = preg_replace('/\D+/', '', $isbnPrefixInput) ?? '';

        if ($name === '' || $isbnPrefix === '') {
            $_SESSION['messages']['error'] = 'Vui lòng nhập đầy đủ tên thể loại và tiền tố ISBN.';
            redirect('/admin/categories');
        }

        if (strlen($isbnPrefix) > 10) {
            $_SESSION['messages']['error'] = 'Tiền tố ISBN tối đa 10 ký tự số.';
            redirect('/admin/categories');
        }

        if ($this->categoryPrefixExists($pdo, $isbnPrefix)) {
            $_SESSION['messages']['error'] = 'Tiền tố ISBN đã được dùng cho thể loại khác.';
            redirect('/admin/categories');
        }

        $slugSource = $slugInput !== '' ? $slugInput : $name;
        $slug = $this->ensureUniqueCategorySlug($pdo, $slugSource);

        try {
            $statement = $pdo->prepare(
                'INSERT INTO categories (slug, name, isbn_prefix, created_at)
                 VALUES (:slug, :name, :isbn_prefix, now())'
            );
            $statement->execute([
                'slug' => $slug,
                'name' => $name,
                'isbn_prefix' => $isbnPrefix,
            ]);

            $_SESSION['messages']['success'] = 'Đã thêm thể loại mới.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể thêm thể loại: ' . $exception->getMessage();
        }

        redirect('/admin/categories');
    }

    public function categoriesUpdate(string $id): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureValidCsrfToken('/admin/categories');

        $categoryId = (int) $id;
        if ($categoryId < 1) {
            $_SESSION['messages']['error'] = 'ID thể loại không hợp lệ.';
            redirect('/admin/categories');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $slugInput = trim((string) ($_POST['slug'] ?? ''));
        $isbnPrefixInput = trim((string) ($_POST['isbn_prefix'] ?? ''));
        $isbnPrefix = preg_replace('/\D+/', '', $isbnPrefixInput) ?? '';

        if ($name === '' || $isbnPrefix === '') {
            $_SESSION['messages']['error'] = 'Vui lòng nhập đầy đủ tên thể loại và tiền tố ISBN.';
            redirect('/admin/categories?edit=' . $categoryId);
        }

        if (strlen($isbnPrefix) > 10) {
            $_SESSION['messages']['error'] = 'Tiền tố ISBN tối đa 10 ký tự số.';
            redirect('/admin/categories?edit=' . $categoryId);
        }

        if ($this->categoryPrefixExists($pdo, $isbnPrefix, $categoryId)) {
            $_SESSION['messages']['error'] = 'Tiền tố ISBN đã được dùng cho thể loại khác.';
            redirect('/admin/categories?edit=' . $categoryId);
        }

        $slugSource = $slugInput !== '' ? $slugInput : $name;
        $slug = $this->ensureUniqueCategorySlug($pdo, $slugSource, $categoryId);

        try {
            $statement = $pdo->prepare(
                'UPDATE categories
                 SET slug = :slug,
                     name = :name,
                     isbn_prefix = :isbn_prefix
                 WHERE id = :id'
            );
            $statement->execute([
                'id' => $categoryId,
                'slug' => $slug,
                'name' => $name,
                'isbn_prefix' => $isbnPrefix,
            ]);

            $_SESSION['messages']['success'] = 'Đã cập nhật thể loại.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể cập nhật thể loại: ' . $exception->getMessage();
        }

        redirect('/admin/categories');
    }

    public function categoriesDelete(string $id): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureShelfSchema($pdo);
        $this->ensureValidCsrfToken('/admin/categories');

        $categoryId = (int) $id;
        if ($categoryId < 1) {
            $_SESSION['messages']['error'] = 'ID thể loại không hợp lệ.';
            redirect('/admin/categories');
        }

        try {
            $check = $pdo->prepare('SELECT COUNT(*) FROM books WHERE category_id = :id');
            $check->execute(['id' => $categoryId]);
            $booksCount = (int) $check->fetchColumn();

            if ($booksCount > 0) {
                $_SESSION['messages']['error'] = 'Thể loại đang có sách, không thể xóa.';
                redirect('/admin/categories');
            }

            $shelvesCheck = $pdo->prepare('SELECT COUNT(*) FROM shelves WHERE category_id = :id');
            $shelvesCheck->execute(['id' => $categoryId]);
            $shelvesCount = (int) $shelvesCheck->fetchColumn();

            if ($shelvesCount > 0) {
                $_SESSION['messages']['error'] = 'Thể loại đang có kệ sách, không thể xóa.';
                redirect('/admin/categories');
            }

            $statement = $pdo->prepare('DELETE FROM categories WHERE id = :id');
            $statement->execute(['id' => $categoryId]);

            $_SESSION['messages']['success'] = 'Đã xóa thể loại.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể xóa thể loại: ' . $exception->getMessage();
        }

        redirect('/admin/categories');
    }

    public function shelves(): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureShelfSchema($pdo);
        $this->ensureDefaultShelves($pdo);

        $categories = $pdo->query('SELECT id, name FROM categories ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $selectedCategoryId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;

        $conditions = [];
        $params = [];
        if ($selectedCategoryId > 0) {
            $conditions[] = 's.category_id = :category_id';
            $params['category_id'] = $selectedCategoryId;
        }

        $sql = 'SELECT s.id, s.category_id, s.code, s.name, s.area, s.note, s.created_at,
                       c.name AS category_name,
                       COUNT(b.id) AS books_count
                FROM shelves s
                INNER JOIN categories c ON c.id = s.category_id
                LEFT JOIN books b ON b.shelf_id = s.id';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' GROUP BY s.id, c.name
                  ORDER BY s.id ASC';

        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $editShelf = null;
        $editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
        if ($editId > 0) {
            $statement = $pdo->prepare('SELECT id, category_id, code, name, area, note FROM shelves WHERE id = :id LIMIT 1');
            $statement->execute(['id' => $editId]);
            $editShelf = $statement->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        $this->sendPage('admin/shelves', [
            'title' => 'Quản lý kệ sách theo thể loại',
            'shelves' => $rows,
            'categories' => $categories,
            'editShelf' => $editShelf,
            'filters' => [
                'category_id' => $selectedCategoryId,
            ],
        ]);
    }

    public function shelvesStore(): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureShelfSchema($pdo);
        $this->ensureValidCsrfToken('/admin/shelves');

        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $code = $this->normalizeShelfCodeByCategory($pdo, $categoryId, $_POST['code'] ?? '');
        $name = trim((string) ($_POST['name'] ?? ''));
        $area = trim((string) ($_POST['area'] ?? ''));
        $note = trim((string) ($_POST['note'] ?? ''));

        if ($categoryId < 1 || $code === '' || $name === '') {
            $_SESSION['messages']['error'] = 'Vui lòng nhập đầy đủ thể loại, mã kệ (ví dụ 001) và tên kệ.';
            redirect('/admin/shelves');
        }

        if ($area === '') {
            $area = $this->buildShelfAreaByCategory($pdo, $categoryId);
        }

        if ($this->shelfCodeExists($pdo, $categoryId, $code)) {
            $_SESSION['messages']['error'] = 'Mã kệ đã tồn tại trong thể loại đã chọn.';
            redirect('/admin/shelves');
        }

        try {
            $statement = $pdo->prepare(
                'INSERT INTO shelves (category_id, code, name, area, note, created_at)
                 VALUES (:category_id, :code, :name, :area, :note, now())'
            );
            $statement->execute([
                'category_id' => $categoryId,
                'code' => $code,
                'name' => $name,
                'area' => $area,
                'note' => $note === '' ? null : $note,
            ]);
            $_SESSION['messages']['success'] = 'Đã thêm kệ sách mới.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể thêm kệ sách: ' . $exception->getMessage();
        }

        redirect('/admin/shelves');
    }

    public function shelvesUpdate(string $id): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureShelfSchema($pdo);
        $this->ensureValidCsrfToken('/admin/shelves');

        $shelfId = (int) $id;
        if ($shelfId < 1) {
            $_SESSION['messages']['error'] = 'ID kệ sách không hợp lệ.';
            redirect('/admin/shelves');
        }

        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $code = $this->normalizeShelfCodeByCategory($pdo, $categoryId, $_POST['code'] ?? '');
        $name = trim((string) ($_POST['name'] ?? ''));
        $area = trim((string) ($_POST['area'] ?? ''));
        $note = trim((string) ($_POST['note'] ?? ''));

        if ($categoryId < 1 || $code === '' || $name === '') {
            $_SESSION['messages']['error'] = 'Vui lòng nhập đầy đủ thể loại, mã kệ (ví dụ 001) và tên kệ.';
            redirect('/admin/shelves?edit=' . $shelfId);
        }

        if ($area === '') {
            $area = $this->buildShelfAreaByCategory($pdo, $categoryId);
        }

        if ($this->shelfCodeExists($pdo, $categoryId, $code, $shelfId)) {
            $_SESSION['messages']['error'] = 'Mã kệ đã tồn tại trong thể loại đã chọn.';
            redirect('/admin/shelves?edit=' . $shelfId);
        }

        try {
            $statement = $pdo->prepare(
                'UPDATE shelves
                 SET category_id = :category_id,
                     code = :code,
                     name = :name,
                     area = :area,
                     note = :note
                 WHERE id = :id'
            );
            $statement->execute([
                'id' => $shelfId,
                'category_id' => $categoryId,
                'code' => $code,
                'name' => $name,
                'area' => $area,
                'note' => $note === '' ? null : $note,
            ]);
            $_SESSION['messages']['success'] = 'Đã cập nhật kệ sách.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể cập nhật kệ sách: ' . $exception->getMessage();
        }

        redirect('/admin/shelves');
    }

    public function shelvesDelete(string $id): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureShelfSchema($pdo);
        $this->ensureValidCsrfToken('/admin/shelves');

        $shelfId = (int) $id;
        if ($shelfId < 1) {
            $_SESSION['messages']['error'] = 'ID kệ sách không hợp lệ.';
            redirect('/admin/shelves');
        }

        try {
            $check = $pdo->prepare('SELECT COUNT(*) FROM books WHERE shelf_id = :id');
            $check->execute(['id' => $shelfId]);
            $booksCount = (int) $check->fetchColumn();

            if ($booksCount > 0) {
                $_SESSION['messages']['error'] = 'Kệ sách đang được gán cho sách, không thể xóa.';
                redirect('/admin/shelves');
            }

            $statement = $pdo->prepare('DELETE FROM shelves WHERE id = :id');
            $statement->execute(['id' => $shelfId]);
            $_SESSION['messages']['success'] = 'Đã xóa kệ sách.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể xóa kệ sách: ' . $exception->getMessage();
        }

        redirect('/admin/shelves');
    }

    public function authors(): void
        {
            $pdo = $this->requireAdmin();

            $rows = $pdo->query('SELECT id, name, created_at FROM authors ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $this->sendPage('admin/authors', [
                'title' => 'Quản lý tác giả',
                'authors' => $rows,
            ]);
        }

        public function authorsStore(): void
        {
            $pdo = $this->requireAdmin();
            $this->ensureValidCsrfToken('/admin/authors');

            $name = trim((string) ($_POST['name'] ?? ''));
            $bio = trim((string) ($_POST['bio'] ?? ''));

            if ($name === '') {
                $_SESSION['messages']['error'] = 'Tên tác giả không được để trống.';
                redirect('/admin/authors');
            }

            $duplicateCheck = $pdo->prepare('SELECT 1 FROM authors WHERE LOWER(name) = LOWER(:name) LIMIT 1');
            $duplicateCheck->execute(['name' => $name]);
            if ($duplicateCheck->fetchColumn() !== false) {
                $_SESSION['messages']['error'] = 'Tác giả đã tồn tại.';
                redirect('/admin/authors');
            }

            try {
                $statement = $pdo->prepare('INSERT INTO authors (name, bio, created_at) VALUES (:name, :bio, now())');
                $statement->execute([
                    'name' => $name,
                    'bio' => $bio === '' ? null : $bio,
                ]);
                $_SESSION['messages']['success'] = 'Đã thêm tác giả mới.';
            } catch (Throwable $exception) {
                $message = (string) $exception->getMessage();
                if (stripos($message, 'ux_authors_name') !== false || stripos($message, 'duplicate key') !== false) {
                    $_SESSION['messages']['error'] = 'Tác giả đã tồn tại.';
                } else {
                    $_SESSION['messages']['error'] = 'Không thể thêm tác giả. Vui lòng thử lại.';
                }
            }

            redirect('/admin/authors');
        }

        public function authorsDelete(string $id): void
        {
            $pdo = $this->requireAdmin();
            $this->ensureValidCsrfToken('/admin/authors');

            $authorId = (int) $id;
            if ($authorId < 1) {
                $_SESSION['messages']['error'] = 'ID tác giả không hợp lệ.';
                redirect('/admin/authors');
            }

            try {
                $statement = $pdo->prepare('DELETE FROM authors WHERE id = :id');
                $statement->execute(['id' => $authorId]);
                $_SESSION['messages']['success'] = 'Đã xóa tác giả.';
            } catch (Throwable $exception) {
                $_SESSION['messages']['error'] = 'Không thể xóa tác giả: ' . $exception->getMessage();
            }

            redirect('/admin/authors');
        }

        public function books(): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureShelfSchema($pdo);
            $this->ensureDefaultShelves($pdo);

        $categories = $pdo->query('SELECT id, slug, name, isbn_prefix FROM categories ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $shelves = $this->fetchShelves($pdo);
        foreach ($categories as &$category) {
            $cid = (int) ($category['id'] ?? 0);
            $category['next_isbn'] = $cid > 0 ? $this->buildNextIsbn($pdo, $cid) : '';
        }
        unset($category);

        $q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $categoryId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;
    $shelfId = isset($_GET['shelf_id']) ? (int) $_GET['shelf_id'] : 0;

        $conditions = [];
        $params = [];

        if ($q !== '') {
            $conditions[] = '(b.title ILIKE :q OR b.author ILIKE :q OR b.isbn ILIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        if ($categoryId > 0) {
            $conditions[] = 'b.category_id = :category_id';
            $params['category_id'] = $categoryId;
        }
        if ($shelfId > 0) {
            $conditions[] = 'b.shelf_id = :shelf_id';
            $params['shelf_id'] = $shelfId;
        }

        $sql = 'SELECT b.id, b.title, b.author, b.isbn, b.image_url, b.publisher, b.published_year, b.pages, b.supplier, b.description, b.weight_gram, b.size, b.format, b.stock, b.shelf_id,
                       c.id AS category_id, c.slug AS category_slug, c.name AS category_name,
                       s.code AS shelf_code, s.name AS shelf_name
                FROM books b
                LEFT JOIN categories c ON c.id = b.category_id
                LEFT JOIN shelves s ON s.id = b.shelf_id';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY b.id ASC';

        $statement = $pdo->prepare($sql);
        $statement->execute($params);
        $books = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $stats = [
            'books' => (int) $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn(),
            'categories' => (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
            'shelves' => (int) $pdo->query('SELECT COUNT(*) FROM shelves')->fetchColumn(),
        ];

        $editBook = null;
        $editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
        if ($editId > 0) {
            $editStatement = $pdo->prepare('SELECT id, category_id, shelf_id, title, author, isbn, image_url, publisher, published_year, pages, supplier, description, weight_gram, size, format, stock FROM books WHERE id = :id LIMIT 1');
            $editStatement->execute(['id' => $editId]);
            $editBook = $editStatement->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        $this->sendPage('admin/books', [
            'title' => 'Quản lý sách',
            'books' => $books,
            'categories' => $categories,
            'shelves' => $shelves,
            'stats' => $stats,
            'filters' => [
                'q' => $q,
                'category_id' => $categoryId,
                'shelf_id' => $shelfId,
            ],
            'editBook' => $editBook,
        ]);
    }

    public function booksStore(): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureShelfSchema($pdo);
        $this->ensureValidCsrfToken('/admin/books');

        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $title = $this->normalizeBookText($_POST['title'] ?? '');
        $author = $this->normalizeBookText($_POST['author'] ?? '');
        $stock = (int) ($_POST['stock'] ?? 0);
        $imageUrl = $this->normalizeBookText($_POST['image_url'] ?? '');
        $publisher = $this->normalizeBookText($_POST['publisher'] ?? '', 'Chưa cập nhật');
        $supplier = $this->normalizeBookText($_POST['supplier'] ?? '', 'Chưa cập nhật');
        $description = $this->normalizeBookText($_POST['description'] ?? '');
        $publishedYear = $this->normalizeBookText($_POST['published_year'] ?? '');
        $pages = $this->normalizeNullableInt($_POST['pages'] ?? '');
        $weightGram = $this->normalizeNullableInt($_POST['weight_gram'] ?? '');
        $size = $this->normalizeBookText($_POST['size'] ?? '');
        $format = $this->normalizeBookText($_POST['format'] ?? '');

        if ($categoryId < 1 || $title === '' || $author === '') {
            $_SESSION['messages']['error'] = 'Vui lòng nhập đầy đủ thể loại, tên sách và tác giả.';
            redirect('/admin/books');
        }

        if ($stock < 0) {
            $stock = 0;
        }

        $yearValue = null;
        if ($publishedYear !== '') {
            $yearValue = (int) $publishedYear;
            if ($yearValue < 1000 || $yearValue > 9999) {
                $_SESSION['messages']['error'] = 'Năm xuất bản không hợp lệ.';
                redirect('/admin/books');
            }
            $currentYear = (int) date('Y');
            if ($yearValue > $currentYear) {
                $_SESSION['messages']['error'] = 'Năm xuất bản không được vượt quá năm hiện tại.';
                redirect('/admin/books');
            }
        }

        $isbn = $this->buildNextIsbn($pdo, $categoryId);
        $shelfId = $this->resolveShelfIdByCategoryAndIsbn($pdo, $categoryId, $isbn);

        try {
            $statement = $pdo->prepare(
                'INSERT INTO books (category_id, shelf_id, title, author, isbn, image_url, publisher, published_year, pages, supplier, description, weight_gram, size, format, stock, created_at, updated_at)
                 VALUES (:category_id, :shelf_id, :title, :author, :isbn, :image_url, :publisher, :published_year, :pages, :supplier, :description, :weight_gram, :size, :format, :stock, now(), now())'
            );
            $statement->execute([
                'category_id' => $categoryId,
                'shelf_id' => $shelfId > 0 ? $shelfId : null,
                'title' => $title,
                'author' => $author,
                'isbn' => $isbn,
                'image_url' => $imageUrl === '' ? null : $imageUrl,
                'publisher' => $publisher,
                'published_year' => $yearValue,
                'pages' => $pages,
                'supplier' => $supplier,
                'description' => $description === '' ? null : $description,
                'weight_gram' => $weightGram,
                'size' => $size === '' ? null : $size,
                'format' => $format === '' ? null : $format,
                'stock' => $stock,
            ]);
            $_SESSION['messages']['success'] = 'Đã thêm sách mới.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể thêm sách: ' . $exception->getMessage();
        }

        redirect('/admin/books');
    }

    public function booksUpdate(string $id): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureShelfSchema($pdo);
        $this->ensureValidCsrfToken('/admin/books');

        $bookId = (int) $id;
        if ($bookId < 1) {
            $_SESSION['messages']['error'] = 'ID sách không hợp lệ.';
            redirect('/admin/books');
        }

        $isbnStatement = $pdo->prepare('SELECT isbn FROM books WHERE id = :id LIMIT 1');
        $isbnStatement->execute(['id' => $bookId]);
        $storedIsbn = (string) ($isbnStatement->fetchColumn() ?: '');
        if ($storedIsbn === '') {
            $_SESSION['messages']['error'] = 'Không tìm thấy sách cần cập nhật.';
            redirect('/admin/books');
        }

        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $title = $this->normalizeBookText($_POST['title'] ?? '');
        $author = $this->normalizeBookText($_POST['author'] ?? '');
        $stock = (int) ($_POST['stock'] ?? 0);
        $imageUrl = $this->normalizeBookText($_POST['image_url'] ?? '');
        $publisher = $this->normalizeBookText($_POST['publisher'] ?? '', 'Chưa cập nhật');
        $supplier = $this->normalizeBookText($_POST['supplier'] ?? '', 'Chưa cập nhật');
        $description = $this->normalizeBookText($_POST['description'] ?? '');
        $publishedYear = $this->normalizeBookText($_POST['published_year'] ?? '');
        $pages = $this->normalizeNullableInt($_POST['pages'] ?? '');
        $weightGram = $this->normalizeNullableInt($_POST['weight_gram'] ?? '');
        $size = $this->normalizeBookText($_POST['size'] ?? '');
        $format = $this->normalizeBookText($_POST['format'] ?? '');

        if ($categoryId < 1 || $title === '' || $author === '') {
            $_SESSION['messages']['error'] = 'Vui lòng nhập đầy đủ thể loại, tên sách và tác giả.';
            redirect('/admin/books?edit=' . $bookId);
        }

        if ($stock < 0) {
            $stock = 0;
        }

        $yearValue = null;
        if ($publishedYear !== '') {
            $yearValue = (int) $publishedYear;
            if ($yearValue < 1000 || $yearValue > 9999) {
                $_SESSION['messages']['error'] = 'Năm xuất bản không hợp lệ.';
                redirect('/admin/books?edit=' . $bookId);
            }
            $currentYear = (int) date('Y');
            if ($yearValue > $currentYear) {
                $_SESSION['messages']['error'] = 'Năm xuất bản không được vượt quá năm hiện tại.';
                redirect('/admin/books?edit=' . $bookId);
            }
        }

        $shelfId = $this->resolveShelfIdByCategoryAndIsbn($pdo, $categoryId, $storedIsbn);

        try {
            $statement = $pdo->prepare(
                'UPDATE books
                 SET category_id = :category_id,
                     shelf_id = :shelf_id,
                     title = :title,
                     author = :author,
                     isbn = :isbn,
                     image_url = :image_url,
                     publisher = :publisher,
                     published_year = :published_year,
                     pages = :pages,
                     supplier = :supplier,
                     description = :description,
                     weight_gram = :weight_gram,
                     size = :size,
                     format = :format,
                     stock = :stock,
                     updated_at = now()
                 WHERE id = :id'
            );
            $statement->execute([
                'id' => $bookId,
                'category_id' => $categoryId,
                'shelf_id' => $shelfId > 0 ? $shelfId : null,
                'title' => $title,
                'author' => $author,
                'isbn' => $storedIsbn,
                'image_url' => $imageUrl === '' ? null : $imageUrl,
                'publisher' => $publisher,
                'published_year' => $yearValue,
                'pages' => $pages,
                'supplier' => $supplier,
                'description' => $description === '' ? null : $description,
                'weight_gram' => $weightGram,
                'size' => $size === '' ? null : $size,
                'format' => $format === '' ? null : $format,
                'stock' => $stock,
            ]);
            $_SESSION['messages']['success'] = 'Đã cập nhật sách.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể cập nhật sách: ' . $exception->getMessage();
        }

        redirect('/admin/books');
    }

    public function booksDelete(string $id): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureValidCsrfToken('/admin/books');

        $bookId = (int) $id;
        if ($bookId < 1) {
            $_SESSION['messages']['error'] = 'ID sách không hợp lệ.';
            redirect('/admin/books');
        }

        try {
            $statement = $pdo->prepare('DELETE FROM books WHERE id = :id');
            $statement->execute(['id' => $bookId]);
            $_SESSION['messages']['success'] = 'Đã xóa sách.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể xóa sách: ' . $exception->getMessage();
        }

        redirect('/admin/books');
    }

    public function users(): void
    {
        $pdo = $this->requireAdmin();

        $q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

        if ($q !== '') {
            $statement = $pdo->prepare(
                'SELECT id, email, name, phone, created_at FROM users WHERE email ILIKE :q OR name ILIKE :q ORDER BY id DESC'
            );
            $statement->execute(['q' => '%' . $q . '%']);
        } else {
            $statement = $pdo->query('SELECT id, email, name, phone, created_at FROM users ORDER BY id DESC');
        }

        $users = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $this->sendPage('admin/users', [
            'title' => 'Quản lý người dùng',
            'users' => $users,
            'q' => $q,
        ]);
    }

    public function usersDelete(string $id): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureValidCsrfToken('/admin/users');

        $userId = (int) $id;
        if ($userId < 1) {
            $_SESSION['messages']['error'] = 'ID người dùng không hợp lệ.';
            redirect('/admin/users');
        }

        // Protect admin account from deletion
        $stmt = $pdo->prepare('SELECT email FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && strcasecmp((string) $row['email'], $this->adminEmail()) === 0) {
            $_SESSION['messages']['error'] = 'Không thể xóa tài khoản admin.';
            redirect('/admin/users');
        }

        try {
            $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);
            $_SESSION['messages']['success'] = 'Đã xóa người dùng.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể xóa người dùng: ' . $exception->getMessage();
        }

        redirect('/admin/users');
    }

    public function borrows(): void
    {
        $pdo = $this->requireAdmin();

        $status = isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '';
        $q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

        $conditions = [];
        $params = [];

        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $conditions[] = 'br.status = :status';
            $params['status'] = $status;
        }

        if ($q !== '') {
            $conditions[] = '(b.title ILIKE :q OR u.name ILIKE :q OR u.email ILIKE :q)';
            $params['q'] = '%' . $q . '%';
        }

        $sql = 'SELECT br.id, br.status, br.requested_at, br.reviewed_at, br.request_note, br.admin_note,
                   br.due_at, br.return_note, br.return_admin_note, br.return_requested_at, br.returned_at,
                       b.id AS book_id, b.title AS book_title,
                       c.slug AS category_slug, c.name AS category_name,
                       u.id AS user_id, u.name AS user_name, u.email AS user_email
                FROM borrow_requests br
                INNER JOIN books b ON b.id = br.book_id
                INNER JOIN categories c ON c.id = b.category_id
                INNER JOIN users u ON u.id = br.user_id';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY br.id DESC';

        try {
            $statement = $pdo->prepare($sql);
            $statement->execute($params);
            $items = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $stats = [
                'pending' => (int) $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'pending'")->fetchColumn(),
                'approved' => (int) $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'approved'")->fetchColumn(),
                'rejected' => (int) $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'rejected'")->fetchColumn(),
            ];
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Chức năng mượn sách chưa sẵn sàng: ' . $exception->getMessage();
            $items = [];
            $stats = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
        }

        $this->sendPage('admin/borrows', [
            'title' => 'Quản lý mượn sách',
            'items' => $items,
            'filters' => [
                'status' => $status,
                'q' => $q,
            ],
            'stats' => $stats,
        ]);
    }

    public function borrowsApprove(string $id): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureValidCsrfToken('/admin/borrows');

        $borrowId = (int) $id;
        if ($borrowId < 1) {
            $_SESSION['messages']['error'] = 'Yêu cầu mượn không hợp lệ.';
            redirect('/admin/borrows');
        }

        $admin = AUTHGUARD()->user();
        $adminId = is_object($admin) ? (int) ($admin->id ?? 0) : 0;

        $note = trim((string) ($_POST['admin_note'] ?? ''));
        $borrowDays = $this->getSettingInt($pdo, 'borrow_days', 7);

        try {
            $pdo->beginTransaction();

            $statement = $pdo->prepare(
                'SELECT br.id, br.status, br.book_id, br.user_id, b.stock, b.title AS book_title
                 FROM borrow_requests br
                 INNER JOIN books b ON b.id = br.book_id
                 WHERE br.id = :id
                 FOR UPDATE'
            );
            $statement->execute(['id' => $borrowId]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $pdo->rollBack();
                $_SESSION['messages']['error'] = 'Không tìm thấy yêu cầu mượn.';
                redirect('/admin/borrows');
            }

            if ((string) $row['status'] !== 'pending') {
                $pdo->rollBack();
                $_SESSION['messages']['error'] = 'Yêu cầu này đã được xử lý trước đó.';
                redirect('/admin/borrows');
            }

            $stock = (int) ($row['stock'] ?? 0);
            if ($stock <= 0) {
                $pdo->rollBack();
                $_SESSION['messages']['error'] = 'Sách đã hết số lượng, không thể duyệt mượn.';
                redirect('/admin/borrows');
            }

            $pdo->prepare('UPDATE books SET stock = stock - 1, updated_at = now() WHERE id = :book_id')
                ->execute(['book_id' => (int) $row['book_id']]);

            $pdo->prepare(
                'UPDATE borrow_requests
                 SET status = :status,
                     admin_note = :admin_note,
                     approved_by = :approved_by,
                     due_at = now() + (:borrow_days * interval \'1 day\'),
                     return_requested_at = null,
                     returned_at = null,
                     return_note = null,
                     return_admin_note = null,
                     reviewed_at = now(),
                     approved_at = now(),
                     updated_at = now()
                 WHERE id = :id'
            )->execute([
                'status' => 'approved',
                'admin_note' => $note === '' ? null : $note,
                'approved_by' => $adminId > 0 ? $adminId : null,
                'borrow_days' => $borrowDays,
                'id' => $borrowId,
            ]);

            $targetUserId = (int) ($row['user_id'] ?? 0);
            $bookTitle = (string) ($row['book_title'] ?? 'sách');
            if ($targetUserId > 0) {
                push_notification(
                    $pdo,
                    $targetUserId,
                    'Yêu cầu mượn đã được duyệt',
                    'Yêu cầu mượn sách "' . $bookTitle . '" đã được admin duyệt thành công.',
                    'success',
                    '/lich-su-muon'
                );
            }

            $pdo->commit();
            $_SESSION['messages']['success'] = 'Đã duyệt yêu cầu mượn sách.';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['messages']['error'] = 'Không thể duyệt yêu cầu: ' . $exception->getMessage();
        }

        redirect('/admin/borrows');
    }

    public function borrowsReject(string $id): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureValidCsrfToken('/admin/borrows');

        $borrowId = (int) $id;
        if ($borrowId < 1) {
            $_SESSION['messages']['error'] = 'Yêu cầu mượn không hợp lệ.';
            redirect('/admin/borrows');
        }

        $note = trim((string) ($_POST['admin_note'] ?? ''));

        try {
            $statement = $pdo->prepare(
                'SELECT br.status, br.user_id, b.title AS book_title
                 FROM borrow_requests br
                 INNER JOIN books b ON b.id = br.book_id
                 WHERE br.id = :id
                 LIMIT 1'
            );
            $statement->execute(['id' => $borrowId]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $_SESSION['messages']['error'] = 'Không tìm thấy yêu cầu mượn.';
                redirect('/admin/borrows');
            }

            if ((string) $row['status'] !== 'pending') {
                $_SESSION['messages']['error'] = 'Yêu cầu này đã được xử lý trước đó.';
                redirect('/admin/borrows');
            }

            $update = $pdo->prepare(
                'UPDATE borrow_requests
                 SET status = :status,
                     admin_note = :admin_note,
                     reviewed_at = now(),
                     updated_at = now()
                 WHERE id = :id'
            );
            $update->execute([
                'status' => 'rejected',
                'admin_note' => $note === '' ? null : $note,
                'id' => $borrowId,
            ]);

            $targetUserId = (int) ($row['user_id'] ?? 0);
            $bookTitle = (string) ($row['book_title'] ?? 'sách');
            if ($targetUserId > 0) {
                push_notification(
                    $pdo,
                    $targetUserId,
                    'Yêu cầu mượn bị từ chối',
                    'Yêu cầu mượn sách "' . $bookTitle . '" đã bị từ chối.' . ($note !== '' ? ' Lý do: ' . $note : ''),
                    'danger',
                    '/lich-su-muon'
                );
            }

            $_SESSION['messages']['success'] = 'Đã từ chối yêu cầu mượn sách.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể từ chối yêu cầu: ' . $exception->getMessage();
        }

        redirect('/admin/borrows');
    }

    public function borrowsReturnApprove(string $id): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureValidCsrfToken('/admin/borrows');

        $borrowId = (int) $id;
        if ($borrowId < 1) {
            $_SESSION['messages']['error'] = 'Yêu cầu trả sách không hợp lệ.';
            redirect('/admin/borrows');
        }

        $admin = AUTHGUARD()->user();
        $adminId = is_object($admin) ? (int) ($admin->id ?? 0) : 0;
        $note = trim((string) ($_POST['return_admin_note'] ?? ''));

        try {
            $pdo->beginTransaction();

            $statement = $pdo->prepare(
                'SELECT br.id, br.status, br.book_id, br.user_id, br.return_requested_at, br.returned_at,
                        b.title AS book_title
                 FROM borrow_requests br
                 INNER JOIN books b ON b.id = br.book_id
                 WHERE br.id = :id
                 FOR UPDATE'
            );
            $statement->execute(['id' => $borrowId]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $pdo->rollBack();
                $_SESSION['messages']['error'] = 'Không tìm thấy bản ghi mượn để xác nhận trả.';
                redirect('/admin/borrows');
            }

            if ((string) $row['status'] !== 'approved') {
                $pdo->rollBack();
                $_SESSION['messages']['error'] = 'Bản ghi này không ở trạng thái mượn hợp lệ.';
                redirect('/admin/borrows');
            }

            if (!empty($row['returned_at'])) {
                $pdo->rollBack();
                $_SESSION['messages']['success'] = 'Bản ghi này đã được xác nhận trả trước đó.';
                redirect('/admin/borrows');
            }

            $pdo->prepare('UPDATE books SET stock = stock + 1, updated_at = now() WHERE id = :book_id')
                ->execute(['book_id' => (int) $row['book_id']]);

            $pdo->prepare(
                'UPDATE borrow_requests
                 SET returned_at = now(),
                     returned_by = :returned_by,
                     return_admin_note = :return_admin_note,
                     updated_at = now()
                 WHERE id = :id'
            )->execute([
                'returned_by' => $adminId > 0 ? $adminId : null,
                'return_admin_note' => $note === '' ? null : $note,
                'id' => $borrowId,
            ]);

            $targetUserId = (int) ($row['user_id'] ?? 0);
            $bookTitle = (string) ($row['book_title'] ?? 'sách');
            if ($targetUserId > 0) {
                push_notification(
                    $pdo,
                    $targetUserId,
                    'Xác nhận trả sách thành công',
                    'Admin đã xác nhận bạn đã trả sách "' . $bookTitle . '".',
                    'success',
                    '/lich-su-tra'
                );
            }

            $pdo->commit();
            $_SESSION['messages']['success'] = 'Đã xác nhận trả sách và cộng lại tồn kho.';
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $_SESSION['messages']['error'] = 'Không thể xác nhận trả sách: ' . $exception->getMessage();
        }

        redirect('/admin/borrows');
    }

    public function borrowsReturnReject(string $id): void
    {
        $pdo = $this->requireAdmin();
        $this->ensureValidCsrfToken('/admin/borrows');

        $borrowId = (int) $id;
        if ($borrowId < 1) {
            $_SESSION['messages']['error'] = 'Yêu cầu trả sách không hợp lệ.';
            redirect('/admin/borrows');
        }

        $note = trim((string) ($_POST['return_admin_note'] ?? ''));

        try {
            $statement = $pdo->prepare(
                'SELECT br.status, br.user_id, br.return_requested_at, br.returned_at, b.title AS book_title
                 FROM borrow_requests br
                 INNER JOIN books b ON b.id = br.book_id
                 WHERE br.id = :id
                 LIMIT 1'
            );
            $statement->execute(['id' => $borrowId]);
            $row = $statement->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $_SESSION['messages']['error'] = 'Không tìm thấy bản ghi mượn để xử lý trả.';
                redirect('/admin/borrows');
            }

            if ((string) $row['status'] !== 'approved') {
                $_SESSION['messages']['error'] = 'Bản ghi này không ở trạng thái mượn hợp lệ.';
                redirect('/admin/borrows');
            }

            if (!empty($row['returned_at'])) {
                $_SESSION['messages']['error'] = 'Bản ghi này đã được xác nhận trả.';
                redirect('/admin/borrows');
            }

            $update = $pdo->prepare(
                'UPDATE borrow_requests
                 SET return_requested_at = null,
                     return_admin_note = :return_admin_note,
                     updated_at = now()
                 WHERE id = :id'
            );
            $update->execute([
                'return_admin_note' => $note === '' ? 'Yêu cầu trả bị từ chối. Vui lòng liên hệ admin.' : $note,
                'id' => $borrowId,
            ]);

            $targetUserId = (int) ($row['user_id'] ?? 0);
            $bookTitle = (string) ($row['book_title'] ?? 'sách');
            if ($targetUserId > 0) {
                $reason = $note === '' ? 'Vui lòng liên hệ admin để biết thêm chi tiết.' : $note;
                push_notification(
                    $pdo,
                    $targetUserId,
                    'Yêu cầu trả sách bị từ chối',
                    'Admin đã từ chối yêu cầu trả sách "' . $bookTitle . '". ' . $reason,
                    'danger',
                    '/lich-su-tra'
                );
            }

            $_SESSION['messages']['success'] = 'Đã từ chối yêu cầu trả sách.';
        } catch (Throwable $exception) {
            $_SESSION['messages']['error'] = 'Không thể từ chối yêu cầu trả sách: ' . $exception->getMessage();
        }

        redirect('/admin/borrows');
    }
}
