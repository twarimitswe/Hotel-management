-- Create database
CREATE DATABASE IF NOT EXISTS hotel_management;
USE hotel_management;

-- Create rooms table
CREATE TABLE IF NOT EXISTS rooms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image_url VARCHAR(255),
    capacity INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create amenities table
CREATE TABLE IF NOT EXISTS amenities (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create users table
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_id INT NOT NULL,
    user_id INT NOT NULL,
    check_in DATE NOT NULL,
    check_out DATE NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_id) REFERENCES rooms(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert sample data for rooms
INSERT INTO rooms (name, description, price, image_url, capacity) VALUES
('Deluxe Room', 'Spacious room with modern amenities and city view', 200.00, 'https://images.unsplash.com/photo-1590490360182-c33d57733427', 2),
('Executive Suite', 'Luxurious suite with separate living area and ocean view', 350.00, 'https://images.unsplash.com/photo-1591088398332-8a7791972843', 3),
('Presidential Suite', 'Ultimate luxury with private terrace and butler service', 500.00, 'https://images.unsplash.com/photo-1590490359683-658d3d23f972', 4);

-- Insert sample data for amenities
INSERT INTO amenities (name, description, icon) VALUES
('Swimming Pool', 'Infinity pool with ocean view', 'fas fa-swimming-pool'),
('Spa & Wellness', 'Full-service spa treatments', 'fas fa-spa'),
('Fine Dining', 'Multiple restaurants & bars', 'fas fa-utensils'),
('Fitness Center', '24/7 state-of-the-art gym', 'fas fa-dumbbell'); 