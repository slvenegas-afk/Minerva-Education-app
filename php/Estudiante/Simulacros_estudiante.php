<?php
if (session_status() === PHP_SESSION_NONE) { // Comprueba si no hay una sesión activa
    session_start(); // Si no hay sesión, la inicia para poder usar datos del usuario
}
include '../conectar.php'; // Incluye el archivo que conecta con la base de datos
include '../auth.php'; // Incluye el archivo que verifica que el usuario tiene permiso para acceder a esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // Configura PHP para mostrar errores en pantalla
ini_set('display_startup_errors', 1); // Configura PHP para mostrar errores al iniciar
error_reporting(E_ALL); // Configura para que se muestren todos los errores posibles

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // Toma el id del usuario desde la sesión o usa 0 si no existe
$usuario = [ // Prepara datos por defecto para el usuario
    'nombre' => 'Usuario', // Nombre por defecto
    'apellido' => '', // Apellido vacío por defecto
    'tipo_usuario' => '', // Tipo de usuario vacío por defecto
    'foto' => 'Recursos/Perfil/fotoperfil.png' // Ruta de la foto por defecto
];

// Cargar datos del usuario
if ($id_usuario) { // Si hay un id de usuario válido
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // Consulta para obtener los datos del usuario
    $stmt = $conn->prepare($sql); // Prepara la consulta para ejecutarla
    $stmt->bind_param("i", $id_usuario); // Asocia el id del usuario a la consulta
    $stmt->execute(); // Ejecuta la consulta
    $res = $stmt->get_result(); // Obtiene el resultado de la consulta
    if ($res->num_rows > 0) { // Si encontró datos del usuario
        $usuario = $res->fetch_assoc(); // Guarda los datos del usuario en la variable
        if (empty($usuario['foto'])) { // Si la foto está vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // Usa la foto por defecto
        }
    }
    $stmt->close(); // Cierra la consulta para liberar recursos
}

// Obtener simulacros
$simulacros = $conn->query("SELECT * FROM simulacros"); // Consulta para obtener todos los simulacros disponibles

