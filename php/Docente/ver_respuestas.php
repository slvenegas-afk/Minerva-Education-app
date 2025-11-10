<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si no hay una sesión activa
    session_start(); // inicia la sesión para poder usar los datos guardados del usuario
}
include '../conectar.php'; // incluye el archivo que abre la conexión con la base de datos
include '../auth.php'; // incluye el archivo que verifica que el usuario tiene permiso de acceso
// Mostrar errores (opcional en producción)
ini_set('display_errors', 1); // pide que se muestren los errores en pantalla (útil al desarrollar)
ini_set('display_startup_errors', 1); // pide que se muestren errores que ocurren al iniciar PHP
error_reporting(E_ALL); // configura que se muestren todos los errores posibles

// Obtener el ID del usuario desde la sesión
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario guardado en la sesión, o 0 si no existe

// Información por defecto del usuario
$usuario = [ // crea un arreglo con datos por defecto para mostrar si faltan los reales
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de foto por defecto
];

// Si el usuario está autenticado, cargar sus datos
if ($id_usuario) { // si existe un id de usuario en la sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // texto de la consulta para pedir datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta para usarla con seguridad
    if ($stmt) { // si la preparación fue correcta
        $stmt->bind_param("i", $id_usuario); // coloca el id en la consulta preparada
        $stmt->execute(); // ejecuta la consulta en la base de datos
        $res = $stmt->get_result(); // obtiene el resultado de la consulta

        if ($res && $res->num_rows > 0) { // si se encontraron datos del usuario
            $usuario_bd = $res->fetch_assoc(); // toma la fila con los datos

            // Asegurar que no haya campos nulos
            $usuario['nombre'] = $usuario_bd['nombre'] ?? 'Usuario'; // usa el nombre real o el por defecto
            $usuario['apellido'] = $usuario_bd['apellido'] ?? ''; // usa el apellido real o vacío
            $usuario['tipo_usuario'] = $usuario_bd['tipo_usuario'] ?? ''; // usa el tipo real o vacío
            $usuario['foto'] = !empty($usuario_bd['foto']) ? $usuario_bd['foto'] : 'Recursos/Perfil/fotoperfil.png'; // usa la foto real o la por defecto
        }

        $stmt->close(); // cierra la consulta preparada para liberar recursos
    }
}

// Mostrar errores
ini_set('display_errors', 1); // vuelve a pedir que se muestren errores en pantalla
ini_set('display_startup_errors', 1); // vuelve a pedir que se muestren errores de arranque
error_reporting(E_ALL); // asegura que se muestren todos los errores

// Verificar que es docente
if (!isset($_SESSION['id']) || $_SESSION['tipo_usuario'] !== 'docente') { // si no hay sesión o el usuario no es docente
    die("⛔ Acceso denegado. Solo los docentes pueden ver las respuestas."); // detiene y muestra un mensaje de acceso no permitido
}

$id_docente = $_SESSION['id']; // guarda el id del docente desde la sesión
$id_foro = $_GET['id'] ?? 0; // toma el id del foro desde la URL o 0 si no viene

if ($id_foro == 0) { // si no se proporcionó id de foro válido
    die("⚠ Foro no seleccionado."); // detiene y avisa que falta elegir foro
}

// Traer datos del foro
$sqlForo = "SELECT * FROM foro_social WHERE id = ? AND id_docente = ?"; // consulta para obtener el foro del docente
$stmt = $conn->prepare($sqlForo); // prepara la consulta
$stmt->bind_param("ii", $id_foro, $id_docente); // pone el id del foro y del docente en la consulta
$stmt->execute(); // ejecuta la consulta
$foro = $stmt->get_result()->fetch_assoc(); // obtiene los datos del foro como un arreglo

if (!$foro) { // si no se encontró el foro o no pertenece al docente
    die("⚠ Foro no encontrado o no pertenece a este docente."); // detiene y muestra aviso
}

// Traer comentarios con datos del estudiante
$sqlComentarios = "SELECT c.comentario, c.fecha, u.nombre, u.apellido, u.foto
                   FROM foro_comentarios c
                   JOIN usuarios u ON c.id_estudiante = u.id
                   WHERE c.id_foro = ?
                   ORDER BY c.fecha ASC"; // consulta para sacar comentarios y datos de quien los escribió
