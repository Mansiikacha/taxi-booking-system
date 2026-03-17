🔹 1️⃣ Create about_content Table
📍 Where?

phpMyAdmin → Your Database → SQL tab

CREATE TABLE about_content (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255),
    description TEXT,
    mission TEXT,
    vision TEXT,
    rides_completed INT DEFAULT 0,
    happy_customers INT DEFAULT 0,
    avg_rating VARCHAR(10),
    experience_years INT DEFAULT 0,
    feature1 VARCHAR(255),
    feature2 VARCHAR(255),
    feature3 VARCHAR(255),
    feature4 VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

💡 This stores About page content.

🔹 2️⃣ Insert Default About Data
📍 Where?

phpMyAdmin → Same Database → SQL

INSERT INTO about_content 
(title, description, mission, vision, rides_completed, happy_customers, avg_rating, experience_years, feature1, feature2, feature3, feature4)
VALUES (
'About Our Taxi Service',
'We provide safe, reliable and affordable taxi services across the city.',
'Our mission is to deliver comfortable and secure rides.',
'Our vision is to become the most trusted taxi service provider.',
1250,
980,
'4.8',
5,
'Safe & Secure Rides',
'24/7 Customer Support',
'Professional Drivers',
'Affordable Pricing'
);

💡 Adds first row for dynamic About page.

🔹 3️⃣ Add Rating Column to bookings Table
📍 Where?

phpMyAdmin → Same Database → SQL

ALTER TABLE bookings 
ADD COLUMN rating INT NULL;

💡 Allows users to rate completed rides.

🔹 4️⃣ Live Count Query – Total Completed Rides
📍 Used In:

about.php

SELECT COUNT(*) as total 
FROM bookings 
WHERE status='Completed';

💡 Counts total completed rides dynamically.

🔹 5️⃣ Live Count Query – Happy Customers
📍 Used In:

about.php

SELECT COUNT(DISTINCT user_id) as total 
FROM bookings 
WHERE status='Completed';

💡 Counts unique users who completed ride.

🔹 6️⃣ Live Average Rating Query
📍 Used In:

about.php

SELECT AVG(rating) as avg_rating 
FROM bookings 
WHERE rating IS NOT NULL;

💡 Calculates live average rating automatically.

🔹 7️⃣ Update Booking Rating (When User Rates)
📍 Used In:

rate.php

UPDATE bookings 
SET rating=? 
WHERE id=?;

💡 Stores rating submitted by user.

🔹 8️⃣ Count Total Bookings (Admin Dashboard)
SELECT COUNT(*) FROM bookings;
🔹 9️⃣ Count Pending Bookings
SELECT COUNT(*) FROM bookings WHERE status='Pending';
🔹 🔟 Count Approved Bookings
SELECT COUNT(*) FROM bookings WHERE status='Approved';
🔹 1️⃣1️⃣ Count Completed Bookings
SELECT COUNT(*) FROM bookings WHERE status='Completed';
🔹 1️⃣2️⃣ Calculate Total Revenue
SELECT SUM(price) as revenue 
FROM bookings 
WHERE status='Completed';

💡 Used in admin dashboard revenue section.

🔹 1️⃣3️⃣ Prevent Double Booking (Taxi Active Check)
SELECT * FROM taxis 
WHERE id=? AND status='active';
🔹 1️⃣4️⃣ Deactivate Taxi After Booking Approved
UPDATE taxis 
SET status='inactive' 
WHERE id=?;
🔹 1️⃣5️⃣ Activate Taxi After Ride Completed / Cancelled
UPDATE taxis 
SET status='active' 
WHERE id=?;


