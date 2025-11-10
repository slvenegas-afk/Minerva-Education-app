<?php
// comprueba si no hay una sesión activa
if (session_status() === PHP_SESSION_NONE) {
    // inicia la sesión para poder usar datos del usuario
    session_start();
}
// incluye el archivo que conecta con la base de datos
include '../conectar.php';
// incluye el archivo que verifica si el usuario está autorizado
include '../auth.php';
// hacer que los errores se muestren en pantalla mientras desarrollas
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
// mostrar todo tipo de errores para detectar problemas
error_reporting(E_ALL);

// toma el id del usuario desde la sesión, o 0 si no está
$id_usuario = $_SESSION['id'] ?? 0;

// define datos por defecto para el usuario, por si falta info
$usuario = [
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '', // apellido por defecto
    'tipo_usuario' => '', // tipo por defecto
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de foto por defecto
];

// si hay un usuario conectado, traer sus datos de la base
if ($id_usuario) {
    // prepara la consulta para pedir los datos del usuario
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        // pone el id en la consulta preparada
        $stmt->bind_param("i", $id_usuario);
        // ejecuta la consulta
        $stmt->execute();
        // obtiene el resultado de la consulta
        $res = $stmt->get_result();

        // si encontró datos del usuario
        if ($res && $res->num_rows > 0) {
            // guarda los datos que vienen de la base
            $usuario_bd = $res->fetch_assoc();

            // usa los datos que llegaron o mantiene los por defecto si falta algo
            $usuario['nombre'] = $usuario_bd['nombre'] ?? 'Usuario';
            $usuario['apellido'] = $usuario_bd['apellido'] ?? '';
            $usuario['tipo_usuario'] = $usuario_bd['tipo_usuario'] ?? '';
            $usuario['foto'] = !empty($usuario_bd['foto']) ? $usuario_bd['foto'] : 'Recursos/Perfil/fotoperfil.png';
        }

        // cierra la consulta preparada
        $stmt->close();
    }
}

// guarda el id del docente desde la sesión, o 0 si no existe
$id_docente = $_SESSION['id'] ?? 0;

// si se envió un formulario para eliminar un tip
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_tip_id'])) {
    // toma el id del tip y lo asegura como número
    $id_tip = (int) $_POST['eliminar_tip_id'];
    // prepara la eliminación del tip para que lo borre solo el docente dueño
    $stmt = $conn->prepare("DELETE FROM tips WHERE id = ? AND id_docente = ?");
    $stmt->bind_param("ii", $id_tip, $id_docente);

    // si la eliminación salió bien, prepara un mensaje de confirmación
    if ($stmt->execute()) {
        $mensaje = "🗑 Tip eliminado correctamente.";
    } else {
        // si falló, guarda un mensaje con el error
        $mensaje = "❌ Error al eliminar el tip: " . $conn->error;
    }
}

// si se envió el formulario para crear un tip (título y descripción)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['titulo'], $_POST['descripcion'])) {
    // toma y limpia el texto para evitar problemas con caracteres raros
    $titulo = $conn->real_escape_string($_POST['titulo']);
    $descripcion = $conn->real_escape_string($_POST['descripcion']);

    // prepara la inserción del nuevo tip en la base
    $stmt = $conn->prepare("INSERT INTO tips (id_docente, titulo, descripcion) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $id_docente, $titulo, $descripcion);

    // si la inserción se hizo, guarda un mensaje de éxito
    if ($stmt->execute()) {
        $mensaje = "✅ Tip creado correctamente.";
    } else {
        // si hay error, guarda el mensaje con la causa
        $mensaje = "❌ Error al guardar el tip: " . $conn->error;
    }
}

