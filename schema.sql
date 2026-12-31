-- Cloudflare D1 (SQLite) Schema for Online Tourism Management System
-- Note: Do not wrap in BEGIN TRANSACTION / COMMIT; D1 manages transactions automatically.

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    firstname TEXT NOT NULL,
    lastname TEXT NOT NULL,
    username TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    avatar TEXT DEFAULT NULL,
    last_login TEXT DEFAULT NULL,
    type INTEGER NOT NULL DEFAULT 0 CHECK (type IN (0, 1)),
    date_added TEXT NOT NULL DEFAULT (datetime('now')),
    date_updated TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS packages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    tour_location TEXT NOT NULL,
    cost REAL NOT NULL DEFAULT 0 CHECK (cost >= 0),
    description TEXT NOT NULL,
    upload_path TEXT DEFAULT NULL,
    status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
    date_created TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS book_list (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    package_id INTEGER NOT NULL,
    status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1, 2, 3)),
    schedule TEXT NOT NULL,
    date_created TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS inquiry (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    subject TEXT NOT NULL,
    message TEXT NOT NULL,
    status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1)),
    date_created TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS rate_review (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    package_id INTEGER NOT NULL,
    rate INTEGER NOT NULL CHECK (rate BETWEEN 1 AND 5),
    review TEXT DEFAULT NULL,
    date_created TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS system_info (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    meta_field TEXT NOT NULL UNIQUE,
    meta_value TEXT NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_packages_status ON packages(status);
CREATE INDEX IF NOT EXISTS idx_book_list_user ON book_list(user_id);
CREATE INDEX IF NOT EXISTS idx_book_list_package ON book_list(package_id);
CREATE INDEX IF NOT EXISTS idx_book_list_status ON book_list(status);
CREATE INDEX IF NOT EXISTS idx_rate_review_package ON rate_review(package_id);
CREATE INDEX IF NOT EXISTS idx_rate_review_user ON rate_review(user_id);
CREATE INDEX IF NOT EXISTS idx_inquiry_status ON inquiry(status);

-- Seed system configuration
INSERT OR IGNORE INTO system_info (id, meta_field, meta_value) VALUES
(1, 'name', 'Tourism Management System'),
(2, 'short_name', 'TMS'),
(3, 'logo', 'uploads/1623978900_masskara.png'),
(4, 'user_avatar', 'assets/img/user.jpg'),
(5, 'cover', 'uploads/1623988200_The_Ruins_in_Talisay,_Negros_Occidental_at_Dusk.jpg');

-- Seed users (admin password: admin123, customer password: user123)
INSERT OR IGNORE INTO users (id, firstname, lastname, username, password, avatar, last_login, type, date_added, date_updated) VALUES
(1, 'Administrator', 'Admin', 'admin', '$2y$10$aoYgcAMuMx8TqilZ1TmBoOcepO1I50myEgHpF2LQSHeQX..1v4jG6', 'uploads/1624092180_avatar.png', NULL, 1, '2026-12-31 08:00:00', '2026-12-31 08:00:00'),
(4, 'John', 'Smith', 'jsmith', '$2y$10$WHOJpqJTSOQQgtGvXTMKheI.npYKSMsur.VO2X.aOX0HoPt7tTROe', 'assets/img/user.jpg', NULL, 0, '2026-12-31 08:15:00', '2026-12-31 08:15:00'),
(5, 'Claire', 'Blake', 'cblake', '$2y$10$WHOJpqJTSOQQgtGvXTMKheI.npYKSMsur.VO2X.aOX0HoPt7tTROe', 'assets/img/user.jpg', NULL, 0, '2026-12-31 08:30:00', '2026-12-31 08:30:00');

-- Seed tour packages
INSERT OR IGNORE INTO packages (id, title, tour_location, cost, description, upload_path, status, date_created) VALUES
(1, 'The Ruins & Heritage City Escape', 'Talisay City, Silay Heritage Zone, and Bacolod Plaza', 2500, '<p>Experience the iconic Taj Mahal of Negros at sunset, explore preserved ancestral mansions in Silay City, and enjoy a guided culinary tour of local delicacies and artisan cafes.</p><p><strong>Includes:</strong> Air-conditioned transport, heritage museum entrance fees, sunset photography stop, and local tour guide.</p>', 'uploads/package_1', 1, '2026-12-31 09:00:00'),
(7, 'Mountain Ridge & Highland Eco Adventure', 'Don Salvador Benedicto & Mambukal Resort', 1800, '<p>Breathe in cool pine-scented mountain air along scenic highland viewpoints, visit cascading waterfalls, and relax in natural sulfur hot springs surrounded by lush tropical forest.</p><p><strong>Includes:</strong> Round-trip transfers, eco-park access, guided waterfall trek, and picnic lunch.</p>', 'uploads/package_7', 1, '2026-12-31 09:15:00'),
(8, 'Island Hopping & White Sand Retreat', 'Lakawon Island & Sipalay Coastal Cove', 3500, '<p>Spend a full day sailing across crystal-clear turquoise waters to pristine white-sand beaches, snorkel vibrant coral reefs, and unwind at a floating bamboo lounge bar.</p><p><strong>Includes:</strong> Boat transfers, snorkeling gear, island cottage access, and fresh seafood lunch.</p>', 'uploads/package_8', 1, '2026-12-31 09:30:00');

-- Seed bookings (current/future 2027 dates)
INSERT OR IGNORE INTO book_list (id, user_id, package_id, status, schedule, date_created) VALUES
(2, 4, 8, 3, '2027-01-15', '2026-12-31 10:00:00'),
(3, 5, 8, 3, '2027-01-22', '2026-12-31 10:15:00'),
(4, 4, 1, 1, '2027-02-14', '2026-12-31 10:30:00');

-- Seed inquiries
INSERT OR IGNORE INTO inquiry (id, name, email, subject, message, status, date_created) VALUES
(6, 'Elena Rivera', 'elena.rivera@example.com', 'Group Discount for 10 Travelers', 'Hello! Do you offer customized group rates for 10 guests booking The Ruins & Heritage City Escape in February 2027?', 0, '2026-12-31 11:00:00');

-- Seed ratings & reviews
INSERT OR IGNORE INTO rate_review (id, user_id, package_id, rate, review, date_created) VALUES
(3, 5, 8, 5, '<p>Unforgettable island getaway! The boat crew and seafood lunch were fantastic, and the water was crystal clear.</p>', '2026-12-31 11:30:00'),
(4, 4, 8, 4, '<p>Great organization and smooth transfers. Highly recommended for weekend travelers.</p>', '2026-12-31 12:00:00');
