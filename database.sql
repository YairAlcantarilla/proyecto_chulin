-- Crear base de datos
CREATE DATABASE IF NOT EXISTS vinilo_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vinilo_db;

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    is_admin BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de productos
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    artist VARCHAR(150) NOT NULL,
    genre VARCHAR(50) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    year INT NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    img VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de pedidos
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    customer_name VARCHAR(100) NOT NULL,
    customer_email VARCHAR(100) NOT NULL,
    customer_phone VARCHAR(20),
    shipping_address TEXT NOT NULL,
    shipping_city VARCHAR(100),
    shipping_zip VARCHAR(20),
    shipping_country VARCHAR(100),
    payment_method VARCHAR(50),
    total DECIMAL(10, 2) NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de items del pedido
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT,
    product_title VARCHAR(200) NOT NULL,
    product_artist VARCHAR(150) NOT NULL,
    product_price DECIMAL(10, 2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de favoritos
CREATE TABLE IF NOT EXISTS favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favorite (user_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payment_methods (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    card_last4 VARCHAR(4) NOT NULL,
    card_brand VARCHAR(20) DEFAULT 'Unknown',
    card_holder_name VARCHAR(100) NOT NULL,
    expiry_month VARCHAR(2) NOT NULL,
    expiry_year VARCHAR(4) NOT NULL,
    is_default BOOLEAN DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insertar usuario administrador (password: admin123)
INSERT INTO users (name, email, password, is_admin) VALUES 
('Administrador', 'admin@vinilo.com', 'admin123', 1);

-- Insertar productos de ejemplo
INSERT INTO products (title, artist, genre, price, year, stock, img) VALUES
('Abbey Road', 'The Beatles', 'Rock', 28.00, 1969, 15, 'https://images.unsplash.com/photo-1619983081593-e2ba5b543168?w=400'),
('Dark Side of the Moon', 'Pink Floyd', 'Rock', 32.00, 1973, 20, 'https://images.unsplash.com/photo-1603504610979-b26598b3dc81?w=400'),
('Kind of Blue', 'Miles Davis', 'Jazz', 30.00, 1959, 12, 'https://images.unsplash.com/photo-1619468654328-5fefe028d42b?w=400'),
('Thriller', 'Michael Jackson', 'Pop', 25.00, 1982, 25, 'https://images.unsplash.com/photo-1610718396968-5899c30de97a?w=400'),
('Back in Black', 'AC/DC', 'Rock', 27.00, 1980, 18, 'https://images.unsplash.com/photo-1596743887991-4f07d0e823e9?w=400'),
('Random Access Memories', 'Daft Punk', 'Electrónica', 35.00, 2013, 10, 'https://images.unsplash.com/photo-1582730147924-d92f4da00252?w=400'),
('Rumours', 'Fleetwood Mac', 'Rock', 29.00, 1977, 14, 'https://images.unsplash.com/photo-1631090146730-31fed1147fc3?w=400'),
('Blue Train', 'John Coltrane', 'Jazz', 31.00, 1957, 8, 'https://images.unsplash.com/photo-1608560670438-87b1c9570a85?w=400'),
('OK Computer', 'Radiohead', 'Rock', 33.00, 1997, 16, 'https://images.unsplash.com/photo-1580656449278-e8381933522c?w=400'),
('Discovery', 'Daft Punk', 'Electrónica', 30.00, 2001, 11, 'https://images.unsplash.com/photo-1526269982786-96fcd6b53d45?w=400'),
('Nevermind', 'Nirvana', 'Rock', 26.00, 1991, 22, 'https://images.unsplash.com/photo-1603048588665-791ca8aea617?w=400'),
('Legend', 'Bob Marley', 'Reggae', 24.00, 1984, 30, 'https://images.unsplash.com/photo-1619468654256-1b3be59881df?w=400'),
('Purple Rain', 'Prince', 'Pop', 28.00, 1984, 17, 'https://images.unsplash.com/photo-1610657652992-85c887cb62fe?w=400'),
('Songs in the Key of Life', 'Stevie Wonder', 'Soul', 35.00, 1976, 9, 'https://images.unsplash.com/photo-1603850121303-d4ade9e5ba65?w=400'),
('The Chronic', 'Dr. Dre', 'Hip-Hop', 29.00, 1992, 13, 'https://images.unsplash.com/photo-1551293773-6f1e56d56eee?w=400');