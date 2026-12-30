-- OPTIONAL demo data. Never auto-imported. Run only if you want sample transactions.
-- Requires an existing admin user with id = 1.

INSERT INTO income (user_id, title, source, amount, income_date, payment_method, is_recurring, note)
VALUES (1, 'January Salary', 'Salary', 200000.00, '2027-01-01', 'bank', 1, 'Demo only');
