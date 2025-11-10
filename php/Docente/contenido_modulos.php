
<?php
// Comprueba si no hay una sesión iniciada actualmente
if (session_status() === PHP_SESSION_NONE) {
    // Inicia la sesión para poder usar $_SESSION y mantener datos del usuario
    session_start();
}
// Incluye el archivo que establece la conexión a la base de datos y crea $conn
include '../conectar.php';
// Incluye el archivo que contiene lógica de autenticación/autorización (por ejemplo, redirecciones)
include '../auth.php';
// Activa la visualización de errores (útil en desarrollo, no recomendable en producción)
ini_set('display_errors', 1);
// Activa la visualización de errores ocurridos en el arranque de PHP
ini_set('display_startup_errors', 1);
// Establece el nivel de reporte de errores a todos los niveles
error_reporting(E_ALL);

// Obtiene el id del usuario almacenado en sesión; si no existe, usa 0
$id_usuario = $_SESSION['id'] ?? 0;

// Define un arreglo con valores por defecto para la información del usuario
$usuario = [
    'nombre' => 'Usuario',
    'apellido' => '',
    'tipo_usuario' => '',
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta por defecto de la foto de perfil
];

// Si hay un id de usuario válido, intenta cargar sus datos desde la base de datos
if ($id_usuario) {
    // Consulta parametrizada para obtener nombre, apellido, tipo de usuario y foto
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?";
    // Prepara la sentencia para evitar inyección SQL
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        // Vincula el parámetro (id de usuario) como entero
        $stmt->bind_param("i", $id_usuario);
        // Ejecuta la consulta preparada
        $stmt->execute();
        // Obtiene el conjunto de resultados
        $res = $stmt->get_result();

        // Si hay resultados, extrae la fila y asigna valores seguros al arreglo $usuario
        if ($res && $res->num_rows > 0) {
            $usuario_bd = $res->fetch_assoc();

            // Asigna nombre (o valor por defecto si es nulo)
            $usuario['nombre'] = $usuario_bd['nombre'] ?? 'Usuario';
            // Asigna apellido (o cadena vacía si es nulo)
            $usuario['apellido'] = $usuario_bd['apellido'] ?? '';
            // Asigna tipo de usuario (o cadena vacía si es nulo)
            $usuario['tipo_usuario'] = $usuario_bd['tipo_usuario'] ?? '';
            // Si la foto existe y no está vacía la usa, si no usa la ruta por defecto
            $usuario['foto'] = !empty($usuario_bd['foto']) ? $usuario_bd['foto'] : 'Recursos/Perfil/fotoperfil.png';
        }

        // Cierra el statement para liberar recursos
        $stmt->close();
    }
}

// Lee el id_del_módulo pasado por GET; si no existe será null
$id_modulo = $_GET['id_modulo'] ?? null;

// Si no se proporcionó id_modulo, muestra un mensaje y termina la ejecución
if (!$id_modulo) {
    echo "Módulo no definido.";
    exit;
}
?>

<!DOCTYPE html> <!-- Declara documento HTML5 -->
<html lang="es"> <!-- Define el idioma del documento como español -->
<head>
  <meta charset="UTF-8"> <!-- Define la codificación de caracteres a UTF-8 -->
  <meta name="viewport" content="width=device-width, initial-scale=1"> <!-- Hace la página responsiva en móviles -->
  <title>Actividades del Módulo</title> <!-- Título que aparece en la pestaña del navegador -->
  <!-- Carga CSS de Bootstrap desde CDN para estilos y componentes -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <!-- Carga Font Awesome para iconos -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- Carga íconos de Bootstrap -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <!-- Favicon del sitio -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png">
  <!-- (Nota: hay una segunda carga de bootstrap con versión distinta, posible redundancia) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Carga la hoja de estilos principal del proyecto con versionado para evitar cache viejo -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2">
  
  <style>
   /* Estilos en línea para esta página - principio */
   .titulo {
      /* Fondo degradado para el título */
      background: linear-gradient(to right, #3498db,rgb(11, 41, 212));
      color: white; /* color del texto en blanco */
      padding: 1.5rem; /* espacio interior */
      border-radius: 20px; /* bordes redondeados */
      margin: 2rem 2rem 1.5rem; /* márgenes superior, laterales e inferior */
      text-align: center; /* centra el texto */
      font-weight: 600; /* peso de la fuente */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra para relieve */
    }

    .card {
      /* color de fondo personalizado para las tarjetas */
       background-color: #9fcdffff;
      border: none; /* sin borde visible */
      border-radius: 15px; /* bordes redondeados */
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); /* sombra sutil */
      transition: transform 0.2s ease, box-shadow 0.2s ease; /* transición para hover */
    }

    .card:hover {
      /* Efecto hover que eleva la tarjeta */
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    }

    .emoji {
      /* Tamaño y margen de los emojis usados como icono */
      font-size: 2.8rem;
      margin-bottom: 10px;
    }

    .card-title {
      /* Estilo del título de la tarjeta */
      font-size: 1.2rem;
      color: #1d3557;
      font-weight: bold;
    }

    .card-text {
      /* Estilo del texto descriptivo de la tarjeta */
      font-size: 0.95rem;
      color: #4a4a4a;
    }

    a {
      /* Quita subrayado y preserva color heredado en enlaces */
      text-decoration: none;
      color: inherit;
    }

    a:hover .card-title {
      /* Cambia color del título cuando se pasa el ratón por el enlace que contiene la tarjeta */
      color: #007bff;
    }
  </style> <!-- Fin de estilos en línea -->
