<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../conectar.php';
include '../auth.php';
// Mostrar errores por si acaso
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0;
$usuario = [
    'nombre' => 'Usuario',
    'apellido' => '',
    'tipo_usuario' => '',
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta relativa que se guarda en la BD
];

// Cargar datos del usuario
if ($id_usuario) {
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $usuario = $res->fetch_assoc();
        if (empty($usuario['foto'])) {
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png';
        }
    }
    $stmt->close();
}

// Si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $apellido = $_POST['apellido'] ?? '';
    $foto = $usuario['foto']; // Ruta actual por defecto

    // Si se sube una nueva foto
    if (isset($_FILES['nueva_foto']) && $_FILES['nueva_foto']['error'] === UPLOAD_ERR_OK) {
        $nombreArchivo = uniqid() . '_' . basename($_FILES['nueva_foto']['name']);
        $carpetaDestino = realpath(__DIR__ . '/../../') . '/Recursos/Perfil';

        if (!is_dir($carpetaDestino)) {
            mkdir($carpetaDestino, 0777, true);
        }

        $rutaServidor = $carpetaDestino . '/' . $nombreArchivo;
        $rutaRelativa = 'Recursos/Perfil/' . $nombreArchivo;

        if (move_uploaded_file($_FILES['nueva_foto']['tmp_name'], $rutaServidor)) {
            $foto = $rutaRelativa;
        } else {
            echo "❌ Error al mover el archivo. Ruta destino: $rutaServidor";
            exit;
        }
    }

    // Actualizar en la base de datos
    $update = $conn->prepare("UPDATE usuarios SET nombre = ?, apellido = ?, foto = ? WHERE id = ?");
    $update->bind_param("sssi", $nombre, $apellido, $foto, $id_usuario);

    if ($update->execute()) {
        // Redirigir según el tipo
        if ($usuario['tipo_usuario'] === 'docente') {
            header("Location: ../Docente/Configuracion_docente.php");
        } else {
            header("Location: ../Interfaz Estudiante/Configuracion.php");
        }
        exit;
    } else {
        echo "❌ Error al actualizar perfil.";
    }

    $update->close();
}
?>




<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Editar Perfil</title>
  
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png">
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2">
  <style>
   
    .edit-container {
      max-width: 600px;
      margin: 4rem auto;
      background: linear-gradient(135deg, #c2ffd8, #465efb);
      padding: 2.5rem;
      border-radius: 20px;
      box-shadow: 0 8px 24px rgba(0,0,0,0.1);
    }
    h2 {
      text-align: center;
      color: #333;
      margin-bottom: 1.5rem;
    }
    label {
      font-weight: 500;
    }
    .form-control, .form-select {
      border-radius: 10px;
    }
    .btn-primary {
      background-color: #465efb;
      border: none;
    }
    .btn-primary:hover {
      background-color: #3649c7;
    }
    .foto-preview {
      width: 100px;
      height: 100px;
      border-radius: 50%;
      object-fit: cover;
      margin-bottom: 1rem;
    }
  </style>
</head>
<body>

<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a>
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a>
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a>
  </div>
</div>

<div class="container-fluid">
  <div class="row flex-nowrap">
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">DOCENTE</h4>
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a>
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a>
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4">
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3">
          <div class="logo-text mb-0">MINERVA EDUCATION</div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i>
            <span class="position-absolute top-0 start-100 translate-middle badge bg-danger rounded-pill">1</span>
          </a>
          <a href="Configuracion_docente.php">
           <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img">

  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span>
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      </header>
  <div class="edit-container">
    <h2>Editar Perfil</h2>
    <form method="post" enctype="multipart/form-data">
      <div class="text-center mb-4">
        <img src="<?php echo htmlspecialchars('../../' . $usuario['foto']); ?>" class="foto-preview" alt="Foto actual">

      </div>
      <div class="mb-3">
        <label for="nombre" class="form-label">Nombre</label>
        <input type="text" class="form-control" id="nombre" name="nombre" value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required>
      </div>
      <div class="mb-3">
        <label for="apellido" class="form-label">Apellido</label>
        <input type="text" class="form-control" id="apellido" name="apellido" value="<?php echo htmlspecialchars($usuario['apellido']); ?>" required>
      </div>
      <div class="mb-3">
        <label for="nueva_foto" class="form-label">Cambiar foto de perfil</label>
        <input type="file" class="form-control" id="nueva_foto" name="nueva_foto">
      </div>
      <button type="submit" class="btn btn-primary w-100">Guardar Cambios</button>
    </form>
  </div>
<footer class="text-center mt-5">
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a>
      </footer>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>