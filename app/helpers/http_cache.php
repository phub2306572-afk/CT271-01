<?php

if (!function_exists('apply_conditional_cache_headers')) {

    function apply_conditional_cache_headers(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method !== 'GET' && $method !== 'HEAD') {
            return;
        }

        $lastModifiedTs = 0;

        $seedFiles = [
            ROOTDIR . 'composer.lock',
            ROOTDIR . 'bootstrap.php',
            ROOTDIR . 'public/index.php',
        ];

        foreach ($seedFiles as $file) {
            if (is_file($file)) {
                $mtime = filemtime($file);
                if (is_int($mtime) && $mtime > $lastModifiedTs) {
                    $lastModifiedTs = $mtime;
                }
            }
        }

        $scanDirs = [
            ROOTDIR . 'app/Controllers',
            ROOTDIR . 'app/Views',
        ];

        foreach ($scanDirs as $dir) {
            if (!is_dir($dir)) {
                continue;
            }

            try {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
                );

                foreach ($iterator as $info) {
                    if (!$info instanceof SplFileInfo) {
                        continue;
                    }
                    if (!$info->isFile()) {
                        continue;
                    }
                    if (strtolower($info->getExtension()) !== 'php') {
                        continue;
                    }

                    $mtime = $info->getMTime();
                    if ($mtime > $lastModifiedTs) {
                        $lastModifiedTs = $mtime;
                    }
                }
            } catch (Throwable $e) {
                // If scanning fails, fall back to time() below.
            }
        }

        if ($lastModifiedTs <= 0) {
            $lastModifiedTs = time();
        }

        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        // Admin pages are data-heavy and change frequently; avoid stale lists/stats.
        if (str_starts_with($uri, '/admin')) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Vary: Cookie');
            return;
        }

        // Homepage contains random featured books, so do not serve from conditional cache.
        if ($uri === '/' || str_starts_with($uri, '/thu-vien')) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header('Vary: Cookie');
            return;
        }

        // lien quan den cac hanh dong ko bi luu vao bo nh cache
        $sessionState = [
            'user_id' => $_SESSION['user_id'] ?? null,
            'cart' => $_SESSION['cart'] ?? [],
            'messages' => $_SESSION['messages'] ?? null,
            'form' => $_SESSION['form'] ?? null,
        ];
        $sessionFingerprint = sha1(json_encode($sessionState));
        $etag = 'W/"' . sha1($uri . '|' . (string)$lastModifiedTs . '|' . $sessionFingerprint) . '"';
        // no-cache: phải hỏi server trước khi dùng cache
        // private: cache chỉ được lưu ở trình duyệt của người dùng, không được chia sẻ qua proxy
        // must-revalidate: nếu cache đã hết hạn, phải hỏi server trước khi dùng
        header('Cache-Control: private, no-cache, must-revalidate');
        header('Vary: Cookie');
        header('ETag: ' . $etag);
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $lastModifiedTs) . ' GMT');
        $ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
        if ($ifNoneMatch !== '' && trim($ifNoneMatch) === $etag) {
            http_response_code(304);
            exit;
        }
    }
}