// Simulacros ya realizados por el estudiante
$realizados = []; // Inicializa un arreglo vacío para guardar los simulacros realizados
$hechos = $conn->query("
    SELECT DISTINCT ps.id_simulacro 
    FROM respuestas_estudiante re
    JOIN preguntas_simulacro ps ON re.id_pregunta = ps.id
    WHERE re.id_estudiante = $id_usuario
"); // Consulta para obtener los simulacros que el estudiante ya realizó
while ($fila = $hechos->fetch_assoc()) { // Recorre los resultados de la consulta
    $realizados[] = $fila['id_simulacro']; // Guarda el id de cada simulacro realizado en el arreglo
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"> <!-- Define la codificación de caracteres para que se vean bien los acentos -->
    <title>Simulacros</title> <!-- Título de la página -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- Incluye estilos de Bootstrap -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- Incluye iconos de Font Awesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- Incluye iconos de Bootstrap -->
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- Icono que aparece en la pestaña -->
    <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- Hoja de estilos personalizada -->
    <style>
        .titulo {
            background: linear-gradient(to right, #6EE7B7, rgb(27, 169, 124)); /* Fondo con degradado */
            color: #064E3B; /* Color del texto */
            padding: 1.5rem; /* Espaciado interno */
            border-radius: 20px; /* Bordes redondeados */
            margin: 2rem 2rem 1.5rem; /* Margen alrededor */
            text-align: center; /* Centra el texto */
            font-weight: 600; /* Texto más grueso */
            box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* Sombra suave */
        }
        .contenedor {
            display: flex; /* Usa flexbox para organizar los simulacros */
            flex-wrap: wrap; /* Permite que los simulacros se ajusten en varias filas */
            gap: 20px; /* Espacio entre los simulacros */
            justify-content: center; /* Centra los simulacros horizontalmente */
        }
        .simulacro {
            background: white; /* Fondo blanco para cada simulacro */
            padding: 20px; /* Espaciado interno */
            border-radius: 15px; /* Bordes redondeados */
            box-shadow: 0 4px 8px rgba(0,0,0,0.1); /* Sombra suave */
            width: 250px; /* Ancho fijo para cada simulacro */
            transition: transform 0.3s ease; /* Efecto suave al pasar el ratón */
            position: relative; /* Posiciona elementos dentro del simulacro */
        }
        .simulacro:hover {
            transform: scale(1.03); /* Aumenta ligeramente el tamaño al pasar el ratón */
        }
        .simulacro h2 {
            font-size: 18px; /* Tamaño del texto del título */
            margin: 0; /* Sin margen */
            color: #34495e; /* Color del texto */
        }
        .simulacro p {
            margin: 10px 0 5px; /* Espaciado entre párrafos */
            color: #7f8c8d; /* Color gris para el texto */
        }
        .realizado {
            color: green; /* Color verde para indicar que el simulacro ya fue realizado */
            font-weight: bold; /* Texto en negrita */
        }
        .emoji {
            font-size: 35px; /* Tamaño grande para el emoji */
            position: absolute; /* Posiciona el emoji en la esquina superior derecha */
            top: -10px; /* Ajusta la posición vertical */
            right: -10px; /* Ajusta la posición horizontal */
        }
        .btn {
            display: inline-block; /* Botón en línea */
            padding: 8px 12px; /* Espaciado interno */
            background: #3498db; /* Fondo azul */
            color: white; /* Texto blanco */
            text-decoration: none; /* Sin subrayado */
            border-radius: 8px; /* Bordes redondeados */
            margin-top: 10px; /* Espaciado superior */
        }
        .no-simulacros {
            text-align: center; /* Centra el texto */
            color: #7f8c8d; /* Color gris */
            margin-top: 50px; /* Espaciado superior */
        }
    </style>
</head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> <!-- Icono de lista dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- Título del menú -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- Botón para cerrar el menú -->
  </div>
  <div class="offcanvas-body">
    <!-- Enlaces del menú lateral -->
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

<h1 class="titulo">Simulacros Disponibles</h1>
<!-- Título principal de la página -->

<div class="contenedor">
    <!-- Contenedor que organiza los simulacros disponibles -->
    <?php if ($simulacros->num_rows > 0): ?>
        <!-- Comprueba si hay simulacros disponibles -->
        <?php while ($s = $simulacros->fetch_assoc()): ?>
            <!-- Bucle que recorre cada simulacro disponible -->
            <div class="simulacro">
                <!-- Contenedor para cada simulacro -->
                <div class="emoji">🧠</div>
                <!-- Emoji decorativo para el simulacro -->
                <h2><?php echo htmlspecialchars($s['nombre']); ?></h2>
                <!-- Muestra el nombre del simulacro -->
                <p><strong>Preguntas:</strong> <?php echo $s['numero_preguntas']; ?></p>
                <!-- Muestra el número de preguntas del simulacro -->
                <p><strong>Tiempo:</strong> <?php echo $s['tiempo']; ?> minutos</p>
                <!-- Muestra el tiempo límite del simulacro -->

                <?php if (in_array($s['id'], $realizados)): ?>
                    <!-- Comprueba si el simulacro ya fue realizado por el estudiante -->
                    <p class="realizado">✅ Ya realizado</p>
                    <!-- Muestra un mensaje indicando que el simulacro ya fue realizado -->
                <?php else: ?>
                    <!-- Si el simulacro no ha sido realizado -->
                    <a class="btn" href="Realizar_simulacro.php?id=<?php echo $s['id']; ?>">Iniciar Simulacro</a>
                    <!-- Botón para iniciar el simulacro -->
                <?php endif; ?>
            </div>
            <!-- Fin del contenedor del simulacro -->
        <?php endwhile; ?>
        <!-- Fin del bucle que recorre los simulacros -->
    <?php else: ?>
        <!-- Si no hay simulacros disponibles -->
        <div class="no-simulacros">
            <p>😢 No hay simulacros disponibles por el momento.</p>
            <!-- Mensaje indicando que no hay simulacros -->
        </div>
    <?php endif; ?>
</div>
<!-- Fin del contenedor de simulacros -->
  <footer class="text-center mt-5">
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a>
      </footer>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>
