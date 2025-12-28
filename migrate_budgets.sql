-- Migration script to update existing budgets table
-- Run this if you already have the old budget structure

-- Backup existing data (optional)
CREATE TABLE IF NOT EXISTS budgets_backup AS SELECT * FROM budgets;

-- Drop old budgets table
DROP TABLE IF EXISTS budgets;

-- Create new budgets table with updated structure
CREATE TABLE IF NOT EXISTS budgets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    budget_amount DECIMAL(10, 2) NOT NULL,
    budget_type ENUM('weekly', 'monthly', 'yearly') DEFAULT 'monthly',
    period_key VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_period (user_id, budget_type, period_key)
);

-- Migrate old data if backup exists
-- Uncomment the following lines if you want to migrate old monthly budgets
-- INSERT INTO budgets (user_id, budget_amount, budget_type, period_key, created_at)
-- SELECT user_id, monthly_budget, 'monthly', month_year, created_at
-- FROM budgets_backup;
