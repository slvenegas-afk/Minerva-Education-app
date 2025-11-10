<?php
if (session_status() === PHP_SESSION_NONE) { // Si no hay sesión abierta
    session_start(); // Abre la sesión para poder usar los datos del usuario
}
include '../conectar.php'; // Trae el archivo que conecta con la base de datos
include '../auth.php'; // Comprueba que el usuario tiene permiso para ver esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // Pide mostrar errores en pantalla mientras desarrollas
ini_set('display_startup_errors', 1); // Pide mostrar errores que ocurren al arrancar PHP
error_reporting(E_ALL); // Configura para mostrar todo tipo de errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // Toma el id del usuario desde la sesión o 0 si no existe
$usuario = [ // Prepara datos por defecto por si faltan datos reales
    'nombre' => 'Usuario', // Nombre que se mostrará si no hay uno real
    'apellido' => '', // Apellido por defecto vacío
    'tipo_usuario' => '', // Tipo por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // Ruta de la foto por defecto
];

// Cargar datos del usuario
if ($id_usuario) { // Si hay un id de usuario en sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // Consulta para pedir datos del usuario
    $stmt = $conn->prepare($sql); // Prepara la consulta para usar el id de forma segura
    $stmt->bind_param("i", $id_usuario); // Inserta el id del usuario en la consulta
    $stmt->execute(); // Ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // Guarda el resultado que devuelve la base
    if ($res->num_rows > 0) { // Si encontró la fila del usuario
        $usuario = $res->fetch_assoc(); // Toma los datos reales del usuario
        if (empty($usuario['foto'])) { // Si la foto está vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // Usa la foto por defecto
        }
    }
    $stmt->close(); // Cierra la consulta preparada
}

$id_estudiante = $_SESSION['id'] ?? 0; // Id del estudiante desde la sesión o 0
$id_modulo = $_GET['id_modulo'] ?? 0; // Toma el id del módulo desde la URL o 0 si no viene
$id_pregunta = $_GET['id'] ?? 0; // Toma el id de la pregunta desde la URL o 0 si no viene

if (!$id_pregunta || !$id_modulo) { // Si faltan parámetros necesarios
    echo "Parámetros incompletos."; // Muestra mensaje al usuario
    exit; // Para la ejecución para no seguir sin datos
}

// Obtener pregunta específica
$stmt = $conn->prepare("SELECT * FROM preguntas WHERE id_pregunta = ? AND id_modulo = ?"); // Prepara consulta para traer la pregunta concreta
$stmt->bind_param("ii", $id_pregunta, $id_modulo); // Inserta ids en la consulta
$stmt->execute(); // Ejecuta la consulta
$result = $stmt->get_result(); // Guarda lo que devuelve la base
$pregunta = $result->fetch_assoc(); // Toma la fila con la pregunta

if (!$pregunta) { // Si no encontró la pregunta
    echo "Pregunta no encontrada."; // Muestra mensaje
    exit; // Para la ejecución
}

// Mezclar opciones
$opciones = [ // Crea un arreglo con las cuatro opciones que tiene la pregunta
    $pregunta['opcion_correcta'],
    $pregunta['opcion_incorrecta'],
    $pregunta['opcion_lleva_error'],
    $pregunta['opcion_error_comun'],
];
shuffle($opciones); // Mezcla el orden para que no siempre aparezcan igual