$stmt2 = $conn->prepare($sqlComentarios); // prepara la consulta
$stmt2->bind_param("i", $id_foro); // pone el id del foro en la consulta preparada
$stmt2->execute(); // ejecuta la consulta
$comentarios = $stmt2->get_result(); // guarda los comentarios devueltos por la base
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"> <!-- indica la codificación para la página -->
  <title>💬 Respuestas del Foro</title> <!-- título que aparecerá en la pestaña del navegador -->
   <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- incluye estilos de Bootstrap para diseño -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- incluye iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- incluye iconos de Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- icono de la pestaña -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia del proyecto -->
  <style>
    body { background: #f8f9fa; } /* color de fondo suave para la página */
    .card { border-radius: 15px; } /* esquinas redondeadas para tarjetas */
    .comentario { border-bottom: 1px solid #eee; padding: 10px 0; } /* estilo de cada comentario */
    .perfil-img2 { width: 40px; height: 40px; border-radius: 50%; margin-right: 10px; } /* estilo para la foto pequeña */
  </style>
</head>
<body>
    <!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- menú para móviles -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del menú -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar -->
  </div>
  <div class="offcanvas-body"> <!-- enlaces dentro del menú -->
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

<div class="container-fluid"> <!-- contenedor principal de la página -->
  <div class="row flex-nowrap"> <!-- fila que contiene sidebar y contenido -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral para pantallas grandes -->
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
    <div class="col py-3 px-4"> <!-- columna principal con espaciado -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono de mensajes -->
           
        <a href="Configuracion_docente.php"> <!-- enlace a configuración -->
  <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario con seguridad -->
</a>

          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>

<div class="container mt-4"> <!-- contenedor central con margen superior -->
  <h2 class="text-center mb-4">💬 Respuestas de los Estudiantes</h2> <!-- título de la sección -->

  <!-- Foro -->
  <div class="card mb-4 shadow-sm"> <!-- tarjeta que muestra el foro -->
    <div class="card-body">
      <h5 class="card-title">📄 <?= htmlspecialchars($foro['titulo']) ?></h5> <!-- título del foro protegido -->
      <p><?= nl2br(htmlspecialchars($foro['instrucciones'])) ?></p> <!-- instrucciones con saltos de línea respetados -->
      <?php if ($foro['imagen']): ?> <!-- si el foro tiene imagen -->
        <img src="../../<?= $foro['imagen'] ?>" class="img-fluid rounded mb-2" style="max-width:300px;"> <!-- muestra la imagen -->
      <?php endif; ?>
      <p class="text-muted">📅 <?= date('d/m/Y H:i', strtotime($foro['fecha'])) ?></p> <!-- fecha formateada -->
    </div>
  </div>

  <!-- Respuestas -->
  <div class="card p-3"> <!-- tarjeta que alberga las respuestas -->
    <h5>Respuestas de estudiantes:</h5>
    <?php if ($comentarios->num_rows > 0): ?> <!-- si hay comentarios -->
      <?php while ($c = $comentarios->fetch_assoc()): ?> <!-- recorre cada comentario -->
        <div class="comentario d-flex align-items-start"> <!-- bloque de cada comentario -->
          <img src="../../<?= $c['foto'] ?: 'Recursos/Perfil/fotoperfil.png' ?>" class="perfil-img2"> <!-- foto del estudiante o foto por defecto -->
          <div>
            <strong><?= htmlspecialchars($c['nombre'] . " " . $c['apellido']) ?></strong><br> <!-- nombre completo protegido -->
            <?= nl2br(htmlspecialchars($c['comentario'])) ?> <!-- comentario con saltos de línea -->
            <div class="text-muted small">📅 <?= date('d/m/Y H:i', strtotime($c['fecha'])) ?></div> <!-- fecha del comentario -->
          </div>
        </div>
      <?php endwhile; ?> <!-- fin del bucle de comentarios -->
    <?php else: ?> <!-- si no hay comentarios -->
      <p class="text-muted">🙅‍♂️ Aún no hay respuestas en este foro.</p> <!-- mensaje informativo -->
    <?php endif; ?>
  </div>

  <div class="mt-3">
    <a href="gestion_foro_docente.php" class="btn btn-secondary">⬅ Volver</a> <!-- botón para volver al listado de foros -->
  </div>
</div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- scripts de Bootstrap necesarios -->

</html>
