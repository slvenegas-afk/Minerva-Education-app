<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si aún no hay una sesión iniciada
    session_start(); // abre la sesión para poder usar datos guardados del usuario
}
include '../conectar.php'; // trae el archivo que conecta con la base de datos
include '../auth.php'; // trae el archivo que verifica que el usuario tiene permiso para ver esta página
// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide que se muestren errores en pantalla mientras desarrollas
ini_set('display_startup_errors', 1); // pide que se muestren errores que ocurren al iniciar PHP
error_reporting(E_ALL); // configura para mostrar todo tipo de errores posibles

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario guardado en la sesión o pone 0 si no existe
$usuario = [ // crea un arreglo con datos que se usarán si no se encuentran los reales
    'nombre' => 'Usuario', // nombre que se mostrará si no hay uno en la base
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto si el usuario no tiene foto
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un id de usuario en la sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // prepara la consulta para pedir los datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta para evitar problemas con el texto
    $stmt->bind_param("i", $id_usuario); // coloca el id del usuario en la consulta preparada
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // obtiene lo que devolvió la base de datos
    if ($res->num_rows > 0) { // si encontró una fila con los datos del usuario
        $usuario = $res->fetch_assoc(); // guarda esos datos en la variable $usuario
        if (empty($usuario['foto'])) { // si la foto está vacía o no existe
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada para liberar recursos
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"> <!-- indica la codificación para que se vean bien los acentos -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- hace que la página se adapte a móviles -->
  
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- añade estilos de Bootstrap -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- añade iconos Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- añade más iconos -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- icono que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia del proyecto -->

  <style>
 
    body { /* estilo general de la página */
      background-color: #f9f9f9; /* color de fondo suave */
      font-family: 'Segoe UI', sans-serif; /* fuente legible */
    }
    .header { /* bloque de encabezado */
      background-color: #ebe70ddc; /* color de fondo del encabezado */
      color: white; /* color del texto dentro del encabezado */
      padding: 2rem; /* espacio dentro del bloque */
      border-radius: 0 0 12px 12px; /* esquinas redondeadas abajo */
      margin-bottom: 2rem; /* separación debajo del encabezado */
    }
    .section { /* estilo para las secciones de contenido */
      background: white; /* fondo blanco para destacar contenido */
      border-radius: 12px; /* esquinas redondeadas */
      padding: 2rem; /* espacio interno */
      margin-bottom: 2rem; /* separación entre secciones */
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1); /* sombra suave alrededor */
    }
  
  </style>
</head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i>  <!-- icono dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral que aparece en móviles -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- título del menú móvil -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
  </div>
  <div class="offcanvas-body"> <!-- cuerpo del menú con enlaces -->
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace al inicio del estudiante -->
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- enlace a tips -->
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- enlace al foro -->
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- enlace a progreso -->
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid">
  <div class="row flex-nowrap">
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral para pantallas grandes -->
      <h4 class="text-center text-white">ESTUDIANTE</h4> <!-- rótulo fijo en la barra -->
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace en la barra lateral -->
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido principal -->
    <div class="col py-3 px-4">
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y zona de usuario -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="notificaciones_estudiante.php" class="position-relative text-dark">
  <i class="bi bi-envelope-fill  fs-3"></i>          </a> <!-- icono de notificaciones -->
          <a href="Configuracion_estudiante.php"> <!-- enlace a configuración -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario con seguridad -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario protegido -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
  <div class="container">
    <!-- Encabezado del contenido -->
    <div class="header text-center">
      <h1>Competencia 3</h1> <!-- título principal de la página -->
      <p class="lead">Enfrentar un texto críticamente para evaluar la validez de argumentos</p> <!-- breve descripción -->
    </div>

    <!-- Explicación de la competencia -->
    <div class="section">
      <h2>¿Qué evalúa esta competencia?</h2> <!-- subtítulo -->
      <p>Esta competencia va más allá de entender o conectar ideas. Busca que el estudiante analice críticamente lo que lee, es decir, que juzgue la solidez y validez de los argumentos presentados en el texto.</p> <!-- explicación clara y sencilla -->
    </div>

    <div class="section">
        <h2>Habilidades clave</h2> <!-- subtítulo -->
        <ul>
          <li>Evaluar la fuerza de un argumento</li> <!-- habilidad 1 -->
          <li>Identificar falacias o debilidades argumentativas</li> <!-- habilidad 2 -->
          <li>Distinguir entre hechos y opiniones</li> <!-- habilidad 3 -->
          <li>Reconocer intenciones del autor</li> <!-- habilidad 4 -->
          <li>Cuestionar fuentes y ejemplos</li> <!-- habilidad 5 -->
        </ul>
      </div>

    <div class="section">
      <h2>¿Qué tipo de preguntas pueden aparecer?</h2> <!-- subtítulo -->
      <ul>
        <li>¿Cuál es la principal debilidad del argumento?</li> <!-- ejemplo de pregunta -->
        <li>¿Cuál parece ser la intención del autor al escribir este texto?</li> <!-- ejemplo -->
        <li>¿Cuál de las siguientes afirmaciones del texto es una opinión?</li> <!-- ejemplo -->
      </ul>
    </div>

    <div class="section">
      <h2>Consejos para responder bien</h2> <!-- subtítulo -->
      <ul>
        <li><span style="color:#155a9c "><b>No te dejes llevar por lo emocional:</b> </span>Aunque estés de acuerdo o no, evalúa si el argumento es sólido.</li> <!-- consejo 1 -->
        <li><span style="color:#155a9c "><b>Duda cuando todo suena absoluto o extremo:</b></span> Palabras como “siempre”, “nunca”, “todos”, “nadie” suelen ser señales de generalización.</li> <!-- consejo 2 -->
        <li><span style="color:#155a9c"><b>Pregúntate siempre:</b></span> ¿Esto es lógico?, ¿Tiene sentido lo que dice el autor?</li> <!-- consejo 3 -->
      </ul>
    </div>

    <div class="text-center mb-4">
      <a href="Progreso_estudiante.php" class="btn btn-outline-primary">Volver a competencias</a> <!-- botón para volver a la lista de competencias -->
    </div>
    </div>
    </div>
  </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- incluye scripts de Bootstrap necesarios -->
</html>