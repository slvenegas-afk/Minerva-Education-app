<?php
// Verifica si no hay una sesión activa
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Inicia una sesión si aún no está iniciada
}
include '../conectar.php'; // Incluye el archivo que conecta con la base de datos
include '../auth.php'; // Incluye el archivo de autenticación (verifica usuario logueado)

// Mostrar errores en pantalla (útil para depuración)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Obtener el id del usuario desde la sesión (si existe)
$id_usuario = $_SESSION['id'] ?? 0;

// Definir valores por defecto del usuario
$usuario = [
    'nombre' => 'Usuario',
    'apellido' => '',
    'tipo_usuario' => '',
    'foto' => 'Recursos/Perfil/fotoperfil.png' // Imagen por defecto del perfil
];

// Consulta para contar cuántos mensajes no leídos tiene el usuario
$sqlNotif = "SELECT COUNT(*) AS total FROM mensajes WHERE id_receptor = ? AND leido = 0";
$stmtNotif = $conn->prepare($sqlNotif); // Prepara la consulta
$stmtNotif->bind_param("i", $id_usuario); // Vincula el id del usuario como parámetro
$stmtNotif->execute(); // Ejecuta la consulta
$resNotif = $stmtNotif->get_result(); // Obtiene el resultado
$notif = $resNotif->fetch_assoc(); // Extrae el conteo
$notificaciones = $notif['total']; // Guarda la cantidad de notificaciones no leídas
$stmtNotif->close(); // Cierra la consulta preparada

// Si hay un usuario logueado, se cargan sus datos desde la base de datos
if ($id_usuario) {
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql); // Prepara la consulta
    $stmt->bind_param("i", $id_usuario); // Vincula el id del usuario
    $stmt->execute(); // Ejecuta la consulta
    $res = $stmt->get_result(); // Obtiene los resultados
    if ($res->num_rows > 0) {
        $usuario = $res->fetch_assoc(); // Asigna los datos del usuario al arreglo
        if (empty($usuario['foto'])) { // Si no tiene foto, usa la imagen por defecto
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png';
        }
    }
    $stmt->close(); // Cierra la consulta
}

// Obtiene todos los usuarios que sean docentes
$docentes = $conn->query("SELECT id, nombre FROM usuarios WHERE tipo_usuario = 'docente'");

// Consulta para obtener los mensajes recibidos por el estudiante
$sql = "SELECT m.id, m.mensaje, m.fecha, m.leido, u.nombre AS emisor
        FROM mensajes m
        JOIN usuarios u ON m.id_emisor = u.id
        WHERE m.id_receptor = ?
        ORDER BY m.fecha DESC";
$stmt = $conn->prepare($sql); // Prepara la consulta
$stmt->bind_param("i", $id_usuario); // Vincula el id del receptor
$stmt->execute(); // Ejecuta la consulta
$mensajes = $stmt->get_result(); // Obtiene los resultados

// Define la fecha actual
$hoy = date("Y-m-d");

// Consulta para obtener los mensajes del día que contienen la palabra "clase"
$sqlClases = "SELECT mensaje, fecha FROM mensajes 
              WHERE id_receptor = ? AND mensaje LIKE '%clase%' AND DATE(fecha) = ?";
