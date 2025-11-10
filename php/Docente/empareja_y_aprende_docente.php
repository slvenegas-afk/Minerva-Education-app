<?php
// Si no hay una sesión activa, empezar una para poder usar datos del usuario
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Trae la conexión a la base de datos (archivo que configura $conn)
include '../conectar.php';
// Verifica que el usuario esté autorizado a usar esta página
include '../auth.php';
// Mostrar errores en pantalla (útil mientras desarrollas, quitar en producción)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Usuario por defecto por si no hay datos en sesión
$id_usuario = $_SESSION['id'] ?? 0;
$usuario = [
    'nombre' => 'Usuario',
    'apellido' => '',
    'tipo_usuario' => '',
    'foto' => 'Recursos/Perfil/fotoperfil.png'
];

// Si hay un usuario en sesión, traer sus datos desde la base
if ($id_usuario) {
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $res = $stmt->get_result();
    // Si la consulta devolvió datos, usarlos para mostrar nombre/foto, etc.
    if ($res->num_rows > 0) {
        $usuario = $res->fetch_assoc();
        // Si no tiene foto guardada, usar la imagen por defecto
        if (empty($usuario['foto'])) {
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png';
        }
    }
    $stmt->close();
} else {
    // Si no hay sesión, detener y mostrar mensaje
    die("Error: No hay sesión activa.");
}

// Guardarse el id del docente desde la sesión (es el usuario conectado)
$id_docente = $id_usuario;

// Intentar obtener el id_modulo desde la URL o desde un formulario
$id_modulo = $_GET['id_modulo'] ?? $_POST['id_modulo'] ?? null;

// Si no se recibió el id del módulo, mostrar aviso y parar
if (!$id_modulo) {
    echo "❗ Error: módulo no definido.";
    exit;
}

// Si por alguna razón no hay id de docente, detener con mensaje
if (!$id_docente) {
    die("Error: el ID del docente no está definido o no hay sesión activa.");
}

// Si se envió el formulario para crear una nueva actividad de emparejar
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['titulo'], $_POST['descripcion'], $_POST['concepto'], $_POST['definicion'])) {
    // Tomar los valores enviados por el formulario
    $titulo = $_POST['titulo'];
    $descripcion = $_POST['descripcion'];
    $conceptos = $_POST['concepto'];
    $definiciones = $_POST['definicion'];

    // Preparar la inserción de la actividad principal en la tabla emparejar
    $stmt = $conn->prepare("INSERT INTO emparejar (titulo, descripcion, id_competencia, id_modulo, id_docente) VALUES (?, ?, '1', ?, ?)");
    $stmt->bind_param("ssii", $titulo, $descripcion, $id_modulo, $id_docente);

    // Ejecutar y comprobar si se guardó bien
    if ($stmt->execute()) {
        // Obtener el id de la actividad recién creada
        $id_emparejar = $stmt->insert_id;

        // Preparar la inserción de cada pareja (concepto + definición)
        $stmt_pareja = $conn->prepare("INSERT INTO emparejar_parejas (id_emparejar, concepto, definicion) VALUES (?, ?, ?)");
        // Recorrer los arrays recibidos y guardar cada par
        foreach ($conceptos as $i => $concepto) {
            $definicion = $definiciones[$i];
            $stmt_pareja->bind_param("iss", $id_emparejar, $concepto, $definicion);
            $stmt_pareja->execute();
        }

        // Mensaje para avisar que todo salió bien
        $mensaje = "✅ Actividad guardada con éxito.";
    } else {
        // Mensaje de error si la actividad no se pudo guardar
        $mensaje = "❌ Error al guardar la actividad.";
    }
}

// Si llega por URL el parámetro 'eliminar', borrar la actividad y sus parejas
if (isset($_GET['eliminar'])) {
    $idEliminar = $_GET['eliminar'];

    // Borrar primero las parejas relacionadas con esa actividad
    $conn->query("DELETE FROM emparejar_parejas WHERE id_emparejar = $idEliminar");

    // Luego borrar la actividad principal
    $conn->query("DELETE FROM emparejar WHERE id = $idEliminar");

    // Volver a la misma página del módulo para ver los cambios
    header("Location: empareja_y_aprende_docente.php?id_modulo=$id_modulo");
    exit;
}
?>


