<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si todavía no hay una sesión iniciada
    session_start(); // inicia la sesión para poder usar datos guardados del usuario
}
include '../conectar.php'; // trae el archivo que establece la conexión con la base de datos
include '../auth.php'; // incluye el archivo que verifica que el usuario puede ver esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide que los errores se muestren en pantalla mientras se desarrolla
ini_set('display_startup_errors', 1); // muestra errores que ocurren al iniciar PHP
error_reporting(E_ALL); // configura para que se muestren todos los tipos de errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión o usa 0 si no existe
$usuario = [ // prepara un arreglo con datos por defecto del usuario
    'nombre' => 'Usuario', // nombre que se mostrará si no hay uno real
    'apellido' => '', // apellido vacío por defecto
    'tipo_usuario' => '', // tipo de usuario vacío por defecto
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto si no hay real
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un id de usuario válido
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // texto de la consulta para pedir los datos
    $stmt = $conn->prepare($sql); // prepara la consulta para ejecutarla con seguridad
    $stmt->bind_param("i", $id_usuario); // pone el id del usuario dentro de la consulta
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // obtiene el resultado que devolvió la base
    if ($res->num_rows > 0) { // si encontró información del usuario
        $usuario = $res->fetch_assoc(); // guarda los datos reales en la variable $usuario
        if (empty($usuario['foto'])) { // si no hay foto en los datos
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada para liberar recursos
}
?>
<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es"> <!-- establece el idioma de la página en español -->
<head>
  <meta charset="UTF-8"> <!-- define la codificación de caracteres para mostrar acentos correctamente -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- hace que la página se adapte a móviles -->

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- trae estilos de Bootstrap para diseño -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- trae iconos Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- trae iconos de Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- icono que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos del proyecto -->

  <style>
    body { /* estilo general de la página */
      background-color: #f9f9f9; /* color de fondo claro */
      font-family: 'Segoe UI', sans-serif; /* fuente legible */
    }
    .header { /* bloque de encabezado llamativo */
      background-color: #24c20cd6; /* color de fondo del encabezado */
      color: white; /* texto en blanco dentro del encabezado */
      padding: 2rem; /* espacio interno alrededor */
      border-radius: 0 0 12px 12px; /* bordes redondeados en la parte inferior */
      margin-bottom: 2rem; /* separa el encabezado del resto */
    }
    .section { /* estilo para las secciones de contenido */
      background: white; /* fondo blanco para resaltar contenido */
      border-radius: 12px; /* esquinas redondeadas */
      padding: 2rem; /* espacio dentro de la sección */
      margin-bottom: 2rem; /* espacio debajo de cada sección */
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
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral que aparece en móviles -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- título del menú móvil -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el menú -->
  </div>
  <div class="offcanvas-body"> <!-- cuerpo del menú con enlaces -->
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace al inicio -->
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- enlace a tips -->
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- enlace al foro -->
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- enlace a progreso -->
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que evita que las columnas se rompan -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral visible en pantallas grandes -->
      <h4 class="text-center text-white">ESTUDIANTE</h4> <!-- rótulo del menú lateral -->
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace en la barra lateral -->
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace -->
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- enlace -->
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- enlace -->
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace -->
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- enlace -->
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace -->
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con espacio interior -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y zona de usuario -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="notificaciones_estudiante.php" class="position-relative text-dark"> <!-- enlace a notificaciones -->
  <i class="bi bi-envelope-fill  fs-3"></i>          </a>
          <a href="Configuracion_estudiante.php"> <!-- enlace a configuración personal -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario protegiendo caracteres especiales -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario de forma segura -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>

  <div class="container"> <!-- contenedor central para el contenido -->
    <!-- Encabezado -->
    <div class="header text-center"> <!-- bloque principal con título y breve descripción -->
      <h1>Competencia 2</h1> <!-- título grande de la página -->
      <p class="lead">Comprender cómo se articulan las partes de un texto para darle un sentido global</p> <!-- resumen corto de la competencia -->
    </div>

    <!-- Contenido -->
    <div class="section"> <!-- sección que explica lo que evalúa la competencia -->
      <h2>¿Qué evalúa esta competencia?</h2> <!-- subtítulo -->
      <p>Esta competencia va más allá de leer literalmente el texto; se enfoca en la capacidad que tiene el estudiante para entender cómo se conectan y relacionan las ideas dentro del texto, y así identificar si el lector puede reconocer la coherencia y cohesión del mismo.</p> <!-- explicación sencilla -->
    </div>

    <div class="section"> <!-- sección con habilidades clave -->
        <h2>Habilidades clave</h2> <!-- subtítulo -->
        <ul>
          <li>Reconocer relaciones lógicas entre ideas</li> <!-- habilidad 1 -->
          <li>Comprender el propósito de conectores y marcadores textuales</li> <!-- habilidad 2 -->
          <li>Identificar cómo una parte del texto apoya o desarrolla otra</li> <!-- habilidad 3 -->
          <li>Reconocer el propósito global del texto</li> <!-- habilidad 4 -->
        </ul>
      </div>

    <div class="section"> <!-- sección con ejemplos de preguntas -->
      <h2>¿Qué tipo de preguntas pueden aparecer?</h2> <!-- subtítulo -->
      <ul>
        <li>¿Cuál es la relación entre el segundo y el tercer párrafo del texto?</li> <!-- ejemplo 1 -->
        <li>¿Qué indica el conector "sin embargo"?</li> <!-- ejemplo 2 -->
        <li>¿A qué hace referencia la expresión "por esta razón"?</li> <!-- ejemplo 3 -->
      </ul>
    </div>

    <div class="section"> <!-- sección con consejos prácticos -->
      <h2>Consejos para responder bien</h2> <!-- subtítulo -->
      <ul>
        <li>No leas solo “palabras claves”, entiende el sentido completo</li> <!-- consejo 1 -->
        <li>Pregúntate: ¿Por qué está esta parte del texto aquí?</li> <!-- consejo 2 -->
        <li>Identifica los conectores del texto</li> <!-- consejo 3 -->
      </ul>
    </div>

    <div class="text-center mb-4"> <!-- zona con botón para volver -->
      <a href="Progreso_estudiante.php" class="btn btn-outline-primary">Volver a competencias</a> <!-- enlace de vuelta a la lista de competencias -->
    </div>
    </div>
    </div>
  </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- incluye scripts de Bootstrap necesarios para componentes -->
</html>