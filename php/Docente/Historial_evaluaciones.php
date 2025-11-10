<?php
if (session_status() === PHP_SESSION_NONE) { // mira si no hay una sesión activa
    session_start(); // abre la sesión para poder usar los datos del usuario
}
include '../conectar.php'; // trae el archivo que conecta con la base de datos
include '../auth.php'; // trae el archivo que comprueba si el usuario puede ver esta página
// Mostrar errores (opcional en producción)
ini_set('display_errors', 1); // pide que se muestren los errores en pantalla
ini_set('display_startup_errors', 1); // pide que se muestren errores que aparecen al iniciar PHP
error_reporting(E_ALL); // activa que se muestren todos los tipos de error

// Obtener el ID del usuario desde la sesión
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario guardado en la sesión, o 0 si no existe

// Información por defecto del usuario
$usuario = [ // crea datos por defecto para mostrar si faltan los reales
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de foto por defecto
];

// Si el usuario está autenticado, cargar sus datos
if ($id_usuario) { // si hay un id de usuario válido
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // texto para pedir los datos del usuario
    $stmt = $conn->prepare($sql); // prepara la petición para la base de datos
    if ($stmt) { // si la preparación salió bien
        $stmt->bind_param("i", $id_usuario); // pone el id del usuario en la petición
        $stmt->execute(); // ejecuta la petición a la base de datos
        $res = $stmt->get_result(); // guarda lo que devuelve la base

        if ($res && $res->num_rows > 0) { // si encontró datos del usuario
            $usuario_bd = $res->fetch_assoc(); // toma la fila con los datos

            // Asegurar que no haya campos nulos
            $usuario['nombre'] = $usuario_bd['nombre'] ?? 'Usuario'; // usa dato real o el por defecto
            $usuario['apellido'] = $usuario_bd['apellido'] ?? ''; // igual para el apellido
            $usuario['tipo_usuario'] = $usuario_bd['tipo_usuario'] ?? ''; // y para el tipo
            $usuario['foto'] = !empty($usuario_bd['foto']) ? $usuario_bd['foto'] : 'Recursos/Perfil/fotoperfil.png'; // si hay foto la usa, si no usa la por defecto
        }

        $stmt->close(); // cierra la operación con la base
    }
}

$id_estudiante = $_GET['id']; // toma de la URL el id del estudiante que se quiere ver

$sql = "SELECT u.nombre, p.enunciado, r.respuesta, r.correcta, r.fecha
        FROM respuestas_estudiante r
        INNER JOIN preguntas_simulacro p ON r.id = p.id
        INNER JOIN usuarios u ON r.id_estudiante = u.id
        WHERE u.id = ?"; // prepara la consulta para sacar nombre, pregunta, respuesta y si fue correcta

$stmt = $conn->prepare($sql); // prepara la consulta en la conexión
$stmt->bind_param("i", $id_estudiante); // pone el id del estudiante en la consulta
$stmt->execute(); // ejecuta la consulta
$resultado = $stmt->get_result(); // obtiene el resultado de la consulta

$resultados = []; // lista vacía donde se guardarán las filas
$nombre_estudiante = ""; // variable para guardar el nombre del estudiante

