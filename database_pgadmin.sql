-- PostgreSQL database setup for ct271
-- Run this file in pgAdmin 4 Query Tool.

BEGIN;

CREATE EXTENSION IF NOT EXISTS pgcrypto;

CREATE TABLE IF NOT EXISTS users (
    id BIGSERIAL PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL DEFAULT '',
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NOT NULL DEFAULT '';

CREATE TABLE IF NOT EXISTS categories (
    id BIGSERIAL PRIMARY KEY,
    slug VARCHAR(100) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    isbn_prefix VARCHAR(10) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE IF NOT EXISTS shelves (
    id BIGSERIAL PRIMARY KEY,
    category_id BIGINT NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
    code VARCHAR(50) NOT NULL,
    name VARCHAR(255) NOT NULL,
    area VARCHAR(100) NOT NULL DEFAULT 'Khu chung',
    note TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT uq_shelves_category_code UNIQUE (category_id, code)
);

ALTER TABLE categories
    ADD COLUMN IF NOT EXISTS isbn_prefix VARCHAR(10) NOT NULL DEFAULT '';

CREATE UNIQUE INDEX IF NOT EXISTS ux_categories_slug ON categories(slug);
CREATE UNIQUE INDEX IF NOT EXISTS ux_shelves_category_code ON shelves(category_id, code);

CREATE TABLE IF NOT EXISTS books (
    id BIGSERIAL PRIMARY KEY,
    category_id BIGINT NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    isbn VARCHAR(32) NOT NULL UNIQUE,
    image_url TEXT,
    publisher VARCHAR(255) NOT NULL DEFAULT 'Chưa cập nhật',
    published_year INTEGER,
    pages INTEGER,
    supplier VARCHAR(255) NOT NULL DEFAULT 'Chưa cập nhật',
    description TEXT,
    weight_gram INTEGER,
    size VARCHAR(100),
    format VARCHAR(100),
    stock INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE UNIQUE INDEX IF NOT EXISTS ux_users_email ON users(email);
CREATE UNIQUE INDEX IF NOT EXISTS ux_books_isbn ON books(isbn);

CREATE INDEX IF NOT EXISTS idx_books_category_id ON books(category_id);
CREATE INDEX IF NOT EXISTS idx_books_title ON books(title);
CREATE INDEX IF NOT EXISTS idx_books_author ON books(author);
CREATE UNIQUE INDEX IF NOT EXISTS ux_books_isbn ON books(isbn);

ALTER TABLE books ADD COLUMN IF NOT EXISTS shelf_id BIGINT REFERENCES shelves(id) ON DELETE SET NULL;
CREATE INDEX IF NOT EXISTS idx_books_shelf_id ON books(shelf_id);

CREATE TABLE IF NOT EXISTS authors (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    bio TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE UNIQUE INDEX IF NOT EXISTS ux_authors_name ON authors(name);

CREATE TABLE IF NOT EXISTS borrow_requests (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    book_id BIGINT NOT NULL REFERENCES books(id) ON DELETE RESTRICT,
    status VARCHAR(20) NOT NULL DEFAULT 'pending',
    request_note TEXT,
    admin_note TEXT,
    approved_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
    due_at TIMESTAMPTZ,
    return_note TEXT,
    return_admin_note TEXT,
    return_requested_at TIMESTAMPTZ,
    returned_at TIMESTAMPTZ,
    returned_by BIGINT REFERENCES users(id) ON DELETE SET NULL,
    requested_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    reviewed_at TIMESTAMPTZ,
    approved_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT chk_borrow_requests_status CHECK (status IN ('pending', 'approved', 'rejected'))
);

CREATE INDEX IF NOT EXISTS idx_borrow_requests_user_id ON borrow_requests(user_id);
CREATE INDEX IF NOT EXISTS idx_borrow_requests_book_id ON borrow_requests(book_id);
CREATE INDEX IF NOT EXISTS idx_borrow_requests_status ON borrow_requests(status);
CREATE INDEX IF NOT EXISTS idx_borrow_requests_requested_at ON borrow_requests(requested_at DESC);
CREATE INDEX IF NOT EXISTS idx_borrow_requests_due_at ON borrow_requests(due_at);
CREATE INDEX IF NOT EXISTS idx_borrow_requests_return_requested_at ON borrow_requests(return_requested_at DESC);

ALTER TABLE borrow_requests ADD COLUMN IF NOT EXISTS due_at TIMESTAMPTZ;
ALTER TABLE borrow_requests ADD COLUMN IF NOT EXISTS return_note TEXT;
ALTER TABLE borrow_requests ADD COLUMN IF NOT EXISTS return_admin_note TEXT;
ALTER TABLE borrow_requests ADD COLUMN IF NOT EXISTS return_requested_at TIMESTAMPTZ;
ALTER TABLE borrow_requests ADD COLUMN IF NOT EXISTS returned_at TIMESTAMPTZ;
ALTER TABLE borrow_requests ADD COLUMN IF NOT EXISTS returned_by BIGINT REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS notifications (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(20) NOT NULL DEFAULT 'info',
    link_url VARCHAR(500),
    is_read BOOLEAN NOT NULL DEFAULT false,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    CONSTRAINT chk_notifications_type CHECK (type IN ('info', 'success', 'warning', 'danger'))
);

CREATE INDEX IF NOT EXISTS idx_notifications_user_id ON notifications(user_id);
CREATE INDEX IF NOT EXISTS idx_notifications_unread ON notifications(user_id, is_read);
CREATE INDEX IF NOT EXISTS idx_notifications_created_at ON notifications(created_at DESC);

CREATE TABLE IF NOT EXISTS system_settings (
    key VARCHAR(100) PRIMARY KEY,
    value TEXT NOT NULL,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- Clean reseed block: run full script to avoid partial old data.
TRUNCATE TABLE borrow_requests RESTART IDENTITY CASCADE;
TRUNCATE TABLE notifications RESTART IDENTITY CASCADE;
TRUNCATE TABLE books RESTART IDENTITY CASCADE;
TRUNCATE TABLE shelves RESTART IDENTITY CASCADE;
TRUNCATE TABLE categories RESTART IDENTITY CASCADE;
TRUNCATE TABLE system_settings;

INSERT INTO system_settings (key, value, updated_at)
VALUES
    ('borrow_days', '7', now()),
    ('late_fee_per_day', '0', now())
ON CONFLICT (key) DO UPDATE
SET value = EXCLUDED.value,
    updated_at = now();

INSERT INTO categories (slug, name, isbn_prefix)
VALUES
    ('khoa-hoc', 'Khoa học', '891'),
    ('truyen-ngan', 'Truyện ngắn', '892'),
    ('van-hoc', 'Văn học', '893'),
    ('tieu-thuyet', 'Tiểu thuyết', '894'),
    ('kinh-di', 'Kinh dị', '895'),
    ('tinh-cam', 'Tình cảm', '896'),
    ('tam-ly', 'Tâm lý', '897'),
    ('hu-cau', 'Hư cấu', '898'),
    ('lich-su', 'Lịch sử', '899')
ON CONFLICT (slug) DO UPDATE
SET name = EXCLUDED.name,
    isbn_prefix = EXCLUDED.isbn_prefix;

WITH category_letters AS (
    SELECT c.id,
           c.slug,
           x.letter
    FROM categories c
    JOIN (
        VALUES
            ('van-hoc', 'A'),
            ('tieu-thuyet', 'B'),
            ('truyen-ngan', 'C'),
            ('khoa-hoc', 'D'),
            ('kinh-di', 'E'),
            ('tinh-cam', 'F'),
            ('tam-ly', 'G'),
            ('hu-cau', 'H'),
            ('lich-su', 'I')
    ) AS x(slug, letter) ON x.slug = c.slug
),
shelf_slots AS (
    SELECT slot,
           lpad(slot::text, 3, '0') AS slot_text
    FROM generate_series(1, 9) AS slot
    ORDER BY slot ASC
)
INSERT INTO shelves (category_id, code, name, area, note)
SELECT c.id,
    s.slot_text AS code,
    c.letter || s.slot::text AS name,
    'Khu ' || c.letter AS area,
       'Kệ mặc định theo thể loại' AS note
FROM category_letters c
CROSS JOIN shelf_slots s
ORDER BY c.id ASC, s.slot ASC
ON CONFLICT (category_id, code) DO UPDATE
SET name = EXCLUDED.name,
    note = EXCLUDED.note;

INSERT INTO users (email, name, phone, password)
VALUES ('admin@ct271.local', 'Admin', '0912345678', crypt('123456', gen_salt('bf')))
ON CONFLICT (email) DO UPDATE
SET name = EXCLUDED.name,
    phone = EXCLUDED.phone,
    password = EXCLUDED.password;

INSERT INTO books (
    category_id,
    title,
    author,
    isbn,
    image_url,
    publisher,
    published_year,
    pages,
    supplier,
    description,
    weight_gram,
    size,
    format,
    stock
)
SELECT c.id, b.title, b.author, b.isbn, b.image_url, b.publisher, b.published_year, b.pages, b.supplier, b.description, b.weight_gram, b.size, b.format, b.stock
FROM (
    VALUES
		('van-hoc', 'Hai Số Phận', 'Jeffrey Archer', '893000000001', '/img/van-hoc/1.jpg', 'Nhà Xuất Bản Văn Học', 2021, 256, 'Nhà sách', 'Tiểu thuyết kinh điển về số phận của hai người đàn ông.', 320, '14 x 20.5 cm', 'Bìa mềm', 10),
		('van-hoc', 'Tự Lập Tuổi 20', 'Cao Phi Hải', '893000000002', '/img/van-hoc/2.jpg', 'Nhà Xuất Bản Tổng Hợp TP.HCM', 2020, 320, 'First News', 'Bí kíp tuyệt mật làm chủ cuộc sống, làm thế nào để tự lập thành công ở tuổi 20.', 380, '13 x 20.5 cm', 'Bìa mềm', 8),
		('van-hoc', 'Đắc Nhân Tâm', 'Dale Carnegie', '893000000003', '/img/van-hoc/3.jpg', 'Nhà Xuất Bản Kim Đông', 2022, 280, 'Kim Dong', 'Tác phẩm kinh điển về giao tiếp và ứng xử, giúp bạn đi đến thành công.', 340, '14 x 20 cm', 'Bìa mềm', 6),
		('van-hoc', 'Văn Học Thiếu Nhi Việt Nam Đầu Thế Kỷ 21', 'Khuyết danh', '893000000004', '/img/van-hoc/4.jpg', 'Nhà Xuất Bản Văn Học', 2019, 180, 'Nhà sách', 'Những dấu ấn gợi mở trong góc nhìn về thế giới trẻ thơ.', 230, '13 x 19 cm', 'Bìa mềm', 7),
		('van-hoc', 'Chí Phèo', 'Nam Cao', '893000000005', '/img/van-hoc/5.jpg', 'Nhà Xuất Bản Tre', 2023, 392, 'Nhà sách', 'Tác phẩm hiện thực tiêu biểu của Nam Cao.', 500, '24 x 15 x 1.9 cm', 'Bìa mềm', 9),
		('van-hoc', 'Tôi Thấy Hoa Vàng Trên Cỏ Xanh', 'Nguyễn Nhật Ánh', '893000000006', '/img/van-hoc/6.jpg', 'Nhà Xuất Bản Văn Học', 2020, 240, 'Tiki Trading', 'Câu chuyện tuổi thơ đầy cảm xúc.', 300, '13 x 20 cm', 'Bìa mềm', 5),
		('van-hoc', 'Tắt Đèn', 'Ngô Tất Tố', '893000000007', '/img/van-hoc/7.jpg', 'Nhà Xuất Bản Hội Nhà Văn', 2021, 216, 'Phương Nam', 'Tiểu thuyết hiện thực nổi bật về người nông dân.', 280, '13 x 20 cm', 'Bìa mềm', 4),
		('van-hoc', 'Chiếc Lá Cuối Cùng', 'O. Henry', '893000000008', '/img/van-hoc/8.jpg', 'Nhà Xuất Bản Giáo Dục Việt Nam', 2022, 260, 'FAHASA', 'Tuyển truyện ngắn đề cao lòng nhân ái và niềm tin.', 320, '14 x 20.5 cm', 'Bìa mềm', 6),

        ('tieu-thuyet', 'Hai Số Phận', 'Jeffrey Archer', '894000000001', '/img/tieu-thuyet/1.jpg', 'Nhà Xuất Bản Văn Học', 2020, 480, 'Nhà sách', 'Tiểu thuyết nổi tiếng của Jeffrey Archer.', 520, '14 x 20.5 cm', 'Bìa mềm', 8),
        ('tieu-thuyet', 'Anna Karenina', 'Leo Tolstoy', '894000000002', '/img/tieu-thuyet/2.jpg', 'Nhà Xuất Bản Văn Học', 2019, 960, 'Nhà sách', 'Kiệt tác tiểu thuyết Nga cổ điển.', 900, '16 x 24 cm', 'Bìa mềm', 6),
        ('tieu-thuyet', 'Ông Già Và Biển Cả', 'Ernest Hemingway', '894000000003', '/img/tieu-thuyet/3.jpg', 'Nhà Xuất Bản Văn Học', 2021, 144, 'Nhà sách', 'Tác phẩm kinh điển về ý chí, nghị lực và sự tồn tại của con người.', 220, '13 x 20 cm', 'Bìa mềm', 7),
        ('tieu-thuyet', 'Nhà Giả Kim', 'Paulo Coelho', '894000000004', '/img/tieu-thuyet/4.jpg', 'Nhà Xuất Bản Văn Học', 2022, 228, 'Nhà sách', 'Tiểu thuyết truyền cảm hứng nổi tiếng về hành trình theo đuổi ước mơ.', 300, '13 x 20 cm', 'Bìa mềm', 10),
        ('tieu-thuyet', 'Hồ Điệp Và Kình Ngư', 'Tuế Kiến', '894000000005', '/img/tieu-thuyet/5.jpg', 'Nhà Xuất Bản Văn Học', 2023, 420, 'Nhà sách', 'Tiểu thuyết ngôn tình hiện đại với nhiều cung bậc cảm xúc.', 450, '14 x 20.5 cm', 'Bìa mềm', 5),
        ('tieu-thuyet', 'Hai Vạn Dặm Dưới Biển', 'Jules Verne', '894000000006', '/img/tieu-thuyet/6.jpg', 'Nhà Xuất Bản Văn Học', 2020, 560, 'Nhà sách', 'Tác phẩm phiêu lưu khoa học viễn tưởng kinh điển của Jules Verne.', 520, '14 x 20.5 cm', 'Bìa mềm', 7),
        ('tieu-thuyet', 'Lũ Trẻ Đường Tàu', 'Edith Nesbit', '894000000007', '/img/tieu-thuyet/7.jpg', 'Nhà Xuất Bản Văn Học', 2021, 304, 'Nhà sách', 'Câu chuyện thiếu nhi đầy tình người và tinh thần phiêu lưu.', 360, '14 x 20.5 cm', 'Bìa mềm', 4),
        ('tieu-thuyet', 'Tôi Thấy Hoa Vàng Trên Cỏ Xanh', 'Nguyễn Nhật Ánh', '894000000008', '/img/tieu-thuyet/8.jpg', 'Nhà Xuất Bản Trẻ', 2023, 392, 'Nhà sách', 'Tác phẩm nổi tiếng viết về tuổi thơ Việt Nam với nhiều cảm xúc đẹp.', 500, '24 x 15 x 1.9 cm', 'Bìa mềm', 9),
        
        ('tinh-cam', 'Cold Hearted', 'Leia Stone, Julie Hall', '896000000001', '/img/tinh-cam/1.jpg', 'Nhà Xuất Bản Tre', 2022, 420, 'Nhà sách', 'Truyện tình cảm hiện đại.', 480, '14 x 20.5 cm', 'Bìa mềm', 6),
        ('tinh-cam', 'Dungeons and Drama', 'Kristy Boyce', '896000000002', '/img/tinh-cam/2.jpg', 'Nhà Xuất Bản Tre', 2023, 384, 'Nhà sách', 'Tiểu thuyết lãng mạn đương đại.', 450, '14 x 20.5 cm', 'Bìa mềm', 5),
        ('tinh-cam', 'King of Greed', 'Ana Huang', '896000000003', '/img/tinh-cam/3.jpg', 'Nhà Xuất Bản Tre', 2021, 352, 'Nhà sách', 'Tác phẩm tình cảm giả tưởng nổi bật.', 430, '14 x 20.5 cm', 'Bìa mềm', 7),
        ('tinh-cam', 'My Dark Romeo', 'Parker S. Huntington, L.J. Shen', '896000000004', '/img/tinh-cam/4.jpg', 'Nhà Xuất Bản Tre', 2020, 336, 'Nhà sách', 'Tình cảm kết hợp yếu tố fantasy.', 410, '14 x 20.5 cm', 'Bìa mềm', 4),
        ('tinh-cam', 'Powerless', 'Elsie Silver', '896000000005', '/img/tinh-cam/5.jpg', 'Nhà Xuất Bản Văn Học', 2019, 368, 'Nhà sách', 'Tiểu thuyết tình cảm cổ điển.', 390, '14 x 20 cm', 'Bìa mềm', 8),
        ('tinh-cam', 'Shatter Me', 'Tahereh Mafi', '896000000006', '/img/tinh-cam/6.jpg', 'Nhà Xuất Bản Tre', 2023, 400, 'Nhà sách', 'Tiểu thuyết tình cảm pha trường.', 460, '14 x 20.5 cm', 'Bìa mềm', 6),
        ('tinh-cam', 'The Survivor Wants to Die at the End', 'Adam Silvera', '896000000007', '/img/tinh-cam/7.jpg', 'Nhất Xuất Bản Tre', 2024, 448, 'Nhà sách', 'Tình cảm và phiêu lưu.', 470, '14 x 20.5 cm', 'Bìa mềm', 5),
        ('tinh-cam', 'Wooing the Witch Queen', 'Stephanie Burgis', '896000000008', '/img/tinh-cam/8.jpg', 'Nhà Xuất Bản Tre', 2022, 384, 'Nhà sách', 'Câu chuyện cảm động về tình cảm và tồn tại.', 440, '14 x 20.5 cm', 'Bìa mềm', 4),

        ('tam-ly', 'Rồng Đỏ', 'Thomas Harris', '897000000001', '/img/tam-ly/1.jpg', 'Nhà Xuất Bản Văn Học', 2020, 512, 'Nhà sách', 'Tâm lý tội phạm và trinh thám gây căng thẳng.', 540, '14 x 20.5 cm', 'Bìa mềm', 7),
        ('tam-ly', 'Thế Giới Bên Trong Cái Ác', 'Đậm Bích', '897000000002', '/img/tam-ly/2.jpg', 'Nhà Xuất Bản Tre', 2021, 288, 'Nhà sách', 'Khám phá góc tối trong tâm trí tội phạm.', 360, '14 x 20 cm', 'Bìa mềm', 6),
        ('tam-ly', 'Tâm Lý Học Tội Phạm', 'Lê Tâm Sung', '897000000003', '/img/tam-ly/3.jpg', 'Nhà Xuất Bản Tre', 2022, 304, 'Nhà sách', 'Phác họa chân dung kẻ phạm tội.', 370, '14 x 20.5 cm', 'Bìa mềm', 6),
        ('tam-ly', 'Ân Mang A.B.C', 'Agatha Christie', '897000000004', '/img/tam-ly/4.jpg', 'Nhà Xuất Bản Văn Học', 2019, 256, 'Nhà sách', 'Trinh thám tâm lý kinh điển.', 320, '13 x 20 cm', 'Bìa mềm', 8),
        ('tam-ly', 'Mãi Không Nhắm Mắt', 'Hải Nham', '897000000005', '/img/tam-ly/5.jpg', 'Nhà Xuất Bản Tre', 2020, 240, 'Nhà sách', 'Phân tích động cơ tội phạm.', 300, '13 x 20 cm', 'Bìa mềm', 5),
        ('tam-ly', 'Thái Nhân Cách Phía Sau Tội Ác', 'James Fallon', '897000000006', '/img/tam-ly/6.jpg', 'Nhà Xuất Bản Tre', 2023, 320, 'Nhà sách', 'Tác phẩm có yếu tố tâm lý kinh dị.', 380, '14 x 20.5 cm', 'Bìa mềm', 5),
        ('tam-ly', 'Vì Sao Con Người Phạm Tội', 'Phan Tích', '897000000007', '/img/tam-ly/7.jpg', 'Nhà Xuất Bản Tre', 2021, 280, 'Nhà sách', 'Tiểu thuyết tâm lý hiện đại.', 340, '14 x 20 cm', 'Bìa mềm', 4),
        ('tam-ly', 'Đề Thi Đẫm Máu', 'Lôi Mễ', '897000000008', '/img/tam-ly/8.jpg', 'Nhà Xuất Bản Tre', 2022, 300, 'Nhà sách', 'Nói về tâm lý tội phạm.', 350, '14 x 20 cm', 'Bìa mềm', 4),

        ('hu-cau', 'Kẻ Ngoài Cuộc', 'Albert Camus', '898000000001', '/img/hu-cau/1.jpg', 'Nhà Xuất Bản Văn Học', 2018, 224, 'Nhà sách', 'Tiểu thuyết hư cấu nổi tiếng.', 300, '13 x 20 cm', 'Bìa mềm', 6),
        ('hu-cau', 'Tam Thế 2: Khu Rừng Đen Tối', 'Lưu Cừu Từ', '898000000002', '/img/hu-cau/2.jpg', 'Nhà Xuất Bản Tre', 2021, 512, 'Nhà sách', 'Khoa học viễn tưởng và triết học.', 560, '14 x 20.5 cm', 'Bìa mềm', 5),
        ('hu-cau', 'Kiêu Hạnh Và Định Kiến', 'Jane Austen', '898000000003', '/img/hu-cau/3.jpg', 'Nhà Xuất Bản Tre', 2020, 432, 'Nhà sách', 'Kiệt tác fantasy được yêu thích toàn cầu.', 500, '14 x 20.5 cm', 'Bìa mềm', 12),
        ('hu-cau', 'Kim Các Tự', 'Mishima Yukio', '898000000004', '/img/hu-cau/4.jpg', 'Nhà Xuất Bản Tre', 2022, 384, 'Nhà sách', 'Tác phẩm hư cấu đầy xúc động.', 430, '14 x 20.5 cm', 'Bìa mềm', 5),
        ('hu-cau', 'Tay Người Lạnh Giá', 'Han Kang', '898000000005', '/img/hu-cau/5.jpg', 'Nhà Xuất Bản Văn Học', 2019, 280, 'Nhà sách', 'Tác phẩm hư cấu nổi tiếng.', 330, '13 x 20 cm', 'Bìa mềm', 4),
        ('hu-cau', 'Tiếng Núi', 'Kawabata Yasunari', '898000000006', '/img/hu-cau/6.jpg', 'Nhà Xuất Bản Văn Học', 2021, 520, 'Nhà sách', 'Tác phẩm kinh điển về nhân đạo.', 540, '14 x 20.5 cm', 'Bìa mềm', 5),
        ('hu-cau', 'Túp Lều Bác Tom', 'Harriet Beecher Stowe', '898000000007', '/img/hu-cau/7.jpg', 'Nhà Xuất Bản Văn Học', 2020, 264, 'Nhà sách', 'Tác phẩm hư cấu đầy tính tế.', 310, '13 x 20 cm', 'Bìa mềm', 4),
        ('hu-cau', 'Và Rồi Núi Vọng', 'Khaled Hosseini', '898000000008', '/img/hu-cau/8.jpg', 'Nhà Xuất Bản Tre', 2022, 384, 'Nhà sách', 'Tác phẩm hư cấu đầy xúc động.', 430, '14 x 20.5 cm', 'Bìa mềm', 5),

        ('lich-su', 'Cờ Lau Dựng Nước', 'Ngô Văn Phú', '899000000001', '/img/lich-su/1.jpg', 'Nhà Xuất Bản Kim Đông', 2020, 192, 'Nhà sách', 'Tác phẩm lịch sử Việt Nam cho tuổi trẻ.', 240, '13 x 20 cm', 'Bìa mềm', 7),
        ('lich-su', 'Giọt Máu Sau Cùng', 'Phan Trần Chúc', '899000000002', '/img/lich-su/2.jpg', 'Nhà Xuất Bản Văn Học', 2018, 640, 'Nhà sách', 'Sách tổng quát lịch sử Việt Nam.', 760, '16 x 24 cm', 'Bìa mềm', 9),
        ('lich-su', 'Huế Triều Nguyễn Một Cái Nhìn', 'Trần Đức Anh Sơn', '899000000003', '/img/lich-su/3.jpg', 'Nhà Xuất Bản Kim Đông', 2019, 304, 'Nhà sách', 'Nói về triều đại Tây Sơn.', 360, '14 x 20 cm', 'Bìa mềm', 6),
        ('lich-su', 'Nhà Tây Sơn', 'Quách Tấn, Quách Giao', '899000000004', '/img/lich-su/4.jpg', 'Nhà Xuất Bản Tre', 2021, 280, 'Nhà sách', 'Tổng hợp tư liệu lịch sử Việt Nam.', 330, '14 x 20.5 cm', 'Bìa mềm', 4),
        ('lich-su', 'Thương Học Phương Châm', 'Ôn Như Lương Văn Can', '899000000005', '/img/lich-su/5.jpg', 'Nhà Xuất Bản Tre', 2023, 220, 'Nhà sách', 'Sách lịch sử phổ thông.', 260, '13 x 20 cm', 'Bìa mềm', 5),
        ('lich-su', 'Việt Nam Sử Lược', 'Trần Trọng Kim', '899000000006', '/img/lich-su/6.jpg', 'Nhà Xuất Bản Tre', 2022, 260, 'Nhà sách', 'Tác phẩm về lịch sử dân tộc.', 300, '13 x 20 cm', 'Bìa mềm', 5),
        ('lich-su', 'Đường Về Tổ Quốc', 'Đỗ Hoàng Linh', '899000000007', '/img/lich-su/7.jpg', 'Nhà Xuất Bản Tre', 2020, 240, 'Nhà sách', 'Tác phẩm lịch sử thông dụng.', 280, '13 x 20 cm', 'Bìa mềm', 4),
        ('lich-su', 'Đại Nam Dật Sự', 'Ứng Hòe Nguyễn Văn Tố', '899000000008', '/img/lich-su/8.jpg', 'Nhà Xuất Bản Tre', 2021, 300, 'Nhà sách', 'Tài liệu nghiên cứu lịch sử.', 340, '14 x 20 cm', 'Bìa mềm', 4),

        ('khoa-hoc', 'Bí Ẩn Mãi Mãi Là Bí Ẩn - Tập 4', 'Nhiều tác giả', '891000000001', '/img/khoa-hoc/1.jpg', 'Nhà Xuất Bản Tre', 2021, 312, 'Nhà sách', 'Kiến thức vật lý vũ trụ phổ thông.', 360, '14 x 20.5 cm', 'Bìa mềm', 5),
        ('khoa-hoc', 'Bảy Tầng Kết Nối Vũ Trụ Tâm Linh', 'Yamile Yemoonyah', '891000000002', '/img/khoa-hoc/2.jpg', 'Nhà Xuất Bản Tre', 2020, 336, 'Nhà sách', 'Khoa học hành vi và tâm lý học.', 380, '14 x 20 cm', 'Bìa mềm', 6),
        ('khoa-hoc', 'Mật Ngữ Tinh Thể', 'Judy Hall', '891000000003', '/img/khoa-hoc/3.jpg', 'Nhà Xuất Bản Tre', 2022, 304, 'Nhà sách', 'Góc nhìn tương lai công nghệ.', 350, '14 x 20 cm', 'Bìa mềm', 5),
        ('khoa-hoc', 'Nguồn Gốc Cảm Xúc', 'Lisa Feldman Barrett', '891000000004', '/img/khoa-hoc/4.jpg', 'Nhà Xuất Bản Tre', 2019, 256, 'Nhà sách', 'Lịch sử ngắn gọn về thời gian và vũ trụ.', 320, '13 x 20 cm', 'Bìa mềm', 8),
        ('khoa-hoc', 'Framers - Nhân Loại Đối Đầu Nhân Tạo', 'Kenneth Cukier, Viktor Mayer-Schönberger, Francis de Véricourt', '891000000005', '/img/khoa-hoc/5.jpg', 'Nhà Xuất Bản Tre', 2023, 240, 'Nhà sách', 'Sách khoa học phổ thông.', 290, '13 x 20 cm', 'Bìa mềm', 4),
        ('khoa-hoc', 'Những Bí Ẩn Của Tay Phải Và Tay Trái', 'Chris McManus', '891000000006', '/img/khoa-hoc/6.jpg', 'Nhà Xuất Bản Tre', 2021, 280, 'Nhà sách', 'Khoa học về vũ trụ và hành tinh.', 330, '13 x 20 cm', 'Bìa mềm', 4),
        ('khoa-hoc', 'Tarot 78 Độ Minh Triết', 'Rachel Pollack', '891000000007', '/img/khoa-hoc/7.jpg', 'Nhà Xuất Bản Tre', 2022, 300, 'Nhà sách', 'Nói về công nghệ số.', 340, '14 x 20 cm', 'Bìa mềm', 5),
        ('khoa-hoc', 'Thuyết Tiến Hóa Công Nghệ Số', 'Tom Goodwin', '891000000008', '/img/khoa-hoc/8.jpg', 'Nhà Xuất Bản Tre', 2020, 320, 'Nhà sách', 'Sách khoa học cơ bản.', 360, '14 x 20 cm', 'Bìa mềm', 4),

        ('truyen-ngan', 'Hương Quê', 'Sơn Nam', '892000000001', '/img/truyen-ngan/1.jpg', 'Nhà Xuất Bản Kim Đông', 2021, 240, 'Nhà sách', 'Tuyển tập truyện ngắn đậm chất Nam Bộ.', 280, '13 x 20 cm', 'Bìa mềm', 7),
        ('truyen-ngan', 'Hội Hè', 'Tô Hoài', '892000000002', '/img/truyen-ngan/2.jpg', 'Nhà Xuất Bản Kim Đông', 2019, 220, 'Nhà sách', 'Truyện ngắn hoài niệm và đời sống.', 260, '13 x 20 cm', 'Bìa mềm', 6),
        ('truyen-ngan', 'Luật Hấp Dẫn Của Nụ Cười', 'Lê Đỗ Quỳnh Hương', '892000000003', '/img/truyen-ngan/3.jpg', 'Nhà Xuất Bản Tre', 2020, 200, 'Nhà sách', 'Truyện ngắn tinh tế và sâu lắng.', 240, '13 x 20 cm', 'Bìa mềm', 5),
        ('truyen-ngan', 'Mưa Ngang', 'Trung Sỹ', '892000000004', '/img/truyen-ngan/4.jpg', 'Nhà Xuất Bản Tre', 2022, 210, 'Nhà sách', 'Truyện ngắn hiện đại với góc nhìn mới.', 250, '13 x 20 cm', 'Bìa mềm', 4),
        ('truyen-ngan', 'Mưa Thu Nhớ Tằm', 'Bình Nguyên Lộc', '892000000005', '/img/truyen-ngan/5.jpg', 'Nhà Xuất Bản Văn Học', 2018, 232, 'Nhà sách', 'Tuyên truyện ngắn nghệ thuật.', 270, '13 x 20 cm', 'Bìa mềm', 5),
        ('truyen-ngan', 'Sewol', 'Bang Hyun Suk', '892000000006', '/img/truyen-ngan/6.jpg', 'Nhà Xuất Bản Tre', 2021, 208, 'Nhà sách', 'Truyện ngắn về đời sống làng quê.', 250, '13 x 20 cm', 'Bìa mềm', 4),
        ('truyen-ngan', 'Xóm Giá Tỵ', 'Nguyễn Minh Hải', '892000000007', '/img/truyen-ngan/7.jpg', 'Nhà Xuất Bản Tre', 2023, 216, 'Nhà sách', 'Truyện ngắn hiện đại.', 255, '13 x 20 cm', 'Bìa mềm', 4),
        ('truyen-ngan', 'Zero', 'Phạm Thị Bích Thủy', '892000000008', '/img/truyen-ngan/8.jpg', 'Nhà Xuất Bản Tre', 2022, 224, 'Nhà sách', 'Truyện ngắn đầy xúc động.', 260, '13 x 20 cm', 'Bìa mềm', 4),

        ('kinh-di', 'Cuộc Gọi Từ Cối Âm', 'Khuyết danh', '895000000001', '/img/kinh-di/1.jpg', 'Nhà Xuất Bản Tre', 2021, 240, 'Nhà sách', 'Không khí kinh dị và bí ẩn.', 300, '13 x 20 cm', 'Bìa mềm', 5),
        ('kinh-di', 'Căn Phòng Của Rau Xanh', 'Khuyết danh', '895000000002', '/img/kinh-di/2.jpg', 'Nhà Xuất Bản Tre', 2020, 228, 'Nhà sách', 'Truyện kinh dị với nhiều nút thắt.', 290, '13 x 20 cm', 'Bìa mềm', 5),
        ('kinh-di', 'Để Mặt Quỷ', 'Khuyết danh', '895000000003', '/img/kinh-di/3.jpg', 'Nhà Xuất Bản Tre', 2022, 232, 'Nhà sách', 'Kinh dị học đường đầy ám ảnh.', 295, '13 x 20 cm', 'Bìa mềm', 6),
        ('kinh-di', 'Gương Kia Ngủ Ở Trên Tường', 'Khuyết danh', '895000000004', '/img/kinh-di/4.jpg', 'Nhà Xuất Bản Tre', 2021, 236, 'Nhà sách', 'Câu chuyện kinh dị cổ điển.', 300, '13 x 20 cm', 'Bìa mềm', 5),
        ('kinh-di', 'Oán Hồn Người Cá', 'Khuyết danh', '895000000005', '/img/kinh-di/5.jpg', 'Nhà Xuất Bản Tre', 2023, 244, 'Nhà sách', 'Truyện kinh dị có yếu tố biển.', 305, '13 x 20 cm', 'Bìa mềm', 4),
        ('kinh-di', 'Quỷ Tiết', 'Hồng Nương Tứ', '895000000006', '/img/kinh-di/6.jpg', 'Nhà Xuất Bản Tre', 2020, 250, 'Nhà sách', 'Một tác phẩm kinh dị nổi bật.', 310, '13 x 20 cm', 'Bìa mềm', 5),
        ('kinh-di', 'Sĩ Số Lớp Vàng 0', 'Emma Hạ My', '895000000007', '/img/kinh-di/7.jpg', 'Nhà Xuất Bản Tre', 2021, 248, 'Nhà sách', 'Kinh dị học đường đầy ám ảnh.', 308, '13 x 20 cm', 'Bìa mềm', 6),
        ('kinh-di', 'Vong Hồn', 'Trương Lê', '895000000008', '/img/kinh-di/8.jpg', 'Nhà Xuất Bản Tre', 2022, 240, 'Nhà sách', 'Truyện ngắn kinh dị nhưm màu tâm linh.', 300, '13 x 20 cm', 'Bìa mềm', 5)
) AS b(slug, title, author, isbn, image_url, publisher, published_year, pages, supplier, description, weight_gram, size, format, stock)
JOIN categories c ON c.slug = b.slug
ON CONFLICT (isbn) DO NOTHING;

INSERT INTO authors (name, bio)
SELECT DISTINCT b.author, NULL
FROM books b
WHERE trim(b.author) <> ''
ON CONFLICT (name) DO NOTHING;

COMMIT;

-- Quick checks:
-- SELECT c.slug, c.name, c.isbn_prefix, b.title, b.isbn
-- FROM books b
-- JOIN categories c ON c.id = b.category_id
-- ORDER BY c.id, b.id;
