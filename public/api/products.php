<?php
declare(strict_types=1);

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

function respond($status, $data) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function findProduct($pdo, $id) {
    $stmt = $pdo->prepare(
        'SELECT * FROM products WHERE id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);

// GET
if ($method === 'GET') {
    if (!isset($_GET['id'])) {
        $stmt = $pdo->prepare('SELECT * FROM products ORDER BY id');
        $stmt->execute();
        respond(200, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    $product = $id > 0 ? findProduct($pdo, $id) : false;

    if (!$product) {
        respond(404, ['error' => 'not found']);
    }

    respond(200, $product);
}

// POST and PUT
if ($method === 'POST' || $method === 'PUT') {

    if ($method === 'PUT') {
        if (!$id || $id < 1 || !findProduct($pdo, $id)) {
            respond(404, ['error' => 'not found']);
        }
    }

    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        $data = [];
    }

    $name = $data['name'] ?? null;
    $price = $data['price'] ?? null;
    $stock = $data['stock'] ?? 0;

    $errors = [];

    if (!is_string($name) || trim($name) === '' ||
        strlen($name) > 100) {
        $errors['name'] = 'Name must be 1-100 characters';
    }

    if (!is_numeric($price) || $price < 0) {
        $errors['price'] = 'Price must be a non-negative number';
    }

    if (!is_int($stock) || $stock < 0) {
        $errors['stock'] = 'Stock must be a non-negative integer';
    }

    if ($errors) {
        respond(422, [
            'error' => 'validation',
            'fields' => $errors
        ]);
    }

    if ($method === 'POST') {
        $stmt = $pdo->prepare(
            'INSERT INTO products (name, price, stock)
             VALUES (?, ?, ?)'
        );

        $stmt->execute([$name, $price, $stock]);
        $newId = (int) $pdo->lastInsertId();

        respond(201, findProduct($pdo, $newId));
    }

    $stmt = $pdo->prepare(
        'UPDATE products
         SET name = ?, price = ?, stock = ?
         WHERE id = ?'
    );

    $stmt->execute([$name, $price, $stock, $id]);

    respond(200, findProduct($pdo, $id));
}

// DELETE
if ($method === 'DELETE') {
    if (!$id || $id < 1) {
        respond(404, ['error' => 'not found']);
    }

    $stmt = $pdo->prepare(
        'DELETE FROM products WHERE id = ?'
    );

    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        respond(404, ['error' => 'not found']);
    }

    respond(200, ['deleted' => true]);
}

respond(405, ['error' => 'method not allowed']);