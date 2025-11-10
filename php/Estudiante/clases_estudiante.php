<?php

if (session_status() === PHP_SESSION_NONE) { // mira si no hay una sesión activa
    session_start(); // abre la sesión para poder usar datos guardados del usuario
}
include '../conectar.php'; // trae el archivo que conecta con la base de datos
include '../auth.php'; // verifica que el usuario tiene permiso para ver esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide que se muestren errores en pantalla (útil mientras desarrollas)
ini_set('display_startup_errors', 1); // pide que se muestren errores que ocurren al iniciar PHP
error_reporting(E_ALL); // configura para que se muestren todos los errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario de la sesión o pone 0 si no existe
$usuario = [ // prepara información básica por si falta en la base
    'nombre' => 'Usuario', // nombre por defecto para mostrar
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto si no hay una real
];


// Cargar datos del usuario
if ($id_usuario) { // si hay id de usuario en sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // prepara la consulta para pedir datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta para evitar errores con el texto
    $stmt->bind_param("i", $id_usuario); // coloca el id en la consulta preparada
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // recoge lo que devuelve la base
    if ($res->num_rows > 0) { // si encontró datos del usuario
        $usuario = $res->fetch_assoc(); // guarda los datos reales del usuario
        if (empty($usuario['foto'])) { // si la foto viene vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada para liberar recursos
}


// Obtener clases disponibles
$sql = "SELECT * FROM clases_virtuales ORDER BY fecha DESC"; // pide todas las clases ordenadas de más recientes a más antiguas
$result = $conn->query($sql); // ejecuta la consulta y guarda el resultado
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"> <!-- define la codificación de caracteres para la página -->
  <title>Clases Virtuales</title> <!-- título que aparece en la pestaña del navegador -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- trae estilos de Bootstrap -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- trae iconos Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- trae iconos de Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos del proyecto -->
  <style>
 
 .tituloPrin {
      background: linear-gradient(to right, #ec7c5dff,rgba(216, 83, 45, 1)); /* fondo con degradado para el título principal */
      color: white; /* color del texto en blanco */
      padding: 1.5rem; /* espacio dentro del bloque */
      border-radius: 20px; /* esquinas redondeadas */
      margin: 2rem 2rem 1.5rem; /* separación alrededor */
      text-align: center; /* centra el texto */
      font-weight: 600; /* texto un poco más grueso */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra suave */
    }
    h1 {
      text-align: center; /* centra el h1 */
      color: #2c3e50; /* color del texto */
      margin-bottom: 30px; /* espacio debajo */
    }

    .clases-container {
      display: grid; /* usa cuadrícula para las tarjetas */
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); /* columnas adaptables según el ancho */
      gap: 20px; /* espacio entre elementos */
    }

    .clase {
      background-color: #fff; /* fondo blanco para cada tarjeta */
      padding: 20px; /* espacio dentro de la tarjeta */
      border-radius: 15px; /* esquinas redondeadas */
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); /* sombra ligera */
      transition: 0.3s ease-in-out; /* efecto al pasar el ratón */
    }

    .clase:hover {
      transform: scale(1.02); /* pequeña ampliación al pasar el ratón */
    }

    .titulo {
      font-size: 1.3em; /* tamaño del título dentro de la tarjeta */
      font-weight: bold; /* texto en negrita */
      margin-bottom: 10px; /* espacio debajo */
      color: #34495e; /* color del texto */
    }

    .descripcion {
      font-size: 1em; /* tamaño del texto descriptivo */
      color: #555; /* color gris para la descripción */
      margin-bottom: 15px; /* separación debajo */
    }

    .fecha {
      font-size: 0.9em; /* tamaño del texto de fecha */
      color: #888; /* color gris claro */
      margin-bottom: 10px; /* espacio debajo */
    }

    .boton {
      display: inline-block; /* se comporta como botón en línea */
      padding: 10px 20px; /* espacio dentro del botón */
      border: none; /* sin borde visible */
      border-radius: 8px; /* esquinas redondeadas */
      font-weight: bold; /* texto en negrita */
      text-decoration: none; /* quita subrayado */
      text-align: center; /* centra el texto dentro */
      color: white; /* texto en blanco */
      cursor: pointer; /* cursor de mano para indicar clicable */
    }

    .en-vivo {
      background-color: #e74c3c; /* color de botón para clases en vivo */
    }

    .grabada {
      background-color: #3498db; /* color de botón para clases grabadas */
    }

    .boton:hover {
      opacity: 0.85; /* efecto al pasar el ratón */
    }

    .sin-clases {
      text-align: center; /* centra el texto cuando no hay clases */
      font-size: 1.2em; /* tamaño de letra */
      color: #999; /* color gris claro */
      margin-top: 50px; /* espacio arriba */
    }
  </style>
</head>
<body>
    <!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que evita que las columnas se rompan -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral para pantallas grandes -->
      <h4 class="text-center text-white">ESTUDIANTE</h4>
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con espacio interno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="notificaciones_estudiante.php" class="position-relative text-dark">
  <i class="bi bi-envelope-fill  fs-3"></i>          </a>
          <a href="Configuracion_estudiante.php">
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario usando htmlspecialchars para seguridad -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario protegido -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
  <h1 class="tituloPrin">Clases Virtuales</h1>

  <div class="clases-container">
    <?php if ($result->num_rows > 0): ?> <!-- si hay clases en la base -->
      <?php while($fila = $result->fetch_assoc()): ?> <!-- recorre cada clase -->
        <div class="clase">
          <div class="titulo"><?= htmlspecialchars($fila['titulo']) ?></div> <!-- muestra el título de la clase protegido -->
          <div class="descripcion"><?= nl2br(htmlspecialchars($fila['descripcion'])) ?></div> <!-- muestra la descripción respetando saltos de línea -->

          <?php if (!empty($fila['archivo_video'])): ?> <!-- si tiene video grabado -->
    <!-- Clase pregrabada -->
   <div class="fecha">🎞 Clase pregrabada</div>
<?php if (!empty($fila['archivo_video'])): ?> <!-- comprobación redundante para asegurar que hay video -->
   <a class="boton grabada" href="<?= $fila['archivo_video'] ?>" target="_blank">Ver clase</a> <!-- enlace para ver la clase grabada -->

<?php endif; ?>

          <?php elseif (!empty($fila['enlace_reunion'])): ?> <!-- si no hay video pero hay enlace de reunión -->
            <!-- Clase en vivo -->
            <div class="fecha">📅 <?= date("d/m/Y", strtotime($fila['fecha'])) ?> - 🕒 <?= substr($fila['hora'], 0, 5) ?></div> <!-- muestra fecha y hora -->
            <a class="boton en-vivo" href="<?= $fila['enlace_reunion'] ?>" target="_blank">Unirse</a> <!-- enlace para unirse a la reunión -->
          <?php else: ?> <!-- si no hay ni video ni enlace -->
            <div class="fecha">⏳ Clase pendiente</div> <!-- indica que está pendiente -->
          <?php endif; ?>
        </div>
      <?php endwhile; ?> <!-- fin del bucle de clases -->
    <?php else: ?> <!-- si no hay clases disponibles -->
      <div class="sin-clases">No hay clases virtuales disponibles por ahora.</div> <!-- mensaje informativo -->
    <?php endif; ?>
  </div>
  <footer class="text-center mt-5">
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a>
      </footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- incluye scripts de Bootstrap necesarios -->
</body>
</html>