-- Gives every sample customer the password:  password123
-- (the sample data only has placeholder hashes, so nobody can log in until this runs)
-- Run after loading the sample data. Not for production use.
USE inventory_db;

UPDATE customer SET password_hash = '$2b$12$oRvwpnYe7IbIsuWdbAmH6.xiZuduZNcK3T81R70PmcOTRvsVJlCA2' WHERE customer_id > 0;