while ($fila = $resultado->fetch_assoc()) { // recorre cada fila que devolvió la consulta
    $nombre_estudiante = $fila['nombre']; // guarda el nombre (se repetirá pero queda igual)
    $resultados[] = $fila; // añade la fila al listado de resultados
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" /> <!-- indica que la página usa UTF-8 para los caracteres -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/> <!-- hace que se vea bien en móviles -->
  <title>Detalles Estudiante</title> <!-- texto que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- carga estilos de Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- carga iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- carga iconos de Bootstrap -->
  <script src="https://unpkg.com/@lottiefiles/lottie-player@latest/dist/lottie-player.js"></script> <!-- carga librería para animaciones Lottie -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->

  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia -->
  <style>
    body {
      background-color: #f5f9ff; /* color de fondo suave */
      font-family: 'Segoe UI', sans-serif; /* tipografía usada en la página */
    }
    .table td, .table th {
      vertical-align: middle; /* centra verticalmente el contenido de celdas */
    }
    .correcta {
      background-color: #d1e7dd; /* color de fondo para respuestas correctas */
    }
    .incorrecta {
      background-color: #f8d7da; /* color de fondo para respuestas incorrectas */
    }
  </style>
</head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i>  <!-- icono dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del menú -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar -->
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace al inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace a módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace a tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace a foro -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace a estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que evita que las columnas se rompan -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral para pantallas grandes -->
      <h4 class="text-center text-white">DOCENTE</h4> <!-- rótulo DOCENTE -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace Inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace Módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace Simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace Tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace Foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace Clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace Estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace Configuración -->
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con espacio interno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- área con iconos y foto del usuario -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono de mensajes -->
  
          </a>
        <a href="Configuracion_docente.php"> <!-- enlace a la configuración -->
  <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario cuidando caracteres -->
</a>

          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>


    <!-- Contenido principal -->
    <main class="col-md-9 col-lg-10 p-4"> <!-- área principal donde va el detalle -->
      <div class="container">
        <h2 class="text-center mb-4">📘 Detalle de respuestas de <span class="text-primary"><?= htmlspecialchars($nombre_estudiante) ?></span></h2> <!-- título con el nombre del estudiante -->

        <?php if (!empty($resultados)): ?> <!-- si hay resultados para mostrar -->
        <div class="table-responsive"> <!-- contenedor que hace la tabla manejable en móviles -->
          <table class="table table-bordered shadow-sm rounded bg-white"> <!-- tabla con borde y sombra -->
            <thead class="table-primary"> <!-- encabezado con fondo azul claro -->
              <tr>
                <th>#</th> <!-- columna número -->
                <th>Pregunta</th> <!-- columna pregunta -->
                <th>Respuesta dada</th> <!-- columna respuesta dada -->
                <th>¿Es correcta?</th> <!-- columna si fue correcta -->
              </tr>
            </thead>
            <tbody>
              <?php foreach ($resultados as $index => $fila): ?> <!-- recorre cada resultado y lo muestra en una fila -->
              <tr class="<?= $fila['correcta'] ? 'correcta' : 'incorrecta' ?>"> <!-- aplica clase según si es correcta o no -->
                <td><?= $index + 1 ?></td> <!-- muestra el número de la fila -->
                <td><?= htmlspecialchars($fila['enunciado']) ?></td> <!-- muestra el enunciado protegido -->
                <td><?= htmlspecialchars($fila['respuesta']) ?></td> <!-- muestra la respuesta dada protegida -->
                <td><?= $fila['correcta'] ? '✅ Correcta' : '❌ Incorrecta' ?></td> <!-- muestra texto según correcto o no -->
              </tr>
              <?php endforeach; ?> <!-- fin del bucle que muestra las filas -->
            </tbody>
          </table>
          <!-- Animación Lottie funcionando -->
<div class="d-flex justify-content-center mb-4"> <!-- caja centrada para la animación -->
  <lottie-player 
    src="https://assets1.lottiefiles.com/packages/lf20_1pxqjqps.json" <!-- fuente de la animación -->
    background="transparent"   <!-- fondo transparente -->
    speed="1"   <!-- velocidad de la animación -->
    style="width: 200px; height: 200px;"   <!-- tamaño mostrado -->
    loop   <!-- repetir la animación -->
    autoplay> <!-- iniciar automáticamente -->
  </lottie-player>
</div>

        </div>
        <?php else: ?> <!-- si no hay resultados -->
          <div class="alert alert-warning">Este estudiante aún no ha respondido ninguna pregunta.</div> <!-- mensaje informativo -->
        <?php endif; ?>

        <a href="estadisticas_estudiante.php" class="btn btn-secondary mt-3">⬅️ Volver al listado</a> <!-- botón para volver al listado -->
      </div>
    </main>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- carga scripts de Bootstrap -->
</body>
</html>