// Procesar respuesta
$respuesta_enviada = false; // Bandera para saber si ya se respondió
$retroalimentacion = ''; // Texto de retroalimentación que luego se muestra
$correcta = null; // Variable que dirá si la respuesta fue correcta (1) o no (0)

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Si se envió el formulario
    $respuesta = $_POST['respuesta'] ?? ''; // Toma la opción elegida por el estudiante
    $correcta = ($respuesta === $pregunta['opcion_correcta']) ? 1 : 0; // Comprueba si coincide con la opción correcta

    // Verificar si ya respondió esta pregunta
    $verificar = $conn->prepare("SELECT * FROM respuestas_estudiante WHERE id_estudiante = ? AND id_pregunta = ?"); // Prepara consulta para ver si ya existe respuesta
    $verificar->bind_param("ii", $id_estudiante, $id_pregunta); // Inserta ids en la consulta
    $verificar->execute(); // Ejecuta la consulta
    $ver_res = $verificar->get_result(); // Guarda el resultado

    if ($ver_res->num_rows === 0) { // Si no hay respuesta previa
        // Insertar respuesta
        $insert = $conn->prepare("INSERT INTO respuestas_estudiante (id_estudiante, id_pregunta, respuesta, correcta, fecha) VALUES (?, ?, ?, ?, NOW())"); // Prepara la inserción
        $insert->bind_param("iisi", $id_estudiante, $id_pregunta, $respuesta, $correcta); // Liga los valores a insertar
        $insert->execute(); // Ejecuta la inserción para guardar la respuesta
    }

    $respuesta_enviada = true; // Marca que ya se envió respuesta
    $retroalimentacion = $pregunta['retroalimentacion']; // Guarda la retroalimentación de la pregunta para mostrarla
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"> <!-- Define la codificación de texto -->
    <title>Actividad</title> <!-- Título que aparece en la pestaña del navegador -->
     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- Trae estilos de Bootstrap -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- Trae iconos Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- Trae iconos Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- Icono de la pestaña -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- Hoja de estilos del proyecto -->
    <style>
       
        .contenedor {
          font-family: 'Comic Sans MS', cursive; /* Fuente y apariencia del contenedor */
            background: #f3f4f6;
            background-image: 
                linear-gradient(to right, #cce0f5 1px, transparent 1px),
                linear-gradient(to bottom, #cce0f5 1px, transparent 1px);
            background-size: 25px 25px;
            padding: 40px;
            color: #333;
            border: 2px dashed #aaa;
            border-radius: 10px;
            padding: 30px;
            max-width: 700px;
            margin: auto;
            box-shadow: 4px 4px 12px rgba(0,0,0,0.2);
        }
        .opcion {
            display: block; /* Cada opción ocupa toda la línea */
            background: #f9f9f9; /* Fondo para la opción */
            border: 1px solid #ddd; /* Borde suave */
            border-radius: 5px; /* Esquinas redondeadas */
            padding: 12px; /* Espacio interno */
            margin-bottom: 10px; /* Separación entre opciones */
            cursor: pointer; /* Indica que se puede clicar */
        }
        .opcion:hover {
            background-color: #d3eaf7; /* Cambio de fondo al pasar el ratón */
        }
        .archivo {
            margin: 20px 0; /* Espacio alrededor del bloque de archivo */
        }
        .retro {
            background-color: #fff8dc; /* Fondo de la retroalimentación */
            padding: 15px;
            border-left: 5px solid orange; /* Línea de color a la izquierda */
            margin-top: 20px;
            border-radius: 5px;
        }
        .botones {
            text-align: center; /* Centra los botones */
            margin-top: 20px;
        }
        .botones a, .botones button {
            background-color: #007bff; /* Fondo azul para botones */
            color: white; /* Texto blanco */
            padding: 10px 25px;
            text-decoration: none;
            border: none;
            border-radius: 5px;
            margin: 5px;
        }
        .botones a:hover, .botones button:hover {
            background-color: #0056b3; /* Oscurece al pasar el ratón */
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
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- Enlace al inicio del estudiante -->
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
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- Logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <a href="notificaciones_estudiante.php" class="position-relative text-dark">
  <i class="bi bi-envelope-fill  fs-3"></i>          </a>
          <a href="Configuracion_estudiante.php">
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- Muestra foto del usuario cuidando caracteres raros -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- Muestra el nombre del usuario protegido -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- Enlace para cerrar sesión -->
        </div>
      </header>
      
<div class="contenedor">
    <h2>Pregunta:</h2>
    <p><?= htmlspecialchars($pregunta['enunciado']) ?></p> <!-- Muestra el enunciado de la pregunta de forma segura -->

    <?php if ($pregunta['archivo']): ?> <!-- Si la pregunta tiene un archivo adjunto -->
        <div class="archivo">
            <strong>Archivo:</strong>
            <a href="../../Recursos/Módulos/<?= $pregunta['archivo'] ?>" target="_blank">Ver archivo adjunto</a> <!-- Enlace para abrir el archivo en nueva pestaña -->
        </div>
    <?php endif; ?>

    <?php if (!$respuesta_enviada): ?> <!-- Si aún no se ha enviado respuesta -->
        <form method="post"> <!-- Formulario para enviar la respuesta -->
            <?php foreach ($opciones as $op): ?> <!-- Recorre las opciones mezcladas -->
                <label class="opcion">
                    <input type="radio" name="respuesta" value="<?= htmlspecialchars($op) ?>" required> <!-- Opción seleccionable -->
                    <?= htmlspecialchars($op) ?> <!-- Muestra el texto de la opción de forma segura -->
                </label>
            <?php endforeach; ?>
            <div class="botones">
                <button type="submit">Enviar respuesta</button> <!-- Botón para enviar -->
            </div>
        </form>
    <?php else: ?> <!-- Si la respuesta ya fue enviada -->
        <div class="retro">
            <?php if ($correcta): ?> <!-- Si la respuesta fue correcta -->
                <p style="color: green; font-weight: bold;">✅ ¡Respuesta correcta!</p>
            <?php else: ?> <!-- Si la respuesta fue incorrecta -->
                <p style="color: red; font-weight: bold;">❌ Respuesta incorrecta.</p>
                <p>✔️ La opción correcta era: <strong><?= htmlspecialchars($pregunta['opcion_correcta']) ?></strong></p> <!-- Muestra la opción correcta -->
            <?php endif; ?>
            <strong>Retroalimentación:</strong>
            <p><?= htmlspecialchars($retroalimentacion) ?></p> <!-- Muestra la retroalimentación guardada -->
        </div>
        <div class="botones">
            <a href="ver_submodulos_estudiante.php?id_modulo=<?= $id_modulo ?>">Volver a actividades</a> <!-- Enlace para volver a la lista de actividades -->
        </div>
    <?php endif; ?>
</div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- Scripts de Bootstrap necesarios -->
</html>