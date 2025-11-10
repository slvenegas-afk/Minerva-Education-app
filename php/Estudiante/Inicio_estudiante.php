<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si no hay una sesión activa
    session_start(); // inicia la sesión para poder usar datos del usuario entre páginas
}
include '../conectar.php'; // carga el archivo que conecta con la base de datos
include '../auth.php'; // carga el archivo que verifica que el usuario puede ver esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide a PHP que muestre errores en pantalla (útil mientras desarrollas)
ini_set('display_startup_errors', 1); // pide mostrar errores que ocurren al iniciar PHP
error_reporting(E_ALL); // ajusta para que se muestren todos los errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión o pone 0 si no está
$usuario = [ // prepara datos por defecto por si no se encuentran en la base
    'nombre' => 'Usuario', // nombre de muestra si falta el real
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un id de usuario válido
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // texto de la consulta para pedir los datos
    $stmt = $conn->prepare($sql); // prepara la consulta para ejecutarla con el id
    $stmt->bind_param("i", $id_usuario); // pone el id en la consulta preparada
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // obtiene la respuesta de la base
    if ($res->num_rows > 0) { // si encontró datos del usuario
        $usuario = $res->fetch_assoc(); // guarda esos datos en la variable $usuario
        if (empty($usuario['foto'])) { // si la foto está vacía o no existe
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada para liberar recursos
}
?>

<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es"> <!-- fija el idioma de la página a español -->
<head>
  <meta charset="UTF-8"> <!-- define la codificación para que se vean bien los acentos -->
  <title>Aprende</title> <!-- título que aparece en la pestaña del navegador -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- hace que la página responda en móviles -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- trae estilos Bootstrap desde internet -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- trae iconos Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- trae iconos de Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- icono que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia del proyecto -->

  <!-- estilos específicos para esta página -->
   <style> 

    .level-btn { /* estilo común para los botones de nivel */
      display: flex; /* muestra el contenido en fila */
      align-items: center; /* alinea verticalmente al centro */
      justify-content: space-between; /* separa texto e icono a los extremos */
      padding: 1rem 1.5rem; /* espacio dentro del botón */
      margin: 1rem 0; /* separación arriba y abajo */
      border-radius: 12px; /* esquinas redondeadas */
      font-weight: bold; /* texto en negrita */
      color: #222; /* color del texto */
      transition: transform 0.2s; /* efecto suave al pasar el ratón */
      text-decoration: none; /* quita subrayado en el enlace */
    }
    .level-btn:hover { transform: scale(1.03); } /* efecto de ligero agrandamiento al pasar el ratón */
    .level1 { background-color: #ff5c5c; color: white; } /* color para Nivel 1 */
    .level2 { background-color: #f39c12; color: white; } /* color para Nivel 2 */
    .level3 { background-color: #fffb46; color: #333; } /* color para Nivel 3 */
    .level4 { background-color: #3cb371; color: white; } /* color para Nivel 4 */
    .play-icon { /* estilo del icono de reproducir dentro del botón */
      font-size: 1.5rem; /* tamaño del icono */
      background: rgba(0,0,0,0.1); /* fondo suave detrás del icono */
      padding: 0.5rem 0.8rem; /* espacio alrededor del icono */
      border-radius: 50%; /* lo hace circular */
    }


  </style>
</head>
<body>


<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar"> <!-- botón que aparece en móviles -->
  <i class="bi bi-list"></i>  <!-- icono de lista dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral que aparece en móviles -->
  <div class="offcanvas-header"> <!-- cabecera del panel -->
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- título del panel móvil -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
  </div>
  <div class="offcanvas-body"> <!-- cuerpo del panel con enlaces -->
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace a la sección Aprende -->
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a Simulacros -->
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- enlace a Tips -->
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- enlace al Foro -->
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a Clases -->
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- enlace a Progreso -->
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a Configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor principal que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que mantiene la barra lateral fija -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral para pantallas grandes -->
      <h4 class="text-center text-white">ESTUDIANTE</h4> <!-- rótulo fijo en la barra lateral -->
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace -->
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace -->
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- enlace -->
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- enlace -->
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace -->
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- enlace -->
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace -->
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con relleno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y zona de usuario -->
        <div class="d-flex align-items-center"> <!-- bloque con logo -->
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="notificaciones_estudiante.php" class="position-relative text-dark"> <!-- enlace a notificaciones -->
  <i class="bi bi-envelope-fill  fs-3"></i>          </a> <!-- icono de sobre -->
          <a href="Configuracion_estudiante.php"> <!-- enlace a configuración -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario, protegida para evitar caracteres peligrosos -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario de forma segura -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>

      <div class="hero text-center mb-4"> <!-- bloque principal de bienvenida -->
        <h1>¡Bienvenid@, <?php echo htmlspecialchars($usuario['nombre']); ?>!</h1> <!-- saludo personalizado con el nombre del usuario -->
        <p>Estudia de manera dinámica y prepárate para el ICFES.</p> <!-- texto descriptivo corto -->
      </div>

      <div class="row"> <!-- filas para los botones de niveles -->
        <div class="col-md-6 col-lg-3"> <!-- columna para Nivel 1 -->
          <a href="Nivel1.php" class="level-btn level1"> <!-- enlace que lleva a la página del Nivel 1 -->
            <span class="fs-4">Nivel 1</span> <!-- texto del botón -->
            <i class="fas fa-play play-icon"></i> <!-- icono de reproducir -->
          </a>
        </div>
        <div class="col-md-6 col-lg-3"> <!-- columna para Nivel 2 -->
          <a href="Nivel2.php" class="level-btn level2"> <!-- enlace que lleva a la página del Nivel 2 -->
            <span class="fs-4">Nivel 2</span>
            <i class="fas fa-play play-icon"></i>
          </a>
        </div>
        <div class="col-md-6 col-lg-3"> <!-- columna para Nivel 3 -->
          <a href="Nivel3.php" class="level-btn level3"> <!-- enlace que lleva a la página del Nivel 3 -->
            <span class="fs-4">Nivel 3</span>
            <i class="fas fa-play play-icon"></i>
          </a>
        </div>
        <div class="col-md-6 col-lg-3"> <!-- columna para Nivel 4 -->
          <a href="Nivel4.php" class="level-btn level4"> <!-- enlace que lleva a la página del Nivel 4 -->
            <span class="fs-4">Nivel 4</span>
            <i class="fas fa-play play-icon"></i>
          </a>
        </div>
      </div>

      <footer class="text-center mt-5"> <!-- pie de página simple -->
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a> <!-- enlaces externos de referencia -->
      </footer>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- añade scripts de Bootstrap necesarios -->
</body>
</html>
