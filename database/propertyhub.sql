-- =========================================================
-- PropertyHub Database
-- Import this file through phpMyAdmin (or `mysql -u root < propertyhub.sql`)
-- It creates the database, all tables, relationships, indexes
-- and seeds demo data (admin, agents, users, properties).
-- =========================================================

CREATE DATABASE IF NOT EXISTS propertyhub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE propertyhub;

-- ---------------------------------------------------------
-- USERS  (role: user | agent | admin)
-- ---------------------------------------------------------
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user','agent','admin') NOT NULL DEFAULT 'user',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    profile_image VARCHAR(255) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- AGENTS (extra profile info, 1-to-1 with a users.role='agent' row)
-- ---------------------------------------------------------
CREATE TABLE agents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    bio TEXT DEFAULT NULL,
    experience_years INT DEFAULT 0,
    office VARCHAR(150) DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- PROPERTY TYPES
-- ---------------------------------------------------------
CREATE TABLE property_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- LOCATIONS (simple country/city/area hierarchy)
-- ---------------------------------------------------------
CREATE TABLE locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    country VARCHAR(80) NOT NULL,
    city VARCHAR(80) NOT NULL,
    area VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- PROPERTIES
-- ---------------------------------------------------------
CREATE TABLE properties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agent_id INT NOT NULL,
    property_type_id INT NOT NULL,
    title VARCHAR(180) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    purpose ENUM('sale','rent') NOT NULL DEFAULT 'sale',
    price DECIMAL(15,2) NOT NULL DEFAULT 0,
    area DECIMAL(10,2) DEFAULT NULL,
    area_unit VARCHAR(20) DEFAULT 'Marla',
    bedrooms INT DEFAULT 0,
    bathrooms INT DEFAULT 0,
    parking_spaces INT DEFAULT 0,
    year_built INT DEFAULT NULL,
    country VARCHAR(80) DEFAULT 'Pakistan',
    city VARCHAR(80) NOT NULL,
    area_name VARCHAR(80) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    short_description VARCHAR(255) DEFAULT NULL,
    description TEXT DEFAULT NULL,
    amenities TEXT DEFAULT NULL, -- comma separated amenity list
    status ENUM('pending','approved','rejected','sold','rented','inactive') NOT NULL DEFAULT 'pending',
    featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (agent_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_type_id) REFERENCES property_types(id),
    INDEX idx_city (city),
    INDEX idx_status (status),
    INDEX idx_purpose (purpose),
    INDEX idx_price (price)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- PROPERTY IMAGES
-- ---------------------------------------------------------
CREATE TABLE property_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    property_id INT NOT NULL,
    image VARCHAR(255) NOT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- FAVORITES
