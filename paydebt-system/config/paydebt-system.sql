-- Create Database
CREATE DATABASE IF NOT EXISTS paydebt_system;
USE paydebt_system;

-- Parents Table
CREATE TABLE Parents (
    parent_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    phone_number VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(255),
    national_id VARCHAR(50) UNIQUE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Schools Table
CREATE TABLE Schools (
    school_id INT AUTO_INCREMENT PRIMARY KEY,
    school_name VARCHAR(255) NOT NULL,
    school_code VARCHAR(50) UNIQUE,
    contact_person VARCHAR(255),
    phone_number VARCHAR(20),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- SchoolPaymentMethods Table
CREATE TABLE SchoolPaymentMethods (
    method_id INT AUTO_INCREMENT PRIMARY KEY,
    school_id INT NOT NULL,
    method_type ENUM('Bank', 'Till', 'Paybill') NOT NULL,
    account_number VARCHAR(255) NOT NULL,
    is_default BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES Schools(school_id) ON DELETE CASCADE
);

-- MicroFinance Table (MFIs)
CREATE TABLE MicroFinance (
    mfi_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    contact_person VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(20),
    agreement_terms TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Students Table
CREATE TABLE Students (
    student_id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NOT NULL,
    school_id INT NOT NULL,
    student_name VARCHAR(255) NOT NULL,
    class VARCHAR(100),
    admission_number VARCHAR(100) NOT NULL,
    FOREIGN KEY (parent_id) REFERENCES Parents(parent_id) ON DELETE CASCADE,
    FOREIGN KEY (school_id) REFERENCES Schools(school_id)
);

-- Loans Table (Core)
CREATE TABLE Loans (
    loan_id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NOT NULL,
    student_id INT NOT NULL,
    school_id INT NOT NULL,
    mfi_id INT,
    amount_requested DECIMAL(10, 2) NOT NULL,
    amount_approved DECIMAL(10, 2),
    status ENUM('Draft', 'Under Review', 'Approved (Pending Acceptance)', 'Disbursed', 'Repayment Active', 'Cleared', 'Declined', 'Closed') DEFAULT 'Draft',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    disbursed_date DATETIME,
    due_date DATE,
    FOREIGN KEY (parent_id) REFERENCES Parents(parent_id),
    FOREIGN KEY (student_id) REFERENCES Students(student_id),
    FOREIGN KEY (school_id) REFERENCES Schools(school_id),
    FOREIGN KEY (mfi_id) REFERENCES MicroFinance(mfi_id)
);

-- Repayments Table
CREATE TABLE Repayments (
    repayment_id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT NOT NULL,
    installment_no INT NOT NULL,
    amount_due DECIMAL(10, 2) NOT NULL,
    amount_paid DECIMAL(10, 2) DEFAULT 0.00,
    due_date DATE NOT NULL,
    paid_date DATE,
    status ENUM('Pending', 'Paid', 'Overdue') DEFAULT 'Pending',
    FOREIGN KEY (loan_id) REFERENCES Loans(loan_id) ON DELETE CASCADE
);

-- Transactions Table (Financial Audit Log)
CREATE TABLE Transactions (
    txn_id INT AUTO_INCREMENT PRIMARY KEY,
    loan_id INT,
    payer_type ENUM('Parent', 'MFI', 'Admin', 'School'),
    payer_id INT,
    amount DECIMAL(10, 2) NOT NULL,
    txn_type ENUM('Access Fee', 'Disbursement', 'Repayment', 'Reversal', 'Adjustment', 'Confirmation') NOT NULL,
    payment_method ENUM('M-Pesa', 'Bank', 'Till', 'Paybill', 'System'),
    school_payment_method_id INT,
    txn_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('Success', 'Failed', 'Pending') DEFAULT 'Pending',
    reference_no VARCHAR(255),
    FOREIGN KEY (loan_id) REFERENCES Loans(loan_id),
    FOREIGN KEY (school_payment_method_id) REFERENCES SchoolPaymentMethods(method_id)
);

-- Admins Table
CREATE TABLE Admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    phone VARCHAR(20),
    role ENUM('Super Admin', 'Support', 'Finance') NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- SMS Logs Table (for tracking notifications)
CREATE TABLE SMSLogs (
    sms_id INT AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    loan_id INT,
    status ENUM('Sent', 'Failed') DEFAULT 'Sent',
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (loan_id) REFERENCES Loans(loan_id)
);



--DUMMY VALUES TO START WITH
-- Insert sample Parents
INSERT INTO Parents (full_name, phone_number, email, national_id) VALUES
('John Kamau', '712345678', 'john.kamau@email.com', '12345678'),
('Mary Wanjiku', '723456789', 'mary.wanjiku@email.com', '23456789'),
('Peter Mwangi', '734567890', 'peter.mwangi@email.com', '34567890'),
('Susan Akinyi', '745678901', 'susan.akinyi@email.com', '45678901'),
('James Otieno', '756789012', 'james.otieno@email.com', '56789012');

-- Insert sample Schools
INSERT INTO Schools (school_name, school_code, contact_person, phone_number) VALUES
('Nairobi Primary School', 'NPS001', 'Mr. Maina', '720000001'),
('Kibera Secondary School', 'KSS002', 'Mrs. Atieno', '720000002'),
('Westlands Academy', 'WA003', 'Mr. Omondi', '720000003'),
('Parklands High School', 'PHS004', 'Ms. Wambui', '720000004'),
('Mountain View School', 'MVS005', 'Mr. Kirui', '720000005');

-- Insert sample School Payment Methods
INSERT INTO SchoolPaymentMethods (school_id, method_type, account_number, is_default) VALUES
(1, 'Bank', '1234567890', TRUE),
(1, 'Paybill', '123456', FALSE),
(2, 'Till', '123456', TRUE),
(3, 'Bank', '0987654321', TRUE),
(4, 'Paybill', '654321', TRUE),
(5, 'Bank', '1122334455', TRUE);

-- Insert sample MFIs
INSERT INTO MicroFinance (name, contact_person, email, phone, agreement_terms) VALUES
('Jamil Microfinance', 'Ahmed Hassan', 'ahmed@jamilmfi.com', '733000001', 'Standard agreement terms apply'),
('Kenya Women MFI', 'Grace Mwende', 'grace@kwmfi.com', '733000002', 'Special terms for women entrepreneurs'),
('Rafiki Microfinance', 'David Njoroge', 'david@rafikimfi.com', '733000003', 'Flexible repayment schedules available'),
('Uwezo Financial Services', 'Lucy Wanjiru', 'lucy@uwezofs.com', '733000004', 'Education-focused financing');

-- Insert sample Students
INSERT INTO Students (parent_id, school_id, student_name, class, admission_number) VALUES
(1, 1, 'Brian Kamau', 'Grade 5', 'NPS2023001'),
(1, 1, 'Sarah Kamau', 'Grade 3', 'NPS2023002'),
(2, 2, 'Kevin Wanjiku', 'Form 2', 'KSS2023001'),
(3, 3, 'Lisa Mwangi', 'Form 1', 'WA2023001'),
(4, 4, 'Daniel Akinyi', 'Form 3', 'PHS2023001'),
(5, 5, 'Grace Otieno', 'Grade 6', 'MVS2023001');

-- Insert sample Loans with different statuses
INSERT INTO Loans (parent_id, student_id, school_id, mfi_id, amount_requested, amount_approved, status, created_at, disbursed_date, due_date) VALUES
-- Under Review
(1, 1, 1, NULL, 15000.00, NULL, 'Under Review', '2023-09-01 10:00:00', NULL, NULL),

-- Approved but not yet accepted
(2, 3, 2, 1, 20000.00, 18000.00, 'Approved (Pending Acceptance)', '2023-09-02 11:30:00', NULL, NULL),

-- Disbursed (waiting for school confirmation)
(3, 4, 3, 2, 25000.00, 25000.00, 'Disbursed', '2023-09-03 09:15:00', '2023-09-10 14:20:00', '2024-01-10'),

-- Repayment Active
(4, 5, 4, 3, 30000.00, 30000.00, 'Repayment Active', '2023-08-15 08:45:00', '2023-08-20 12:30:00', '2023-12-20'),

-- Cleared (fully repaid)
(5, 6, 5, 4, 12000.00, 12000.00, 'Cleared', '2023-07-10 13:20:00', '2023-07-15 10:45:00', '2023-11-15'),

-- Declined
(1, 2, 1, 1, 18000.00, NULL, 'Declined', '2023-09-04 15:30:00', NULL, NULL);

-- Insert sample Repayments
INSERT INTO Repayments (loan_id, installment_no, amount_due, amount_paid, due_date, paid_date, status) VALUES
-- For loan_id 4 (Repayment Active)
(4, 1, 7500.00, 7500.00, '2023-09-20', '2023-09-19', 'Paid'),
(4, 2, 7500.00, 7500.00, '2023-10-20', '2023-10-18', 'Paid'),
(4, 3, 7500.00, 0.00, '2023-11-20', NULL, 'Pending'),
(4, 4, 7500.00, 0.00, '2023-12-20', NULL, 'Pending'),

-- For loan_id 5 (Cleared)
(5, 1, 3000.00, 3000.00, '2023-08-15', '2023-08-14', 'Paid'),
(5, 2, 3000.00, 3000.00, '2023-09-15', '2023-09-13', 'Paid'),
(5, 3, 3000.00, 3000.00, '2023-10-15', '2023-10-12', 'Paid'),
(5, 4, 3000.00, 3000.00, '2023-11-15', '2023-11-10', 'Paid');

-- Insert sample Transactions
INSERT INTO Transactions (loan_id, payer_type, payer_id, amount, txn_type, payment_method, status, reference_no, txn_date) VALUES
-- Access Fees
(1, 'Parent', 1, 150.00, 'Access Fee', 'M-Pesa', 'Success', 'MPESA_123456', '2023-09-01 10:05:00'),
(2, 'Parent', 2, 150.00, 'Access Fee', 'M-Pesa', 'Success', 'MPESA_123457', '2023-09-02 11:35:00'),
(3, 'Parent', 3, 150.00, 'Access Fee', 'M-Pesa', 'Success', 'MPESA_123458', '2023-09-03 09:20:00'),
(4, 'Parent', 4, 150.00, 'Access Fee', 'M-Pesa', 'Success', 'MPESA_123459', '2023-08-15 08:50:00'),
(5, 'Parent', 5, 150.00, 'Access Fee', 'M-Pesa', 'Success', 'MPESA_123460', '2023-07-10 13:25:00'),
(6, 'Parent', 1, 150.00, 'Access Fee', 'M-Pesa', 'Success', 'MPESA_123461', '2023-09-04 15:35:00'),

-- Disbursements
(3, 'MFI', 2, 25000.00, 'Disbursement', 'Bank', 'Success', 'BANK_987654', '2023-09-10 14:20:00'),
(4, 'MFI', 3, 30000.00, 'Disbursement', 'Bank', 'Success', 'BANK_987655', '2023-08-20 12:30:00'),
(5, 'MFI', 4, 12000.00, 'Disbursement', 'Bank', 'Success', 'BANK_987656', '2023-07-15 10:45:00'),

-- Repayments
(4, 'Parent', 4, 7500.00, 'Repayment', 'M-Pesa', 'Success', 'MPESA_654321', '2023-09-19 14:15:00'),
(4, 'Parent', 4, 7500.00, 'Repayment', 'M-Pesa', 'Success', 'MPESA_654322', '2023-10-18 13:20:00'),
(5, 'Parent', 5, 3000.00, 'Repayment', 'M-Pesa', 'Success', 'MPESA_654323', '2023-08-14 09:30:00'),
(5, 'Parent', 5, 3000.00, 'Repayment', 'M-Pesa', 'Success', 'MPESA_654324', '2023-09-13 10:45:00'),
(5, 'Parent', 5, 3000.00, 'Repayment', 'M-Pesa', 'Success', 'MPESA_654325', '2023-10-12 11:20:00'),
(5, 'Parent', 5, 3000.00, 'Repayment', 'M-Pesa', 'Success', 'MPESA_654326', '2023-11-10 12:15:00'),

-- School Confirmations
(3, 'School', 3, 25000.00, 'Confirmation', 'System', 'Success', 'CONF_111111', '2023-09-11 09:00:00'),
(4, 'School', 4, 30000.00, 'Confirmation', 'System', 'Success', 'CONF_111112', '2023-08-21 10:30:00'),
(5, 'School', 5, 12000.00, 'Confirmation', 'System', 'Success', 'CONF_111113', '2023-07-16 11:45:00');

-- Insert sample Admins (with hashed passwords)
-- Note: In production, use password_hash() with proper algorithm
INSERT INTO Admins (full_name, email, phone, role, password_hash) VALUES
('Super Administrator', 'admin@paydebt.com', '710000000', 'Super Admin', MD5('admin123')),
('Finance Manager', 'finance@paydebt.com', '710000001', 'Finance', MD5('finance123')),
('Support Staff', 'support@paydebt.com', '710000002', 'Support', MD5('support123'));

-- Insert sample SMS Logs
INSERT INTO SMSLogs (phone, message, loan_id, status) VALUES
('712345678', 'Your loan application #1 for KES 15,000 has been received and is under review.', 1, 'Sent'),
('723456789', 'Your loan application #2 for KES 20,000 has been approved for KES 18,000. Please log in to accept the terms.', 2, 'Sent'),
('734567890', 'Your loan #3 of KES 25,000 has been disbursed to Nairobi Primary School. Repayment will begin next month.', 3, 'Sent'),
('745678901', 'Payment of KES 7,500 for loan #4 received. Thank you for your payment.', 4, 'Sent'),
('756789012', 'Your loan #5 has been fully repaid. Thank you for choosing PayDebt.', 5, 'Sent'),
('712345678', 'Your loan application #6 has been declined. Please contact support for more information.', 6, 'Sent');

-- Add password columns to existing tables
ALTER TABLE Parents ADD COLUMN password_hash VARCHAR(255) NOT NULL AFTER national_id;
ALTER TABLE Schools ADD COLUMN password_hash VARCHAR(255) NOT NULL AFTER phone_number;
ALTER TABLE MicroFinance ADD COLUMN password_hash VARCHAR(255) NOT NULL AFTER phone;

-- Update the dummy data with passwords (using MD5 for demo purposes)
UPDATE Parents SET password_hash = MD5('parent123') WHERE parent_id = 1;
UPDATE Parents SET password_hash = MD5('parent123') WHERE parent_id = 2;
UPDATE Parents SET password_hash = MD5('parent123') WHERE parent_id = 3;
UPDATE Parents SET password_hash = MD5('parent123') WHERE parent_id = 4;
UPDATE Parents SET password_hash = MD5('parent123') WHERE parent_id = 5;

UPDATE Schools SET password_hash = MD5('school123') WHERE school_id = 1;
UPDATE Schools SET password_hash = MD5('school123') WHERE school_id = 2;
UPDATE Schools SET password_hash = MD5('school123') WHERE school_id = 3;
UPDATE Schools SET password_hash = MD5('school123') WHERE school_id = 4;
UPDATE Schools SET password_hash = MD5('school123') WHERE school_id = 5;

UPDATE MicroFinance SET password_hash = MD5('mfi123') WHERE mfi_id = 1;
UPDATE MicroFinance SET password_hash = MD5('mfi123') WHERE mfi_id = 2;
UPDATE MicroFinance SET password_hash = MD5('mfi123') WHERE mfi_id = 3;
UPDATE MicroFinance SET password_hash = MD5('mfi123') WHERE mfi_id = 4;