<!-- HTML -->
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"> <!-- define que el texto usa UTF-8 -->
  <title>Empareja y Aprende</title> <!-- texto que aparece en la pestaña del navegador -->
  <!-- Carga estilos de Tailwind para utilidades rápidas -->
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
  <!-- Carga estilos de Bootstrap para componentes y diseño -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <!-- Carga iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- Carga iconos de Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <!-- Icono del sitio que aparece en la pestaña -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png">
  <!-- Tus estilos personalizados -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2">
  <style>
    /* Color de fondo general de la página */
    body {
      background-color: #ddf5a9ff;
    }
    /* Estilo del bloque de título principal */
     .titulo {
      background: linear-gradient(to right, #9ed428ff,rgba(23, 237, 166, 1));
      color: white;
      padding: 1.5rem;
      border-radius: 20px;
      margin: 2rem 2rem 1.5rem;
      text-align: center;
      font-weight: 600;
      box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }
  
  </style>
</head>
<body>
  <!-- Botón que aparece en móvil para abrir el menú lateral -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>

<!-- Menú lateral que aparece en móvil -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
  <!-- Enlaces rápidos del menú -->
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a>
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a>
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a>
  </div>
</div>

<div class="container-fluid">
  <div class="row flex-nowrap">
    <!-- Barra lateral fija para pantallas grandes -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">DOCENTE</h4>
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a>
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a>
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Zona principal donde va el contenido -->
    <div class="col py-3 px-4">
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <!-- Logo y nombre del proyecto -->
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3">
          <div class="logo-text mb-0">MINERVA EDUCATION</div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <!-- Enlace a mensajes -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i>

          </a>
        <a href="Configuracion_docente.php">
  <!-- Mostrar la foto del usuario en la cabecera -->
  <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img">
</a>

          <!-- Mostrar el nombre del usuario -->
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span>
          <!-- Enlace para cerrar sesión -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      
      </header>
        <!-- Botón para volver al contenido del módulo -->
 <div>
  <a href="contenido_modulos.php?id_modulo=<?php echo $id_modulo; ?>" class="btn-circle mt-3">
    <i class="bi bi-arrow-left"></i>
  </a>
  </div>
  <div class="max-w-4xl mx-auto p-4">
    <!-- Título de la página -->
    <h1 class=" titulo text-3xl font-bold mb-6 text-center">Empareja y Aprende</h1>

    <!-- Mostrar mensaje de éxito/error si existe -->
    <?php if (isset($mensaje)): ?>
      <div class="mb-4 p-2 bg-green-100 text-green-700 rounded"><?= $mensaje ?></div>
    <?php endif; ?>

    <!-- Formulario para crear una nueva actividad -->
    <form action="empareja_y_aprende_docente.php" method="POST" class="bg-white p-6 rounded-lg shadow-md mb-8">
      <!-- Guardar el id_del modulo en un campo oculto para que llegue al POST -->
      <input type="hidden" name="id_modulo" value="<?php echo $id_modulo; ?>">
      <h2 class="text-xl font-semibold mb-4">Crear nueva actividad</h2>
      <div class="mb-4">
        <label class="block mb-1 font-medium">Título de la actividad</label>
        <input type="text" name="titulo" required class="w-full border px-3 py-2 rounded">
      </div>
      <div class="mb-4">
        <label class="block mb-1 font-medium">Descripción</label>
        <textarea name="descripcion" rows="3" required class="w-full border px-3 py-2 rounded"></textarea>
      </div>
      <!-- Contenedor donde se añaden los pares concepto/definición -->
      <div id="parejasContainer">
        <h3 class="font-semibold mb-2">Parejas de emparejamiento</h3>
        <div class="grid grid-cols-2 gap-4 mb-2">
          <!-- Primer par por defecto -->
          <input type="text" name="concepto[]" placeholder="Concepto" required class="border px-3 py-2 rounded">
          <input type="text" name="definicion[]" placeholder="Definición" required class="border px-3 py-2 rounded">
        </div>
      </div>
      <!-- Botón para añadir más pares sin recargar la página -->
      <button type="button" onclick="agregarPareja()" class="text-blue-600 text-sm mb-4">+ Agregar otra pareja</button>
      <br>
      <!-- Botón para enviar el formulario y guardar en la base -->
      <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Guardar actividad</button>
    </form>

  
    </div>
  </div>
 <!-- Carga scripts de Bootstrap para que funcionen componentes como offcanvas -->
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Función que añade en la página dos campos nuevos: concepto y definición
    function agregarPareja() {
      const container = document.getElementById('parejasContainer');
      const nueva = document.createElement('div');
      nueva.className = "grid grid-cols-2 gap-4 mb-2";
      // Rellenar el nuevo bloque con dos inputs iguales a los del inicio
      nueva.innerHTML = `
        <input type="text" name="concepto[]" placeholder="Concepto" required class="border px-3 py-2 rounded">
        <input type="text" name="definicion[]" placeholder="Definición" required class="border px-3 py-2 rounded">
      `;
      // Añadir esos campos al final del contenedor para que el docente pueda completar más parejas
      container.appendChild(nueva);
    }
  </script>
</body>
</html>