$stmt2 = $conn->prepare($sqlClases); // Prepara la consulta
$stmt2->bind_param("is", $id_usuario, $hoy); // Vincula parámetros (id y fecha)
$stmt2->execute(); // Ejecuta la consulta
$clases = $stmt2->get_result(); // Obtiene el resultado
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" /> <!-- Define el juego de caracteres -->
  <title>Notificaciones Estudiante</title> <!-- Título de la página -->
  <meta name="viewport" content="width=device-width, initial-scale=1" /> <!-- Hace la página responsive -->

  <!-- Estilos y librerías externas -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"/>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script> <!-- Librería jQuery -->
  <script src="https://unpkg.com/@lottiefiles/lottie-player@latest/dist/lottie-player.js"></script> <!-- Animaciones Lottie -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- Icono del sitio -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- Hoja de estilo personalizada -->

  <!-- Estilos internos -->
  <style>
    body { background: #f2f7ff; font-family: 'Segoe UI', sans-serif; } /* Fondo y fuente */
    .card-container { max-width: 10000pxpx; margin: auto; margin-bottom: 20px; } /* Contenedor de tarjetas */
    .noti-card {
      border-radius: 15px;
      padding: 15px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      margin-bottom: 15px;
      background-color: #f4c9e8ff;
    }
    .unread { background-color: #a3cdf0ff; cursor: pointer; } /* Mensaje no leído */
    .read { background-color: #a7c5faff; } /* Mensaje leído */
    .clase { background-color: #d1f1d1; } /* Mensaje de clase */
    .section-title {
      font-weight: bold;
      border-bottom: 2px solid #ccc;
      margin: 30px auto 15px;
      max-width: 10000px;
    }
    .form-control, .btn { border-radius: 10px; } /* Bordes redondeados */
    .content {
      background: linear-gradient(90deg, #f09bcfff 0%, #668ed1ff 100%);
      color: white;
      padding: 15px;
      border-radius: 15px;
    }
    .ends { 
      background: linear-gradient(90deg, #f09bcfff 0%, #668ed1ff 100%);
    }
    lottie-player { width: 150px; height: 150px; } /* Tamaño de animación */
  </style>
</head>
<body>

<!-- Botón para abrir el menú en móviles -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>

<!-- Menú lateral para móviles -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
    <!-- Enlaces del menú -->
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
  </div>
</div>
<div class="container-fluid">
  <div class="row flex-nowrap">
    <!-- Sidebar para pantallas grandes -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">ESTUDIANTE</h4>
      <!-- Mismos enlaces del menú -->
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Área de contenido -->
    <div class="col py-3 px-4">
      <!-- Encabezado superior -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3">
          <div class="logo-text mb-0">MINERVA EDUCATION</div>
        </div>

        <!-- Área del usuario -->
        <div class="d-flex align-items-center gap-3">
          <a href="notificaciones_estudiante.php" class="position-relative text-dark">
             <i class="bi bi-envelope-fill  fs-3"></i>  <!-- Icono de mensajes -->
            <!-- Muestra el número de notificaciones -->
<?php if ($notificaciones > 0): ?>
  <span class="position-absolute top-0 start-100 translate-middle badge bg-danger rounded-pill">
    <?= $notificaciones ?>
  </span>
<?php endif; ?>
          </a>
          <!-- Foto y nombre del usuario -->
          <a href="Configuracion_estudiante.php">
            <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img">
          </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span>
          <!-- Botón de cerrar sesión -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      </header>
<div class="col py-3">
  <div class="card-container content text-center mb-4">
    <h4 class="fw-bold mb-0">📨 Enviar mensaje al docente</h4>
  </div>

  <!-- Sección de formulario -->
  <div class="card-container noti-card container">
    <div class="row align-items-center g-3">
      <div class="col-md-4 d-flex justify-content-center align-items-center">
        <!-- Animación Lottie -->
        <lottie-player src="../../Recursos/Sent.json" background="transparent" speed="1" style="width: 220px; height: 220px;" loop autoplay></lottie-player>
      </div>

      <!-- Formulario -->
      <div class="col-md-8">
        <form id="formMensaje">
          <div class="mb-2">
            <label for="docente" class="form-label">Destinatario:</label>
            <select name="id_receptor" id="docente" class="form-select" required>
              <option value="">Selecciona un docente</option>
              <!-- Lista de docentes -->
              <?php while ($doc = $docentes->fetch_assoc()): ?>
                <option value="<?= $doc['id'] ?>"><?= htmlspecialchars($doc['nombre']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="mb-2">
            <label for="mensaje" class="form-label">Mensaje:</label>
            <textarea name="mensaje" id="mensaje" class="form-control" rows="3" placeholder="Escribe tu mensaje..." required></textarea>
          </div>
          <input type="hidden" name="id_emisor" value="<?= $id_usuario ?>">
          <button type="submit" class="btn ends w-100">📨 Enviar</button>
        </form>
      </div>
    </div>
  </div>
<!-- Clases del día -->
<div class="section-title"><h5>📅 Clases programadas para hoy</h5></div>
<div class="card-container">
  <?php if ($clases->num_rows > 0): ?>
    <?php while ($c = $clases->fetch_assoc()): ?>
      <div class="noti-card clase">
        <strong>📢 Clase</strong><br>
        <small class="text-muted"><?= date("d M Y, h:i a", strtotime($c['fecha'])) ?></small>
        <p class="mt-2"><?= htmlspecialchars($c['mensaje']) ?></p>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <div class="alert alert-info">No hay clases para hoy 📭</div>
  <?php endif; ?>
</div>

<!-- Mensajes recibidos -->
<div class="section-title"><h5>📨 Mensajes recibidos</h5></div>
<div class="card-container" id="contenedorNotificaciones">
  <?php if ($mensajes->num_rows > 0): ?>
    <?php while ($m = $mensajes->fetch_assoc()): 
      $estado = $m['leido'] ? 'read' : 'unread'; // Define si el mensaje está leído
      $icono = (stripos($m['mensaje'], 'clase') !== false) ? '📅' : '💬'; // Icono según tipo
    ?>
      <div class="noti-card <?= $estado ?>" data-id="<?= $m['id'] ?>">
        <strong><?= $icono . " " . htmlspecialchars($m['emisor']) ?></strong><br>
        <small class="text-muted"><?= date("d M Y, h:i a", strtotime($m['fecha'])) ?></small>
        <p class="mt-2"><?= htmlspecialchars($m['mensaje']) ?></p>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <div class="alert alert-warning">No tienes mensajes aún.</div>
  <?php endif; ?>
</div>
<script>
  // Evento para enviar mensaje
  $('#formMensaje').on('submit', function(e) {
    e.preventDefault(); // Evita recargar la página
    $.post('', $(this).serialize() + "&enviar=1", function() {
      location.reload(); // Recarga la página al enviar
    });
  });

  // Evento para marcar mensaje como leído
  $(document).on('click', '.noti-card.unread', function() {
    const id = $(this).data('id'); // Obtiene el id del mensaje
    $.post('', { marcar: 1, id_mensaje: id }, function() {
      location.reload(); // Recarga la página después de marcarlo como leído
    });
  });
</script>
</body>
</html>

