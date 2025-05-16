-- Database schema for Freelance Marketplace Platform
PRAGMA foreign_keys = ON;

-- USERS
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    username TEXT UNIQUE NOT NULL,
    email TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    profile_picture TEXT, -- caminho para a imagem
    role TEXT CHECK(role IN ('seller', 'client')), -- tipo de utilizador
    favorite_categories TEXT, -- CSV ou JSON com até 3 categorias (apenas para cliente)
    bio TEXT,
    skills TEXT,
    rating REAL DEFAULT 0.0,
    is_admin BOOLEAN DEFAULT 0,
    is_profile_complete BOOLEAN DEFAULT 0, -- para saber se já completou o perfil
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- CATEGORIES
CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- SERVICES
CREATE TABLE IF NOT EXISTS services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    freelancer_id INTEGER NOT NULL,
    category_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    delivery_time INTEGER NOT NULL, -- in days
    status TEXT DEFAULT 'active' CHECK (status IN ('active', 'paused', 'completed')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (freelancer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
);

-- SERVICE MEDIA
CREATE TABLE IF NOT EXISTS service_media (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    service_id INTEGER NOT NULL,
    file_path TEXT NOT NULL,
    media_type TEXT NOT NULL CHECK (media_type IN ('image', 'video')),
    caption TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);

-- TRANSACTIONS
CREATE TABLE IF NOT EXISTS transactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    status TEXT DEFAULT 'pending' CHECK (status IN ('pending', 'completed', 'cancelled', 'refunded')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);

-- REVIEWS
CREATE TABLE IF NOT EXISTS reviews (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    transaction_id INTEGER NOT NULL,
    reviewer_id INTEGER NOT NULL,
    rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE(transaction_id, reviewer_id)
);

-- MESSAGES
CREATE TABLE IF NOT EXISTS messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    sender_id INTEGER NOT NULL,
    receiver_id INTEGER NOT NULL,
    content TEXT NOT NULL,
    is_read BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

-- USER CATEGORIES (many-to-many)
CREATE TABLE IF NOT EXISTS user_categories (
    user_id INTEGER NOT NULL,
    category_id INTEGER NOT NULL,
    PRIMARY KEY (user_id, category_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- CUSTOM REQUESTS
CREATE TABLE IF NOT EXISTS custom_requests (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client_id INTEGER NOT NULL,
    freelancer_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    description TEXT NOT NULL,
    budget DECIMAL(10,2),
    deadline DATE,
    status TEXT DEFAULT 'pending' CHECK (status IN ('pending', 'accepted', 'rejected')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (freelancer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- =====================
-- SAMPLE DATA INSERTS
-- =====================

-- Categories
-- Categories
INSERT INTO categories (name, description) VALUES 
('Design', 'Design gráfico, branding, etc'),
('Programação', 'Desenvolvimento de software e websites'),
('Marketing', 'Marketing digital e estratégias de vendas'),
('Tradução', 'Tradução de documentos e conteúdos'),
('Fotografia', 'Serviços de fotografia e edição'),
('Edição de Vídeo', 'Edição e montagem de vídeo profissional'),
('Escrita Criativa', 'Redação e criação de conteúdo'),
('Consultoria', 'Consultoria em diversas áreas'),
('Administração', 'Suporte administrativo e gestão'),
('Música & Áudio', 'Produção musical, voz-off, edição de áudio'),
('Redes Sociais', 'Gestão de redes sociais e conteúdos'),
('UX/UI', 'Design de interfaces e experiência do utilizador'),
('Suporte Técnico', 'Ajuda técnica, TI, redes'),
('Gestão de Projetos', 'Coordenação e planeamento de projetos'),
('SEO', 'Otimização para motores de busca'),
('Animação', 'Criação de animações 2D e 3D');

-- Admin
INSERT INTO users (username, email, password_hash, name, is_admin) VALUES 
('admin', 'admin@marketplace.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 1);

-- Freelancer
INSERT INTO users (username, email, password_hash, name, bio, skills) VALUES 
('freelancer1', 'dev@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Developer', 'Full-stack developer with 5 years experience', 'PHP,JavaScript,HTML,CSS');

-- Client
INSERT INTO users (username, email, password_hash, name) VALUES 
('client1', 'client@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alice Client');

-- Sample Service
INSERT INTO services (freelancer_id, category_id, title, description, price, delivery_time) VALUES
(2, 1, 'Professional Logo Design', 'I will create a unique and memorable logo with up to 3 revisions included.', 120.00, 5),
(2, 2, 'Mobile App UI Design', 'Clean and modern UI for Android/iOS apps using Figma or Adobe XD', 350.00, 10),
(2, 3, 'Instagram Ads Strategy', 'I will design and optimize your Instagram ad campaign for engagement', 200.00, 5),
(2, 4, 'Document Translation (EN→PT)', 'Accurate and professional document translation from English to Portuguese', 75.00, 3),
(2, 5, 'Photo Retouching & Editing', 'Professional editing and retouching for portraits or product photos', 90.00, 2),
(2, 6, 'YouTube Video Editing', 'High-quality video editing with transitions, subtitles, and music', 150.00, 4),
(2, 7, 'Short Story Writing', 'I will write an original and creative short story on your topic', 120.00, 6),
(2, 8, 'Startup Business Consulting', 'Business plan review and guidance for early-stage startups', 300.00, 7),
(2, 9, 'Virtual Assistant (10h Pack)', 'Administrative support, email handling, and scheduling', 100.00, 2),
(2, 10, 'Podcast Intro Music', 'Custom music and audio branding for your podcast', 180.00, 5),
(2, 11, 'Social Media Management', 'Weekly posts and engagement reports for your brand', 250.00, 7),
(2, 12, 'UX Audit of Your Website', 'I will analyze and give actionable UX improvements for your website', 220.00, 3);

-- Preferred Categories
INSERT INTO user_categories (user_id, category_id) VALUES
(2, 1), (2, 3),  -- Freelancer
(3, 1), (3, 2);  -- Client
