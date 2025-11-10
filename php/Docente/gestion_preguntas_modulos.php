<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si no hay una sesión iniciada
    session_start(); // inicia la sesión para poder usar datos guardados del usuario
}
include '../conectar.php'; // carga el archivo que hace la conexión a la base de datos
include '../auth.php'; // carga el archivo que verifica si el usuario puede ver esta página
// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide que los errores se muestren en pantalla mientras desarrollas
ini_set('display_startup_errors', 1); // pide que se muestren errores al arrancar PHP
error_reporting(E_ALL); // configura para mostrar todo tipo de errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión o pone 0 si no hay
$usuario = [ // prepara un arreglo con datos por defecto del usuario
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '', // apellido por defecto
    'tipo_usuario' => '', // tipo de usuario por defecto
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto
];

// Cargar datos del usuario
if ($id_usuario) { // si existe un id de usuario en la sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // texto para pedir los datos del usuario
    $stmt = $conn->prepare($sql); // prepara la petición a la base de datos
    $stmt->bind_param("i", $id_usuario); // pone el id del usuario dentro de la petición
    $stmt->execute(); // ejecuta la petición
    $res = $stmt->get_result(); // guarda lo que devuelve la base
    if ($res->num_rows > 0) { // si se encontraron datos del usuario
        $usuario = $res->fetch_assoc(); // guarda los datos en la variable $usuario
        if (empty($usuario['foto'])) { // si no tiene foto guardada
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la operación con la base
}
// Obtener lista de competencias desde la base de datos
$competencias = []; // prepara un arreglo vacío para las competencias
$sql = "SELECT id_competencia, nombre FROM competencias"; // pide id y nombre de cada competencia
$resultado = $conn->query($sql); // ejecuta la petición para traer competencias
if ($resultado) { // si la petición devolvió algo
    while ($row = $resultado->fetch_assoc()) { // recorre cada fila obtenida
        $competencias[] = $row; // añade la fila a la lista de competencias
    }
}

// preguntas.php

if (!isset($_GET['id_modulo'])) { // si no llegó el id del módulo por la URL
    echo "<p>No se especificó el módulo.</p>"; // muestra mensaje de aviso
    exit; // detiene la ejecución para no seguir sin módulo
}

$id_modulo = intval($_GET['id_modulo']); // toma el id del módulo y lo convierte a número
$modulo = $conn->query("SELECT * FROM modulos WHERE id = $id_modulo")->fetch_assoc(); // obtiene los datos del módulo

if (!$modulo) { // si no encontró el módulo
    echo "<p>Módulo no encontrado.</p>"; // muestra mensaje de error
    exit; // detiene la ejecución
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"> <!-- indica que la página usa UTF-8 -->
  <title>Preguntas del Módulo</title> <!-- título que aparece en la pestaña del navegador -->
   <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- carga estilos Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- carga iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- carga iconos de Bootstrap -->
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->
 <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia del proyecto -->
  <style>
     body{
  background-color: #ffe5ffff; /* color de fondo de la página */
}
   .titulo {
      background: linear-gradient(to right, #da64b8ff,rgba(222, 12, 163, 1)); /* fondo en degradado para el título */
      color: white; /* color del texto del título */
      padding: 1.5rem; /* espacio interno del título */
      border-radius: 20px; /* esquinas redondeadas del título */
      margin: 2rem 2rem 1.5rem; /* separación alrededor del título */
      text-align: center; /* centra el texto dentro del bloque */
      font-weight: 600; /* hace el texto un poco más grueso */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra alrededor del bloque */
    }
    .form-container {
      background: white; /* fondo blanco para el formulario */
      padding: 2.5rem; /* espacio dentro del contenedor */
      border-radius: 20px; /* esquinas redondeadas */
      margin: auto; /* centra horizontalmente el contenedor */
      box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15); /* sombra del contenedor */
      animation: fadeIn 0.8s ease; /* animación al aparecer */
    }
    .form-container h2 {
      color:rgb(43, 13, 192); /* color del subtítulo dentro del formulario */
      margin-bottom: 1.5rem; /* espacio debajo del subtítulo */
    }
    .btn-success {
      background-color:rgb(24, 65, 229); /* color del botón guardar */
      border: none; /* quita borde del botón */
    }
    .btn-success:hover {
      background-color:rgb(15, 194, 170); /* color del botón al pasar el ratón */
    }
    .question-card {
      background:rgb(255, 255, 255); /* fondo blanco para tarjeta de pregunta */
      border-left: 8px solidrgb(18, 123, 243); /* borde izquierdo de la tarjeta (nota: falta un espacio) */
      border-radius: 12px; /* esquinas redondeadas */
      box-shadow: 0 2px 12px rgba(0, 0, 0, 0.05); /* sombra suave */
      padding: 1.5rem; /* espacio interno */
    }
    .question-card ul {
      padding-left: 1.2rem; /* espacio a la izquierda en listas */
    }
    .question-card ul li {
      margin-bottom: 5px; /* espacio entre elementos de la lista */
    }
    .badge-competencia {
      background-color:rgb(17, 97, 190); /* color de la etiqueta de competencia */
      font-size: 0.85rem; /* tamaño del texto en la etiqueta */
    }
    .section-title {
      color:rgb(255, 255, 255); /* color para títulos de secciones */
      font-weight: 600; /* texto más grueso */
    }
    a.btn {
      transition: transform 0.2s ease; /* anima botones al pasar el ratón */
    }
    a.btn:hover {
      transform: scale(1.05); /* agranda un poco el botón al pasar el ratón */
    }
    .search-bar {
      margin-bottom: 1.5rem; /* espacio debajo de la barra de búsqueda */
      display: flex; /* usa flex para centrar elementos */
      justify-content: center; /* centra contenido horizontalmente */
    }
    .search-bar input {
      max-width: 400px; /* ancho máximo del campo de búsqueda */
      border: 2px; /* borde (valor incompleto en el original) */
      border-radius: 30px; /* esquinas redondeadas del campo */
      padding: 10px 20px; /* espacio interno del campo */
      outline: none; /* quita el contorno por defecto al seleccionar */
    }
  </style>
</head>
<body>

<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar"> <!-- botón que abre el menú lateral en móvil -->
  <i class="bi bi-list"></i>  <!-- icono de lista dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral que aparece en móviles -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del panel lateral -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace a inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace a módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace a tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace al foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace a estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que evita que las columnas se rompan de línea -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral visible en pantallas grandes -->
      <h4 class="text-center text-white">DOCENTE</h4> <!-- rótulo DOCENTE en la barra -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace configuración -->
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con espacio interior -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y área de perfil -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono de mensajes -->
          </a>
          <a href="Configuracion_docente.php">
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario cuidando caracteres -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario protegido -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>

      <!--Volver-->
 <div>
  <a href="contenido_modulos.php?id_modulo=<?php echo $id_modulo; ?>" class="btn-circle mt-3"> <!-- enlace para volver al contenido del módulo -->
    <i class="bi bi-arrow-left"></i> <!-- icono flecha izquierda -->
  </a>
  </div>
<div class="container py-5"> <!-- contenedor con espacio arriba y abajo -->
  <h2 class="titulo">Preguntas tipo ABCD</h2> <!-- título de la sección -->
  <div class="form-container"> <!-- caja blanca que contiene el formulario -->
    

    <form action="guardar_pregunta.php" method="post" enctype="multipart/form-data"> <!-- formulario que envía datos para guardar la pregunta -->
      <input type="hidden" name="id_modulo" value="<?php echo $id_modulo; ?>"> <!-- campo oculto que guarda el id del módulo -->
      <div class="mb-3">
        <label class="form-label">Enunciado de la pregunta</label> <!-- etiqueta para el enunciado -->
        <textarea name="enunciado" class="form-control" required></textarea> <!-- campo para escribir la pregunta -->
      </div>
      <div class="mb-3">
        <label class="form-label">Archivo adjunto (opcional)</label> <!-- etiqueta para subir un archivo opcional -->
        <input type="file" name="archivo_pregunta" class="form-control"> <!-- campo para elegir un archivo -->
      </div>
      <?php foreach ([
        'correcta' => 'Opción correcta',
        'incorrecta' => 'Opción incorrecta',
        'lleva_error' => 'Opción que lleva al error',
        'error_comun' => 'Opción con error común'
      ] as $clave => $texto): ?> <!-- bucle que crea los campos para cada opción -->
        <div class="mb-3">
          <label class="form-label"><?php echo $texto; ?></label> <!-- etiqueta que muestra el texto de la opción -->
          <input type="text" class="form-control" name="opciones[<?php echo $clave; ?>]" required> <!-- campo para escribir la opción -->
        </div>
      <?php endforeach; ?> <!-- fin del bucle que genera opciones -->
      <div class="mb-3">
        <label class="form-label">Ayuda o clave</label> <!-- etiqueta para la ayuda o clave -->
        <textarea class="form-control" name="clave"></textarea> <!-- campo para escribir la ayuda o clave -->
      </div>
      <div class="mb-3">
        <label class="form-label">Retroalimentación</label> <!-- etiqueta para la retroalimentación -->
        <textarea name="retroalimentacion" class="form-control" rows="3" required></textarea> <!-- campo para escribir el feedback -->
      </div>
      <div class="mb-3">
        <label class="form-label">Competencia</label> <!-- etiqueta para elegir la competencia -->
<label for="id_competencia">Selecciona la competencia:</label> <!-- instrucción para el selector -->
<select name="id_competencia" required> <!-- selector para elegir la competencia -->
    <option value="">-- Selecciona --</option> <!-- opción por defecto vacía -->
    <option value="1">Identificar</option> <!-- opción competencia 1 -->
    <option value="2">Comprender</option> <!-- opción competencia 2 -->
    <option value="3">Reflexionar</option> <!-- opción competencia 3 -->
</select>


      </div>
      <div class="text-end">
        <button class="btn btn-success">Guardar pregunta</button> <!-- botón para enviar el formulario y guardar la pregunta -->
      </div>
      

    </form> <!-- fin del formulario -->
  </div> <!-- fin del form-container -->
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- carga scripts de Bootstrap -->
</html>