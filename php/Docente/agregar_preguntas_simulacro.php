
<?php // apertura del bloque PHP
include '../conectar.php'; // incluye el archivo que establece la conexión a la base de datos ($conn)
include '../auth.php'; // incluye el archivo que contiene la lógica de autenticación/permiso
if (session_status() === PHP_SESSION_NONE) session_start(); // inicia la sesión si aún no se ha iniciado

$id_usuario = $_SESSION['id'] ?? 0; // obtiene el id del usuario desde la sesión, si no existe usar 0
$usuario = [ // arreglo por defecto para datos del usuario (nombre y foto)
  'nombre' => 'Usuario',
  'foto' => '../../Recursos/Perfil/fotoperfil.png'
];

if ($id_usuario) { // si hay un id de usuario autenticado
  $sql = "SELECT nombre, foto FROM usuarios WHERE id = ?"; // consulta parametrizada para obtener nombre y foto
  $stmt = $conn->prepare($sql); // prepara la sentencia usando la conexión a la BD
  $stmt->bind_param("i", $id_usuario); // vincula el parámetro (entero) con el id de usuario
  $stmt->execute(); // ejecuta la consulta preparada
  $res = $stmt->get_result(); // obtiene el resultado de la consulta
  if ($res->num_rows > 0) { // si se encontró al usuario
    $usuario = $res->fetch_assoc(); // obtiene los datos del usuario como arreglo asociativo
    if (empty($usuario['foto'])) { // si no hay foto definida en la BD
      $usuario['foto'] = '../../Recursos/Perfil/fotoperfil.png'; // usar imagen por defecto
    }
  }
  $stmt->close(); // cierra el statement preparado
}


?> <!-- cierra el bloque PHP inicial -->
<?php // abre nuevo bloque PHP para la lógica de manejo del formulario


     $nombre = $_POST['nombre']; // toma el nombre del simulacro enviado
    $numero_preguntas = $_POST['numero_preguntas']; // toma el número total de preguntas enviado
    $tiempo = $_POST['tiempo']; // toma el tiempo asignado al simulacro enviado

    $stmt = $conn->prepare("INSERT INTO simulacros (nombre, numero_preguntas, tiempo) VALUES (?, ?, ?)"); // prepara la inserción del nuevo simulacro
    $stmt->bind_param("sii", $nombre, $numero_preguntas, $tiempo); // vincula parámetros: string, int, int
    $stmt->execute(); // ejecuta la inserción en la BD
    $_SESSION['simulacro_id'] = $stmt->insert_id; // guarda en sesión el id del simulacro recién insertado
    $_SESSION['total_preguntas'] = $numero_preguntas; // guarda en sesión el total de preguntas del simulacro
    $_SESSION['pregunta_actual'] = 1; // inicia la numeración de la pregunta actual en 1
}

if (!isset($_SESSION['simulacro_id'])) { // si no existe el id del simulacro en sesión
    header("Location: crear_simulacro.html"); // redirige al formulario para crear un simulacro
    exit; // termina la ejecución del script
}

$p_actual = $_SESSION['pregunta_actual']; // obtiene el número de la pregunta actual desde la sesión
$total = $_SESSION['total_preguntas']; // obtiene el total de preguntas desde la sesión
?> <!-- cierra el bloque PHP -->

<!DOCTYPE html> <!-- declara el tipo de documento HTML5 -->
<html lang="es"> <!-- abre el elemento html y define el idioma español -->
<head> <!-- inicio del head con meta información y recursos -->
  <meta charset="UTF-8"> <!-- define la codificación de caracteres -->
  <title>Agregar Pregunta <?php echo $p_actual; ?></title> <!-- título de la página con el número de pregunta actual -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- carga Bootrap con CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- íconos de Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- Font Awesome para más íconos -->
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->
 <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos principal del proyecto (versión cache-busting) -->
  <!-- estilos específicos en línea --> <style> 
    body {
      background: linear-gradient(to right, #6EE7B7,rgb(27, 169, 124)); /* fondo degradado de la página */
     
    }

    .form-container {
      background: white; /* fondo blanco del contenedor del formulario */
      padding: 2.5rem; /* espaciado interno */
      border-radius: 20px; /* bordes redondeados */
      max-width: 750px; /* ancho máximo */
      margin: auto; /* centra horizontalmente */
      box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15); /* sombra para dar profundidad */
      animation: slideIn 0.6s ease-out; /* animación de entrada */
    }

    @keyframes slideIn { /* definición de la animación slideIn */
      from { opacity: 0; transform: translateY(20px); } /* estado inicial: invisible y abajo */
      to { opacity: 1; transform: translateY(0); } /* estado final: visible y en su posición */
    }

    .form-title {
      text-align: center; /* centro el texto */
      font-size: 1.9rem; /* tamaño de fuente */
      color:rgb(7, 120, 80); /* color del título */
      font-weight: 600; /* peso de fuente */
      margin-bottom: 1.5rem; /* espacio debajo */
    }

    label {
      font-weight: 500; /* peso de las etiquetas de formulario */
      color: #333; /* color del texto de las etiquetas */
    }

    .form-control {
      border-radius: 12px; /* esquinas redondeadas en controles */
      padding: 0.75rem; /* relleno interno */
      border: 1px solid #ccc; /* borde gris claro */
    }

    .btn-primary {
      background-color:rgb(13, 141, 111); /* color de fondo personalizado para botón primario */
      border: none; /* sin borde */
      padding: 0.75rem 1.5rem; /* padding vertical y horizontal */
      border-radius: 30px; /* borde redondeado */
      font-weight: 500; /* peso de fuente */
      transition: background 0.3s ease, transform 0.2s ease; /* transición para hover */
    }

    .btn-primary:hover {
      background-color:rgb(16, 192, 110); /* color al pasar el mouse */
      transform: scale(1.05); /* efecto de agrandamiento al pasar */
    }

    .form-section {
      margin-bottom: 1.25rem; /* espacio entre secciones del formulario */
    }

    .icono {
      color:rgb(19, 255, 180); /* color de los iconos */
      margin-right: 8px; /* margen a la derecha */
    }
  </style> <!-- fin de estilos en línea -->