// prepara un arreglo para guardar los tips que existen de este docente
$tips = [];
// obtiene todos los tips del docente ordenados por fecha más reciente
$result = $conn->query("SELECT * FROM tips WHERE id_docente = $id_docente ORDER BY fecha_creacion DESC");
// recorre los resultados y los guarda en el arreglo
while ($row = $result->fetch_assoc()) {
    $tips[] = $row;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"> <!-- indica que la página usa UTF-8 para los caracteres -->
    <title>Gestión de Tips</title> <!-- título que aparece en la pestaña del navegador -->
    
  <!-- carga estilos de Bootstrap desde internet para diseño rápido -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <!-- carga iconos Font Awesome para usar imágenes pequeñas -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- carga más iconos (Bootstrap Icons) -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <!-- favicon que aparece en la pestaña -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png">
  <!-- tu hoja de estilos personalizada -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2">

    <style>
      /* estilo para el bloque del título principal */
       .titulo {
      background: linear-gradient(to right, #FCD34D,rgba(212, 162, 11, 1)); /* color en degradado */
      color: #78350F; /* color del texto */
      padding: 1.5rem; /* espacio dentro del bloque */
      border-radius: 20px; /* esquinas redondeadas */
      margin: 2rem 2rem 1.5rem; /* margen alrededor */
      text-align: center; /* centra el texto */
      font-weight: 600; /* texto un poco más grueso */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra suave */
    }

        /* estilo para formularios y tarjetas de tip */
        form, .tip-card {
            background: #ffffff; /* fondo blanco */
            padding: 20px; /* espacio interno */
            margin-bottom: 25px; /* separación debajo */
            border-radius: 15px; /* esquinas redondeadas */
            box-shadow: 0 4px 10px rgba(0,0,0,0.08); /* sombra suave */
        }

        /* campos de texto y área de texto */
        input[type="text"], textarea {
            width: 100%; /* ocupan todo el ancho disponible */
            padding: 12px; /* espacio dentro del campo */
            border-radius: 10px; /* esquinas redondeadas */
            border: 1px solid #cbd5e0; /* borde gris suave */
            margin-bottom: 15px; /* separación debajo */
            font-size: 16px; /* tamaño de letra */
            background-color: #f9fafb; /* fondo claro */
        }

        /* estilo general de los botones */
        button {
            background-color: #3182ce; /* color azul */
            color: white; /* texto blanco */
            border: none; /* sin borde */
            padding: 10px 20px; /* espacio dentro del botón */
            border-radius: 8px; /* esquinas redondeadas */
            font-size: 15px; /* tamaño de letra */
            cursor: pointer; /* cursor mano al pasar */
            transition: background-color 0.2s ease; /* transición al cambiar color */
        }

        /* color del botón al pasar el ratón */
        button:hover {
            background-color: #2b6cb0;
        }

        /* título dentro de cada tarjeta de tip */
        .tip-card h4 {
            margin: 0 0 10px; /* margen abajo */
            color: #2c5282; /* color del título */
            font-size: 20px; /* tamaño del título */
        }

        /* párrafo dentro de la tarjeta */
        .tip-card p {
            margin: 0 0 10px; /* margen abajo */
            line-height: 1.5; /* altura de línea para mejor lectura */
        }

        /* fecha o nota pequeña dentro de la tarjeta */
        .tip-card small {
            display: block; /* ocupa su propia línea */
            color: #718096; /* color gris */
            margin-top: 10px; /* separación arriba */
        }

        /* formulario dentro de la tarjeta (botón eliminar) */
        .tip-card form {
            display: inline-block; /* en línea con otros elementos */
            margin-top: 10px; /* separación arriba */
        }

        /* botón eliminar dentro de la tarjeta */
        .tip-card button {
            background-color: #e53e3e; /* color rojo */
            font-size: 14px; /* tamaño de letra */
        }

        /* color al pasar el ratón sobre eliminar */
        .tip-card button:hover {
            background-color: #c53030;
        }

        /* estilo para mensajes informativos */
        .mensaje {
            padding: 12px; /* espacio interno */
            background: #e6fffa; /* fondo claro verdoso */
            border-left: 6px solid #38b2ac; /* barra a la izquierda para destacar */
            color: #234e52; /* color del texto */
            border-radius: 8px; /* esquinas redondeadas */
            margin-bottom: 25px; /* separación debajo */
        }

        /* estilo del título dentro del formulario de creación */
        .crear-form h3 {
            font-size: 22px; /* tamaño del subtítulo */
            margin-bottom: 15px; /* separación debajo */
        }

        /* texto para cuando no hay tips */
        .no-tips {
            font-style: italic; /* cursiva */
            color: #718096; /* color gris */
        }
    </style>
</head>
<body>
<!-- botón para abrir el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>

<!-- menú lateral que aparece en móvil -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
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
    <!-- barra lateral para pantallas grandes -->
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

    <!-- área principal de contenido -->
    <div class="col py-3 px-4">
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <!-- logo del proyecto -->
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3">
          <div class="logo-text mb-0">MINERVA EDUCATION</div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <!-- icono para mensajes -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i>
          </a>
        <a href="Configuracion_docente.php">
  <!-- muestra la foto del usuario cuidando caracteres especiales -->
  <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img">
</a>

          <!-- muestra el nombre del usuario -->
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span>
          <!-- enlace para cerrar sesión -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      </header>
    <h1 class="titulo">Gestión de Tips Educativos</h1>

    <!-- si hay un mensaje (éxito o error), mostrarlo -->
    <?php if (isset($mensaje)): ?>
        <div class="mensaje"><?= $mensaje ?></div>
    <?php endif; ?>

    <!-- formulario para crear un nuevo tip -->
    <form method="POST" class="crear-form">
        <h3>📝 Crear nuevo Tip</h3>
        <input type="text" name="titulo" placeholder="Título del tip" required>
        <textarea name="descripcion" rows="4" placeholder="Escribe aquí el contenido del tip..." required></textarea>
        <button type="submit">Guardar Tip</button>
    </form>

    <h3>📚 Tips creados</h3>
    <!-- si hay tips, mostrarlos -->
    <?php if (count($tips) > 0): ?>
        <?php foreach ($tips as $tip): ?>
            <div class="tip-card">
                <!-- título del tip -->
                <h4>📌 <?= htmlspecialchars($tip['titulo']) ?></h4>
                <!-- descripción del tip respetando saltos de línea -->
                <p><?= nl2br(htmlspecialchars($tip['descripcion'])) ?></p>
                <!-- fecha de creación del tip -->
                <small><em>Creado el <?= date('d/m/Y H:i', strtotime($tip['fecha_creacion'])) ?></em></small>

                <!-- formulario para eliminar este tip -->
                <form method="POST" onsubmit="return confirm('¿Estás seguro de que deseas eliminar este tip?')">
                    <input type="hidden" name="eliminar_tip_id" value="<?= $tip['id'] ?>">
                    <button type="submit">🗑 Eliminar</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <!-- mensaje si no hay tips creados -->
        <p class="no-tips">No has creado tips aún.</p>
    <?php endif; ?>
  <footer class="text-center mt-5">
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a>
      </footer>
</body>
<!-- carga scripts de Bootstrap para que funciones interactivas trabajen -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>