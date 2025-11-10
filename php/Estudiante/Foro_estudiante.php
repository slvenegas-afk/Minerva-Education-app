<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si no hay una sesión iniciada
    session_start(); // inicia la sesión para poder usar datos del usuario entre páginas
}
include '../conectar.php'; // trae el archivo que abre la conexión a la base de datos
include '../auth.php'; // incluye el archivo que verifica que el usuario puede ver esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide que PHP muestre errores en pantalla (útil mientras desarrollas)
ini_set('display_startup_errors', 1); // pide mostrar errores que ocurren al iniciar PHP
error_reporting(E_ALL); // configura para que se muestren todos los tipos de errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id de la sesión o pone 0 si no existe
$usuario = [ // prepara un conjunto de datos por defecto en caso de que no haya información
    'nombre' => 'Usuario', // nombre por defecto para mostrar
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario vacío por defecto
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto guardada en la base
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un id de usuario en la sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // consulta para pedir los datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta para usar el id de forma segura
    $stmt->bind_param("i", $id_usuario); // coloca el id dentro de la consulta
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // obtiene la respuesta de la base
    if ($res->num_rows > 0) { // si encontró datos del usuario
        $usuario = $res->fetch_assoc(); // guarda esos datos en $usuario
        if (empty($usuario['foto'])) { // si la foto está vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada
}

$id_estudiante = $_SESSION['id'] ?? 0; // asegura el id del estudiante desde la sesión

$sql = "SELECT * FROM foro_social ORDER BY fecha DESC"; // pide todos los foros, ordenados del más nuevo al más antiguo
$resultado = $conn->query($sql); // ejecuta la consulta y guarda el resultado
?>

<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es"> <!-- establece el idioma de la página en español -->
<head>
    <meta charset="UTF-8"> <!-- define la codificación para ver acentos correctamente -->
    <title>Foros Estudiantiles</title> <!-- texto que aparece en la pestaña del navegador -->
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- añade estilos de Bootstrap desde internet -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- añade iconos Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- añade iconos de Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- icono que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia del proyecto -->
    <style>
       .titulo {
      background: linear-gradient(to right, #FF88B7,rgb(223, 67, 200)); /* fondo con degradado para el título */
      color: white; /* texto en blanco */
      padding: 1.5rem; /* espacio dentro del bloque */
      border-radius: 20px; /* esquinas redondeadas */
      margin: 2rem 2rem 1.5rem; /* separación alrededor */
      text-align: center; /* centra el texto */
      font-weight: 600; /* texto un poco más grueso */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra sutil */
    }
        .foro-card {
            background: #fff; /* fondo blanco para cada tarjeta de foro */
            padding: 20px; /* espacio interno */
            margin-bottom: 20px; /* separación entre tarjetas */
            border-radius: 12px; /* esquinas redondeadas */
            box-shadow: 0 0 10px rgba(0,0,0,0.1); /* sombra ligera */
        }
        .foro-card h2 { color: #2c3e50; } /* color del título del foro */
        .foro-card p { color: #333; } /* color del texto del foro */
        .foro-card .fecha { color: #777; font-size: 0.9rem; } /* estilo para la fecha */
        .foro-card form { display: inline; } /* muestra los formularios uno al lado del otro */
        .foro-card button {
            margin-right: 10px; /* espacio a la derecha del botón */
            padding: 8px 15px; /* tamaño del botón */
            border: none; /* sin borde visible */
            background: #3498db; /* color de fondo azul */
            color: white; /* texto blanco */
            border-radius: 5px; /* esquinas redondeadas */
            cursor: pointer; /* cursor de mano al pasar por encima */
        }
        .foro-card button:hover {
            background: #2980b9; /* color más oscuro al pasar el ratón */
        }
    </style>
</head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar"> <!-- botón visible solo en móviles -->
  <i class="bi bi-list"></i>  <!-- icono de lista -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral para móviles -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- título del panel -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
  </div>
  <div class="offcanvas-body">
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace al área Aprende -->
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a Simulacros -->
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- enlace a Tips -->
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- enlace al Foro -->
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a Clases -->
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- enlace a Progreso -->
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a Configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que mantiene la estructura lateral -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral visible en pantallas grandes -->
      <h4 class="text-center text-white">ESTUDIANTE</h4> <!-- texto de la barra lateral -->
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace -->
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con espacio interno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y usuario -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto -->
          <a href="notificaciones_estudiante.php" class="position-relative text-dark"> <!-- enlace a notificaciones -->
  <i class="bi bi-envelope-fill  fs-3"></i>          </a> <!-- icono de sobre -->
          <a href="Configuracion_estudiante.php"> <!-- enlace a configuración -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario con seguridad -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario protegido -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
<h2 class="titulo">Foros Estudiantiles</h2> <!-- título principal de la página -->

<?php
if ($resultado->num_rows > 0) { // si hay foros en la base de datos
    while ($row = $resultado->fetch_assoc()) { // recorre cada fila (cada foro)
        echo "<div class='foro-card'>"; // abre la tarjeta del foro
        echo "<h2>" . htmlspecialchars($row['titulo']) . "</h2>"; // muestra el título del foro cuidando caracteres
        echo "<p>" . nl2br(htmlspecialchars($row['instrucciones'])) . "</p>"; // muestra las instrucciones respetando saltos de línea
        echo "<p class='fecha'>📅 Fecha: " . date("d/m/Y", strtotime($row['fecha'])) . "</p>"; // muestra la fecha en formato día/mes/año

        echo "<form method='GET' action='contestar_foro.php'>
                <input type='hidden' name='id_foro' value='{$row['id']}'>
                <button type='submit'>✏️ Contestar</button>
              </form>"; // botón que lleva al formulario para contestar, enviando el id del foro

        echo "<form method='GET' action='ver_respuestas.php'>
                <input type='hidden' name='id_foro' value='{$row['id']}'>
                <button type='submit'>👁️ Ver respuestas</button>
              </form>"; // botón que lleva a ver las respuestas del foro

        echo "</div>"; // cierra la tarjeta del foro
    }
} else { // si no hay foros disponibles
    echo "<p>No hay foros disponibles.</p>"; // muestra mensaje informativo
}
?>
<footer class="text-center mt-5"> <!-- pie de página centrado -->
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a>
      </footer>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- añade scripts de Bootstrap necesarios -->
</html>
