<?php

namespace App\Controllers;

use PDO;

class HomeController extends Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        $homeBooks = [];
        $pdo = DB();

        if ($pdo instanceof PDO) {
            try {
                $statement = $pdo->query(
                    'SELECT b.id, b.title, b.author, b.image_url, c.slug AS category_slug, c.name AS category_name
                     FROM books b
                     INNER JOIN categories c ON c.id = b.category_id
                     ORDER BY random()
                     LIMIT 12'
                );

                $rows = $statement ? ($statement->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];

                foreach ($rows as $row) {
                    $image = is_string($row['image_url'] ?? null) ? trim((string) $row['image_url']) : '';
                    $homeBooks[] = [
                        'id' => (int) ($row['id'] ?? 0),
                        'title' => (string) ($row['title'] ?? ''),
                        'author' => (string) ($row['author'] ?? 'Khuyết danh'),
                        'category' => (string) ($row['category_name'] ?? ''),
                        'category_slug' => (string) ($row['category_slug'] ?? ''),
                        'image' => ($image !== '' && str_starts_with($image, '/img/')) ? $image : '/img/books/01.svg',
                        'detail_url' => '/the-loai/' . (string) ($row['category_slug'] ?? '') . '/' . (int) ($row['id'] ?? 0),
                    ];
                }
            } catch (\Throwable $exception) {
                $homeBooks = [];
            }
        }

        $this->sendPage('index', [
            'title' => 'Thư viện',
            'books' => $homeBooks,
            'isLoggedIn' => $this->auth->isUserLoggedIn(),
        ]);
    }
}