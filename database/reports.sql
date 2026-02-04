-- Stok ve Müşteri Takip Sistemi - Rapor Sorguları
-- phpMyAdmin SQL sekmesinde veya MySQL konsolunda çalıştırabilirsiniz.
-- Önce: USE stok_takip;

-- ========== 1. Dashboard İstatistikleri ==========
SELECT COUNT(*) as total_products FROM products;
SELECT COALESCE(SUM(stock * purchase_price), 0) as total_stock_value FROM products;
SELECT COUNT(*) as total_customers FROM customers;
SELECT COALESCE(SUM(balance), 0) as total_debt FROM customers WHERE balance > 0;

-- Son 5 işlem
SELECT t.date, p.name as product_name, COALESCE(c.name, t.supplier) as customer_or_supplier, t.type, t.total
FROM transactions t
LEFT JOIN products p ON t.product_id = p.id
LEFT JOIN customers c ON t.customer_id = c.id
ORDER BY t.date DESC LIMIT 5;

-- Düşük stok uyarısı
SELECT name, stock, min_stock,
  CASE WHEN stock = 0 THEN 'Stok Yok' WHEN stock <= min_stock THEN 'Kritik Seviye' END as status
FROM products WHERE stock <= min_stock ORDER BY stock ASC;

-- ========== 2. Ürün Raporları ==========
-- Kategori bazlı stok ve değer
SELECT category, COUNT(*) as product_count, SUM(stock) as total_stock,
  SUM(stock * purchase_price) as stock_cost, SUM(stock * sale_price) as stock_value,
  SUM(stock * (sale_price - purchase_price)) as potential_profit
FROM products GROUP BY category;

-- En çok satan ürünler (ilk 10)
SELECT p.name, p.code, SUM(t.quantity) as total_sold, SUM(t.total) as total_revenue,
  SUM(t.quantity * (t.price - p.purchase_price)) as total_profit
FROM transactions t JOIN products p ON t.product_id = p.id
WHERE t.type = 'satis' GROUP BY t.product_id ORDER BY total_sold DESC LIMIT 10;

-- ========== 3. Müşteri ve Borç ==========
-- Borçlu müşteriler
SELECT c.name, c.phone, c.balance as debt_amount
FROM customers c WHERE c.balance > 0 ORDER BY c.balance DESC;

-- ========== 4. Satış Özeti ==========
-- Son 30 gün günlük satış
SELECT DATE(date) as sale_date, COUNT(*) as transaction_count,
  SUM(CASE WHEN type = 'satis' THEN total ELSE 0 END) as total_sales,
  SUM(CASE WHEN type = 'alis' THEN total ELSE 0 END) as total_purchases
FROM transactions WHERE date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY DATE(date) ORDER BY sale_date DESC;

-- Ödeme şekli dağılımı
SELECT payment, COUNT(*) as transaction_count, SUM(total) as total_amount
FROM transactions WHERE type = 'satis' GROUP BY payment;
