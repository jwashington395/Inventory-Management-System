-- Sample data for table: suppliers (12 rows)
-- Run after inventory_schema.sql.
-- password_hash values are placeholders, not real hashes.

USE inventory_db;

INSERT INTO suppliers (supplier_id, name, phone, email, password_hash) VALUES
(1, 'TechSource Distributors', '256-555-0110', 'sales@techsource.example.com', '$2b$12$placeholderhashforsupplier00100000000000000000000'),
(2, 'Peak Office Wholesale', '334-555-0123', 'orders@peakoffice.example.com', '$2b$12$placeholderhashforsupplier00200000000000000000000'),
(3, 'Southern Furniture Co.', '205-555-0137', 'info@southernfurn.example.com', '$2b$12$placeholderhashforsupplier00300000000000000000000'),
(4, 'Bright Accessories Inc.', '404-555-0149', 'supply@brightacc.example.com', '$2b$12$placeholderhashforsupplier00400000000000000000000'),
(5, 'Gulf Coast Electronics', '251-555-0152', 'sales@gulfcoastelec.example.com', '$2b$12$placeholderhashforsupplier00500000000000000000000'),
(6, 'Magnolia Paper & Supply', '334-555-0166', 'orders@magnoliapaper.example.com', '$2b$12$placeholderhashforsupplier00600000000000000000000'),
(7, 'Cedar Ridge Furnishings', '615-555-0171', 'info@cedarridge.example.com', '$2b$12$placeholderhashforsupplier00700000000000000000000'),
(8, 'Summit Safety Products', '205-555-0184', 'sales@summitsafety.example.com', '$2b$12$placeholderhashforsupplier00800000000000000000000'),
(9, 'Capital City Breakroom Supply', '334-555-0195', 'orders@capcitybreak.example.com', '$2b$12$placeholderhashforsupplier00900000000000000000000'),
(10, 'Delta Office Solutions', '256-555-0203', 'hello@deltaoffice.example.com', '$2b$12$placeholderhashforsupplier01000000000000000000000'),
(11, 'Riverbend Wholesale', '404-555-0218', 'sales@riverbend.example.com', '$2b$12$placeholderhashforsupplier01100000000000000000000'),
(12, 'Heritage Tech Components', '256-555-0227', 'support@heritagetech.example.com', '$2b$12$placeholderhashforsupplier01200000000000000000000');
