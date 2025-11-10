<?php
if (session_status() === PHP_SESSION_NONE) { // revisa si no hay una sesión iniciada
    session_start(); // abre la sesión para poder usar datos del usuario entre páginas
}
include '../conectar.php'; // trae el archivo que abre la conexión con la base de datos
include '../auth.php'; // trae el archivo que confirma que el usuario puede ver esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide mostrar errores en pantalla mientras desarrollas
ini_set('display_startup_errors', 1); // pide mostrar errores que aparecen al iniciar PHP
error_reporting(E_ALL); // configura para mostrar todos los errores posibles

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión o usa 0 si no existe
$usuario = [ // prepara datos por defecto por si no se encuentran en la base
    'nombre' => 'Usuario', // nombre por defecto a mostrar
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un usuario identificado
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // consulta para pedir los datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta usando la conexión
    $stmt->bind_param("i", $id_usuario); // pone el id del usuario en la consulta
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // toma el resultado que devolvió la base
    if ($res->num_rows > 0) { // si encontró datos para ese id
        $usuario = $res->fetch_assoc(); // guarda los datos reales del usuario
        if (empty($usuario['foto'])) { // si la foto viene vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada para liberar recursos
}

$sql = "SELECT m.id, m.titulo, m.descripcion, m.nivel, m.fecha_creacion
        FROM modulos m
        WHERE m.nivel =2
        ORDER BY m.fecha_creacion DESC"; // pide los módulos del nivel 2, ordenados de más recientes a más antiguos
$resultado = $conn->query($sql); // ejecuta la consulta y guarda el resultado en $resultado
?>

<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es"> <!-- fija el idioma de la página en español -->
<head>
  <meta charset="UTF-8"> <!-- define la codificación para que se vean bien los acentos -->
  <title>Contenido de Módulos</title> <!-- título que aparece en la pestaña del navegador -->
  <link href="https://fonts.googleapis.com/css2?family=Nunito&display=swap" rel="stylesheet"> <!-- trae la fuente Nunito desde Google Fonts -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- añade estilos de Bootstrap desde internet -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- añade iconos Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- añade iconos de Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon que se muestra en la pestaña -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos del proyecto -->
  <!-- estilos específicos para esta página -->
  <style> 
.titulo { /* bloque visual del título principal */
      background: linear-gradient(to right, #f39c12,rgba(231, 228, 91, 1)); /* fondo con degradado */
      color: white; /* texto en blanco */
      padding: 1.5rem; /* espacio interno */
      border-radius: 20px; /* esquinas redondeadas */
      margin: 2rem 2rem 1.5rem; /* separación alrededor */
      text-align: center; /* centra el texto */
      font-weight: 600; /* texto algo más fuerte */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra suave */
    }
    .contenedor { /* caja que centra el contenido */
      max-width: 1200px; /* ancho máximo */
      margin: auto; /* centra horizontalmente */
      text-align: center; /* centra el contenido */
    }

    h1 { /* estilo del encabezado principal */
      font-size: 2.5em; /* tamaño grande */
      margin-bottom: 30px; /* separa del contenido siguiente */
      color: #333; /* color del texto */
    }

    .modulos-grid { /* rejilla donde van las tarjetas */
      display: grid; /* organiza en cuadrícula */
      grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); /* columnas que se adaptan al ancho */
      gap: 25px; /* espacio entre tarjetas */
    }

    .tarjeta { /* estilo de cada tarjeta de módulo */
      padding: 25px; /* espacio interno */
      border-radius: 20px; /* esquinas redondeadas */
      color: white; /* texto en blanco por defecto */
      box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2); /* sombra para elevarla */
      transition: transform 0.3s ease, box-shadow 0.3s ease; /* efectos al pasar el ratón */
      position: relative; /* posición relativa para elementos internos */
      overflow: hidden; /* oculta lo que sobresale */
      display: flex; /* usa flexbox para ordenar */
      flex-direction: column; /* orden vertical */
      justify-content: space-between; /* separa contenido arriba y abajo */
      min-height: 280px; /* altura mínima */
    }

    .tarjeta:hover { /* efecto al poner el cursor sobre la tarjeta */
      transform: translateY(-8px); /* se eleva un poco */
      box-shadow: 0 12px 25px rgba(0, 0, 0, 0.3); /* sombra más pronunciada */
    }

    .icono { /* estilo para el icono dentro de la tarjeta */
      font-size: 40px; /* tamaño grande */
      margin-bottom: 10px; /* espacio abajo */
    }

    .modulo-rojo { background: #ff6b6b; } /* fondo rojo */
    .modulo-naranja { background: #f7b731; } /* fondo naranja */
    .modulo-amarillo { background: #fdd835; color: #000; } /* fondo amarillo y texto oscuro */
    .modulo-verde { background: #26de81; } /* fondo verde */
    .modulo-neutro { background: #95a5a6; } /* fondo gris por defecto */

    h3 { /* título dentro de la tarjeta */
      margin: 10px 0; /* separaciones */
      font-size: 1.5em; /* tamaño del texto */
    }

    p { /* párrafo dentro de la tarjeta */
      font-size: 1em; /* tamaño estándar */
      margin: 10px 0 15px; /* separaciones */
    }

    small { /* texto pequeño, por ejemplo la fecha */
      font-size: 0.85em; /* más pequeño */
      opacity: 0.9; /* menor intensidad */
      margin-bottom: 10px; /* espacio abajo */
    }

    .btn-ir { /* estilo del botón que lleva al módulo */
      background-color: #ffffff; /* fondo blanco */
      color: #333; /* texto oscuro */
      padding: 10px 18px; /* espacio interno */
      border: none; /* sin borde */
      border-radius: 30px; /* forma redondeada */
      font-weight: bold; /* texto en negrita */
      margin-top: 15px; /* separación arriba */
      cursor: pointer; /* cursor de mano al pasar */
      transition: background-color 0.3s, transform 0.2s; /* efecto suave */
      text-decoration: none; /* quita subrayado si es enlace */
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
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar"> <!-- botón que aparece solo en móviles -->
  <i class="bi bi-list"></i>  <!-- icono de lista dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral que aparece en móviles -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- título del menú móvil -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el menú -->
  </div>
  <div class="offcanvas-body">
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace al inicio -->
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- enlace a tips -->
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- enlace al foro -->
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- enlace a progreso -->
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que mantiene barra lateral fija -->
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
    <div class="col py-3 px-4"> <!-- columna principal con relleno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y zona de usuario -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="notificaciones_estudiante.php" class="position-relative text-dark"> <!-- enlace a notificaciones -->
  <i class="bi bi-envelope-fill  fs-3"></i>          </a> <!-- icono de sobre -->
          <a href="Configuracion_estudiante.php"> <!-- enlace a configuración -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario protegiendo caracteres -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario de forma segura -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
  <div class="contenedor"> <!-- bloque central que contiene las tarjetas -->
    <h1 class="titulo">Módulos Nivel 2</h1> <!-- título principal de la página -->
    <div class="modulos-grid"> <!-- rejilla donde aparecerán las tarjetas -->
      <?php while($row = $resultado->fetch_assoc()): ?> <!-- recorre cada módulo que devolvió la consulta -->
        <?php
          $colores = [ // asigna clases de color según nivel
            1 => 'modulo-rojo',
            2 => 'modulo-naranja',
            3 => 'modulo-amarillo',
            4 => 'modulo-verde'
          ];
          $iconos = [ // iconos simbólicos según nivel
            1 => '⭐',
            2 => '📘',
            3 => '🔍',
            4 => '🚀'
          ];
          $colorClase = $colores[$row['nivel']] ?? 'modulo-neutro'; // elige la clase de color apropiada o neutra si no aplica
          $icono = $iconos[$row['nivel']] ?? '📦'; // elige el icono apropiado o uno por defecto
        ?>
        <div class="tarjeta <?php echo $colorClase; ?>"> <!-- tarjeta del módulo con su color -->
          <div>
            <div class="icono"><?php echo $icono; ?></div> <!-- muestra el icono -->
            <h3><?php echo htmlspecialchars($row['titulo']); ?></h3> <!-- muestra el título del módulo protegiendo caracteres -->
            <p><?php echo htmlspecialchars($row['descripcion']); ?></p> <!-- muestra la descripción de forma segura -->
            <small>Creado el <?php echo date('d/m/Y', strtotime($row['fecha_creacion'])); ?></small> <!-- muestra la fecha formateada -->
          </div>
          <a href="ver_submodulos_estudiante.php?id_modulo=<?php echo $row['id']; ?>" class="btn-ir">Ir al módulo</a> <!-- enlace que lleva al detalle del módulo pasando su id -->
        </div>
      <?php endwhile; ?> <!-- fin del bucle que muestra las tarjetas -->
    </div>
  </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- añade los scripts necesarios de Bootstrap -->
</html>