</head>
<body class="bg-gray"> <!-- Clase que puede definir color de fondo en la hoja principal -->
<!-- Botón visible sólo en pantallas pequeñas para mostrar menú offcanvas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>

<!-- Menú offcanvas para navegación en móviles; oculto en md+ -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <!-- Título del menú offcanvas -->
    <h5 class="offcanvas-title text-white">DOCENTE</h5>
    <!-- Botón para cerrar el offcanvas -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
  <!-- Enlaces de navegación dentro del offcanvas -->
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

<div class="container-fluid"> <!-- Contenedor fluido para diseño de la página -->
  <div class="row flex-nowrap"> <!-- Fila sin wrap para mantener sidebar y contenido en una línea -->
    <!-- Sidebar visible en pantallas md+ -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">DOCENTE</h4> <!-- Título fijo del sidebar -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a>
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a>
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido principal de la página -->
    <div class="col py-3 px-4">
      <!-- Cabecera con logo a la izquierda y perfil/acciones a la derecha -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <!-- Logo del sitio -->
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3">
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- Texto del logo -->
        </div>
        <div class="d-flex align-items-center gap-3">
          <!-- Enlace a la bandeja de mensajes -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i>
          </a>
        <!-- Enlace a configuración que muestra la foto del usuario; la ruta se construye con ../../ -->
        <a href="Configuracion_docente.php">
  <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img">
</a>

          <!-- Muestra el nombre del usuario escapado para evitar XSS -->
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span>
          <!-- Enlace para cerrar sesión -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      </header>
      <!-- Botón para volver a la gestión de módulos -->
 <div>
  <a href="gestion_modulos_docente.php" class="btn-circle mt-3">
    <i class="bi bi-arrow-left"></i>
  </a>
  </div>
  <div class="container">
    <!-- Título principal de la sección con estilo personalizado -->
    <h1 class="titulo">Actividades Interactivas de los Módulos</h1>

    <div class="row g-4"> <!-- Grid de tarjetas con gap de 4 -->

      <div class="col-md-6 col-lg-4"> <!-- Columna que contendrá la tarjeta -->
        <!-- Enlace hacia la actividad "Empareja y Aprende", pasando id_modulo por GET -->
        <a href="empareja_y_aprende_docente.php?id_modulo=<?php echo $id_modulo; ?>">
          <div class="card p-3 text-center h-100">
            <div class="emoji">🧩</div> <!-- Icono representativo -->
            <h5 class="card-title">Empareja y Aprende</h5> <!-- Título de la actividad -->
            <p class="card-text">Relaciona conceptos con definiciones, imágenes o ejemplos. Ideal para afianzar vocabulario y comprensión de temas clave.</p> <!-- Descripción -->
          </div>
        </a>
      </div>


      <div class="col-md-6 col-lg-4">
        <!-- Enlace hacia la gestión de preguntas de opción múltiple (ABCD) -->
        <a href="gestion_preguntas_modulos.php?id_modulo=<?php echo $id_modulo; ?>">
          <div class="card p-3 text-center h-100">
            <div class="emoji">🧠</div>
            <h5 class="card-title">Preguntas tipo ABCD</h5>
            <p class="card-text">Crea preguntas de opción múltiple para evaluar comprensión literal, inferencia, reflexión y análisis crítico.</p>
          </div>
        </a>
      </div>

      <div class="col-md-6 col-lg-4">
        <!-- Enlace hacia el tablero virtual del módulo -->
        <a href="tablero_virtual_docente.php?id_modulo=<?php echo $id_modulo; ?>">
          <div class="card p-3 text-center h-100">
            <div class="emoji">🖊️</div>
            <h5 class="card-title">Tablero Virtual</h5>
            <p class="card-text">Dibuja esquemas, mapas mentales o ideas clave. Estimula la creatividad y el aprendizaje visual del estudiante.</p>
          </div>
        </a>
      </div>

      <div class="col-md-6 col-lg-4">
        <!-- Enlace hacia el diario de reflexión del módulo -->
        <a href="diario_reflexion_docente.php?id_modulo=<?php echo $id_modulo; ?>">
          <div class="card p-3 text-center h-100">
            <div class="emoji">📖</div>
            <h5 class="card-title">Diario de Reflexión</h5>
            <p class="card-text">Permite a los estudiantes escribir lo que aprendieron, las dificultades encontradas y cómo se sintieron durante el proceso.</p>
          </div>
        </a>
      </div>

    </div> <!-- Fin de row -->
  </div> <!-- Fin de container -->

  <!-- Carga el bundle JS de Bootstrap (versión usada en este archivo) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  
</body>
</html>
