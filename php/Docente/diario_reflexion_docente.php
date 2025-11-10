
<?php
if (session_status() === PHP_SESSION_NONE) { // si no hay sesión activa
    session_start(); // la inicia para usar datos de usuario
}
include '../conectar.php'; // trae la conexión a la base de datos
include '../auth.php'; // verifica que el usuario esté autorizado
// Mostrar errores para depuración (quitar en producción)
ini_set('display_errors', 1); // permite ver errores en pantalla (útil al desarrollar)
ini_set('display_startup_errors', 1); // muestra errores del inicio de PHP
error_reporting(E_ALL); // muestra todos los tipos de error

// Obtener el ID del usuario desde la sesión
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario o 0 si no está

// Obtener id_modulo desde la URL
$id_modulo = $_GET['id_modulo'] ?? 0; // lee el módulo actual desde la dirección

// Datos por defecto del usuario
$usuario = [
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '', // apellido por defecto
    'tipo_usuario' => '', // tipo por defecto
    'foto' => 'Recursos/Perfil/fotoperfil.png' // foto por defecto
];

// Si el usuario está autenticado, cargar datos
if ($id_usuario) {
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // consulta datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta para mayor seguridad
    if ($stmt) {
        $stmt->bind_param("i", $id_usuario); // pone el id en la consulta
        $stmt->execute(); // ejecuta la consulta
        $res = $stmt->get_result(); // obtiene el resultado

        if ($res && $res->num_rows > 0) {
            $usuario_bd = $res->fetch_assoc(); // toma los datos del resultado
            $usuario['nombre'] = $usuario_bd['nombre'] ?? 'Usuario'; // asigna nombre real o por defecto
            $usuario['apellido'] = $usuario_bd['apellido'] ?? ''; // asigna apellido o vacío
            $usuario['tipo_usuario'] = $usuario_bd['tipo_usuario'] ?? ''; // asigna tipo o vacío
            $usuario['foto'] = !empty($usuario_bd['foto']) ? $usuario_bd['foto'] : 'Recursos/Perfil/fotoperfil.png'; // usa foto real si hay
        }

        $stmt->close(); // cierra la consulta preparada
    }
}

// Insertar nueva pregunta del diario
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['pregunta']) && isset($_POST['id_modulo'])) {
    $pregunta = trim($_POST['pregunta']); // limpia espacios del texto enviado
    $id_modulo = (int) $_POST['id_modulo']; // asegura que el id sea número

    if (!empty($pregunta) && $id_modulo > 0) {
    $stmt = $conn->prepare("INSERT INTO preguntas_diario (id_modulo, pregunta) VALUES (?, ?)"); // prepara inserción
    
    if ($stmt) {
        $stmt->bind_param("is", $id_modulo, $pregunta); // vincula valores (entero, texto)
        if ($stmt->execute()) {
            echo "<div class='alert alert-success'>✅ Pregunta guardada correctamente.</div>"; // muestra éxito
        } else {
            echo "<div class='alert alert-danger'>❌ Error al ejecutar: " . $stmt->error . "</div>"; // muestra error de ejecución
        }
        $stmt->close(); // cierra la consulta
    } else {
        echo "<div class='alert alert-danger'>❌ Error al preparar la consulta: " . $conn->error . "</div>"; // error al preparar
    }
}

}

