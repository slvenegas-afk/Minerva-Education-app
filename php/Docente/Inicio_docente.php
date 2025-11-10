<?php
if (session_status() === PHP_SESSION_NONE) { // mira si no hay una sesión abierta
    session_start(); // abre la sesión para poder usar datos del usuario
}
include '../conectar.php'; // trae el archivo que conecta con la base de datos
include '../auth.php'; // comprueba que el usuario puede ver esta página
// Mostrar errores (opcional en producción)
ini_set('display_errors', 1); // pide que se muestren los errores en pantalla
ini_set('display_startup_errors', 1); // pide que se muestren errores al iniciar PHP
error_reporting(E_ALL); // muestra todo tipo de errores para ayudar en desarrollo

// Obtener el ID del usuario desde la sesión
$id_usuario = $_SESSION['id'] ?? 0; // toma el id guardado en la sesión o 0 si no existe

// Información por defecto del usuario
$usuario = [ // prepara datos por defecto por si faltan los reales
    'nombre' => 'Usuario', // nombre a mostrar si no hay uno real
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // foto por defecto si no hay una guardada
];

// Si el usuario está autenticado, cargar sus datos
if ($id_usuario) { // si hay un id de usuario válido
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // texto para pedir los datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta para pedir esos datos
    if ($stmt) { // si la preparación fue exitosa
        $stmt->bind_param("i", $id_usuario); // añade el id del usuario a la consulta
        $stmt->execute(); // ejecuta la consulta en la base de datos
        $res = $stmt->get_result(); // guarda lo que devuelve la consulta

        if ($res && $res->num_rows > 0) { // si encontró datos del usuario
            $usuario_bd = $res->fetch_assoc(); // toma la fila con los datos

            // Asegurar que no haya campos nulos
            $usuario['nombre'] = $usuario_bd['nombre'] ?? 'Usuario'; // usa el nombre real o el por defecto
            $usuario['apellido'] = $usuario_bd['apellido'] ?? ''; // igual para el apellido
            $usuario['tipo_usuario'] = $usuario_bd['tipo_usuario'] ?? ''; // igual para el tipo
            $usuario['foto'] = !empty($usuario_bd['foto']) ? $usuario_bd['foto'] : 'Recursos/Perfil/fotoperfil.png'; // usa la foto real o la por defecto
        }

        $stmt->close(); // cierra la consulta preparada
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" /> <!-- indica que los textos usan codificación UTF-8 -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/> <!-- hace que la página se adapte a móviles -->
  <title>Gestión Docente</title> <!-- texto que aparece en la pestaña del navegador -->

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- trae estilos básicos (Bootstrap) -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- iconos Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- icono que aparece en la pestaña -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos del proyecto -->

  <style>
    :root { /* define colores reutilizables */
      --text-dark: #222;
      --blue: #3E8DFF;
      --pink: #FF88B7;
      --green: #6EE7B7;
      --yellow: #FCD34D;
      --purple: #C084FC;
      --red: #ec7c5dff;
      --menu-bg: #FF6F00;
    }

    .card { /* estilo base para las tarjetas del menú */
      padding: 2rem; /* espacio dentro de la tarjeta */
      border-radius: 20px; /* esquinas redondeadas */
      color: #fff; /* texto en blanco */
      text-align: center; /* centra el contenido */
      cursor: pointer; /* cambia el cursor para indicar que es clicable */
      transition: transform 0.3s ease, box-shadow 0.3s ease; /* suave animación al pasar el ratón */
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); /* sombra ligera */
    }

    .card i { /* icono dentro de la tarjeta */
      font-size: 2.6rem; /* tamaño del icono */
      margin-bottom: 1rem; /* espacio debajo del icono */
      color: white; /* icono en blanco */
    }

    .card h3 { /* título dentro de la tarjeta */
      font-size: 1.3rem; /* tamaño del texto */
      font-weight: 700; /* lo hace más grueso */
      text-transform: capitalize; /* pone la primera letra en mayúscula */
    }

    .card:hover { /* efecto al pasar el ratón */
      transform: translateY(-6px); /* eleva un poco la tarjeta */
      box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1); /* amplia la sombra */
    }

    .card.blue { background: var(--blue); } /* color azul para la tarjeta */
    .card.pink { background: var(--pink); } /* color rosa */
    .card.green { background: var(--green); color: #064E3B; } /* color verde y texto oscuro */
    .card.yellow { background: var(--yellow); color: #78350F; } /* amarillo y texto oscuro */
    .card.purple { background: var(--purple); } /* morado */
    .card.red { background: var(--red); } /* rojo */
  </style>
</head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i>  <!-- icono dentro del botón -->
</button>

<!-- Menú offcanvas (solo móvil) -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del menú -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace al inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace a módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace a tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace al foro -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace a estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid">
  <div class="row flex-nowrap">
    <!-- Sidebar para pantallas grandes -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">DOCENTE</h4> <!-- rótulo fijo en la barra lateral -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace Inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace Módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace Simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace Tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace Foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace Clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace Estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace Configuración -->
    </div>

    <!-- Contenido principal -->
    <div class="col py-3 px-4">
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3">
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono para mensajes -->
          </a>
        <a href="Configuracion_docente.php">
  <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario -->
</a>

          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario con seguridad -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>

      <main class="container my-5">
        <div class="alert alert-primary text-center fs-5 fw-semibold rounded-4 shadow-sm">
  👋 ¡Bienvenid@, <?php echo htmlspecialchars($usuario['nombre']); ?>! <!-- saludo personalizado -->
</div>

        <div class="row g-4">
          <div class="col-sm-6 col-lg-3">
            <a href="gestion_modulos_docente.php" class="card blue d-block">
              <i class="fas fa-book"></i> <!-- icono de módulo -->
              <h3>Módulos</h3> <!-- título de la acción -->
            </a>
          </div>
          <div class="col-sm-6 col-lg-3">
            <a href="gestion_simulacros_docente.php" class="card green d-block">
              <i class="bi bi-journal-text"></i> <!-- icono simulacros -->
              <h3>Simulacros</h3>
            </a>
          </div>
          <div class="col-sm-6 col-lg-3">
            <a href="gestion_tips_docente.php" class="card yellow d-block">
              <i class="fas fa-lightbulb"></i> <!-- icono tips -->
              <h3>Tips de aprendizaje</h3>
            </a>
          </div>
          <div class="col-sm-6 col-lg-3">
            <a href="gestion_foro_docente.php" class="card pink d-block">
             <i class="bi bi-chat-fill"></i> <!-- icono foro -->
              <h3>Foro social</h3>
            </a>
          </div>
          <div class="col-sm-6 col-lg-3">
            <a href="gestion_clases_docente.php" class="card red d-block">
             <i class="bi bi-chat-fill"></i> <!-- icono clases -->
              <h3>Clases</h3>
            </a>
          </div>
          <div class="col-sm-6 col-lg-3">
            <a href="estadisticas_estudiante.php" class="card purple d-block">
              <i class="fas fa-chart-line"></i> <!-- icono estadísticas -->
              <h3>Estadísticas</h3>
            </a>
          </div>
        </div>
      </main>

  <footer class="text-center mt-5">
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a>
      </footer>
    </div>
  </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- scripts de Bootstrap necesarios -->
</html>