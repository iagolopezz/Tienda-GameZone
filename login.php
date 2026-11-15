<?php require_once 'db.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';
    if (($_POST['accion'] ?? '') === 'registro') {
        $nombre = trim($_POST['nombre'] ?? '');
        if ($nombre === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 4) {
            $error = 'Rellena todos los campos (contraseña mínimo 4 caracteres).';
        } elseif ($db->usuarios->findOne(['email' => $email])) {
            $error = 'Ese email ya está registrado.';
        } else {
            // Los registros siempre son "comprador"; el admin solo se crea en la BD
            $db->usuarios->insertOne([
                'nombre' => $nombre, 'email' => $email,
                'password' => password_hash($pass, PASSWORD_DEFAULT), 'rol' => 'comprador', 'foto' => null,
            ]);
        }
    }
    if ($error === '') {
        $us = $db->usuarios->findOne(['email' => $email]);
        if ($us && password_verify($pass, $us['password'])) {
            session_regenerate_id(true);
            $_SESSION['usuario'] = [
                'id' => (string)$us['_id'], 'nombre' => $us['nombre'], 'email' => $us['email'],
                'rol' => $us['rol'], 'foto' => $us['foto'] ?? null,
            ];
            header('Location: tienda.php'); exit;
        }
        $error = 'Email o contraseña incorrectos.';
    }
}
include 'header.php'; ?>
<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-md-5">
      <div class="caja">
        <h2 class="text-center">Bienvenido</h2>
        <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
        <ul class="nav nav-tabs mb-4 justify-content-center">
          <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#login">Iniciar sesión</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#registro">Crear cuenta</button></li>
        </ul>
        <div class="tab-content">
          <form method="post" class="tab-pane fade show active" id="login">
            <input type="hidden" name="accion" value="login">
            <input type="email" name="email" class="form-control mb-3" placeholder="Email" required>
            <input type="password" name="password" class="form-control mb-3" placeholder="Contraseña" required>
            <button class="btn boton-cta w-100">Entrar</button>
          </form>
          <form method="post" class="tab-pane fade" id="registro">
            <input type="hidden" name="accion" value="registro">
            <input type="text" name="nombre" class="form-control mb-3" placeholder="Nombre" required>
            <input type="email" name="email" class="form-control mb-3" placeholder="Email" required>
            <input type="password" name="password" class="form-control mb-3" placeholder="Contraseña" required>
            <button class="btn boton-cta w-100">Crear cuenta y entrar</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>
