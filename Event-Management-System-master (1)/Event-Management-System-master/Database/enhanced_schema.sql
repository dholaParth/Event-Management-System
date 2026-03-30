-- Enhanced Event Management System Database Schema
-- Run this script to add new tables and columns for advanced booking features

-- Create event_types table
CREATE TABLE IF NOT EXISTS event_types (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    base_price DECIMAL(10,2) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default event types
INSERT INTO event_types (name, base_price, description) VALUES
('Wedding', 50000.00, 'Complete wedding celebration package'),
('Birthday', 25000.00, 'Birthday party celebration'),
('Corporate', 75000.00, 'Corporate events and meetings'),
('Reception', 40000.00, 'Reception and party events'),
('Anniversary', 30000.00, 'Anniversary celebrations'),
('Other', 20000.00, 'Custom event types');

-- Create venues table
CREATE TABLE IF NOT EXISTS venues (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    capacity INT NOT NULL,
    location VARCHAR(200) NOT NULL,
    rental_cost DECIMAL(10,2) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default venues
INSERT INTO venues (name, capacity, location, rental_cost, description) VALUES
('Grand Ballroom', 500, 'Downtown Convention Center', 25000.00, 'Spacious ballroom for large events'),
('Garden Pavilion', 200, 'City Park Gardens', 15000.00, 'Beautiful outdoor venue with garden views'),
('Conference Hall A', 100, 'Business District', 12000.00, 'Professional conference facility'),
('Rooftop Terrace', 150, 'Skyline Building', 18000.00, 'Modern rooftop venue with city views'),
('Beach Resort', 300, 'Coastal Area', 30000.00, 'Exclusive beachfront location');

-- Create services table
CREATE TABLE IF NOT EXISTS services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    min_price DECIMAL(10,2) NOT NULL,
    max_price DECIMAL(10,2) NOT NULL,
    category VARCHAR(50) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default services
INSERT INTO services (name, description, min_price, max_price, category) VALUES
('Catering', 'Complete meal service with beverages', 500.00, 2000.00, 'Food & Beverage'),
('Photography', 'Professional photography services', 10000.00, 50000.00, 'Media'),
('Decoration', 'Event decoration and setup', 5000.00, 25000.00, 'Design'),
('Music/DJ', 'Music and entertainment services', 15000.00, 100000.00, 'Entertainment'),
('Live Band', 'Live musical performance', 25000.00, 150000.00, 'Entertainment'),
('Invitation Cards', 'Custom designed invitation cards', 2000.00, 10000.00, 'Stationery'),
('Transportation', 'Guest transportation services', 8000.00, 30000.00, 'Logistics'),
('Return Gifts', 'Custom return gifts for guests', 3000.00, 15000.00, 'Gifts');

-- Create packages table
CREATE TABLE IF NOT EXISTS packages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    base_price DECIMAL(10,2) NOT NULL,
    includes TEXT,
    services_included JSON,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default packages
INSERT INTO packages (name, description, base_price, includes, services_included) VALUES
('Silver Package', 'Basic event package with essential services', 25000.00, 'Basic decoration, Photography, Basic catering for 50 guests', '["3","2","1"]'),
('Gold Package', 'Premium event package with enhanced services', 50000.00, 'Premium decoration, Photography, DJ, Catering for 100 guests', '["3","2","4","1"]'),
('Platinum Package', 'Luxury event package with all services included', 100000.00, 'Luxury decoration, Photography, Live Band, Full catering, Invitations, Transportation', '["3","2","5","1","6","7"]');

-- Create coupons table
CREATE TABLE IF NOT EXISTS coupons (
    id INT PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(20) UNIQUE NOT NULL,
    discount_type ENUM('percentage', 'fixed') NOT NULL,
    discount_value DECIMAL(10,2) NOT NULL,
    min_amount DECIMAL(10,2) DEFAULT 0,
    max_discount DECIMAL(10,2) NULL,
    expiry_date DATE NOT NULL,
    usage_limit INT DEFAULT NULL,
    used_count INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample coupons
INSERT INTO coupons (code, discount_type, discount_value, min_amount, max_discount, expiry_date, usage_limit) VALUES
('FEST2025', 'percentage', 15.00, 30000.00, 25000.00, '2025-12-31', 100),
('WELCOME10', 'percentage', 10.00, 10000.00, 5000.00, '2025-06-30', 500),
('SAVE5000', 'fixed', 5000.00, 50000.00, NULL, '2025-03-31', 50),
('EARLYBIRD', 'percentage', 20.00, 75000.00, 30000.00, '2025-02-28', 25);

-- Create booking_services table
CREATE TABLE IF NOT EXISTS booking_services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    service_id INT NOT NULL,
    quantity INT DEFAULT 1,
    price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES services(id)
);

-- Create payments table
CREATE TABLE IF NOT EXISTS payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    booking_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_type VARCHAR(50) NOT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status VARCHAR(20) DEFAULT 'pending',
    transaction_id VARCHAR(255),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Update existing booking table
ALTER TABLE booking 
ADD COLUMN IF NOT EXISTS event_type_id INT,
ADD COLUMN IF NOT EXISTS guest_count INT DEFAULT 0,
ADD COLUMN IF NOT EXISTS venue_id INT,
ADD COLUMN IF NOT EXISTS package_id INT,
ADD COLUMN IF NOT EXISTS total_amount DECIMAL(10,2) DEFAULT 0,
ADD COLUMN IF NOT EXISTS discount_amount DECIMAL(10,2) DEFAULT 0,
ADD COLUMN IF NOT EXISTS advance_paid DECIMAL(10,2) DEFAULT 0,
ADD COLUMN IF NOT EXISTS remaining_amount DECIMAL(10,2) DEFAULT 0,
ADD COLUMN IF NOT EXISTS coupon_code VARCHAR(20),
ADD COLUMN IF NOT EXISTS booking_status VARCHAR(20) DEFAULT 'pending',
ADD COLUMN IF NOT EXISTS created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Add foreign key constraints
ALTER TABLE booking_services ADD CONSTRAINT fk_booking_services_booking FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE CASCADE;
ALTER TABLE payments ADD CONSTRAINT fk_payments_booking FOREIGN KEY (booking_id) REFERENCES booking(id) ON DELETE CASCADE;

-- Create indexes for better performance
CREATE INDEX idx_booking_dates ON booking(start_date, end_date);
CREATE INDEX idx_booking_status ON booking(booking_status);
CREATE INDEX idx_coupons_code ON coupons(code);
CREATE INDEX idx_coupons_active ON coupons(is_active, expiry_date);
