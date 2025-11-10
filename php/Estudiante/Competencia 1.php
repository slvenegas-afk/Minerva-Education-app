<?php
if (session_status() === PHP_SESSION_NONE) { // mira si no hay una sesión abierta
    session_start(); // si no hay, la inicia para poder usar datos del usuario
}
include '../conectar.php'; // trae el archivo que conecta con la base de datos
include '../auth.php'; // trae el archivo que verifica que el usuario puede ver esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide mostrar errores en pantalla para ver fallos mientras desarrollas
ini_set('display_startup_errors', 1); // pide mostrar errores que ocurren al arrancar PHP
error_reporting(E_ALL); // configura que se muestren todos los errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // obtiene el id del usuario de la sesión o 0 si no existe
$usuario = [ // prepara datos por defecto por si no hay información en la base
    'nombre' => 'Usuario', // nombre que se mostrará si no hay uno real
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario vacío por defecto
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un id de usuario en sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // consulta para pedir los datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta para usar el id
    $stmt->bind_param("i", $id_usuario); // coloca el id del usuario dentro de la consulta
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // recoge lo que devuelve la base
    if ($res->num_rows > 0) { // si encontró al usuario
        $usuario = $res->fetch_assoc(); // guarda los datos reales del usuario
        if (empty($usuario['foto'])) { // si la foto viene vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta para liberar recursos
}
?>
<!DOCTYPE html> <!-- indica que este documento es HTML5 -->
<html lang="es"> <!-- fija el idioma de la página a español -->
<head>
  <meta charset="UTF-8"> <!-- define la codificación de caracteres para mostrar acentos correctamente -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- hace que la página sea responsiva en móviles -->

 

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- añade estilos de Bootstrap -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- añade iconos Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- añade iconos de Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- icono que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia del proyecto -->

  <style>
 
    body { /* estilo general de la página */
      background-color: #f9f9f9; /* color claro de fondo */
      font-family: 'Segoe UI', sans-serif; /* fuente legible */
    }
      .header { /* estilo del bloque de encabezado */
      background-color: #c21e0cd6; /* color de fondo del encabezado */
      color: white; /* texto en blanco */
      padding: 2rem; /* espacio interno */
      border-radius: 0 0 12px 12px; /* bordes redondeados abajo */
      margin-bottom: 2rem; /* separación debajo del encabezado */
    }
    .section { /* estilo para las secciones de contenido */
      background: white; /* fondo blanco */
      border-radius: 12px; /* esquinas redondeadas */
      padding: 2rem; /* espacio interno */
      margin-bottom: 2rem; /* separación entre secciones */
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1); /* sombra suave alrededor */
    }
   
  
  </style>
</head>

<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar"> <!-- botón visible solo en móviles -->
  <i class="bi bi-list"></i>  <!-- icono de lista dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral que aparece en móvil -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- título del menú -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el menú -->
  </div>
  <div class="offcanvas-body"> <!-- cuerpo con enlaces del menú -->
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace al inicio de estudiante -->
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- enlace a tips -->
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- enlace al foro -->
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- enlace a progreso -->
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que abarca todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que evita que las columnas se rompan -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral visible en pantallas grandes -->
      <h4 class="text-center text-white">ESTUDIANTE</h4> <!-- etiqueta de la barra lateral -->
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace en la barra lateral -->
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con espacio interno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y zona de usuario -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="notificaciones_estudiante.php" class="position-relative text-dark"> <!-- enlace a notificaciones -->
  <i class="bi bi-envelope-fill  fs-3"></i>          </a>
          <a href="Configuracion_estudiante.php"> <!-- enlace a configuración personal -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario usando htmlspecialchars para evitar problemas -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario protegido -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
  <div class="container"> <!-- contenedor central para el contenido de la competencia -->
    <!-- Encabezado -->
    <div class="header text-center"> <!-- bloque de encabezado con estilo -->
      <h1>Competencia 1</h1> <!-- título grande de la página -->
      <p class="lead">Identificar y entender ideas explícitas en un texto</p> <!-- descripción corta de la competencia -->
    </div>

    <!-- Contenido -->
    <div class="section"> <!-- sección que explica qué evalúa la competencia -->
      <h2>¿Qué evalúa esta competencia?</h2> <!-- subtítulo -->
      <p>En esta competencia se evalúa la comprensión literal de un texto, en la que el estudiante debe tener la capacidad de entender la información que está explícitamente presente en el texto. 
        Es decir, se enfoca en lo literal, lo que *sí está dicho* directamente.</p> <!-- explicación sencilla -->
    </div>
    <div class="section"> <!-- otra sección con habilidades clave -->
      <h2>Habilidades clave </h2>
      <ul>
        <li>Reconocer ideas principales y secundarias</li> <!-- habilidad 1 -->
        <li>Entender definiciones, conceptos y datos concretos</li> <!-- habilidad 2 -->
        <li>Reconocer la organización del texto</li> <!-- habilidad 3 -->
        <li>Ubicar información específica</li> <!-- habilidad 4 -->
      </ul>
    </div>

    <div class="section"> <!-- sección con ejemplos de preguntas -->
      <h2>¿Qué tipo de preguntas pueden aparecer?</h2>
      <ul>
        <li>¿Qué dice el autor sobre un personaje o situación?</li>
        <li>¿Cuál es la información principal en un párrafo?</li>
        <li>¿Qué palabra resume mejor el contenido del texto?</li>
      </ul>
    </div>

    <div class="section"> <!-- sección con consejos prácticos -->
      <h2>Consejos para responder bien</h2>
      <ul>
        <li>Lee cuidadosamente y subraya ideas clave.</li>
        <li>No infieras ni asumas; céntrate en lo que está escrito.</li>
        <li>Verifica tus respuestas con el texto.</li>
      </ul>
    </div>

    

    <div class="text-center mb-4"> <!-- zona con botón para volver -->
      <a href="Progreso_estudiante.php" class="btn btn-outline-primary">Volver a competencias</a> <!-- enlace de vuelta -->
    </div>
    </div>

    
    </div>
  </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- incluye scripts de Bootstrap para componentes -->
</html>