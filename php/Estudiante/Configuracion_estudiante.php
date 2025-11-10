<?php
if (session_status() === PHP_SESSION_NONE) { // mira si no hay una sesión iniciada
    session_start(); // si no hay, la inicia para poder usar datos del usuario entre páginas
}
include '../conectar.php'; // trae el archivo que abre la conexión con la base de datos
include '../auth.php'; // comprueba que el usuario tiene permiso para ver esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide que los errores se muestren en pantalla mientras se desarrolla
ini_set('display_startup_errors', 1); // pide que se muestren errores que ocurren al iniciar PHP
error_reporting(E_ALL); // configura para que se muestren todos los errores posibles

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario guardado en la sesión o pone 0 si no existe
$usuario = [ // crea un conjunto de datos por defecto por si la base no tiene info
    'nombre' => 'Usuario', // nombre por defecto para mostrar
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto que se usa si no hay foto real
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un id válido en la sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // consulta para pedir los datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta para usar el id de forma segura
    $stmt->bind_param("i", $id_usuario); // pone el id del usuario dentro de la consulta preparada
    $stmt->execute(); // ejecuta la consulta contra la base de datos
    $res = $stmt->get_result(); // obtiene lo que devolvió la base de datos
    if ($res->num_rows > 0) { // si encontró una fila con datos del usuario
        $usuario = $res->fetch_assoc(); // guarda esos datos reales en la variable $usuario
        if (empty($usuario['foto'])) { // si la foto viene vacía o nula
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada para liberar recursos
}
?>

<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es"> <!-- fija el idioma de la página en español -->
<head>
  <meta charset="UTF-8"> <!-- define la codificación de caracteres para que se vean bien los acentos -->
  <title>Configuración - Perfil del Estudiante</title> <!-- texto que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- trae estilos rápidos desde Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- trae iconos Font Awesome -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- trae más iconos -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- icono que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia del proyecto -->
  <style>
       
      
     .perfil-container { /* caja que contiene la info del perfil */
      background: linear-gradient(135deg, #ffd3a5, #fd6585); /* fondo con degradado */
      max-width: 650px; /* ancho máximo para la caja */
      margin: 4rem auto; /* centra la caja y la separa de arriba */
      flex-direction: column; /* orden vertical si se usa flex */
      padding: 2.5rem; /* espacio dentro de la caja */
      border-radius: 20px; /* esquinas redondeadas */
      box-shadow: 0 10px 25px rgba(0,0,0,0.1); /* sombra suave alrededor */
      text-align: center; /* centra el texto dentro */
      animation: fadeIn 0.8s ease-in-out; /* efecto de entrada suave */
      align-items: center; /* alinea elementos al centro si se usa flex */
    }
    @keyframes fadeIn { /* define la animación usada arriba */
      from {opacity: 0; transform: translateY(20px);} /* estado inicial: fuera y transparente */
      to {opacity: 1; transform: translateY(0);} /* estado final: visible en su lugar */
    }
    .perfil-img-CON { /* estilo de la imagen del perfil grande */
      width: 130px; /* ancho fijo */
      height: 130px; /* alto fijo */
      object-fit: cover; /* recorta la imagen para llenar el área */
      border-radius: 50%; /* la hace redonda */
      border: 5px solid #6c63ff; /* borde de color alrededor */
      margin-bottom: 1rem; /* espacio debajo de la imagen */
    }
    h2 { /* estilo del nombre */
      color: #2c3e50; /* color del texto */
      font-weight: bold; /* texto en negrita */
    }
    p { /* estilo general de párrafos */
      font-size: 1.1rem; /* tamaño de letra un poco mayor */
      color: #555; /* color gris para el texto */
    }
    .badge-custom { /* estilo de la etiqueta que muestra tipo de usuario */
      background-color:rgb(255, 12, 113); /* color de fondo llamativo */
      color: white; /* texto blanco */
      font-size: 1rem; /* tamaño de letra */
      border-radius: 10px; /* esquinas redondeadas */
      padding: 0.4rem 1rem; /* espacio dentro */
    }
    .btn-editar { /* estilo del botón de editar perfil */
      margin-top: 2rem; /* separación arriba */
      background-color: #6c63ff; /* color de fondo */
      color: white; /* texto blanco */
      font-weight: bold; /* texto en negrita */
      border-radius: 30px; /* bordes redondeados tipo píldora */
      padding: 0.6rem 1.8rem; /* espacio dentro del botón */
      transition: background-color 0.3s ease; /* efecto suave al pasar el ratón */
    }
    .btn-editar:hover { /* efecto cuando el cursor pasa sobre el botón */
      background-color: #4e4bd3; /* color más oscuro al posar */
      color: #fff; /* asegura texto blanco */
    }
  </style>
</head>
<body>
  <!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar"> <!-- botón visible solo en móviles -->
  <i class="bi bi-list"></i>  <!-- icono dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral que aparece en móviles -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- título del menú -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
  </div>
  <div class="offcanvas-body">
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace al inicio del estudiante -->
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- enlace a tips -->
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- enlace al foro -->
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- enlace a progreso -->
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que evita que las columnas se muevan de forma inesperada -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral visible en pantallas grandes -->
      <h4 class="text-center text-white">ESTUDIANTE</h4> <!-- rótulo de la barra lateral -->
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace en la barra lateral -->
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con algo de espacio interno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y zona de usuario -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="notificaciones_estudiante.php" class="position-relative text-dark"> <!-- enlace a notificaciones -->
  <i class="bi bi-envelope-fill  fs-3"></i>          </a> <!-- icono dentro del enlace -->
          <a href="Configuracion_estudiante.php"> <!-- enlace a la misma página de configuración -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario usando htmlspecialchars para evitar caracteres extraños -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario de forma segura -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>

<div class="perfil-container"> <!-- bloque central que muestra la foto y datos del usuario -->
  <img src="<?php echo "../../" . (!empty($usuario['foto']) ? htmlspecialchars($usuario['foto']) : 'Recursos/Perfil/fotoperfil.png'); ?>" alt="Foto de perfil" class="perfil-img-CON"> <!-- muestra la foto real o la por defecto -->
  <h2><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></h2> <!-- muestra el nombre completo del usuario -->
  <p><span class="badge-custom"><i class="fas fa-user"></i> <?php echo ucfirst($usuario['tipo_usuario']); ?></span></p> <!-- muestra el tipo de usuario con estilo -->

  <a href="editar_perfil_estudiante.php" class="btn btn-editar"><i class="fas fa-pen"></i> Editar perfil</a> <!-- botón que lleva a editar el perfil -->
</div>

</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- incluye scripts necesarios de Bootstrap -->
</html>