<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si no hay una sesión activa
    session_start(); // inicia la sesión para poder usar datos guardados del usuario
}
include '../conectar.php'; // incluye el archivo que abre la conexión con la base de datos
include '../auth.php'; // incluye el archivo que verifica que el usuario puede acceder aquí
// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide mostrar errores en pantalla mientras desarrollas
ini_set('display_startup_errors', 1); // pide mostrar errores que ocurren al iniciar PHP
error_reporting(E_ALL); // muestra todos los errores para facilitar la depuración

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión, o 0 si no existe
$usuario = [ // crea datos por defecto para usar si no se encuentran en la base
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto que se guarda en la BD
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un usuario identificado
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // prepara la consulta para pedir sus datos
    $stmt = $conn->prepare($sql); // prepara la consulta en la conexión
    $stmt->bind_param("i", $id_usuario); // coloca el id del usuario en la consulta
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // obtiene el resultado de la consulta
    if ($res->num_rows > 0) { // si encontró al usuario en la base
        $usuario = $res->fetch_assoc(); // guarda los datos reales del usuario
        if (empty($usuario['foto'])) { // si la foto viene vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada para liberar recursos
}

$id_estudiante = $_SESSION['id'] ?? 0; // toma el id del estudiante desde la sesión o 0 si falta
$id_foro = $_GET['id_foro'] ?? 0; // lee el id del foro desde la URL o deja 0 si no viene

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // si el formulario fue enviado
    $comentario = trim($_POST['comentario']); // toma el texto enviado y quita espacios al inicio/fin
    $fecha = date("Y-m-d"); // obtiene la fecha actual en formato año-mes-día

    if ($comentario !== '') { // si el comentario no está vacío
        $stmt = $conn->prepare("INSERT INTO foro_comentarios (id_foro, id_estudiante, comentario, fecha) VALUES (?, ?, ?, ?)"); // prepara la inserción en la base
        $stmt->bind_param("iiss", $id_foro, $id_estudiante, $comentario, $fecha); // enlaza los valores a insertar
        $stmt->execute(); // ejecuta la inserción para guardar el comentario
        header("Location: ver_respuestas.php?id_foro=$id_foro"); // redirige a la página que muestra las respuestas del foro
        exit; // termina la ejecución para evitar que siga corriendo código
    }
}
?>

<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es"> <!-- establece el idioma de la página en español -->
<head>
    <meta charset="UTF-8"> <!-- define la codificación para que se vean bien acentos y símbolos -->
    <title>Contestar Foro</title> <!-- título que aparece en la pestaña del navegador -->
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- trae estilos de Bootstrap desde CDN -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- trae iconos Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- trae iconos de Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon que aparece en la pestaña -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos del proyecto -->
    <style>
       
        form { /* estilo del formulario */
            background: #fff; /* fondo blanco */
            padding: 20px; /* espacio interior */
            border-radius: 10px; /* esquinas redondeadas */
            max-width: 600px; /* ancho máximo */
            margin: auto; /* centra horizontalmente */
            box-shadow: 0 0 10px rgba(0,0,0,0.1); /* sombra suave */
        }
        textarea { /* estilo del área de texto */
            width: 100%; /* ocupa todo el ancho disponible */
            height: 120px; /* altura fija */
            padding: 10px; /* espacio dentro del área */
            font-size: 1rem; /* tamaño de letra */
        }
        button { /* estilo del botón */
            margin-top: 10px; /* separación arriba */
            padding: 10px 20px; /* espacio dentro del botón */
            background: #27ae60; /* color de fondo verde */
            color: white; /* texto blanco */
            border: none; /* sin borde visible */
            border-radius: 5px; /* esquinas redondeadas */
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
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- título del menú móvil -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
  </div>
  <div class="offcanvas-body"> <!-- cuerpo del menú con enlaces rápidos -->
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace a la sección Aprende -->
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a Simulacros -->
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- enlace a Tips -->
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- enlace al Foro -->
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a Clases -->
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- enlace a Progreso -->
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a Configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que mantiene la estructura sin romper columnas -->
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
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="notificaciones_estudiante.php" class="position-relative text-dark"> <!-- enlace a notificaciones -->
  <i class="bi bi-envelope-fill  fs-3"></i>          </a> <!-- icono de sobre -->
          <a href="Configuracion_estudiante.php"> <!-- enlace a configuración -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario usando htmlspecialchars para evitar problemas con caracteres -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario de forma segura -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
<h2>✏️ Escribe tu comentario</h2> <!-- título de la sección para escribir comentario -->

<form method="POST"> <!-- formulario para enviar el comentario -->
    <textarea name="comentario" required placeholder="Escribe tu respuesta aquí..."></textarea> <!-- campo grande para escribir el comentario -->
    <br> <!-- salto de línea simple para separar elementos -->
    <button type="submit">Enviar</button> <!-- botón que envía el formulario -->
</form>

</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- incluye los scripts de Bootstrap necesarios -->
</html>
