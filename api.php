<?php
/**
 * Stok ve Müşteri Takip Sistemi - REST API
 * XAMPP (Apache + MySQL + PHP) ile kullanım için
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$config = require __DIR__ . '/config.php';
try {
    $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Veritabanı bağlantısı kurulamadı: ' . $e->getMessage()]);
    exit;
}

function toCamel($row) {
    if (!$row) return $row;
    $out = [];
    foreach ($row as $k => $v) {
        $key = lcfirst(str_replace('_', '', ucwords($k, '_')));
        $out[$key] = $v;
    }
    return $out;
}

function getPath() {
    $path = isset($_SERVER['PATH_INFO']) ? $_SERVER['PATH_INFO'] : '';
    if ($path === '' && isset($_SERVER['REQUEST_URI'])) {
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        if (preg_match('#/api\.php(.*)$#', $uri, $m)) $path = $m[1];
    }
    $path = trim($path, '/');
    return $path ? explode('/', $path) : [];
}

$path = getPath();
$method = $_SERVER['REQUEST_METHOD'];
// URL: api.php/api/products veya api.php/api/products/5
$resource = ($path[0] === 'api' && isset($path[1])) ? $path[1] : ($path[0] ?? '');
$id = null;
if ($path[0] === 'api' && isset($path[2]) && is_numeric($path[2])) {
    $id = (int)$path[2];
} elseif (isset($path[1]) && is_numeric($path[1])) {
    $id = (int)$path[1];
}

// --- PRODUCTS ---
if ($resource === 'products') {
    if ($method === 'GET') {
        $stmt = $pdo->query("SELECT * FROM products ORDER BY id");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(array_map('toCamel', $rows));
        exit;
    }
    if ($method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $stmt = $pdo->prepare("INSERT INTO products (code, name, category, purchase_price, sale_price, stock, min_stock, description) VALUES (?,?,?,?,?,?,?,?)");
        $stmt->execute([
            $in['code'] ?? '',
            $in['name'] ?? '',
            $in['category'] ?? null,
            (float)($in['purchasePrice'] ?? 0),
            (float)($in['salePrice'] ?? 0),
            (int)($in['stock'] ?? 0),
            (int)($in['minStock'] ?? 5),
            $in['description'] ?? null
        ]);
        echo json_encode(toCamel(array_merge(['id' => $pdo->lastInsertId()], $in)));
        exit;
    }
    if (($method === 'PUT' || $method === 'DELETE') && $id) {
        if ($method === 'PUT') {
            $in = json_decode(file_get_contents('php://input'), true) ?: [];
            $pdo->prepare("UPDATE products SET code=?, name=?, category=?, purchase_price=?, sale_price=?, stock=?, min_stock=?, description=? WHERE id=?")->execute([
                $in['code'] ?? '', $in['name'] ?? '', $in['category'] ?? null,
                (float)($in['purchasePrice'] ?? 0), (float)($in['salePrice'] ?? 0),
                (int)($in['stock'] ?? 0), (int)($in['minStock'] ?? 5), $in['description'] ?? null, $id
            ]);
            echo json_encode(['ok' => true]);
        } else {
            $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$id]);
            echo json_encode(['ok' => true]);
        }
        exit;
    }
}

// --- CUSTOMERS ---
if ($resource === 'customers') {
    if ($method === 'GET') {
        $stmt = $pdo->query("SELECT * FROM customers ORDER BY id");
        echo json_encode(array_map('toCamel', $stmt->fetchAll(PDO::FETCH_ASSOC)));
        exit;
    }
    if ($method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $pdo->prepare("INSERT INTO customers (name, phone, email, address, balance) VALUES (?,?,?,?,?)")->execute([
            $in['name'] ?? '', $in['phone'] ?? '', $in['email'] ?? null, $in['address'] ?? null, (float)($in['balance'] ?? 0)
        ]);
        echo json_encode(toCamel(array_merge(['id' => $pdo->lastInsertId()], $in)));
        exit;
    }
    if (($method === 'PUT' || $method === 'DELETE') && $id) {
        if ($method === 'PUT') {
            $in = json_decode(file_get_contents('php://input'), true) ?: [];
            $pdo->prepare("UPDATE customers SET name=?, phone=?, email=?, address=?, balance=? WHERE id=?")->execute([
                $in['name'] ?? '', $in['phone'] ?? '', $in['email'] ?? null, $in['address'] ?? null, (float)($in['balance'] ?? 0), $id
            ]);
            echo json_encode(['ok' => true]);
        } else {
            $pdo->prepare("DELETE FROM customers WHERE id = ?")->execute([$id]);
            echo json_encode(['ok' => true]);
        }
        exit;
    }
}

// --- TRANSACTIONS ---
if ($resource === 'transactions') {
    if ($method === 'GET') {
        $stmt = $pdo->query("SELECT * FROM transactions ORDER BY date DESC");
        echo json_encode(array_map('toCamel', $stmt->fetchAll(PDO::FETCH_ASSOC)));
        exit;
    }
    if ($method === 'POST') {
        $in = json_decode(file_get_contents('php://input'), true) ?: [];
        $type = $in['type'] ?? 'satis';
        $productId = (int)($in['productId'] ?? 0);
        $quantity = (int)($in['quantity'] ?? 0);
        $price = (float)($in['price'] ?? 0);
        $total = (float)($in['total'] ?? 0);
        $customerId = !empty($in['customerId']) ? (int)$in['customerId'] : null;
        $supplier = $in['supplier'] ?? null;
        $payment = $in['payment'] ?? 'nakit';
        $note = $in['note'] ?? null;
        $date = $in['date'] ?? date('Y-m-d H:i:s');

        $product = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $product->execute([$productId]);
        $product = $product->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            http_response_code(400);
            echo json_encode(['error' => 'Ürün bulunamadı']);
            exit;
        }
        if ($type === 'satis' && (int)$product['stock'] < $quantity) {
            http_response_code(400);
            echo json_encode(['error' => 'Yetersiz stok']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO transactions (type, date, product_id, quantity, price, total, customer_id, supplier, payment, note) VALUES (?,?,?,?,?,?,?,?,?,?)")
                ->execute([$type, $date, $productId, $quantity, $price, $total, $customerId, $supplier, $payment, $note]);

            if ($type === 'satis') {
                $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$quantity, $productId]);
                if ($customerId && $payment === 'veresiye') {
                    $pdo->prepare("UPDATE customers SET balance = balance + ? WHERE id = ?")->execute([$total, $customerId]);
                }
            } else {
                $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")->execute([$quantity, $productId]);
            }
            $pdo->commit();
            echo json_encode(['id' => $pdo->lastInsertId(), 'ok' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }
    if ($method === 'DELETE' && $id) {
        $t = $pdo->prepare("SELECT * FROM transactions WHERE id = ?");
        $t->execute([$id]);
        $t = $t->fetch(PDO::FETCH_ASSOC);
        if (!$t) {
            http_response_code(404);
            echo json_encode(['error' => 'İşlem bulunamadı']);
            exit;
        }
        $pdo->beginTransaction();
        try {
            if ($t['type'] === 'satis') {
                $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")->execute([$t['quantity'], $t['product_id']]);
                if ($t['customer_id'] && $t['payment'] === 'veresiye') {
                    $pdo->prepare("UPDATE customers SET balance = balance - ? WHERE id = ?")->execute([$t['total'], $t['customer_id']]);
                }
            } else {
                $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$t['quantity'], $t['product_id']]);
            }
            $pdo->prepare("DELETE FROM transactions WHERE id = ?")->execute([$id]);
            $pdo->commit();
            echo json_encode(['ok' => true]);
        } catch (Exception $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(['error' => $e->getMessage()]);
        }
        exit;
    }
}

// --- PAYMENTS ---
if ($resource === 'payments' && $method === 'POST') {
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $customerId = (int)($in['customerId'] ?? 0);
    $type = $in['type'] ?? 'tahsilat';
    $amount = (float)($in['amount'] ?? 0);
    $date = $in['date'] ?? date('Y-m-d H:i:s');
    $description = $in['description'] ?? null;

    $pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO payments (customer_id, type, amount, date, description) VALUES (?,?,?,?,?)")
            ->execute([$customerId, $type, $amount, $date, $description]);
        if ($type === 'tahsilat') {
            $pdo->prepare("UPDATE customers SET balance = balance - ? WHERE id = ?")->execute([$amount, $customerId]);
        } else {
            $pdo->prepare("UPDATE customers SET balance = balance + ? WHERE id = ?")->execute([$amount, $customerId]);
        }
        $pdo->commit();
        echo json_encode(['id' => $pdo->lastInsertId(), 'ok' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Endpoint bulunamadı']);
