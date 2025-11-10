<?php
if (session_status() === PHP_SESSION_NONE) { // mira si no hay una sesión activa
    session_start(); // abre la sesión para usar datos del usuario entre páginas
}
include '../conectar.php'; // trae el archivo que conecta con la base de datos
include '../auth.php'; // verifica que el usuario puede ver esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide mostrar errores en pantalla mientras desarrollas
ini_set('display_startup_errors', 1); // pide mostrar errores que ocurren al arrancar PHP
error_reporting(E_ALL); // configura para mostrar todos los errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión o 0 si no existe
$usuario = [ // prepara datos básicos por si no se encuentran en la base
    'nombre' => 'Usuario', // nombre que se mostrará si no hay uno real
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un usuario identificado
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // pide los datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta para usar el id
    $stmt->bind_param("i", $id_usuario); // coloca el id del usuario en la consulta
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // guarda la respuesta de la base
    if ($res->num_rows > 0) { // si encontró datos
        $usuario = $res->fetch_assoc(); // guarda esos datos en $usuario
        if (empty($usuario['foto'])) { // si no hay foto en la base
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada
}

$id_tablero = $_GET['id'] ?? 0; // toma el id del tablero desde la URL o 0 si no viene
$id_usuario = $_SESSION['id'] ?? 0; // vuelve a asegurar el id del usuario desde la sesión
$id_modulo = $_GET['id_modulo'] ?? 0; // toma el id del módulo desde la URL o 0 si no viene

// Obtener datos del tablero
$sql = "SELECT * FROM tableros_virtuales WHERE id = ?"; // consulta para traer la información del tablero
$stmt = $conn->prepare($sql); // prepara la consulta
$stmt->bind_param("i", $id_tablero); // pone el id del tablero en la consulta
$stmt->execute(); // ejecuta la consulta
$resultado = $stmt->get_result(); // guarda el resultado
$tablero = $resultado->fetch_assoc(); // toma la primera fila con los datos del tablero

if (!$tablero) { // si no existe ese tablero
    echo "<p>No hay actividad de tablero disponible.</p>"; // muestra un mensaje simple
    exit; // detiene la ejecución para no seguir sin datos
}

// Si se ha enviado el formulario para subir evidencia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['imagen'])) { // si llega un archivo desde el formulario
    $imagen = $_FILES['imagen']; // guarda la información del archivo subido
    $nombre_imagen = basename($imagen['name']); // toma el nombre original del archivo
    $ruta_destino = '../../Recursos/Módulos/' . time() . '_' . $nombre_imagen; // crea una ruta única para guardarlo

    // Validar y mover el archivo
    if (move_uploaded_file($imagen['tmp_name'], $ruta_destino)) { // intenta mover el archivo a la carpeta destino
        $fecha_envio = date('Y-m-d H:i:s'); // registra la fecha y hora de envío

        $stmt = $conn->prepare("INSERT INTO respuestas_tablero (id_tablero, id_estudiante, archivo_imagen, fecha_envio) VALUES (?, ?, ?, ?)"); // prepara guardar el registro en la base
        $stmt->bind_param("iiss", $id_tablero, $id_usuario, $ruta_destino, $fecha_envio); // asocia los valores a la consulta
        if ($stmt->execute()) { // si se guardó bien en la base
            echo "<script>alert('¡Actividad enviada correctamente!');</script>"; // avisa al usuario con un aviso
        } else { // si hubo problema al guardar en la base
            echo "<script>alert('Error al guardar en la base de datos.');</script>"; // avisa del fallo
        }
    } else { // si no se pudo mover el archivo
        echo "<script>alert('Error al subir el archivo.');</script>"; // avisa del fallo en la subida
    }
}
?>

<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es">
<head>
    <meta charset="UTF-8"> <!-- define la codificación de texto -->
    <title>Actividad: Tablero Virtual</title> <!-- título que se muestra en la pestaña -->
     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- trae estilos Bootstrap -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- iconos Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- iconos Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia -->
    <style>
      

        .cuaderno { /* caja principal de la actividad */
            
            max-width: 900px; /* ancho máximo para que no sea muy grande */
            margin: 40px auto; /* centra y separa de arriba */
            border: 1px solid #ddd; /* borde suave */
            padding: 40px; /* espacio dentro de la caja */
            box-shadow: 0 0 15px rgba(0,0,0,0.1); /* sombra ligera */
            background-image: repeating-linear-gradient( /* efecto de líneas como cuaderno */
                to bottom,
                #fff 0px,
                #fff 29px,
                #f0f0f0 30px
            );
            border-radius: 12px; /* esquinas redondeadas */
        }

        h2 { /* estilo del título dentro de la caja */
            text-align: center; /* centra el texto */
            font-size: 28px; /* tamaño de letra */
            color: #2e2e2e; /* color del texto */
            margin-bottom: 20px; /* espacio bajo el título */
            border-bottom: 2px dashed #ccc; /* línea decorativa */
            padding-bottom: 10px; /* espacio dentro de la línea */
        }

        p.descripcion { /* estilo para la descripción del tablero */
            font-size: 18px; /* tamaño de la descripción */
            color: #4f4f4f; /* color gris oscuro */
            text-align: center; /* centrado */
            margin-bottom: 30px; /* separación debajo */
        }

        iframe { /* estilo para el área donde se incrusta Excalidraw */
            width: 100%; /* ocupa todo el ancho */
            height: 500px; /* altura fija */
            border: 2px solid #ccc; /* borde */
            border-radius: 8px; /* esquinas redondeadas */
            margin-bottom: 30px; /* separación debajo */
        }

        form.subir-formulario { /* estilo del formulario de subida */
            display: flex; /* muestra elementos en columna */
            flex-direction: column; /* orden vertical */
            gap: 10px; /* espacio entre elementos */
        }

        label { /* estilo para las etiquetas del formulario */
            font-weight: bold; /* texto en negrita */
            color: #333; /* color del texto */
        }

        input[type="file"] { /* apariencia del campo para elegir archivo */
            padding: 12px; /* espacio dentro */
            border: 2px dashed #aaa; /* borde punteado */
            border-radius: 8px; /* esquinas redondeadas */
            background: #fdfdfd; /* fondo blanco suave */
            cursor: pointer; /* cursor que indica clicable */
            font-size: 15px; /* tamaño de letra */
        }

        button { /* estilo del botón principal */
            padding: 14px; /* espacio dentro del botón */
            background-color: #1e88e5; /* color azul */
            color: white; /* texto blanco */
            font-size: 16px; /* tamaño del texto */
            font-weight: bold; /* texto en negrita */
            border: none; /* sin borde visible */
            border-radius: 10px; /* esquinas redondeadas */
            cursor: pointer; /* cursor mano */
            transition: background 0.3s, transform 0.2s; /* efecto al pasar el ratón */
        }

        button:hover { /* efecto al poner el ratón sobre el botón */
            background-color: #1565c0; /* azul más oscuro */
            transform: scale(1.02); /* pequeño agrandamiento */
        }
         .botones { /* caja para botones de navegación */
            text-align: center; /* centra su contenido */
            margin-top: 20px; /* separación arriba */
        }
        .botones a, .botones button { /* estilo de los enlaces/botones de la zona inferior */
            background-color: #007bff; /* fondo azul */
            color: white; /* texto blanco */
            padding: 10px 25px; /* espacio dentro */
            text-decoration: none; /* quita subrayado */
            border: none; /* sin borde */
            border-radius: 5px; /* esquinas redondeadas */
            margin: 5px; /* margen exterior */
        }
        .botones a:hover, .botones button:hover { /* efecto hover para esos botones */
            background-color: #0056b3; /* azul más oscuro */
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
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- título del panel móvil -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
  </div>
  <div class="offcanvas-body"> <!-- enlaces dentro del menú móvil -->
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
      <h4 class="text-center text-white">ESTUDIANTE</h4> <!-- rótulo fijo -->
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
          <a href="Configuracion_estudiante.php"> <!-- enlace a configuración -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario protegido -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario protegido -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
     
    <div class="cuaderno"> <!-- bloque principal con los datos del tablero -->
        <h2><?= htmlspecialchars($tablero['titulo']) ?></h2> <!-- muestra el título del tablero de forma segura -->
        <p class="descripcion"><?= nl2br(htmlspecialchars($tablero['descripcion'])) ?></p> <!-- muestra la descripción con saltos de línea -->

        <!-- Excalidraw embed -->
        <iframe src="https://excalidraw.com" allowfullscreen></iframe> <!-- área donde el estudiante puede usar la herramienta de dibujo -->

        <!-- Formulario para subir evidencia -->
        <form class="subir-formulario" action="" method="post" enctype="multipart/form-data"> <!-- sube archivo al mismo script -->
            <label for="imagen">Sube una imagen de tu tablero como evidencia:</label> <!-- indica qué subir -->
            <input type="file" name="imagen" id="imagen" accept="image/*" required> <!-- campo para elegir imagen -->
            <button type="submit">Enviar actividad al profesor</button> <!-- botón para enviar el archivo -->
        </form>
        <div class="botones">
            <a href="ver_submodulos_estudiante.php?id_modulo=<?= $id_modulo ?>">Volver a actividades</a> <!-- enlace para volver a la lista de actividades -->
        </div>
    </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- scripts de Bootstrap necesarios -->
</html>







