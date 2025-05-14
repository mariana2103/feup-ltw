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

-- Sample freelancer (password: freelancer123)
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