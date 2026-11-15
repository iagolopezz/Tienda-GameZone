<?php require_once 'db.php';
requiereLogin();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $foto = usuario()['foto'];
    if ($nombre === '') {
        $msg = 'El nombre no puede estar vacío.';
    } else {
        // Subida de foto (solo imágenes jpg/png/gif/webp)
        if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']) && getimagesize($_FILES['foto']['tmp_name'])) {
                $foto = 'user' . usuario()['id'] . '_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['foto']['tmp_name'], __DIR__ . '/uploads/' . $foto);
            } else {
                $msg = 'La foto debe ser una imagen válida.';
            }
        }
        if ($msg === '') {
            $cambios = ['nombre' => $nombre, 'foto' => $foto];
            if (strlen($_POST['password'] ?? '') >= 4) $cambios['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $db->usuarios->updateOne(['_id' => oid(usuario()['id'])], ['$set' => $cambios]);
            $_SESSION['usuario']['nombre'] = $nombre;
            $_SESSION['usuario']['foto'] = $foto;
            $msg = 'Perfil actualizado correctamente.';
        }
    }
}
include 'header.php'; $u = usuario(); ?>
<div class="container mt-4" style="max-width:520px">
  <div class="caja">
    <h2 class="text-center">Mi perfil</h2>
    <?php if ($msg): ?><div class="alert alert-info"><?= h($msg) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <div class="mb-3 text-center">
        <?php if ($u['foto']): ?><img src="uploads/<?= h($u['foto']) ?>" width="120" height="120" class="rounded-circle avatar" style="width:120px;height:120px">
        <?php else: ?><span class="avatar avatar-letra" style="width:120px;height:120px;font-size:3rem"><?= h(strtoupper(mb_substr($u['nombre'],0,1))) ?></span><?php endif; ?>
      </div>
      <label class="form-label">Email</label>
      <input class="form-control mb-3" value="<?= h($u['email']) ?>" disabled>
      <label class="form-label">Nombre</label>
      <input name="nombre" class="form-control mb-3" value="<?= h($u['nombre']) ?>" required>
      <label class="form-label">Nueva contraseña (opcional)</label>
      <input type="password" name="password" class="form-control mb-3">
      <label class="form-label">Foto de perfil</label>
      <input type="file" name="foto" class="form-control mb-3" accept="image/*">
      <button class="btn boton-cta w-100">Guardar cambios</button>
    </form>
  </div>
</div>
<?php include 'footer.php'; ?>
