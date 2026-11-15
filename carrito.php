<?php require_once 'db.php';
requiereLogin();
if (esAdmin()) { header('Location: admin.php'); exit; }
$uid = usuario()['id'];
$filtroCarrito = ['usuario_id' => oid($uid), 'estado' => 'carrito'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'anadir') {
        $pid = oid($_POST['producto_id'] ?? '');
        // Resta 1 de stock solo si queda al menos 1 (operación atómica, sin stock negativo)
        $r = $db->productos->updateOne(['_id' => $pid, 'stock' => ['$gte' => 1]], ['$inc' => ['stock' => -1]]);
        if ($r->getModifiedCount() === 1) {
            $p = $db->productos->findOne(['_id' => $pid]);
            // Crea el carrito si no existe
            $db->pedidos->updateOne($filtroCarrito, ['$setOnInsert' => ['fecha' => date('Y-m-d H:i:s'), 'lineas' => []]], ['upsert' => true]);
            // Si el producto ya está en el carrito suma 1; si no, añade la línea
            $r2 = $db->pedidos->updateOne($filtroCarrito + ['lineas.producto_id' => $pid], ['$inc' => ['lineas.$.cantidad' => 1]]);
            if ($r2->getMatchedCount() === 0) {
                $db->pedidos->updateOne($filtroCarrito, ['$push' => ['lineas' => [
                    'producto_id' => $pid, 'nombre' => $p['nombre'], 'imagen' => $p['imagen'],
                    'precio' => (float)$p['precio'], 'cantidad' => 1,
                ]]]);
            }
            header('Location: tienda.php?msg=' . urlencode('Producto añadido al carrito')); exit;
        }
        header('Location: tienda.php?msg=' . urlencode('No hay stock disponible')); exit;
    }

    if ($accion === 'quitar') {
        // Quita una línea del carrito y repone su stock
        $pid = oid($_POST['producto_id'] ?? '');
        $c = $db->pedidos->findOne($filtroCarrito);
        if ($c) {
            $r = $db->pedidos->updateOne(['_id' => $c['_id']], ['$pull' => ['lineas' => ['producto_id' => $pid]]]);
            if ($r->getModifiedCount() === 1) {
                reponerStock($db, array_filter($c['lineas'], fn($l) => $l['producto_id'] == $pid));
            }
        }
    }

    if ($accion === 'confirmar') {
        $db->pedidos->updateOne($filtroCarrito + ['lineas.0' => ['$exists' => true]],
            ['$set' => ['estado' => 'pendiente', 'fecha' => date('Y-m-d H:i:s')]]);
        header('Location: historial.php'); exit;
    }

    if ($accion === 'vaciar') {
        $c = $db->pedidos->findOneAndDelete($filtroCarrito);
        if ($c) reponerStock($db, $c['lineas'] ?? []);
    }
    header('Location: carrito.php'); exit;
}

include 'header.php';
$c = $db->pedidos->findOne($filtroCarrito);
$lineas = $c['lineas'] ?? [];
?>
<div class="container mt-4">
  <h2 class="titulo-seccion">Mi carrito</h2>
  <?php if (!$lineas): ?>
    <div class="alert alert-secondary text-center">Tu carrito está vacío. <a href="tienda.php">Ir a la tienda</a></div>
  <?php else: ?>
    <table class="table align-middle">
      <tr><th></th><th>Juego</th><th>Precio</th><th>Cant.</th><th>Subtotal</th><th></th></tr>
      <?php foreach ($lineas as $l): ?>
        <tr>
          <td><img src="img/<?= h($l['imagen']) ?>" width="100" class="rounded"></td>
          <td><?= h($l['nombre']) ?></td>
          <td><?= number_format($l['precio'], 2) ?> €</td>
          <td><?= $l['cantidad'] ?></td>
          <td class="precio"><?= number_format($l['precio'] * $l['cantidad'], 2) ?> €</td>
          <td>
            <form method="post">
              <input type="hidden" name="accion" value="quitar">
              <input type="hidden" name="producto_id" value="<?= (string)$l['producto_id'] ?>">
              <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
    <h4 class="text-end">Total: <span class="precio fs-3"><?= number_format(totalLineas($lineas), 2) ?> €</span></h4>
    <div class="d-flex justify-content-end gap-2 mt-3">
      <form method="post"><input type="hidden" name="accion" value="vaciar"><button class="btn btn-outline-danger rounded-pill">Vaciar carrito</button></form>
      <form method="post"><input type="hidden" name="accion" value="confirmar"><button class="btn boton-cta">Confirmar compra</button></form>
    </div>
  <?php endif; ?>
</div>
<?php include 'footer.php'; ?>