</head> <!-- cierre del head -->
<body> <!-- inicio del body -->

<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i>  <!-- icono de lista para menú -->
</button>

<!-- Menú offcanvas (visible en móviles) -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del menú -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el offcanvas -->
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace a inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace a módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace a tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace a foro -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace a estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor fluido de Bootstrap -->
  <div class="row flex-nowrap"> <!-- fila sin envolver para layout -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral visible en md+ -->
      <h4 class="text-center text-white">DOCENTE</h4> <!-- título del sidebar -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace a inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace a módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace a tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace a foro -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace a estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
    </div>

    <!-- Contenido principal -->
    <div class="col py-3 px-4"> <!-- columna principal con padding -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del sitio -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto del logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- bloque con iconos y perfil -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono de mensajes -->

          </a>
          <a href="Configuracion_docente.php"> <!-- enlace a configuración del docente -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario desde datos recuperados, escapada por seguridad -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario, escapado -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>

  <form class="form-container" action="guardar_pregunta_simulacro.php" method="POST" enctype="multipart/form-data"> <!-- formulario para agregar una pregunta: POST y permite subir archivos -->
  <div class="form-section">
    <label>Enunciado:</label> <!-- etiqueta del campo enunciado -->
    <textarea name="enunciado" class="form-control" rows="3" required></textarea> <!-- textarea donde se escribe el enunciado de la pregunta (requerido) -->
  </div>

  <div class="form-section">
    <label>Adjuntar archivo (opcional):</label> <!-- etiqueta para adjuntar un archivo -->
    <input type="file" name="archivo" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp"> <!-- input para archivo con tipos aceptados -->
  </div>

  <div class="form-section">
    <label> Opción correcta:</label> <!-- etiqueta opción correcta -->
    <input type="text" name="opcion_correcta" class="form-control" required> <!-- campo para la opción correcta (requerido) -->
  </div>

  <div class="form-section">
    <label> Opción incorrecta:</label> <!-- etiqueta opción incorrecta -->
    <input type="text" name="opcion_incorrecta" class="form-control" required> <!-- campo para otra opción incorrecta (requerido) -->
  </div>

  <div class="form-section">
    <label> Opción que lleva al error:</label> <!-- etiqueta para opción que induce a error -->
    <input type="text" name="opcion_lleva_error" class="form-control" required> <!-- campo para opción que lleva al error (requerido) -->
  </div>

  <div class="form-section">
    <label> Opción de error común:</label> <!-- etiqueta para opción de error común -->
    <input type="text" name="opcion_error_comun" class="form-control" required> <!-- campo para opción de error común (requerido) -->
  </div>

  <div class="form-section">
    <label> Competencia:</label> <!-- etiqueta para seleccionar la competencia asociada -->
    <select name="competencias_id" class="form-control" required> <!-- select para elegir la competencia (requerido) -->
      <option value="">-- Selecciona la competencia --</option> <!-- opción por defecto vacía -->
      <option value="1">🔍 Identificar</option> <!-- opción competencia 1 -->
      <option value="2">📘 Comprender</option> <!-- opción competencia 2 -->
      <option value="3">💡 Reflexionar</option> <!-- opción competencia 3 -->
    </select>
  </div>

  <div class="text-end">
    <button type="submit" class="btn btn-primary">
      <i class="fas fa-save"></i> Guardar y continuar <!-- botón que envía el formulario para guardar la pregunta y continuar -->
    </button>
  </div>
</form>
<footer class="text-center mt-5">
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a> <!-- pie de página con enlaces -->
      </footer>
</body> <!-- cierre del body -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- carga JS de Bootstrap -->
</html> <!-- cierre del documento HTML -->
