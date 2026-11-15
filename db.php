<?php
// Conexión a MongoDB Atlas. Crea el admin y los productos de ejemplo la primera vez.
require '/var/www/vendor/autoload.php';
session_start();

$client = new MongoDB\Client(getenv('MONGODB_URI'), [], [
    'typeMap' => ['root' => 'array', 'document' => 'array', 'array' => 'array'],
]);
$db = $client->selectDatabase(getenv('MONGODB_DB') ?: 'tienda');

// Datos iniciales
if ($db->usuarios->countDocuments() == 0) {
    $db->usuarios->createIndex(['email' => 1], ['unique' => true]);
    $db->usuarios->insertOne([
        'nombre' => 'Administrador', 'email' => 'admin@tienda.com',
        'password' => password_hash('admin123', PASSWORD_DEFAULT), 'rol' => 'admin', 'foto' => null,
    ]);
}
if ($db->productos->countDocuments() == 0) {
    $db->productos->insertMany([
        ['nombre' => 'Cyberpunk 2077', 'descripcion' => 'RPG de mundo abierto en Night City.', 'precio' => 29.99, 'stock' => 10, 'imagen' => 'cyberpunk.jpg'],
        ['nombre' => 'The Witcher 3', 'descripcion' => 'Las aventuras de Geralt de Rivia.', 'precio' => 19.99, 'stock' => 8, 'imagen' => 'witcher3.jpg'],
        ['nombre' => 'Elden Ring', 'descripcion' => 'Aventura de acción en las Tierras Intermedias.', 'precio' => 59.99, 'stock' => 5, 'imagen' => 'eldenring.jpg'],
        ['nombre' => 'Hollow Knight', 'descripcion' => 'Metroidvania en el reino de Hallownest.', 'precio' => 14.99, 'stock' => 12, 'imagen' => 'hollowknight.jpg'],
        ['nombre' => 'Stardew Valley', 'descripcion' => 'Granja, pesca y vida tranquila.', 'precio' => 13.99, 'stock' => 15, 'imagen' => 'stardew.jpg'],
        ['nombre' => 'Portal 2', 'descripcion' => 'Puzles con portales y mucho humor.', 'precio' => 9.99, 'stock' => 7, 'imagen' => 'portal2.jpg'],
        ['nombre' => 'Terraria', 'descripcion' => 'Explora, construye y sobrevive.', 'precio' => 9.99, 'stock' => 20, 'imagen' => 'terraria.jpg'],
        ['nombre' => 'Hades', 'descripcion' => 'Roguelike de acción en el inframundo.', 'precio' => 24.99, 'stock' => 0, 'imagen' => 'hades.jpg'],
    ]);
}

// ---------- Funciones útiles ----------
function usuario() { return $_SESSION['usuario'] ?? null; }
function esAdmin() { return usuario() && usuario()['rol'] === 'admin'; }
function requiereLogin() { if (!usuario()) { header('Location: login.php'); exit; } }
function requiereAdmin() { if (!esAdmin()) { header('Location: index.php'); exit; } }
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Convierte un id de texto en ObjectId (si no es válido devuelve uno que no existe)
function oid($id) {
    try { return new MongoDB\BSON\ObjectId((string)$id); }
    catch (Throwable $e) { return new MongoDB\BSON\ObjectId('000000000000000000000000'); }
}

function carritoAbierto($db, $uid) {
    return $db->pedidos->findOne(['usuario_id' => oid($uid), 'estado' => 'carrito']);
}

// Devuelve al stock las unidades de una lista de líneas
function reponerStock($db, $lineas) {
    foreach ($lineas as $l) {
        $db->productos->updateOne(['_id' => $l['producto_id']], ['$inc' => ['stock' => $l['cantidad']]]);
    }
}

// Cancela un pedido y repone el stock. Solo repone una vez aunque se pulse dos veces.
function cancelarPedido($db, $pedidoId) {
    $ped = $db->pedidos->findOneAndUpdate(
        ['_id' => oid($pedidoId), 'estado' => ['$ne' => 'cancelado']],
        ['$set' => ['estado' => 'cancelado']]
    );
    if ($ped) reponerStock($db, $ped['lineas'] ?? []);
}

function totalLineas($lineas) {
    $t = 0;
    foreach ($lineas as $l) $t += $l['precio'] * $l['cantidad'];
    return $t;
}
