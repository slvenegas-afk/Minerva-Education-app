<?php
if (session_status() === PHP_SESSION_NONE) { // mira si no hay una sesión abierta
    session_start(); // abre la sesión para poder usar datos guardados del usuario
}
include '../conectar.php'; // trae el archivo que establece la conexión a la base de datos
include '../auth.php'; // comprueba que el usuario puede ver esta página
// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide que se muestren errores en pantalla mientras desarrollas
ini_set('display_startup_errors', 1); // pide que se muestren errores que ocurren al arrancar PHP
error_reporting(E_ALL); // configura para mostrar todo tipo de errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión o pone 0 si no hay
$usuario = [ // prepara un arreglo con valores por defecto del usuario
    'nombre' => 'Usuario', // nombre por defecto si no hay uno real
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de foto por defecto si no hay imagen guardada
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un id de usuario en la sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // consulta para traer datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta para evitar problemas con el texto
    $stmt->bind_param("i", $id_usuario); // coloca el id del usuario en la consulta preparada
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // guarda lo que devolvió la consulta
    if ($res->num_rows > 0) { // si encontró datos del usuario
        $usuario = $res->fetch_assoc(); // guarda esos datos en la variable $usuario
        if (empty($usuario['foto'])) { // si la foto está vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada
}


// Marcar mensajes recibidos como leídos
$conn->query("UPDATE mensajes SET leido = 1 WHERE id_receptor = $id_usuario"); // pone como leídos los mensajes que recibe este usuario

// Enviar mensaje
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mensaje'])) { // si se envió el formulario con un mensaje
    $id_receptor = $_POST['receptor_id'] ?? 0; // toma el id del receptor desde el formulario
    $mensaje = $conn->real_escape_string($_POST['mensaje'] ?? ''); // limpia el texto para evitar problemas con la base

    if ($mensaje && $id_receptor) { // si hay texto y hay receptor
        $stmt = $conn->prepare("INSERT INTO mensajes (id_emisor, id_receptor, mensaje, fecha, leido) VALUES (?, ?, ?, NOW(), 0)"); // prepara guardar el mensaje
        $stmt->bind_param("iis", $id_usuario, $id_receptor, $mensaje); // liga emisor, receptor y texto
        $stmt->execute(); // guarda el mensaje en la base
        $stmt->close(); // cierra la consulta preparada
    }
}

// Eliminar mensaje
if (isset($_GET['eliminar'])) { // si la URL trae el parámetro para borrar
    $id_mensaje = (int)$_GET['eliminar']; // toma ese id y lo convierte a número
    $conn->query("DELETE FROM mensajes WHERE id = $id_mensaje AND (id_receptor = $id_usuario OR id_emisor = $id_usuario)"); // borra solo si el usuario es emisor o receptor
    header("Location: mensajes.php"); // vuelve a cargar la página para refrescar la lista
    exit; // se asegura de no seguir ejecutando
}

// Obtener estudiantes
$estudiantes = $conn->query("SELECT id, nombre FROM usuarios WHERE tipo_usuario = 'estudiante'"); // trae la lista de estudiantes para el selector

// Obtener mensajes
$mensajes = $conn->query("
    SELECT m.*, u.nombre AS nombre_emisor 
    FROM mensajes m 
    JOIN usuarios u ON m.id_emisor = u.id 
    WHERE m.id_receptor = $id_usuario OR m.id_emisor = $id_usuario 
    ORDER BY m.fecha DESC
"); // saca todos los mensajes relacionados con este usuario, mostrando nombre del emisor

// Contar mensajes no leídos
$no_leidos_result = $conn->query("SELECT COUNT(*) AS total FROM mensajes WHERE id_receptor = $id_usuario AND leido = 0"); // cuenta mensajes sin leer
$no_leidos = $no_leidos_result->fetch_assoc()['total'] ?? 0; // guarda el número o 0 si no hay resultado
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"> <!-- indica que la página usa UTF-8 para los textos -->
  <title>Mensajes</title> <!-- título que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- trae estilos de Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- trae iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- trae iconos de Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->
 <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia -->
  <style>
    body {
      background: #f0f4f8; /* color de fondo suave */
    }
    .container {
      max-width: 800px; /* ancho máximo del contenedor central */
      background: white; /* fondo blanco para destacar */
      padding: 2rem; /* espacio dentro del contenedor */
      border-radius: 20px; /* esquinas redondeadas */
      box-shadow: 0 0 20px rgba(0, 0, 0, 0.1); /* sombra suave */
    }
    form {
      background: #eef2ff; /* fondo del formulario */
      padding: 1rem; /* espacio dentro del formulario */
      border-radius: 12px; /* esquinas redondeadas */
    }
    .list-group-item {
      background: #f9f9ff; /* fondo de cada mensaje en la lista */
      border: none; /* sin borde externo */
      margin-bottom: 0.5rem; /* separación entre mensajes */
      border-left: 4px solid #5f67f5; /* barra de color a la izquierda */
      position: relative; /* para poder posicionar el botón eliminar encima */
    }

    .badge-mensaje {
      background-color: red; /* color de la etiqueta de mensaje nuevo */
      font-size: 0.75rem; /* tamaño de letra pequeño */
      margin-left: 5px; /* espacio a la izquierda */
    }
    .btn-eliminar {
      position: absolute; /* coloca el botón en la esquina */
      top: 10px; /* separación superior */
      right: 10px; /* separación a la derecha */
      color: #dc3545; /* color rojo del icono */
      border: none; /* sin borde */
      background: transparent; /* fondo transparente */
    }
    .btn-eliminar:hover {
      color: #a71d2a; /* color más oscuro al pasar el ratón */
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
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del menú lateral -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace Inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace Módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace Simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace Tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace Foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace Clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace Estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace Configuración -->
  </div>
</div>

<div class="container-fluid">
  <div class="row flex-nowrap">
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
          <a href="Configuracion_docente.php"> <!-- enlace a configuración -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario cuidando caracteres especiales -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario protegido -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>

    <div class="container mt-4"> <!-- contenedor central con margen superior -->
      <h2 class="text-primary text-center mb-4">📬 Mensajes</h2> <!-- título principal -->

      <form method="POST" class="mb-4"> <!-- formulario para enviar un mensaje -->
        <div class="mb-2">
          <label for="receptor_id">Enviar a:</label> <!-- etiqueta del selector -->
          <select name="receptor_id" class="form-select" required> <!-- lista con estudiantes -->
            <option value="">Seleccione un estudiante</option> <!-- opción por defecto -->
            <?php while ($est = $estudiantes->fetch_assoc()): ?> <!-- recorre los estudiantes y crea opciones -->
              <option value="<?= $est['id'] ?>"><?= htmlspecialchars($est['nombre']) ?></option> <!-- cada opción con id y nombre -->
            <?php endwhile; ?>
          </select>
        </div>
        <textarea name="mensaje" class="form-control mb-2" placeholder="Escribe tu mensaje..." required></textarea> <!-- campo para escribir el mensaje -->
        <button class="btn btn-primary w-100">Enviar mensaje</button> <!-- botón que envía el formulario -->
      </form>

      <h4 class="mb-3">📨 Historial de mensajes</h4> <!-- subtítulo para la lista de mensajes -->
      <ul class="list-group"> <!-- lista donde se mostrarán los mensajes -->
        <?php while ($msg = $mensajes->fetch_assoc()): ?> <!-- recorre cada mensaje obtenido -->
          <li class="list-group-item"> <!-- elemento de la lista por cada mensaje -->
            <strong><?= htmlspecialchars($msg['nombre_emisor']) ?>:</strong> <!-- muestra el nombre del emisor protegido -->
            <?= htmlspecialchars($msg['mensaje']) ?> <!-- muestra el texto del mensaje protegido -->
            <br><small class="text-muted">📅 <?= date('d/m/Y H:i', strtotime($msg['fecha'])) ?></small> <!-- muestra la fecha en formato legible -->
            <a href="mensajes.php?eliminar=<?= $msg['id'] ?>" class="btn-eliminar" title="Eliminar mensaje" onclick="return confirm('¿Seguro que deseas eliminar este mensaje?');"> <!-- enlace para borrar el mensaje con confirmación -->
              <i class="bi bi-trash-fill"></i> <!-- icono de papelera -->
            </a>
          </li>
        <?php endwhile; ?> <!-- fin del bucle que muestra mensajes -->
      </ul>
      
    </div>
   
  </div>
  
</div>
<footer class="text-center mt-5"> <!-- pie de página con enlaces -->
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a>
      </footer>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- carga scripts de Bootstrap necesarios -->
</html>

