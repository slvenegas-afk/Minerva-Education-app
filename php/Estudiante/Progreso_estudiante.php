<?php
if (session_status() === PHP_SESSION_NONE) { // Comprueba si no hay una sesión activa
    session_start(); // Si no hay sesión, la inicia para poder usar datos del usuario
}
include '../conectar.php'; // Incluye el archivo que conecta con la base de datos
include '../auth.php'; // Incluye el archivo que verifica que el usuario tiene permiso para acceder a esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // Configura PHP para mostrar errores en pantalla
ini_set('display_startup_errors', 1); // Configura PHP para mostrar errores que ocurren al iniciar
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

$id_estudiante = $_SESSION['id'] ?? 0; // Toma el id del estudiante desde la sesión o usa 0 si no existe

$progreso = [1 => 0, 2 => 0, 3 => 0]; // Inicializa el progreso de las competencias en 0

if ($id_estudiante > 0) { // Si hay un estudiante válido
  $sql = "
    SELECT p.id_competencia AS competencia,
           COUNT(DISTINCT p.id_pregunta) AS total_preguntas,
           COALESCE(SUM(r.correcta = 1), 0) AS respuestas_correctas
    FROM preguntas p
    LEFT JOIN respuestas_estudiante r
      ON r.id_pregunta = p.id_pregunta
     AND r.id_estudiante = ?
    GROUP BY p.id_competencia
  "; // Consulta para obtener el progreso del estudiante en cada competencia
  $stmt = $conn->prepare($sql); // Prepara la consulta
  $stmt->bind_param("i", $id_estudiante); // Asocia el id del estudiante a la consulta
  $stmt->execute(); // Ejecuta la consulta
  $result = $stmt->get_result(); // Obtiene el resultado de la consulta

  while ($row = $result->fetch_assoc()) { // Recorre cada fila del resultado
    $competencia = (int)$row['competencia']; // Toma el id de la competencia
    $total = (int)$row['total_preguntas']; // Toma el total de preguntas de la competencia
    $correctas = (int)$row['respuestas_correctas']; // Toma el total de respuestas correctas

    if ($total > 0) { // Si hay preguntas en la competencia
        $progreso[$competencia] = round(($correctas / $total) * 100); // Calcula el porcentaje de progreso
    } else {
        $progreso[$competencia] = 0; // Si no hay preguntas, el progreso es 0
    }
  }

  // guardar en progreso_competencia
  foreach ($progreso as $comp => $porcentaje) { // Recorre cada competencia y su progreso
    $sqlUpdate = "INSERT INTO progreso_competencia (id_estudiante, competencia, progreso)
                  VALUES (?, ?, ?)
                  ON DUPLICATE KEY UPDATE progreso = VALUES(progreso)"; // Inserta o actualiza el progreso en la base de datos
    $stmtUpdate = $conn->prepare($sqlUpdate); // Prepara la consulta
    $stmtUpdate->bind_param("iii", $id_estudiante, $comp, $porcentaje); // Asocia los valores a la consulta
    $stmtUpdate->execute(); // Ejecuta la consulta
  }
}