-- ---------------------------------------------------------
CREATE TABLE favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    property_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_user_property (user_id, property_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- INQUIRIES
-- ---------------------------------------------------------
CREATE TABLE inquiries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    property_id INT NOT NULL,
    user_id INT DEFAULT NULL,
    agent_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    message TEXT NOT NULL,
    status ENUM('pending','contacted','closed') NOT NULL DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (agent_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- CONTACT MESSAGES
-- ---------------------------------------------------------
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    subject VARCHAR(180) DEFAULT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- SETTINGS (simple key/value site settings)
-- ---------------------------------------------------------
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(80) NOT NULL UNIQUE,
    setting_value TEXT DEFAULT NULL
) ENGINE=InnoDB;

-- =========================================================
-- SEED DATA
-- =========================================================

-- Property types
INSERT INTO property_types (name) VALUES
('House'),('Apartment'),('Villa'),('Office'),('Shop'),('Commercial'),('Plot'),('Warehouse');

-- Locations
INSERT INTO locations (country, city, area) VALUES
('Pakistan','Islamabad','F-7'),
('Pakistan','Islamabad','F-8'),
('Pakistan','Islamabad','G-11'),
('Pakistan','Rawalpindi','Saddar'),
('Pakistan','Rawalpindi','Bahria Town'),
('Pakistan','Rawalpindi','DHA'),
('Pakistan','Lahore','Gulberg'),
('Pakistan','Lahore','DHA Lahore'),
('Pakistan','Karachi','Clifton'),
('Pakistan','Karachi','Gulshan-e-Iqbal');

-- Settings
INSERT INTO settings (setting_key, setting_value) VALUES
('site_name','PropertyHub'),
('site_tagline','Find Your Perfect Property'),
('contact_email','info@propertyhub.test'),
('contact_phone','+92 300 1234567'),
('contact_address','Blue Area, Islamabad, Pakistan');

-- Admin account (demo credentials — CHANGE BEFORE PRODUCTION)
-- password: Admin@123
INSERT INTO users (name, email, phone, password, role, status) VALUES
('Site Admin','admin@propertyhub.test','+923001112233','$2b$10$//U3HpNUrw55mU6.Io3skOrelBcv7PWCRDIBqE5g/UcVphfUY5E1u','admin','active');

-- Agents (demo credentials for all agent/user seed accounts: Pass@123)
INSERT INTO users (name, email, phone, password, role, status) VALUES
('Ahmed Raza','ahmed.raza@propertyhub.test','+923011234567','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','agent','active'),
('Sara Khan','sara.khan@propertyhub.test','+923021234567','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','agent','active'),
('Bilal Hussain','bilal.hussain@propertyhub.test','+923031234567','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','agent','active');

INSERT INTO agents (user_id, bio, experience_years, office)
SELECT id, CONCAT(name,' is a licensed real-estate agent helping clients find their perfect property.'), 5, 'PropertyHub Head Office, Islamabad'
FROM users WHERE role='agent';

-- Regular users (10)
INSERT INTO users (name, email, phone, password, role, status) VALUES
('Ali Hassan','ali.hassan@example.com','+923041111111','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','user','active'),
('Fatima Noor','fatima.noor@example.com','+923041111112','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','user','active'),
('Usman Tariq','usman.tariq@example.com','+923041111113','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','user','active'),
('Ayesha Malik','ayesha.malik@example.com','+923041111114','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','user','active'),
('Hamza Sheikh','hamza.sheikh@example.com','+923041111115','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','user','active'),
('Zainab Aslam','zainab.aslam@example.com','+923041111116','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','user','active'),
('Omar Farooq','omar.farooq@example.com','+923041111117','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','user','active'),
('Mahnoor Iqbal','mahnoor.iqbal@example.com','+923041111118','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','user','active'),
('Danish Ahmed','danish.ahmed@example.com','+923041111119','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','user','active'),
('Rabia Yousaf','rabia.yousaf@example.com','+923041111120','$2b$10$Qdls646pDgr1w8QjfRAbeuJujUlIr9MSwhBHE4Wcc/Ryws95o8l6K','user','active');

-- Properties (15) - agent_id values follow: agents are users 2,3,4
INSERT INTO properties
(agent_id, property_type_id, title, slug, purpose, price, area, area_unit, bedrooms, bathrooms, parking_spaces, year_built, country, city, area_name, address, short_description, description, amenities, status, featured)
VALUES
(2,1,'Modern Family House','modern-family-house','sale',25000000,10,'Marla',4,3,2,2019,'Pakistan','Islamabad','F-7','Street 12, F-7, Islamabad','Spacious modern house in prime F-7.','A beautifully designed modern family house featuring open-plan living, high ceilings, and a private garden. Located in one of Islamabad\'s most sought-after sectors.','Parking,Garden,Security,Electricity Backup,Air Conditioning','approved',1),
(2,2,'Luxury Apartment Downtown','luxury-apartment-downtown','rent',150000,1800,'Sqft',3,2,1,2021,'Pakistan','Islamabad','G-11','Tower A, G-11 Markaz','Fully furnished luxury apartment.','A premium 3-bedroom apartment with skyline views, modern kitchen, and 24/7 security.','Elevator,Security,Internet,Gym,Balcony','approved',1),
(3,3,'Elegant Villa with Pool','elegant-villa-with-pool','sale',85000000,20,'Marla','5','4',3,2020,'Pakistan','Islamabad','F-8','House 5, Street 3, F-8','Elegant villa with private swimming pool.','This stunning villa offers 5 spacious bedrooms, a private pool, landscaped garden, and premium finishes throughout.','Swimming Pool,Garden,Parking,Security,Central Heating','approved',1),
(3,4,'Prime Office Space','prime-office-space','rent',300000,2500,'Sqft',0,2,4,2018,'Pakistan','Rawalpindi','Saddar','Commercial Plaza, Saddar','Fully furnished office space for rent.','Ready-to-move office space suitable for corporate setups, includes conference rooms and parking.','Parking,Elevator,Internet,Air Conditioning','approved',0),
(4,5,'Retail Shop on Main Boulevard','retail-shop-main-boulevard','sale',40000000,600,'Sqft',0,1,0,2015,'Pakistan','Lahore','Gulberg','Main Boulevard, Gulberg','High footfall retail shop.','Prime retail shop located on Gulberg Main Boulevard, ideal for showrooms or branded outlets.','Electricity Backup,Security','approved',0),
(2,1,'Cozy Bungalow','cozy-bungalow','sale',18000000,7,'Marla',3,2,1,2016,'Pakistan','Rawalpindi','Bahria Town','Sector C, Bahria Town','Cozy family bungalow in gated community.','A well-maintained bungalow in a secure gated community with parks and schools nearby.','Parking,Garden,Security','approved',0),
(3,2,'Sea View Apartment','sea-view-apartment','rent',220000,2000,'Sqft',3,3,2,2022,'Pakistan','Karachi','Clifton','Beach Tower, Clifton','Apartment with stunning sea views.','Enjoy breathtaking sea views from this modern high-rise apartment with premium amenities.','Elevator,Gym,Swimming Pool,Security,Balcony','approved',1),
(4,6,'Commercial Plaza Space','commercial-plaza-space','sale',120000000,8000,'Sqft',0,6,10,2017,'Pakistan','Karachi','Gulshan-e-Iqbal','Business Avenue, Gulshan','Multi-story commercial plaza.','A fully rented commercial plaza generating steady rental income, located on a major avenue.','Parking,Elevator,Security,Electricity Backup','approved',0),
(2,7,'Residential Plot','residential-plot','sale',15000000,10,'Marla',0,0,0,NULL,'Pakistan','Islamabad','G-11','Block C, G-11/2','Ready-to-build residential plot.','A prime residential plot located in a developed sector with all utilities available.','Water Supply,Gas,Electricity Backup','approved',0),
(3,8,'Warehouse Facility','warehouse-facility','rent',400000,15000,'Sqft',0,2,6,2014,'Pakistan','Lahore','DHA Lahore','Industrial Zone, DHA','Large warehouse with loading docks.','Spacious warehouse ideal for logistics and storage, with easy highway access.','Parking,Security,Electricity Backup','approved',0),
(4,1,'Hilltop House','hilltop-house','sale',32000000,12,'Marla',5,4,2,2021,'Pakistan','Islamabad','F-8','Hill View Road, F-8','House with panoramic hill views.','A unique house offering panoramic views of the Margalla Hills, with a large terrace and garden.','Garden,Parking,Security,Central Heating','pending',0),
(2,3,'Garden Villa','garden-villa','rent',280000,18,'Marla',4,4,2,2019,'Pakistan','Rawalpindi','DHA','Phase 2, DHA Rawalpindi','Villa with landscaped gardens.','A beautiful villa surrounded by lush gardens, perfect for families seeking privacy and comfort.','Garden,Swimming Pool,Security,Air Conditioning','pending',0),
(3,2,'City Center Studio','city-center-studio','rent',75000,650,'Sqft',1,1,0,2020,'Pakistan','Lahore','Gulberg','Tower B, Gulberg','Compact studio apartment.','A stylish, compact studio apartment ideal for students or working professionals in the city center.','Internet,Elevator,Security','approved',0),
(4,4,'Corporate Office Tower','corporate-office-tower','rent',500000,4000,'Sqft',0,4,8,2022,'Pakistan','Islamabad','F-7','Business Tower, F-7','Grade-A office space.','Premium office floor in a Grade-A business tower with modern infrastructure and ample parking.','Parking,Elevator,Internet,Air Conditioning,Security','approved',1),
(2,5,'Boutique Shop Space','boutique-shop-space','sale',22000000,450,'Sqft',0,1,0,2018,'Pakistan','Karachi','Clifton','Fashion Street, Clifton','Boutique-ready shop space.','A charming shop space on a popular fashion street, ready for immediate business setup.','Electricity Backup,Security','rejected',0);

-- Primary images for each property (using placeholder image service; replace with real uploads in production)
INSERT INTO property_images (property_id, image, is_primary)
SELECT id, CONCAT('https://picsum.photos/seed/property', id, '/900/600'), 1 FROM properties;

INSERT INTO property_images (property_id, image, is_primary)
SELECT id, CONCAT('https://picsum.photos/seed/property', id, 'b/900/600'), 0 FROM properties;

INSERT INTO property_images (property_id, image, is_primary)
SELECT id, CONCAT('https://picsum.photos/seed/property', id, 'c/900/600'), 0 FROM properties;

-- Favorites (sample)
INSERT INTO favorites (user_id, property_id) VALUES
(5,1),(5,3),(6,2),(7,1),(7,7),(8,4),(9,9),(10,2);

-- Inquiries (sample)
INSERT INTO inquiries (property_id, user_id, agent_id, name, email, phone, message, status) VALUES
(1,5,2,'Ali Hassan','ali.hassan@example.com','+923041111111','Is this property still available? I would like to schedule a visit.','pending'),
(3,6,3,'Fatima Noor','fatima.noor@example.com','+923041111112','Can you share more photos of the villa interior?','contacted'),
(7,7,3,'Omar Farooq','omar.farooq@example.com','+923041111117','Interested in renting, please call me back.','pending'),
(2,NULL,2,'Guest Visitor','guest.visitor@example.com','+923009998888','Is the price negotiable?','closed');

-- Contact messages (sample)
INSERT INTO contact_messages (name, email, phone, subject, message, is_read) VALUES
('Nadia Sheikh','nadia.sheikh@example.com','+923005556677','General Inquiry','I would like more information about listing my property on PropertyHub.',0),
('Kamran Ali','kamran.ali@example.com','+923004445566','Partnership','We are a construction company interested in partnering with PropertyHub.',1);
