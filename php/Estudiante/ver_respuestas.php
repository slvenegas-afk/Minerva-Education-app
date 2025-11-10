<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Inicia la sesión si aún no está activa.
}
include '../conectar.php'; // Incluye el archivo para conectar con la base de datos.
include '../auth.php'; // Incluye el archivo que verifica si el usuario tiene permiso para acceder a esta página.

// Mostrar errores por si acaso
ini_set('display_errors', 1); // Configura PHP para mostrar errores en pantalla.
ini_set('display_startup_errors', 1); // Muestra errores que ocurren al iniciar.
error_reporting(E_ALL); // Muestra todos los errores posibles.

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // Obtiene el ID del usuario desde la sesión o usa 0 si no existe.
$usuario = [ // Datos por defecto del usuario.
    'nombre' => 'Usuario', // Nombre genérico.
    'apellido' => '', // Apellido vacío.
    'tipo_usuario' => '', // Tipo de usuario vacío.
    'foto' => 'Recursos/Perfil/fotoperfil.png' // Foto de perfil por defecto.
];

// Cargar datos del usuario
if ($id_usuario) { // Si hay un ID de usuario válido.
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // Consulta para obtener los datos del usuario.
    $stmt = $conn->prepare($sql); // Prepara la consulta.
    $stmt->bind_param("i", $id_usuario); // Asocia el ID del usuario a la consulta.
    $stmt->execute(); // Ejecuta la consulta.
    $res = $stmt->get_result(); // Obtiene el resultado de la consulta.
    if ($res->num_rows > 0) { // Si se encontraron datos del usuario.
        $usuario = $res->fetch_assoc(); // Guarda los datos del usuario.
        if (empty($usuario['foto'])) { // Si no hay foto de perfil.
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // Usa la foto por defecto.
        }
    }
    $stmt->close(); // Cierra la consulta para liberar recursos.
}

$id_foro = $_GET['id_foro'] ?? 0; // Obtiene el ID del foro desde la URL o usa 0 si no existe.

$sql = "SELECT fc.comentario, fc.fecha, u.nombre
        FROM foro_comentarios fc
        JOIN usuarios u ON fc.id_estudiante = u.id
        WHERE fc.id_foro = ?
        ORDER BY fc.fecha DESC"; // Consulta para obtener los comentarios del foro, ordenados por fecha.

$stmt = $conn->prepare($sql); // Prepara la consulta.
$stmt->bind_param("i", $id_foro); // Asocia el ID del foro a la consulta.
$stmt->execute(); // Ejecuta la consulta.
$resultado = $stmt->get_result(); // Obtiene los resultados de la consulta.
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"> <!-- Define la codificación de caracteres para que se vean bien los acentos. -->
    <title>Respuestas del Foro</title> <!-- Título de la página. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- Incluye estilos de Bootstrap. -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- Incluye iconos de Font Awesome. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- Incluye iconos de Bootstrap. -->
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- Icono que aparece en la pestaña del navegador. -->
    <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- Hoja de estilos personalizada. -->
    <style>
        .comentario {
            background: #fff; /* Fondo blanco para los comentarios. */
            padding: 15px; /* Espaciado interno. */
            margin-bottom: 15px; /* Espaciado inferior entre comentarios. */
            border-radius: 10px; /* Bordes redondeados. */
            max-width: 700px; /* Ancho máximo del comentario. */
            margin: 10px auto; /* Centra el comentario horizontalmente. */
            box-shadow: 0 0 8px rgba(0,0,0,0.1); /* Sombra suave alrededor del comentario. */
        }
        .comentario strong {
            color: #2c3e50; /* Color del nombre del usuario. */
        }
        .comentario .fecha {
            color: #888; /* Color gris para la fecha. */
            font-size: 0.85rem; /* Tamaño pequeño para la fecha. */
        }
    </style>
</head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> <!-- Icono de lista dentro del botón. -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- Título del menú. -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- Botón para cerrar el menú. -->
  </div>
  <div class="offcanvas-body">
    <!-- Enlaces del menú lateral -->
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i> Clases</a>
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
  </div>
</div>

<div class="container-fluid">
  <div class="row flex-nowrap">
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">ESTUDIANTE</h4>
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4">
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3">
          <div class="logo-text mb-0">MINERVA EDUCATION</div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <a href="notificaciones_estudiante.php" class="position-relative text-dark">
  <i class="bi bi-envelope-fill  fs-3"></i>          </a>
          <a href="Configuracion_estudiante.php">
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img">
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span>
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      </header>
<h2>💬 Respuestas de los compañeros</h2>

<?php
if ($resultado->num_rows > 0) { // Si hay comentarios en el foro.
    while ($row = $resultado->fetch_assoc()) { // Recorre cada comentario.
        echo "<div class='comentario'>"; // Contenedor del comentario.
        echo "<strong>" . htmlspecialchars($row['nombre']) . "</strong><br>"; // Muestra el nombre del usuario.
        echo "<p>" . nl2br(htmlspecialchars($row['comentario'])) . "</p>"; // Muestra el comentario con saltos de línea.
        echo "<p class='fecha'>📅 " . date("d/m/Y", strtotime($row['fecha'])) . "</p>"; // Muestra la fecha del comentario.
        echo "</div>";
    }
} else {
    echo "<p style='text-align:center;'>Aún no hay respuestas en este foro.</p>"; // Mensaje si no hay comentarios.
}
?>

</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>