function getBarClass($valor) { // Función para determinar la clase de color de la barra de progreso
  if ($valor < 50) return 'bg-danger'; // Si el progreso es menor a 50%, la barra es roja
  if ($valor < 80) return 'bg-warning'; // Si el progreso es menor a 80%, la barra es amarilla
  return 'bg-success'; // Si el progreso es 80% o más, la barra es verde
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" /> <!-- Define la codificación para que se vean bien los acentos -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/> <!-- Hace que la página sea responsiva -->
  <title>Competencias</title> <!-- Título de la página -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- Incluye estilos de Bootstrap -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- Incluye iconos de Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- Incluye iconos de Bootstrap -->
  <script src="https://unpkg.com/@lottiefiles/lottie-player@latest/dist/lottie-player.js"></script> <!-- Incluye animaciones Lottie -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- Icono que aparece en la pestaña -->
  <link rel="stylesheet" href="../../css/estilo_principal.css"> <!-- Hoja de estilos personalizada -->
  <style>
    .hero-box { /* Estilo del cuadro principal */
      background: #6fa6da;
      color: white;
      padding: 2rem 3rem;
      border-radius: 8px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 2rem;
      width: 100%;
    }
    .hero-box h1 {
      font-size: 2.2rem;
      font-weight: bold;
    }
    .hero-box p {
      margin-top: 0.5rem;
      font-size: 1.1rem;
    }
    .hero-box .animation-container {
      width: 100%;
      max-width: 220px;
      height: 120px;
      overflow: hidden;
      display: flex;
      justify-content: flex-end;
      flex-shrink: 0;
    }
    .competencias {
      padding: 0.75rem 1.25rem;
      border-radius: 12px;
      font-weight: bold;
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 10px;
      color: white;
      text-decoration: none;
    }
    .competencias:hover {
      transform: scale(1.01);
      box-shadow: 0 6px 14px rgba(0, 0, 0, 0.15);
    }
    .competencia1 { background-color: #ff5c5c; }
    .competencia2 { background-color: #30f312d6; }
    .competencia3 { background-color: #ebe70ddc; }
  </style>
</head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>
<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> 
  <!-- Este contenedor es un menú lateral que aparece en pantallas pequeñas -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- Título del menú -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- Botón para cerrar el menú -->
  </div>
  <div class="offcanvas-body">
    <!-- Enlaces del menú -->
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- Enlace a la sección Aprende -->
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- Enlace a Simulacros -->
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- Enlace a Tips -->
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- Enlace al Foro -->
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i> Clases</a> <!-- Enlace a Clases -->
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- Enlace a Progreso -->
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- Enlace a Configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- Contenedor principal que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- Fila que organiza el contenido -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> 
      <!-- Barra lateral visible solo en pantallas grandes -->
      <h4 class="text-center text-white">ESTUDIANTE</h4> <!-- Título de la barra lateral -->
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- Enlace a Aprende -->
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- Enlace a Simulacros -->
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- Enlace a Tips -->
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- Enlace al Foro -->
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i> Clases</a> <!-- Enlace a Clases -->
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- Enlace a Progreso -->
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- Enlace a Configuración -->
    </div>

    <!-- Contenido principal -->
    <div class="col py-3 px-4"> <!-- Columna principal con relleno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <!-- Cabecera con logo y datos del usuario -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- Logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- Texto del logo -->
        </div>
        <div class="d-flex align-items-center gap-3">
          <a href="notificaciones_estudiante.php" class="position-relative text-dark">
            <i class="bi bi-envelope-fill fs-3"></i> <!-- Icono de notificaciones -->
          </a>
          <a href="Configuracion_estudiante.php">
            <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> 
            <!-- Muestra la foto del usuario de forma segura -->
          </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- Muestra el nombre del usuario -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- Enlace para cerrar sesión -->
        </div>
      </header>

      <main class="col mt-4 px-5"> <!-- Contenedor principal del contenido -->
        <div class="hero-box"> <!-- Caja principal con información -->
          <div>
            <h1>Lectura Crítica</h1> <!-- Título principal -->
            <p>Conoce las competencias que evalúa el ICFES de manera dinámica y sencilla</p> <!-- Descripción -->
          </div>
          <div class="animation-container">
            <lottie-player
              src="../../Recursos/Books stack.json"
              background="transparent"
              speed="1"
              style="width: 100%; height: 100%; transform: scale(1.4); transform-origin: center;"
              loop
              autoplay>
            </lottie-player> <!-- Animación Lottie -->
          </div>
        </div>

        <div class="row">
          <div class="col-md-8 d-flex">
            <div class="card shadow-sm p-4 w-100 d-flex flex-column justify-content-between" style="height: 350px;">
              <h5 class="fw-bold mb-3">Competencias</h5> <!-- Título de la sección -->
              <a href="Competencia 1.php" class="competencias competencia1 p-3">
                <span class="fs-5">Competencia 1</span> <!-- Enlace a la Competencia 1 -->
                <button class="btn btn-light btn-sm">Conocer más</button> <!-- Botón para más información -->
              </a>
              <a href="Competencia 2.php" class="competencias competencia2 p-3">
                <span class="fs-5">Competencia 2</span> <!-- Enlace a la Competencia 2 -->
                <button class="btn btn-light btn-sm">Conocer más</button> <!-- Botón para más información -->
              </a>
              <a href="Competencia 3.php" class="competencias competencia3 p-3">
                <span class="fs-5">Competencia 3</span> <!-- Enlace a la Competencia 3 -->
                <button class="btn btn-light btn-sm">Conocer más</button> <!-- Botón para más información -->
              </a>
            </div>
          </div>

          <div class="col-md-4 d-flex">
            <div class="card shadow-sm p-4 w-100" style="height: 350px;">
              <h5 class="fw-bold mb-3">Tu avance</h5> <!-- Título de la sección -->
              <div class="mb-2">
                <label>Competencia 1</label> <!-- Etiqueta para Competencia 1 -->
                <div class="progress">
                  <div class="progress-bar <?= getBarClass($progreso[1]) ?>" role="progressbar" style="width: <?= $progreso[1] ?>%;" aria-valuenow="<?= $progreso[1] ?>" aria-valuemin="0" aria-valuemax="100">
                    <?= $progreso[1] ?>% <!-- Barra de progreso para Competencia 1 -->
                  </div>
                </div>
              </div>
              <div class="mb-2">
                <label>Competencia 2</label> <!-- Etiqueta para Competencia 2 -->
                <div class="progress">
                  <div class="progress-bar <?= getBarClass($progreso[2]) ?>" role="progressbar" style="width: <?= $progreso[2] ?>%;" aria-valuenow="<?= $progreso[2] ?>" aria-valuemin="0" aria-valuemax="100">
                    <?= $progreso[2] ?>% <!-- Barra de progreso para Competencia 2 -->
                  </div>
                </div>
              </div>
              <div class="mb-4">
                <label>Competencia 3</label> <!-- Etiqueta para Competencia 3 -->
                <div class="progress">
                  <div class="progress-bar <?= getBarClass($progreso[3]) ?>" role="progressbar" style="width: <?= $progreso[3] ?>%;" aria-valuenow="<?= $progreso[3] ?>" aria-valuemin="0" aria-valuemax="100">
                    <?= $progreso[3] ?>% <!-- Barra de progreso para Competencia 3 -->
                  </div>
                </div>
              </div>
              <div class="text-center mt-auto">
                <a href="Ver mas detalles copy.php?id_usuario=<?php echo $id_usuario; ?>" class="btn btn-primary btn-sm mt-3">Ver más detalles</a> <!-- Botón para ver más detalles -->
              </div>
            </div>
          </div>
        </div>
      </main>
    </div>
  </div>
</div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- Scripts de Bootstrap -->
</html>