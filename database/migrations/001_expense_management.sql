USE hotel_room_manager;

INSERT IGNORE INTO roles (role_name, description) VALUES
('ADMIN', 'Full system access'),
('MANAGER', 'Manages property operations'),
('RECEPTIONIST', 'Handles reservations and guests'),
('HOUSEKEEPING', 'Handles room cleaning and inspections'),
('MAINTENANCE', 'Handles repairs and maintenance'),
('ACCOUNTANT', 'Handles invoices and payments');

CREATE TABLE IF NOT EXISTS expense_categories (
    category_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    property_id BIGINT UNSIGNED NOT NULL,
    category_name VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (category_id),
    UNIQUE KEY uq_expense_category_name (property_id, category_name),
    KEY idx_expense_category_active (property_id, is_active),
    CONSTRAINT fk_expense_category_property
        FOREIGN KEY (property_id) REFERENCES properties(property_id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS expenses (
    expense_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    property_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    expense_title VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    amount DECIMAL(12,2) NOT NULL,
    expense_date DATE NOT NULL,
    vendor VARCHAR(150) DEFAULT NULL,
    payment_method ENUM('CASH','BANK_TRANSFER','CREDIT_CARD','DEBIT_CARD','GCASH','MAYA','OTHER')
        NOT NULL DEFAULT 'CASH',
    reference_number VARCHAR(100) DEFAULT NULL,
    expense_status ENUM('RECORDED','VOID') NOT NULL DEFAULT 'RECORDED',
    created_by BIGINT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (expense_id),
    KEY idx_expenses_property_date (property_id, expense_date),
    KEY idx_expenses_category (category_id),
    KEY idx_expenses_status (property_id, expense_status),
    CONSTRAINT fk_expenses_property
        FOREIGN KEY (property_id) REFERENCES properties(property_id)
        ON DELETE CASCADE,
    CONSTRAINT fk_expenses_category
        FOREIGN KEY (category_id) REFERENCES expense_categories(category_id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_expenses_user
        FOREIGN KEY (created_by) REFERENCES users(user_id)
        ON DELETE SET NULL,
    CONSTRAINT chk_expense_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
