<?php include 'header.php';
$productos = $db->productos->find([], ['sort' => ['nombre' => 1]])->toArray();

// Productos que el usuario ya ha comprado (pedido pendiente o aceptado)
$comprados = [];
if ($u && !esAdmin()) {
    $peds = $db->pedidos->find(['usuario_id' => oid($u['id']), 'estado' => ['$in' => ['pendiente', 'aceptado']]]);
    foreach ($peds as $ped) foreach ($ped['lineas'] ?? [] as $l) $comprados[] = (string)$l['producto_id'];
}
?>
<div class="container mt-4">
  <h2 class="titulo-seccion">Tienda</h2>
  <?php if (isset($_GET['msg'])): ?><div class="alert alert-info"><?= h($_GET['msg']) ?></div><?php endif; ?>
  <div class="row">
    <?php foreach ($productos as $p): $pid = (string)$p['_id']; $yaComprado = in_array($pid, $comprados); ?>
      <div class="col-sm-6 col-lg-3 mb-4">
        <div class="tarjeta h-100 <?= $yaComprado ? 'comprado' : '' ?> <?= $p['stock'] < 1 ? 'agotado' : '' ?>">
          <div class="envoltura-imagen">
            <?php if ($yaComprado): ?><span class="badge bg-success cinta"><i class="bi bi-check-circle"></i> Comprado</span><?php endif; ?>
            <img src="img/<?= h($p['imagen']) ?>" class="imagen-tarjeta" alt="<?= h($p['nombre']) ?>">
          </div>
          <div class="cuerpo-tarjeta d-flex flex-column">
            <h5><?= h($p['nombre']) ?></h5>
            <p class="small text-secondary"><?= h($p['descripcion']) ?></p>
            <div class="mt-auto">
              <div class="d-flex justify-content-between align-items-center">
                <span class="precio"><?= number_format($p['precio'], 2) ?> €</span>
                <span class="small <?= $p['stock'] > 0 ? 'text-success' : 'text-danger' ?>">
                  <?= $p['stock'] > 0 ? 'Stock: ' . $p['stock'] : 'Agotado' ?></span>
              </div>
              <?php if (!$u): ?>
                <a href="login.php" class="btn boton-borde btn-sm w-100 mt-3">Inicia sesión para comprar</a>
              <?php elseif (!esAdmin()): ?>
                <form method="post" action="carrito.php" class="mt-3">
                  <input type="hidden" name="accion" value="anadir">
                  <input type="hidden" name="producto_id" value="<?= $pid ?>">
                  <button class="btn boton-cta btn-sm w-100" <?= $p['stock'] < 1 ? 'disabled' : '' ?>>
                    <?= $p['stock'] < 1 ? 'Sin stock' : '<i class="bi bi-cart-plus"></i> Añadir al carrito' ?></button>
                </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php include 'footer.php'; ?>
