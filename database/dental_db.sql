
-- Zeeshan Dental Clinic - Complete Database Schema


CREATE DATABASE IF NOT EXISTS dental_db;
USE dental_db;

-- Staff / Admin table
CREATE TABLE IF NOT EXISTS staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','dentist','receptionist') DEFAULT 'receptionist',
    phone VARCHAR(20),
    specialization VARCHAR(100),
    avatar VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Patients table
CREATE TABLE IF NOT EXISTS patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150),
    phone VARCHAR(20),
    dob DATE,
    gender ENUM('Male','Female','Other'),
    blood_group VARCHAR(5),
    address TEXT,
    emergency_name VARCHAR(100),
    emergency_contact VARCHAR(20),
    medical_history TEXT,
    registered_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (registered_by) REFERENCES staff(id) ON DELETE SET NULL
);

-- Appointments table
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    dentist_id INT,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    service VARCHAR(150),
    notes TEXT,
    status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (dentist_id) REFERENCES staff(id) ON DELETE SET NULL
);

-- Treatments table
CREATE TABLE IF NOT EXISTS treatments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    dentist_id INT,
    appointment_id INT,
    treatment_name VARCHAR(200) NOT NULL,
    description TEXT,
    cost DECIMAL(10,2) DEFAULT 0,
    status ENUM('planned','in_progress','completed') DEFAULT 'planned',
    treatment_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (dentist_id) REFERENCES staff(id) ON DELETE SET NULL,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
);

-- Prescriptions table
CREATE TABLE IF NOT EXISTS prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    dentist_id INT,
    medicine TEXT NOT NULL,
    dosage VARCHAR(200),
    instructions TEXT,
    issued_date DATE DEFAULT (CURDATE()),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (dentist_id) REFERENCES staff(id) ON DELETE SET NULL
);


-- SAMPLE DATA

-- Default admin (password: password)
INSERT IGNORE INTO staff (first_name, last_name, email, password, role, phone, specialization) VALUES
('Zeeshan', 'Admin', 'admin@zeeshanclinic.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '+92-300-1234567', 'Administration'),
('Dr. Sarah', 'Khan', 'sarah@zeeshanclinic.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dentist', '+92-301-2345678', 'General Dentistry'),
('Dr. Ahmed', 'Raza', 'ahmed@zeeshanclinic.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dentist', '+92-302-3456789', 'Orthodontics'),
('Fatima', 'Ali', 'fatima@zeeshanclinic.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'receptionist', '+92-303-4567890', NULL);

-- Sample patients
INSERT IGNORE INTO patients (name, email, phone, dob, gender, blood_group, address, emergency_name, emergency_contact, registered_by) VALUES
('Ahmed Khan', 'ahmed.k@email.com', '+92-300-1111111', '1990-05-15', 'Male', 'B+', 'House 12, Block A, Peshawar', 'Ali Khan', '+92-300-2222222', 1),
('Fatima Ali', 'fatima.a@email.com', '+92-301-2222222', '1985-08-22', 'Female', 'O+', 'Street 5, Islamabad', 'Hassan Ali', '+92-301-3333333', 1),
('Hassan Raza', 'hassan.r@email.com', '+92-302-3333333', '1995-03-10', 'Male', 'A+', 'Block 3, Lahore', 'Raza Hassan', '+92-302-4444444', 1),
('Ayesha Malik', 'ayesha.m@email.com', '+92-303-4444444', '1992-11-28', 'Female', 'AB+', 'Sector G, Islamabad', 'Malik Ayesha', '+92-303-5555555', 1),
('Muhammad Usman', 'usman.m@email.com', '+92-304-5555555', '1988-07-04', 'Male', 'O-', 'Timargara, KPK', 'Usman Bhai', '+92-304-6666666', 1);

-- Sample appointments
INSERT IGNORE INTO appointments (patient_id, dentist_id, appointment_date, appointment_time, service, status) VALUES
(1, 2, CURDATE(), '10:00:00', 'Root Canal Treatment', 'confirmed'),
(2, 3, CURDATE(), '11:30:00', 'Teeth Cleaning', 'pending'),
(3, 2, CURDATE(), '14:00:00', 'Dental Checkup', 'confirmed'),
(4, 3, CURDATE(), '16:30:00', 'Teeth Whitening', 'completed'),
(5, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '09:00:00', 'Dental Filling', 'pending');

-- Sample treatments
INSERT IGNORE INTO treatments (patient_id, dentist_id, treatment_name, cost, status, treatment_date) VALUES
(1, 2, 'Root Canal Treatment', 15000, 'completed', DATE_SUB(CURDATE(), INTERVAL 5 DAY)),
(2, 3, 'Teeth Cleaning', 3000, 'completed', DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
(3, 2, 'Dental Filling', 5000, 'in_progress', CURDATE()),
(4, 3, 'Teeth Whitening', 12000, 'completed', CURDATE());
