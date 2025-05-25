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


INSERT INTO service_media (service_id, file_path, media_type, caption) VALUES
(1, '/images/logo-design.jpg', 'image', 'Logo Design Sample'),
(2, '/images/mobile-ui-design.jpg', 'image', 'Mobile App UI Mockup'),
(3, '/images/instagram-ads.jpg', 'image', 'Instagram Ad Preview'),
(4, '/images/translation.jpg', 'image', 'Document Translation Example'),
(5, '/images/photo-retouch.jpg', 'image', 'Before and After Retouching'),
(6, '/images/video-editing.jpg', 'image', 'YouTube Video Edit Preview'),
(7, '/images/short-story.jpg', 'image', 'Short Story Illustration'),
(8, '/images/business-consulting.jpg', 'image', 'Startup Business Plan'),
(9, '/images/virtual-assistant.jpg', 'image', 'Virtual Assistant Dashboard'),
(10, '/images/podcast-music.jpg', 'image', 'Podcast Intro Waveform'),
(11, '/images/social-media.jpg', 'image', 'Social Media Post Schedule'),
(12, '/images/ux-audit.jpg', 'image', 'UX Audit Report Screenshot');





-- Preferred Categories
INSERT INTO user_categories (user_id, categoBANGry_id) VALUES
(2, 1), (2, 3),  -- Freelancer
(3, 1), (3, 2);  -- Client



-- Initial data population
INSERT INTO categories (name, description) VALUES 
('Web Development', 'Building and maintaining websites and web applications'),
('Graphic Design', 'Visual communication and problem-solving through design'),
('Content Writing', 'Creating written content for digital media'),
('Digital Marketing', 'Promoting brands and products online'),
('Video Editing', 'Post-production video processing');



-- Admin user (password: admin123)
INSERT INTO users (username, email, password_hash, name, is_admin) VALUES 
('admin', 'admin@marketplace.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 1);



-- Sample freelancer (password: freelancer123)a
INSERT INTO users (username, email, password_hash, name, bio, skills) VALUES 
('freelancer1', 'dev@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Developer', 'Full-stack developer with 5 years experience', 'PHP,JavaScript,HTML,CSS');

-- Sample client (password: client123)
INSERT INTO users (username, email, password_hash, name) VALUES 
('client1', 'client@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alice Client');

-- Sample service
INSERT INTO services (freelancer_id, category_id, title, description, price, delivery_time) VALUES
(2, 1, 'Website Development', 'I will build a responsive website using modern technologies', 500.00, 14);

-- Set up preferred categories
INSERT INTO user_categories (user_id, category_id) VALUES
(2, 1), (2, 3),  -- Freelancer's preferred categories
(3, 1), (3, 2);  -- Client's preferred categories