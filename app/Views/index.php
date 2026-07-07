<?php $this->layout('layout'); ?>
<?php $this->start('page'); ?>

<?php
    $books = $books ?? [];
?>

<!-- ===================== HERO SECTION ===================== -->
<section class="hero-section">
    <div class="hero-bg-overlay"></div>
    <div class="container hero-content">
        <div class="row align-items-center g-5">
            <!-- LEFT: Text -->
            <div class="col-12 col-lg-5 hero-text">
                <span class="hero-label">
                    <i class="bi bi-stars me-1"></i>Thư viện số hiện đại
                </span>
                <h1 class="hero-title">Khám phá kho<br><span class="hero-highlight">tri thức</span> vô tận</h1>
                <p class="hero-desc">Hàng nghìn đầu sách phong phú, tìm kiếm dễ dàng, mượn trả tiện lợi. Đồng hành cùng bạn trên hành trình học tập và phát triển.</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="/sach" class="btn btn-hero-primary">
                        <i class="bi bi-collection me-2"></i>Khám phá ngay
                    </a>
                    <a href="#hero-video" class="btn btn-hero-outline">
                        <i class="bi bi-play-circle me-2"></i>Xem giới thiệu
                    </a>
                </div>
                <!-- Stats -->
                <div class="hero-stats mt-5">
                    <div class="hero-stat">
                        <span class="hero-stat-num" data-target="5000">0</span><span>+</span>
                        <div class="hero-stat-label">Đầu sách</div>
                    </div>
                    <div class="hero-stat-divider"></div>
                    <div class="hero-stat">
                        <span class="hero-stat-num" data-target="1200">0</span><span>+</span>
                        <div class="hero-stat-label">Độc giả</div>
                    </div>
                    <div class="hero-stat-divider"></div>
                    <div class="hero-stat">
                        <span class="hero-stat-num" data-target="9">0</span>
                        <div class="hero-stat-label">Thể loại</div>
                    </div>
                </div>
            </div>

            <!-- RIGHT: Video -->
            <div class="col-12 col-lg-7" id="hero-video">
                <div class="hero-video-wrap">
                    <!-- Thumbnail + play overlay -->
                    <div class="hero-video-thumb" id="heroThumb">
                        <img src="https://img.youtube.com/vi/JHMd2V5EBG4/maxresdefault.jpg"
                             alt="Giới thiệu thư viện"
                             class="w-100 h-100 object-fit-cover rounded-4">
                        <button class="hero-play-btn" id="heroPlayBtn" aria-label="Phát video giới thiệu">
                            <i class="bi bi-play-fill"></i>
                        </button>
                        <div class="hero-video-caption">
                            <i class="bi bi-camera-video me-1"></i>Video giới thiệu thư viện
                        </div>
                    </div>
                    <!-- Embedded iframe (hidden until play) -->
                    <div class="hero-iframe-wrap d-none" id="heroIframe">
                        <iframe
                            src=""
                            data-src="https://www.youtube.com/embed/JHMd2V5EBG4?autoplay=1&rel=0"
                            title="Giới thiệu thư viện"
                            allow="autoplay; encrypted-media; picture-in-picture"
                            allowfullscreen
                            class="rounded-4 w-100 h-100 border-0"
                        ></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===================== BOOKS SECTION ===================== -->
<div class="container mt-5">
    <div class="d-flex align-items-center justify-content-between mb-1">
        <h5 class="mb-0 fw-bold">
            <i class="bi bi-fire text-danger me-2"></i>Sách nổi bật
        </h5>
        <a href="/sach" class="btn btn-sm btn-outline-info">Xem tất cả <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
    <hr class="mt-2">
    <div class="row g-3">
        <?php foreach ($books as $book): ?>
            <div class="col-6 col-md-4 col-xl-3">
                <div class="product-card h-100">
                    <div class="ratio ratio-3x4 bg-secondary-subtle rounded-3 overflow-hidden">
                        <img
                            src="<?= $this->e($book['image'] ?? '/img/books/01.svg') ?>"
                            alt="<?= $this->e($book['title'] ?? 'Bìa sách') ?>"
                            class="w-100 h-100 object-fit-cover"
                            loading="lazy"
                        >
                    </div>
                    <h6 class="mt-2 mb-1 fw-semibold"><?= $this->e($book['title']) ?></h6>
                    <div class="text-secondary small mb-1"><?= $this->e($book['author']) ?></div>
                    <div class="small mb-2">
                        <span class="badge text-bg-info"><?= $this->e($book['category'] ?? '') ?></span>
                    </div>
                    <div class="d-grid">
                        <a href="<?= $this->e((string) ($book['detail_url'] ?? '#')) ?>" class="btn btn-cart">
                                        <i class="bi bi-book"></i> Xem sách
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
// Play video
document.addEventListener('DOMContentLoaded', function () {
    var playBtn = document.getElementById('heroPlayBtn');
    var thumb   = document.getElementById('heroThumb');
    var iframe  = document.getElementById('heroIframe');
    if (playBtn) {
        playBtn.addEventListener('click', function () {
            var el = iframe.querySelector('iframe');
            el.src = el.dataset.src;
            thumb.classList.add('d-none');
            iframe.classList.remove('d-none');
        });
    }

    // Counter animation
    var counters = document.querySelectorAll('.hero-stat-num');
    var started  = false;
    function runCounters() {
        counters.forEach(function (el) {
            var target = parseInt(el.dataset.target, 10);
            var duration = 1600;
            var step = Math.ceil(target / (duration / 16));
            var current = 0;
            var timer = setInterval(function () {
                current += step;
                if (current >= target) { current = target; clearInterval(timer); }
                el.textContent = current.toLocaleString('vi-VN');
            }, 16);
        });
    }
    var heroSection = document.querySelector('.hero-section');
    if (heroSection && 'IntersectionObserver' in window) {
        var obs = new IntersectionObserver(function (entries) {
            if (entries[0].isIntersecting && !started) {
                started = true;
                runCounters();
            }
        }, { threshold: 0.3 });
        obs.observe(heroSection);
    } else {
        runCounters();
    }
});
</script>

<?php $this->stop(); ?>
