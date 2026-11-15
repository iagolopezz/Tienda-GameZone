<?php require_once 'db.php';
requiereLogin();
if (esAdmin()) { header('Location: admin.php'); exit; }
$uid = usuario()['id'];

// El usuario puede cancelar sus propios pedidos pendientes (se repone el stock)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'cancelar') {
    $ped = $db->pedidos->findOne(['_id' => oid($_POST['pedido_id'] ?? ''), 'usuario_id' => oid($uid), 'estado' => 'pendiente']);
    if ($ped) cancelarPedido($db, $ped['_id']);
    header('Location: historial.php'); exit;
}

include 'header.php';
$pedidos = $db->pedidos->find(['usuario_id' => oid($uid), 'estado' => ['$ne' => 'carrito']], ['sort' => ['fecha' => -1]])->toArray();
$colores = ['pendiente' => 'warning', 'aceptado' => 'success', 'cancelado' => 'danger'];
?>
<div class="container mt-4">
  <h2 class="titulo-seccion">Historial de compras</h2>
  <?php if (!$pedidos): ?><div class="alert alert-secondary text-center">Todavía no has comprado nada.</div><?php endif; ?>
  <?php foreach ($pedidos as $p): ?>
    <div class="tarjeta mb-3"><div class="cuerpo-tarjeta">
      <div class="d-flex justify-content-between">
        <h5>Pedido #<?= substr((string)$p['_id'], -6) ?> <small class="text-secondary"><?= h($p['fecha']) ?></small></h5>
        <span class="badge bg-<?= $colores[$p['estado']] ?> align-self-start"><?= ucfirst($p['estado']) ?></span>
      </div>
      <ul>
        <?php foreach ($p['lineas'] as $l): ?>
          <li><?= h($l['nombre']) ?> x<?= $l['cantidad'] ?> - <?= number_format($l['precio'] * $l['cantidad'], 2) ?> €</li>
        <?php endforeach; ?>
      </ul>
      <strong>Total: <span class="precio"><?= number_format(totalLineas($p['lineas']), 2) ?> €</span></strong>
      <?php if ($p['estado'] === 'pendiente'): ?>
        <form method="post" class="float-end">
          <input type="hidden" name="accion" value="cancelar">
          <input type="hidden" name="pedido_id" value="<?= (string)$p['_id'] ?>">
          <button class="btn btn-sm btn-outline-danger rounded-pill">Cancelar pedido</button>
        </form>
      <?php endif; ?>
    </div></div>
  <?php endforeach; ?>
</div>
<?php include 'footer.php'; ?>
