<?php require_once 'db.php'; $u = usuario(); $pagina = basename($_SERVER['PHP_SELF']);
$nCarrito = 0;
if ($u && !esAdmin()) {
    $c = carritoAbierto($db, $u['id']);
    foreach ($c['lineas'] ?? [] as $l) $nCarrito += $l['cantidad'];
} ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>GameZone</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@600;800&family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark sticky-top barra-cristal">
  <div class="container">
    <a class="navbar-brand marca" href="index.php"><i class="bi bi-controller"></i> GameZone</a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav me-auto ms-lg-4">
        <li class="nav-item"><a class="nav-link <?= $pagina=='index.php'?'active':'' ?>" href="index.php">Inicio</a></li>
        <li class="nav-item"><a class="nav-link <?= $pagina=='tienda.php'?'active':'' ?>" href="tienda.php">Tienda</a></li>
        <li class="nav-item"><a class="nav-link <?= $pagina=='contacto.php'?'active':'' ?>" href="contacto.php">Contacto</a></li>
      </ul>
      <?php if (!$u): ?>
        <a href="login.php" class="btn boton-cta"><i class="bi bi-person"></i> Iniciar sesión</a>
      <?php else: ?>
        <div class="d-flex align-items-center gap-3">
          <?php if (!esAdmin()): ?>
            <a href="carrito.php" class="text-light position-relative fs-5">
              <i class="bi bi-cart3"></i>
              <?php if ($nCarrito): ?><span class="badge rounded-pill bg-danger contador-carrito"><?= $nCarrito ?></span><?php endif; ?>
            </a>
          <?php endif; ?>
          <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none" data-bs-toggle="dropdown">
              <span class="text-light me-2 d-none d-md-inline"><?= h($u['nombre']) ?></span>
              <?php if ($u['foto']): ?>
                <img src="uploads/<?= h($u['foto']) ?>" class="avatar" alt="foto">
              <?php else: ?>
                <span class="avatar avatar-letra"><?= h(strtoupper(mb_substr($u['nombre'],0,1))) ?></span>
              <?php endif; ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end dropdown-menu-dark">
              <li><a class="dropdown-item" href="perfil.php"><i class="bi bi-person-circle"></i> Mi perfil</a></li>
              <?php if (esAdmin()): ?>
                <li><a class="dropdown-item" href="admin.php"><i class="bi bi-gear"></i> Administración</a></li>
              <?php else: ?>
                <li><a class="dropdown-item" href="carrito.php"><i class="bi bi-cart3"></i> Mi carrito</a></li>
                <li><a class="dropdown-item" href="historial.php"><i class="bi bi-receipt"></i> Historial</a></li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="logout.php"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</a></li>
            </ul>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</nav>