// Obtener preguntas existentes
$preguntas = $conn->query("
    SELECT pd.id, pd.pregunta, m.titulo AS modulo 
    FROM preguntas_diario pd 
    INNER JOIN modulos m ON pd.id_modulo = m.id
"); // trae las preguntas guardadas junto al título del módulo

// Obtener respuestas de estudiantes
$respuestas = $conn->query("
    SELECT dr.id, u.nombre AS estudiante, m.titulo AS modulo, pd.pregunta, dr.reflexion, dr.fecha
    FROM diario_reflexion dr
    INNER JOIN usuarios u ON dr.id_estudiante = u.id
    INNER JOIN modulos m ON dr.id_modulo = m.id
    INNER JOIN preguntas_diario pd ON dr.id_pregunta = pd.id
    ORDER BY dr.fecha DESC
"); // trae las reflexiones de los estudiantes, ordenadas por fecha
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Diario de Reflexión</title> <!-- título de la pestaña -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- estilos Bootstrap -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- iconos -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- más iconos -->
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- icono de la web -->
    <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- estilos propios -->
    <style>
        .titulo {
            background: linear-gradient(to right, #28d475ff, rgba(23, 237, 34, 1)); /* fondo del título */
            color: white; /* color del texto */
            padding: 1.5rem; /* espacio dentro */
            border-radius: 20px; /* esquinas redondeadas */
            margin: 2rem 2rem 1.5rem; /* separación afuera */
            text-align: center; /* centra el texto */
            font-weight: 600; /* hace el texto más grueso */
            box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra suave */
        }
        body {
            background-color: #b7f9d5ff; /* color de fondo de la página */
        }
        .container {
            max-width: 1000px; /* ancho máximo del contenido */
            margin: auto; /* centra el contenedor */
        }
        .table th {
            background-color: #0d6efd; /* color del encabezado de tablas */
            color: white; /* texto blanco en encabezado */
        }
        .table td, .table th {
            vertical-align: middle; /* centra verticalmente celdas */
        }
        .card {
            box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,.075); /* ligera sombra en tarjetas */
        }
    </style>
</head>
<body>

<!-- Menú móvil -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i>  <!-- botón para abrir el menú en móviles -->
</button>

<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del panel lateral -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar -->
  </div>
  <div class="offcanvas-body">
    <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace al inicio -->
    <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace a módulos -->
    <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
    <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace a tips -->
    <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i> Foro social</a> <!-- enlace a foro -->
    <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i> Clases</a> <!-- enlace a clases -->
    <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace a estadísticas -->
    <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid">
  <div class="row flex-nowrap">

    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block">
      <h4 class="text-center text-white">DOCENTE</h4> <!-- título fijo en la barra lateral -->
      <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i> Foro social</a>
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i> Clases</a>
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a>
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4">
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del sitio -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto del logo -->
        </div>
        <div class="d-flex align-items-center gap-3">
          <a href="mensajes.php" class="position-relative text-dark">
            <i class="bi bi-envelope-fill fs-3"></i> <!-- icono de mensajes -->
          
          </a>
          <a href="Configuracion_docente.php">
            <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- foto del docente -->
          </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- nombre del docente -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- salir / cerrar sesión -->
        </div>
      </header>
<!--Volver-->
 <div>
  <a href="contenido_modulos.php?id_modulo=<?php echo $id_modulo; ?>" class="btn-circle mt-3">
    <i class="bi bi-arrow-left"></i> <!-- botón para regresar al contenido del módulo -->
  </a>
  </div>
    

      <div class="container">
        <h2 class="titulo">Diario de Reflexión</h2> <!-- título de la sección -->

        <!-- Formulario -->
        <div class="card mb-5">
          <div class="card-header bg-primary text-white">Agregar Pregunta al Diario</div> <!-- cabecera de la tarjeta -->
          <div class="card-body">
            <form method="post"> <!-- formulario para crear nueva pregunta -->
              <input type="hidden" name="id_modulo" value="<?php echo $id_modulo; ?>"> <!-- guarda id_modulo oculto -->
              <div class="mb-3">
                <label for="pregunta" class="form-label">Pregunta de reflexión:</label> <!-- etiqueta -->
                <textarea name="pregunta" rows="3" class="form-control" required></textarea> <!-- campo para la pregunta -->
              </div>
              <button type="submit" class="btn btn-success">💾 Guardar Pregunta</button> <!-- botón para enviar -->
            </form>
          </div>
        </div>

        <!-- Aquí podrías mostrar la lista de preguntas y las respuestas de estudiantes -->
        <!-- Por ahora se obtuvieron $preguntas y $respuestas arriba y se pueden listar si quieres -->

      </div>
    </div>
  </div>
</div>

<!-- Bootstrap Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script> <!-- scripts de Bootstrap -->
</body>
</html>