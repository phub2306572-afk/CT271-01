<?php

if (!function_exists('PDO')) {
    function PDO(): PDO
    {
        global $PDO;
        return $PDO;
    }
}

if (!function_exists('AUTHGUARD')) {
    function AUTHGUARD(): App\SessionGuard
    {
        global $AUTHGUARD;
        return $AUTHGUARD;
    }
}

if (!function_exists('dd')) {
    function dd($var)
    {
        var_dump($var);
        exit();
    }
}

if (!function_exists('redirect')) {
    // Chuyển hướng đến một trang khác
    function redirect($location, array $data = [])
    {
        foreach ($data as $key => $value) {
            $_SESSION[$key] = $value;
        }

        header('Location: ' . $location, true, 302);
        exit();
    }
}

if (!function_exists('session_get_once')) {
    // Đọc và xóa một biến trong $_SESSION
    function session_get_once($name, $default = null)
    {
        $value = $default;
        if (isset($_SESSION[$name])) {
            $value = $_SESSION[$name];
            unset($_SESSION[$name]);
        }
        return $value;
    }
}

if (!function_exists('asset_url')) {
    /**
     * Build a web asset URL that works both at domain root and subfolder installs.
     */
    function asset_url(string $path): string
    {
        $normalizedPath = '/' . ltrim($path, '/');

        $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        $basePath = str_replace('\\', '/', dirname($scriptName));

        if ($basePath === '/' || $basePath === '\\' || $basePath === '.') {
            $basePath = '';
        }

        return rtrim($basePath, '/') . $normalizedPath;
    }
}

if (!function_exists('category_images')) {
    /**
     * Load category images from public/img/{folder}. The first image is cover,
     * remaining images are used for the book grid.
     *
     * @return array{cover: string, pool: array<int, string>}
     */
    function category_images(string $folderName, ?string $coverFile, string $fallbackImage): array
    {
        $projectRoot = dirname(__DIR__);
        $folderPath = $projectRoot . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . $folderName;

        if (!is_dir($folderPath)) {
            return [
                'cover' => $fallbackImage,
                'pool' => [$fallbackImage],
            ];
        }

        $entries = scandir($folderPath);
        if ($entries === false) {
            return [
                'cover' => $fallbackImage,
                'pool' => [$fallbackImage],
            ];
        }

        $fileNames = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $absolutePath = $folderPath . DIRECTORY_SEPARATOR . $entry;
            if (!is_file($absolutePath)) {
                continue;
            }

            $ext = strtolower((string) pathinfo($entry, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true)) {
                continue;
            }

            $fileNames[] = $entry;
        }

        if ($fileNames === []) {
            return [
                'cover' => $fallbackImage,
                'pool' => [$fallbackImage],
            ];
        }

        natcasesort($fileNames);
        $fileNames = array_values($fileNames);

        if (is_string($coverFile) && $coverFile !== '') {
            $target = mb_strtolower($coverFile);
            usort($fileNames, static function (string $left, string $right) use ($target): int {
                $leftIsTarget = mb_strtolower($left) === $target;
                $rightIsTarget = mb_strtolower($right) === $target;

                if ($leftIsTarget && !$rightIsTarget) {
                    return -1;
                }
                if (!$leftIsTarget && $rightIsTarget) {
                    return 1;
                }

                return strnatcasecmp($left, $right);
            });
        }

        $folderSegment = rawurlencode($folderName);
        $urls = [];
        foreach ($fileNames as $fileName) {
            $urls[] = '/img/' . $folderSegment . '/' . rawurlencode($fileName);
        }

        $coverImage = $urls[0] ?? $fallbackImage;
        $bookImagePool = array_values(array_filter(
            $urls,
            static fn(string $url): bool => $url !== $coverImage
        ));

        if ($bookImagePool === []) {
            $bookImagePool = [$coverImage];
        }

        return [
            'cover' => $coverImage,
            'pool' => $bookImagePool,
        ];
    }
}

if (!function_exists('push_notification')) {
    /**
     * Create a notification for a user.
     */
    function push_notification(PDO $pdo, int $userId, string $title, string $message, string $type = 'info', ?string $linkUrl = null): void
    {
        if ($userId < 1) {
            return;
        }

        $safeType = in_array($type, ['info', 'success', 'warning', 'danger'], true) ? $type : 'info';

        $statement = $pdo->prepare(
            'INSERT INTO notifications (user_id, title, message, type, link_url, is_read, created_at)
             VALUES (:user_id, :title, :message, :type, :link_url, false, now())'
        );
        $statement->execute([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $safeType,
            'link_url' => $linkUrl,
        ]);
    }
}

if (!function_exists('fetch_user_notifications')) {
    /**
     * @return array{items: array<int, array<string, mixed>>, unread_count: int}
     */
    function fetch_user_notifications(PDO $pdo, int $userId, int $limit = 20): array
    {
        if ($userId < 1) {
            return ['items' => [], 'unread_count' => 0];
        }

        $safeLimit = $limit > 0 ? min($limit, 50) : 20;

        $statement = $pdo->prepare(
            'SELECT id, title, message, type, link_url, is_read, created_at
             FROM notifications
             WHERE user_id = :user_id
             ORDER BY id DESC
             LIMIT ' . $safeLimit
        );
        $statement->execute(['user_id' => $userId]);
        $items = $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $countStatement = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :user_id AND is_read = false');
        $countStatement->execute(['user_id' => $userId]);
        $unreadCount = (int) $countStatement->fetchColumn();

        return [
            'items' => $items,
            'unread_count' => $unreadCount,
        ];
    }
}
