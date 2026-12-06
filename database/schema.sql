-- =====================================================
-- Inventory Management System: Schema Only (MySQL 8.0+)
-- Tables: customer, suppliers, warehouse, products,
--         orders, order_items, supplier_products, inventory
-- =====================================================

DROP DATABASE IF EXISTS inventory_db;
CREATE DATABASE inventory_db;
USE inventory_db;

-- -----------------------------------------------------
-- Core entities
-- -----------------------------------------------------
CREATE TABLE customer (
    customer_id    INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE suppliers (
    supplier_id    INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(100) NOT NULL,
    phone          VARCHAR(20),
    email          VARCHAR(100) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE warehouse (
    warehouse_id   INT AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(100) NOT NULL UNIQUE,
    phone          VARCHAR(20),
    address        VARCHAR(150) NOT NULL,
    city           VARCHAR(50)  NOT NULL,
    state          CHAR(2)      NOT NULL
) ENGINE=InnoDB;

CREATE TABLE products (
    product_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_name   VARCHAR(100) NOT NULL,
    category       VARCHAR(50)  NOT NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Customer orders (customer places orders, orders have products)
-- -----------------------------------------------------
CREATE TABLE orders (
    order_id       INT AUTO_INCREMENT PRIMARY KEY,
    customer_id    INT NOT NULL,
    order_time     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_customer
        FOREIGN KEY (customer_id) REFERENCES customer(customer_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE order_items (
    order_id       INT NOT NULL,
    product_id     INT NOT NULL,
    quantity       INT NOT NULL,
    unit_price     DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (order_id, product_id),
    CONSTRAINT fk_items_order
        FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_items_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_items_quantity CHECK (quantity > 0),
    CONSTRAINT chk_items_price    CHECK (unit_price >= 0)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Suppliers supply products
-- -----------------------------------------------------
CREATE TABLE supplier_products (
    supplier_id    INT NOT NULL,
    product_id     INT NOT NULL,
    supply_price   DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (supplier_id, product_id),
    CONSTRAINT fk_sp_supplier
        FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_sp_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_sp_price CHECK (supply_price >= 0)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- Warehouses store products
-- -----------------------------------------------------
CREATE TABLE inventory (
    warehouse_id      INT NOT NULL,
    product_id        INT NOT NULL,
    quantity_on_hand  INT NOT NULL DEFAULT 0,
    reorder_level     INT NOT NULL DEFAULT 0,
    PRIMARY KEY (warehouse_id, product_id),
    CONSTRAINT fk_inv_warehouse
        FOREIGN KEY (warehouse_id) REFERENCES warehouse(warehouse_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_inv_product
        FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_inv_qty     CHECK (quantity_on_hand >= 0),
    CONSTRAINT chk_inv_reorder CHECK (reorder_level >= 0)
) ENGINE=InnoDB;
