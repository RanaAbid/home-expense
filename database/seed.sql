-- Seed: categories, fixed templates, settings, committee. No fake transactions.

INSERT INTO categories (name, type, icon, color, is_active, sort_order) VALUES
('Grocery', 'expense', 'bi-basket', '#C4A36A', 1, 1),
('Utilities (Gas/Electricity/Water)', 'expense', 'bi-lightning-charge', '#B8956A', 1, 2),
('Internet & Mobile', 'expense', 'bi-wifi', '#8A7B6A', 1, 3),
('Transport/Fuel', 'expense', 'bi-fuel-pump', '#A67C52', 1, 4),
('Maid & Home Help', 'expense', 'bi-house-heart', '#C9A227', 1, 5),
('Committee', 'expense', 'bi-people', '#9A7B4F', 1, 6),
('Rent/Maintenance', 'expense', 'bi-building', '#7A6A58', 1, 7),
('Medical', 'expense', 'bi-heart-pulse', '#B76E79', 1, 8),
('Education', 'expense', 'bi-mortarboard', '#6B8F71', 1, 9),
('Shopping', 'expense', 'bi-bag', '#C4A36A', 1, 10),
('Dining Out', 'expense', 'bi-cup-hot', '#A6854E', 1, 11),
('Charity/Zakat', 'expense', 'bi-gift', '#6B8F71', 1, 12),
('Family Support', 'expense', 'bi-heart', '#B76E79', 1, 13),
('Miscellaneous', 'expense', 'bi-three-dots', '#8A7B6A', 1, 14),
('Salary', 'income', 'bi-briefcase', '#6B8F71', 1, 1),
('Business', 'income', 'bi-shop', '#C4A36A', 1, 2),
('Freelance', 'income', 'bi-laptop', '#A6854E', 1, 3),
('Rental', 'income', 'bi-house', '#8A7B6A', 1, 4),
('Other', 'income', 'bi-plus-circle', '#9A7B4F', 1, 5);

INSERT INTO fixed_templates (title, category_id, default_amount, due_day, is_active, sort_order, note)
SELECT 'Sui Gas — Ground Floor', id, NULL, 10, 1, 1, 'Variable bill — enter actual amount each month'
FROM categories WHERE name = 'Utilities (Gas/Electricity/Water)' AND type = 'expense' LIMIT 1;

INSERT INTO fixed_templates (title, category_id, default_amount, due_day, is_active, sort_order, note)
SELECT 'Sui Gas — First Floor', id, NULL, 10, 1, 2, 'Variable bill — enter actual amount each month'
FROM categories WHERE name = 'Utilities (Gas/Electricity/Water)' AND type = 'expense' LIMIT 1;

INSERT INTO fixed_templates (title, category_id, default_amount, due_day, is_active, sort_order, note)
SELECT 'Electricity — Ground Floor', id, NULL, 15, 1, 3, 'Variable bill — enter actual amount each month'
FROM categories WHERE name = 'Utilities (Gas/Electricity/Water)' AND type = 'expense' LIMIT 1;

INSERT INTO fixed_templates (title, category_id, default_amount, due_day, is_active, sort_order, note)
SELECT 'Electricity — First Floor', id, NULL, 15, 1, 4, 'Variable bill — enter actual amount each month'
FROM categories WHERE name = 'Utilities (Gas/Electricity/Water)' AND type = 'expense' LIMIT 1;

INSERT INTO fixed_templates (title, category_id, default_amount, due_day, is_active, sort_order, note)
SELECT 'Parking Fees', id, 2000.00, 5, 1, 5, NULL
FROM categories WHERE name = 'Transport/Fuel' AND type = 'expense' LIMIT 1;

INSERT INTO fixed_templates (title, category_id, default_amount, due_day, is_active, sort_order, note)
SELECT 'Internet Bill', id, 5000.00, 8, 1, 6, NULL
FROM categories WHERE name = 'Internet & Mobile' AND type = 'expense' LIMIT 1;

INSERT INTO fixed_templates (title, category_id, default_amount, due_day, is_active, sort_order, note)
SELECT 'House Maid Salary', id, 10000.00, 1, 1, 7, NULL
FROM categories WHERE name = 'Maid & Home Help' AND type = 'expense' LIMIT 1;

INSERT INTO fixed_templates (title, category_id, default_amount, due_day, is_active, sort_order, note)
SELECT 'Committee', id, 67500.00, 5, 1, 8, NULL
FROM categories WHERE name = 'Committee' AND type = 'expense' LIMIT 1;

INSERT INTO settings (`key`, `value`) VALUES
('app_name', 'Home Expenses'),
('currency', 'Rs'),
('opening_balance', '0'),
('start_month', '2027-01'),
('theme_default', 'dark'),
('setup_dismissed', '0');

INSERT INTO committee (title, monthly_amount, total_members, start_month, my_turn_month, note)
VALUES ('Family Committee', 67500.00, 10, '2027-01', '2027-10', 'Update members and turn month in Committee page');
