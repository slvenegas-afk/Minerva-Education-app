<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si no hay una sesión activa
    session_start(); // inicia la sesión para poder usar datos del usuario
}
include '../conectar.php'; // incluye el archivo que abre la conexión con la base de datos
include '../auth.php'; // incluye el archivo que verifica que el usuario puede ver la página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide a PHP que muestre errores en pantalla
ini_set('display_startup_errors', 1); // pide mostrar errores que ocurren al arrancar PHP
error_reporting(E_ALL); // configura para que se muestren todos los errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión o pone 0 si no existe
$usuario = [ // crea un conjunto de datos por defecto por si la base no tiene info
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto que se guarda en la BD
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un id de usuario en sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // consulta para pedir los datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta para ejecutarla con el id
    $stmt->bind_param("i", $id_usuario); // coloca el id en la consulta preparada
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // recoge el resultado devuelto por la base
    if ($res->num_rows > 0) { // si encontró al usuario
        $usuario = $res->fetch_assoc(); // guarda los datos reales del usuario
        if (empty($usuario['foto'])) { // si no hay foto en esos datos
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada
}

$sql = "SELECT m.id, m.titulo, m.descripcion, m.nivel, m.fecha_creacion
        FROM modulos m
        WHERE m.nivel = 1
        ORDER BY m.fecha_creacion DESC"; // pide los módulos del nivel 1, ordenados por fecha
$resultado = $conn->query($sql); // ejecuta la consulta y guarda el resultado
?>

<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es"> <!-- marca el idioma como español -->
<head>
  <meta charset="UTF-8"> <!-- define la codificación de caracteres -->
  <title>Contenido de Módulos</title> <!-- título que aparece en la pestaña del navegador -->
  <link href="https://fonts.googleapis.com/css2?family=Nunito&display=swap" rel="stylesheet"> <!-- carga la fuente Nunito desde Google -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- trae estilos Bootstrap -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- trae iconos Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- trae iconos de Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon que se muestra en la pestaña -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia del proyecto -->
 <!-- estilos específicos para esta página -->
   <style> 
.titulo { /* estilo del bloque de título */
      background: linear-gradient(to right, #ff5c5c,rgba(223, 146, 53, 1)); /* degradado de fondo */
      color: white; /* texto en blanco */
      padding: 1.5rem; /* espacio dentro */
      border-radius: 20px; /* esquinas redondeadas */
      margin: 2rem 2rem 1.5rem; /* separación alrededor */
      text-align: center; /* centra el texto */
      font-weight: 600; /* texto un poco más grueso */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra suave */
    }
    .contenedor { /* contenedor principal */
      max-width: 1200px; /* ancho máximo */
      margin: auto; /* centra horizontalmente */
      text-align: center; /* centra el contenido dentro */
    }

    h1 { /* estilo para encabezados h1 */
      font-size: 2.5em; /* tamaño grande */
      margin-bottom: 30px; /* separación abajo */
      color: #333; /* color del texto */
    }

    .modulos-grid { /* rejilla de tarjetas */
      display: grid; /* usa grid para organizar */
      grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); /* columnas adaptables */
      gap: 25px; /* espacio entre tarjetas */
    }

    .tarjeta { /* estilo de cada tarjeta de módulo */
      padding: 25px; /* espacio dentro */
      border-radius: 20px; /* esquinas redondeadas */
      color: white; /* texto en blanco por defecto */
      box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2); /* sombra para elevarla */
      transition: transform 0.3s ease, box-shadow 0.3s ease; /* efectos al pasar el ratón */
      position: relative; /* posición relativa para elementos internos */
      overflow: hidden; /* oculta lo que sobresalga */
      display: flex; /* usa flex para ordenar el contenido */
      flex-direction: column; /* orden vertical */
      justify-content: space-between; /* separa contenido arriba y abajo */
      min-height: 280px; /* altura mínima */
    }

    .tarjeta:hover { /* efecto al pasar el ratón por la tarjeta */
      transform: translateY(-8px); /* se eleva un poco */
      box-shadow: 0 12px 25px rgba(0, 0, 0, 0.3); /* sombra más grande */
    }

    .icono { /* estilo del icono en la tarjeta */
      font-size: 40px; /* tamaño grande para el icono */
      margin-bottom: 10px; /* separación abajo */
    }

    .modulo-rojo { background: #ff6b6b; } /* fondo rojo */
    .modulo-naranja { background: #f7b731; } /* fondo naranja */
    .modulo-amarillo { background: #fdd835; color: #000; } /* fondo amarillo y texto oscuro */
    .modulo-verde { background: #26de81; } /* fondo verde */
    .modulo-neutro { background: #95a5a6; } /* fondo gris por defecto */

    h3 { /* estilo para títulos dentro de la tarjeta */
      margin: 10px 0; /* separación arriba y abajo */
      font-size: 1.5em; /* tamaño del texto */
    }

    p { /* estilo de párrafos */
      font-size: 1em; /* tamaño medio */
      margin: 10px 0 15px; /* separaciones */
    }

    small { /* estilo para texto pequeño como la fecha */
      font-size: 0.85em; /* más pequeño */
      opacity: 0.9; /* le baja un poco la intensidad */
      margin-bottom: 10px; /* separación abajo */
    }

    .btn-ir { /* estilo del botón que lleva al módulo */
      background-color: #ffffff; /* fondo blanco */
      color: #333; /* texto oscuro */
      padding: 10px 18px; /* espacio dentro */
      border: none; /* sin borde */
      border-radius: 30px; /* forma redondeada */
      font-weight: bold; /* texto en negrita */
      margin-top: 15px; /* separación arriba */
      cursor: pointer; /* cursor mano al pasar */
      transition: background-color 0.3s, transform 0.2s; /* efectos suaves */
      text-decoration: none; /* quita subrayado en enlaces */
      display: inline-block; /* se comporta como botón en línea */
    }

    .btn-ir:hover { /* efecto al posar sobre el botón */
      background-color: #f1f1f1; /* tono más claro */
      transform: scale(1.05); /* pequeño agrandamiento */
    }
  </style>
</head>
<body>
  <!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar"> <!-- botón que aparece en móviles -->
  <i class="bi bi-list"></i>  <!-- icono dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral para móviles -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- título del panel -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
  </div>
  <div class="offcanvas-body"> <!-- lista de enlaces dentro del panel móvil -->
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
  <div class="row flex-nowrap"> <!-- fila que evita que las columnas se muevan de forma inesperada -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral para pantallas grandes -->
      <h4 class="text-center text-white">ESTUDIANTE</h4> <!-- rótulo fijo en la barra lateral -->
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
          <a href="notificaciones_estudiante.php" class="position-relative text-dark"> <!-- enlace a notificaciones -->
  <i class="bi bi-envelope-fill  fs-3"></i>          </a>
          <a href="Configuracion_estudiante.php"> <!-- enlace a configuración -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario protegiendo caracteres -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario de forma segura -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
  <div class="contenedor"> <!-- bloque central para el contenido -->
    <h1 class="titulo">Módulos Nivel 1</h1> <!-- título principal de la página -->
    <div class="modulos-grid"> <!-- rejilla donde se mostrarán las tarjetas -->
      <?php while($row = $resultado->fetch_assoc()): ?> <!-- recorre cada fila devuelta por la consulta -->
        <?php
          $colores = [ // define las clases de color según el nivel
            1 => 'modulo-rojo',
            2 => 'modulo-naranja',
            3 => 'modulo-amarillo',
            4 => 'modulo-verde'
          ];
          $iconos = [ // iconos simples según el nivel
            1 => '⭐',
            2 => '📘',
            3 => '🔍',
            4 => '🚀'
          ];
          $colorClase = $colores[$row['nivel']] ?? 'modulo-neutro'; // escoge la clase de color, o la neutra si no hay
          $icono = $iconos[$row['nivel']] ?? '📦'; // escoge el icono, o un icono por defecto
        ?>
        <div class="tarjeta <?php echo $colorClase; ?>"> <!-- tarjeta del módulo con su color -->
          <div>
            <div class="icono"><?php echo $icono; ?></div> <!-- muestra el icono -->
            <h3><?php echo htmlspecialchars($row['titulo']); ?></h3> <!-- muestra el título del módulo de forma segura -->
            <p><?php echo htmlspecialchars($row['descripcion']); ?></p> <!-- muestra la descripción segura -->
            <small>Creado el <?php echo date('d/m/Y', strtotime($row['fecha_creacion'])); ?></small> <!-- muestra la fecha formateada -->
          </div>
          <a href="ver_submodulos_estudiante.php?id_modulo=<?php echo $row['id']; ?>" class="btn-ir">Ir al módulo</a> <!-- enlace para entrar al módulo pasando su id -->
        </div>
      <?php endwhile; ?> <!-- fin del bucle que muestra las tarjetas -->
    </div>
  </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- incluye los scripts de Bootstrap necesarios -->
</html>






