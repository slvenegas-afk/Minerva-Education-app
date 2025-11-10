<?php
// Si no hay una sesión iniciada, iniciarla para poder usar datos del usuario
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Trae la conexión a la base de datos para poder leer y guardar información
include '../conectar.php';
// Comprueba que el usuario está autorizado a ver esta página
include '../auth.php';
// Pide que se muestren errores en pantalla mientras se desarrolla (útil para depurar)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// Toma el id del módulo desde la URL o deja 0 si no viene
$id_modulo = $_GET['id_modulo'] ?? 0;
// Toma el id del usuario desde la sesión o deja 0 si no existe
$id_usuario = $_SESSION['id'] ?? 0;
// Prepara datos por defecto del usuario por si faltan en la base
$usuario = [
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '',      // apellido por defecto vacío
    'tipo_usuario' => '',  // tipo por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // foto por defecto
];

// Si hay un usuario identificado, intenta cargar sus datos reales
if ($id_usuario) {
    // Prepara la consulta para pedir nombre, apellido, tipo y foto del usuario
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql);
    // Inserta el id del usuario en la consulta preparada
    $stmt->bind_param("i", $id_usuario);
    // Ejecuta la consulta
    $stmt->execute();
    // Obtiene el resultado de la consulta
    $res = $stmt->get_result();
    // Si devolvió filas, usa la primera como datos del usuario
    if ($res->num_rows > 0) {
        $usuario = $res->fetch_assoc();
        // Si no hay foto en la base, usa la foto por defecto
        if (empty($usuario['foto'])) {
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png';
        }
    }
    // Cierra la consulta preparada
    $stmt->close();
}

// Asegura que las variables principales estén definidas (otra vez por seguridad)
$id_modulo = $_GET['id_modulo'] ?? 0;
$id_usuario = $_SESSION['id'] ?? 0;
// Mensaje para informar al usuario (vacío por defecto)
$mensaje = "";
// Id del estudiante que responde, tomado de la sesión
$id_estudiante = $_SESSION['id'] ?? null;


// Pide la pregunta tipo diario que pertenece a este módulo
$sql = "SELECT * FROM preguntas_diario WHERE id_modulo = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_modulo); // pone el id del módulo en la consulta
$stmt->execute(); // ejecuta la consulta
$resultado = $stmt->get_result(); // guarda el resultado
$pregunta = $resultado->fetch_assoc(); // toma la primera pregunta (si existe)

// Si el formulario fue enviado y hay una pregunta, procesa la respuesta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['respuesta']) && $pregunta) {
    // Toma la respuesta enviada y la limpia para evitar problemas con la base
    $respuesta = $conn->real_escape_string($_POST['respuesta']);
    // Id de la pregunta que se está respondiendo
    $id_pregunta = $pregunta['id'];

    // Prepara la consulta para guardar la respuesta del estudiante
    $sql_guardar = "INSERT INTO respuestas_diario (id_estudiante, id_pregunta, respuesta, fecha_respuesta) 
                    VALUES (?, ?, ?, NOW())";
    $stmt_guardar = $conn->prepare($sql_guardar);
    // Une los valores a la consulta preparada: estudiante, pregunta y texto de la respuesta
    $stmt_guardar->bind_param("iis", $id_estudiante, $id_pregunta, $respuesta);

    // Ejecuta la inserción y prepara un mensaje según haya salido bien o no
    if ($stmt_guardar->execute()) {
        $mensaje = "✅ ¡Respuesta enviada exitosamente!";
    } else {
        $mensaje = "❌ Error al guardar la respuesta.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"> <!-- Define la codificación de caracteres -->
    <title>Actividad - Diario</title> <!-- Título que aparece en la pestaña del navegador -->
     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- Estilos de Bootstrap -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- Iconos -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- Más iconos -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- Favicon -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- Estilos del proyecto -->
    <style>
        /* Estilos específicos para la apariencia del diario */
        .diario {
            background: #fff;
            border: 1px solid #ccc;
            padding: 30px;
            max-width: 700px;
            width: 100%;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            background-image: repeating-linear-gradient(
                to bottom, 
                #fff, 
                #fff 28px, 
                #d2d2d2 29px
            );
            border-left: 10px solid #dd5e5e;
            position: relative;
        }

        h2 {
            font-family: 'Georgia', serif;
            font-size: 28px;
            margin-bottom: 10px;
            color: #5c4033;
        }

        .pregunta {
            background: rgba(255,255,255,0.9);
            padding: 15px;
            border-left: 4px solid #5c4033;
            margin-bottom: 20px;
            font-size: 18px;
        }

        textarea {
            width: 100%;
            height: 120px;
            padding: 10px;
            border: 1px solid #aaa;
            font-family: 'Georgia', serif;
            font-size: 16px;
            resize: vertical;
            margin-bottom: 20px;
            background: rgba(255,255,255,0.8);
        }

        button {
            background-color: #5c4033;
            color: white;
            border: none;
            padding: 12px 20px;
            font-size: 16px;
            cursor: pointer;
            border-radius: 6px;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #814c2f;
        }

        .mensaje {
            margin-top: 15px;
            font-weight: bold;
        }
         .botones {
            text-align: center;
            margin-top: 20px;
        }
        .botones a, .botones button {
            background-color: #007bff;
            color: white;
            padding: 10px 25px;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            margin: 5px;
        }
        .botones a:hover, .botones button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <!-- Botón que aparece en pantallas pequeñas para abrir el menú lateral -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>

<!-- Menú lateral en móvil con enlaces rápidos -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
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
    <!-- Barra lateral fija para pantallas grandes -->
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

    <!-- Contenido principal -->
    <div class="col py-3 px-4">
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3">
          <div class="logo-text mb-0">MINERVA EDUCATION</div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <a href="notificaciones_estudiante.php" class="position-relative text-dark">
             <i class="bi bi-envelope-fill  fs-3"></i>
           
          </a>
          <a href="Configuracion_estudiante.php">
          <!-- Muestra la foto del usuario cuidando caracteres especiales -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img">
  </a>
          <!-- Muestra el nombre del usuario protegido -->
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span>
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      </header>
    
    <div class="diario">
        <h2>✏️ Actividad tipo Diario</h2>
        <?php if ($pregunta): ?> <!-- Si existe una pregunta, la muestra y permite responder -->
            <div class="pregunta">
                <?= htmlspecialchars($pregunta['pregunta']) ?> <!-- Muestra el texto de la pregunta de forma segura -->
            </div>
            <form method="post"> <!-- Formulario para enviar la respuesta -->
                <textarea name="respuesta" placeholder="Escribe tu respuesta aquí..."></textarea> <!-- Campo donde escribir -->
                <button type="submit">Enviar Respuesta</button> <!-- Botón para enviar -->
            </form>
        <?php else: ?> <!-- Si no hay pregunta disponible, informa -->
            <p>No hay pregunta disponible para este módulo.</p>
        <?php endif; ?>
        <?php if ($mensaje): ?> <!-- Si hay un mensaje (éxito o error), lo muestra -->
            <div class="mensaje"><?= $mensaje ?></div>
        <?php endif; ?>
        <div class="botones">
            <!-- Enlace para volver a la lista de actividades del módulo -->
            <a href="ver_submodulos_estudiante.php?id_modulo=<?= $id_modulo ?>">Volver a actividades</a>
        </div>
    </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- Scripts de Bootstrap necesarios -->
</html>