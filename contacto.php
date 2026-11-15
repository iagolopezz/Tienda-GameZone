<?php include 'header.php';
$msg = ''; $tipo = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? ''); $email = trim($_POST['email'] ?? ''); $texto = trim($_POST['mensaje'] ?? '');
    if ($nombre && filter_var($email, FILTER_VALIDATE_EMAIL) && $texto) {
        $db->mensajes->insertOne(['nombre' => $nombre, 'email' => $email, 'mensaje' => $texto, 'fecha' => date('Y-m-d H:i:s')]);
        $msg = '¡Mensaje enviado! Te responderemos pronto.';
    } else { $msg = 'Rellena todos los campos correctamente.'; $tipo = 'danger'; }
}
?>
<div class="container mt-4" style="max-width:620px">
  <div class="caja">
    <h2 class="text-center">Contacto</h2>
    <p class="text-center text-secondary">¿Dudas con un pedido o un juego? Escríbenos.</p>
    <?php if ($msg): ?><div class="alert alert-<?= $tipo ?>"><?= h($msg) ?></div><?php endif; ?>
    <form method="post">
      <input name="nombre" class="form-control mb-3" placeholder="Tu nombre" value="<?= h($u['nombre'] ?? '') ?>" required>
      <input type="email" name="email" class="form-control mb-3" placeholder="Tu email" value="<?= h($u['email'] ?? '') ?>" required>
      <textarea name="mensaje" rows="5" class="form-control mb-3" placeholder="Tu mensaje" required></textarea>
      <button class="btn boton-cta w-100"><i class="bi bi-send"></i> Enviar</button>
    </form>
  </div>
</div>
<?php include 'footer.php'; ?>
