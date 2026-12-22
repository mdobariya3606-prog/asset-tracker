-- Sample data for local development only. Every account's password is Demo@2026.

INSERT INTO departments (id, name) VALUES (1, 'IT Support'), (2, 'Human Resources'), (3, 'Engineering');

INSERT INTO designations (id, name, department_id) VALUES
(1, 'IT Administrator', 1), (2, 'IT Manager', 1), (3, 'HR Manager', 2), (4, 'Software Engineer', 3), (5, 'Team Lead', 3);

INSERT INTO users (id, name, email, mobile, department_id, designation_id, role, password) VALUES
(1, 'Rajesh Varma', 'admin@example.com', '9811224401', 1, 1, 'ADMIN', '$2y$10$y0vdqHa1S9aDzEWov5FE0.aRe52ltJFH68rV0.1fg5pT.kuhm3nuK'),
(2, 'Priya Patel', 'hr@example.com', '9811224402', 2, 3, 'HR', '$2y$10$y0vdqHa1S9aDzEWov5FE0.aRe52ltJFH68rV0.1fg5pT.kuhm3nuK'),
(3, 'Suresh Bhat', 'manager@example.com', '9811224403', 1, 2, 'MANAGER', '$2y$10$y0vdqHa1S9aDzEWov5FE0.aRe52ltJFH68rV0.1fg5pT.kuhm3nuK'),
(4, 'Anjali Gupta', 'anjali@example.com', '9811224404', 3, 4, 'EMPLOYEE', '$2y$10$y0vdqHa1S9aDzEWov5FE0.aRe52ltJFH68rV0.1fg5pT.kuhm3nuK'),
(5, 'Rohan Desai', 'rohan@example.com', '9811224405', 3, 5, 'EMPLOYEE', '$2y$10$y0vdqHa1S9aDzEWov5FE0.aRe52ltJFH68rV0.1fg5pT.kuhm3nuK');

INSERT INTO categories (id, name) VALUES (1, 'Laptop'), (2, 'Monitor'), (3, 'Phone');
INSERT INTO vendors (id, name, address) VALUES (1, 'Example Computers', '12 Ring Road, Surat'), (2, 'Sample Systems', '4 Station Road, Ahmedabad');

INSERT INTO assets (id, name, category_id, brand, model, serial_number, purchase_date, warranty_date, vendor_id, cost, status) VALUES
(1, 'ThinkPad T14', 1, 'Lenovo', 'T14 Gen 5', 'LN-1001', '2026-01-10', '2029-01-09', 1, 98000, 'AVAILABLE'),
(2, 'UltraSharp 27', 2, 'Dell', 'U2724D', 'DL-2001', '2026-02-15', '2029-02-14', 2, 42000, 'AVAILABLE'),
(3, 'Pixel 9', 3, 'Google', 'Pixel 9', 'GP-3001', '2025-09-01', '2026-08-31', 1, 74000, 'REPAIR');

INSERT INTO notice_titles (title) VALUES ('Asset request approved'), ('Asset issued'), ('Asset returned'), ('Asset request rejected'), ('General notice'), ('Maintenance');
