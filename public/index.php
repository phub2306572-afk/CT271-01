<?php

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../app/helpers/session.php';
require_once __DIR__ . '/../app/helpers/http_cache.php';

apply_conditional_cache_headers();

$router = new \Bramus\Router\Router();

// ---- Web routes (Thư viện) ----
$router->get('/', '\\App\\Controllers\\HomeController@index');
$router->get('/thu-vien', '\\App\\Controllers\\HomeController@index');
$router->get('/sach', '\\App\\Controllers\\BooksController@index');
$router->get('/the-loai/([^/]+)/([0-9]+)', '\\App\\Controllers\\BooksController@detail');
$router->post('/the-loai/([^/]+)/([0-9]+)/dang-ky-muon', '\\App\\Controllers\\BooksController@registerBorrow');
$router->get('/the-loai/([^/]+)', '\\App\\Controllers\\BooksController@category');

$router->get('/register', '\\App\\Controllers\\Auth\\RegisterController@create');
$router->post('/register', '\\App\\Controllers\\Auth\\RegisterController@store');
$router->get('/login', '\\App\\Controllers\\Auth\\LoginController@create');
$router->post('/login', '\\App\\Controllers\\Auth\\LoginController@store');
$router->post('/logout', '\\App\\Controllers\\Auth\\LoginController@destroy');

$router->get('/profile', '\\App\\Controllers\\Auth\\ProfileController@edit');
$router->post('/profile', '\\App\\Controllers\\Auth\\ProfileController@update');

$router->get('/lich-su-muon', '\\App\\Controllers\\HistoryController@borrow');
$router->post('/lich-su-muon/([0-9]+)/dang-ky-tra', '\\App\\Controllers\\HistoryController@requestReturn');
$router->get('/lich-su-tra', '\\App\\Controllers\\HistoryController@returnHistory');

// ---- Admin routes ----
$router->get('/admin', '\\App\\Controllers\\Admin\\AdminController@dashboard');
$router->get('/admin/reports', '\\App\\Controllers\\Admin\\AdminController@reports');
$router->get('/admin/settings', '\\App\\Controllers\\Admin\\AdminController@settings');
$router->post('/admin/settings', '\\App\\Controllers\\Admin\\AdminController@settingsUpdate');

$router->get('/admin/authors', '\\App\\Controllers\\Admin\\AdminController@authors');
$router->post('/admin/authors', '\\App\\Controllers\\Admin\\AdminController@authorsStore');
$router->post('/admin/authors/([0-9]+)/delete', '\\App\\Controllers\\Admin\\AdminController@authorsDelete');

$router->get('/admin/books', '\\App\\Controllers\\Admin\\AdminController@books');
$router->post('/admin/books', '\\App\\Controllers\\Admin\\AdminController@booksStore');
$router->post('/admin/books/([0-9]+)/update', '\\App\\Controllers\\Admin\\AdminController@booksUpdate');
$router->post('/admin/books/([0-9]+)/delete', '\\App\\Controllers\\Admin\\AdminController@booksDelete');

$router->get('/admin/categories', '\\App\\Controllers\\Admin\\AdminController@categories');
$router->post('/admin/categories', '\\App\\Controllers\\Admin\\AdminController@categoriesStore');
$router->post('/admin/categories/([0-9]+)/update', '\\App\\Controllers\\Admin\\AdminController@categoriesUpdate');
$router->post('/admin/categories/([0-9]+)/delete', '\\App\\Controllers\\Admin\\AdminController@categoriesDelete');

$router->get('/admin/shelves', '\\App\\Controllers\\Admin\\AdminController@shelves');
$router->post('/admin/shelves', '\\App\\Controllers\\Admin\\AdminController@shelvesStore');
$router->post('/admin/shelves/([0-9]+)/update', '\\App\\Controllers\\Admin\\AdminController@shelvesUpdate');
$router->post('/admin/shelves/([0-9]+)/delete', '\\App\\Controllers\\Admin\\AdminController@shelvesDelete');

// ---- Admin: User management ----
$router->get('/admin/users', '\\App\\Controllers\\Admin\\AdminController@users');
$router->post('/admin/users/([0-9]+)/delete', '\\App\\Controllers\\Admin\\AdminController@usersDelete');
$router->get('/admin/borrows', '\\App\\Controllers\\Admin\\AdminController@borrows');
$router->post('/admin/borrows/([0-9]+)/approve', '\\App\\Controllers\\Admin\\AdminController@borrowsApprove');
$router->post('/admin/borrows/([0-9]+)/reject', '\\App\\Controllers\\Admin\\AdminController@borrowsReject');
$router->post('/admin/borrows/([0-9]+)/return-approve', '\\App\\Controllers\\Admin\\AdminController@borrowsReturnApprove');
$router->post('/admin/borrows/([0-9]+)/return-reject', '\\App\\Controllers\\Admin\\AdminController@borrowsReturnReject');

// ---- API routes: Users (JSON) ----
$router->get('/api/users', '\\App\\Controllers\\Api\\UsersController@index');
$router->post('/api/users', '\\App\\Controllers\\Api\\UsersController@store');

$router->set404('\\App\\Controllers\\Controller@sendNotFound');

$router->run();