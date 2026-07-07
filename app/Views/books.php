<?php $this->layout('layout'); ?>
<?php $this->start('page'); ?>

<?php
	$this->insert('partials/books_grid', [
		'title' => $title ?? 'Tất cả sách',
		'q' => $q ?? '',
		'category' => $category ?? '',
		'books' => $books ?? [],
		'page' => $page ?? 1,
		'perPage' => $perPage ?? 12,
		'total' => $total ?? null,
		'totalPages' => $totalPages ?? 1,
		'basePath' => $basePath ?? '/sach',
	]);
?>

<?php $this->stop(); ?>
