<?php require_once 'db.php';
requiereAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear' || $accion === 'editar') {
        $datos = [
            'nombre' => trim($_POST['nombre']), 'descripcion' => trim($_POST['descripcion']),
            'precio' => max(0, (float)$_POST['precio']), 'stock' => max(0, (int)$_POST['stock']),
        ];
        $imagen = null;
        if (!empty($_FILES['imagen']['name']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']) && getimagesize($_FILES['imagen']['tmp_name'])) {
                $imagen = 'prod_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['imagen']['tmp_name'], __DIR__ . '/img/' . $imagen);
            }
        }
        if ($accion === 'crear' && $datos['nombre'] !== '') {
            $datos['imagen'] = $imagen ?? 'cyberpunk.jpg';
            $db->productos->insertOne($datos);
        } elseif ($accion === 'editar') {
            if ($imagen) $datos['imagen'] = $imagen;
            $db->productos->updateOne(['_id' => oid($_POST['id'])], ['$set' => $datos]);
        }
    }
    if ($accion === 'eliminar') {
        $db->productos->deleteOne(['_id' => oid($_POST['id'])]);
    }
    if ($accion === 'aceptar') {
        $db->pedidos->updateOne(['_id' => oid($_POST['pedido_id']), 'estado' => 'pendiente'], ['$set' => ['estado' => 'aceptado']]);
    }
    if ($accion === 'cancelar') {
        cancelarPedido($db, $_POST['pedido_id']); // repone el stock
    }
    header('Location: admin.php'); exit;
}

include 'header.php';
$productos = $db->productos->find([], ['sort' => ['nombre' => 1]])->toArray();
// El admin no ve carritos abiertos, solo pedidos ya confirmados (pendientes primero)
$pedidos = $db->pedidos->find(['estado' => ['$ne' => 'carrito']], ['sort' => ['fecha' => -1]])->toArray();
$orden = ['pendiente' => 0, 'aceptado' => 1, 'cancelado' => 2];
usort($pedidos, fn($a, $b) => $orden[$a['estado']] <=> $orden[$b['estado']]);
$colores = ['pendiente' => 'warning', 'aceptado' => 'success', 'cancelado' => 'danger'];
?>
<div class="container mt-4">
  <h2 class="titulo-seccion">Panel de administración</h2>

  <h4 class="mt-4">Pedidos</h4>
  <?php if (!$pedidos): ?><div class="alert alert-secondary">No hay pedidos.</div><?php endif; ?>
  <?php foreach ($pedidos as $p):
    $cli = $db->usuarios->findOne(['_id' => $p['usuario_id']]); ?>
    <div class="tarjeta mb-2"><div class="cuerpo-tarjeta">
      <div class="d-flex justify-content-between">
        <strong>Pedido #<?= substr((string)$p['_id'], -6) ?> · <?= h($cli['nombre'] ?? '?') ?> (<?= h($cli['email'] ?? '') ?>)</strong>
        <span class="badge bg-<?= $colores[$p['estado']] ?>"><?= ucfirst($p['estado']) ?></span>
      </div>
      <ul class="mb-1">
        <?php foreach ($p['lineas'] as $l): ?>
          <li><?= h($l['nombre']) ?> x<?= $l['cantidad'] ?></li>
        <?php endforeach; ?>
      </ul>
      Total: <span class="precio"><?= number_format(totalLineas($p['lineas']), 2) ?> €</span>
      <?php if ($p['estado'] !== 'cancelado'): ?>
        <form method="post" class="float-end d-flex gap-2">
          <input type="hidden" name="pedido_id" value="<?= (string)$p['_id'] ?>">
          <?php if ($p['estado'] === 'pendiente'): ?>
            <button name="accion" value="aceptar" class="btn btn-sm btn-success rounded-pill">Aceptar</button>
          <?php endif; ?>
          <button name="accion" value="cancelar" class="btn btn-sm btn-danger rounded-pill" onclick="return confirm('¿Cancelar y reponer stock?')">Cancelar</button>
        </form>
      <?php endif; ?>
    </div></div>
  <?php endforeach; ?>

  <h4 class="mt-5">Productos</h4>
  <div class="table-responsive">
  <table class="table align-middle">
    <tr><th>Imagen</th><th>Nombre</th><th>Descripción</th><th>Precio</th><th>Stock</th><th></th></tr>
    <?php foreach ($productos as $p): $f = 'form="f' . $p['_id'] . '"'; ?>
        <tr>
          <td><img src="img/<?= h($p['imagen']) ?>" width="70" class="rounded"><input <?= $f ?> type="file" name="imagen" class="form-control form-control-sm mt-1"></td>
          <td><input <?= $f ?> name="nombre" class="form-control form-control-sm" value="<?= h($p['nombre']) ?>"></td>
          <td><input <?= $f ?> name="descripcion" class="form-control form-control-sm" value="<?= h($p['descripcion']) ?>"></td>
          <td><input <?= $f ?> name="precio" type="number" step="0.01" min="0" class="form-control form-control-sm" value="<?= $p['precio'] ?>"></td>
          <td><input <?= $f ?> name="stock" type="number" min="0" class="form-control form-control-sm" value="<?= $p['stock'] ?>"></td>
          <td class="text-nowrap">
            <button <?= $f ?> name="accion" value="editar" class="btn btn-sm boton-cta">Guardar</button>
            <button <?= $f ?> name="accion" value="eliminar" class="btn btn-sm btn-danger rounded-pill" onclick="return confirm('¿Eliminar producto?')"><i class="bi bi-trash"></i></button>
          </td>
        </tr>
    <?php endforeach; ?>
  </table>
  </div>
  <?php foreach ($productos as $p): ?>
    <form id="f<?= $p['_id'] ?>" method="post" enctype="multipart/form-data"><input type="hidden" name="id" value="<?= (string)$p['_id'] ?>"></form>
  <?php endforeach; ?>

  <h4 class="mt-4">Añadir producto</h4>
  <form method="post" enctype="multipart/form-data" class="row g-2 caja">
    <input type="hidden" name="accion" value="crear">
    <div class="col-md-3"><input name="nombre" class="form-control" placeholder="Nombre" required></div>
    <div class="col-md-3"><input name="descripcion" class="form-control" placeholder="Descripción"></div>
    <div class="col-md-2"><input name="precio" type="number" step="0.01" min="0" class="form-control" placeholder="Precio" required></div>
    <div class="col-md-1"><input name="stock" type="number" min="0" class="form-control" placeholder="Stock" required></div>
    <div class="col-md-3"><input type="file" name="imagen" class="form-control" accept="image/*"></div>
    <div class="col-12"><button class="btn boton-cta"><i class="bi bi-plus-lg"></i> Añadir producto</button></div>
  </form>
</div>
<?php include 'footer.php'; ?>
