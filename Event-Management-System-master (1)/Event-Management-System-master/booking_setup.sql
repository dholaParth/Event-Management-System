CREATE TABLE IF NOT EXISTS event_bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type VARCHAR(50) NOT NULL,
    event_start_date DATE NOT NULL,
    event_end_date DATE NOT NULL,
    venue VARCHAR(100) NOT NULL,
    guest_count INT NOT NULL,
    seating_type VARCHAR(50),
    requirements TEXT,
    package_type VARCHAR(50),
    package_price INT,
    customer_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    total_amount INT NOT NULL,
    advance_percent INT NOT NULL,
    advance_amount INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
