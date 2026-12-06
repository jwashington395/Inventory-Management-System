-- Sample data for table: warehouse (6 rows)
-- Run after inventory_schema.sql.

USE inventory_db;

INSERT INTO warehouse (warehouse_id, name, phone, address, city, state) VALUES
(1, 'Montgomery Distribution Center', '334-555-0101', '1200 Commerce Way', 'Montgomery', 'AL'),
(2, 'Birmingham Fulfillment Hub', '205-555-0142', '450 Industrial Blvd', 'Birmingham', 'AL'),
(3, 'Atlanta Regional Warehouse', '404-555-0178', '88 Logistics Pkwy', 'Atlanta', 'GA'),
(4, 'Mobile Coastal Depot', '251-555-0133', '720 Harbor Rd', 'Mobile', 'AL'),
(5, 'Huntsville Tech Warehouse', '256-555-0159', '3100 Research Dr', 'Huntsville', 'AL'),
(6, 'Nashville Central Warehouse', '615-555-0120', '510 Distribution Ln', 'Nashville', 'TN');
