<?php
if (session_status() === PHP_SESSION_NONE) { // mira si no hay una sesión activa
    session_start(); // abre la sesión para poder usar datos guardados del usuario
}
include '../conectar.php'; // trae el archivo que conecta con la base de datos
include '../auth.php'; // verifica que el usuario tenga permiso para ver esta página
// Mostrar errores (opcional en producción)
ini_set('display_errors', 1); // pide que se muestren errores en pantalla para ayudar a ver fallos
ini_set('display_startup_errors', 1); // muestra errores que pasan al inicio de PHP
error_reporting(E_ALL); // activa que se muestren todos los errores

// Obtener el ID del usuario desde la sesión
$id_usuario = $_SESSION['id'] ?? 0; // toma el id guardado en la sesión o 0 si no hay

// Información por defecto del usuario
$usuario = [ // datos que se usarán si falta información real
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de foto por defecto
];

// Si el usuario está autenticado, cargar sus datos
if ($id_usuario) { // si existe un id de usuario válido
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // pide estos datos de la base
    $stmt = $conn->prepare($sql); // prepara la petición a la base de datos
    if ($stmt) { // si la preparación fue correcta
        $stmt->bind_param("i", $id_usuario); // coloca el id dentro de la petición
        $stmt->execute(); // envía la petición a la base
        $res = $stmt->get_result(); // guarda la respuesta

        if ($res && $res->num_rows > 0) { // si encontró datos del usuario
            $usuario_bd = $res->fetch_assoc(); // toma la fila con la información

            // Asegurar que no haya campos nulos
            $usuario['nombre'] = $usuario_bd['nombre'] ?? 'Usuario'; // usa el nombre real o el por defecto
            $usuario['apellido'] = $usuario_bd['apellido'] ?? ''; // usa el apellido real o vacío
            $usuario['tipo_usuario'] = $usuario_bd['tipo_usuario'] ?? ''; // tipo real o vacío
            $usuario['foto'] = !empty($usuario_bd['foto']) ? $usuario_bd['foto'] : 'Recursos/Perfil/fotoperfil.png'; // usa la foto real o la por defecto
        }

        $stmt->close(); // cierra la consulta preparada para liberar recursos
    }
}

$competencias = []; // prepara una lista vacía para competencias

$resultado = $conn->query("SELECT id_competencia, nombre FROM competencias"); // trae las competencias de la base

while ($fila = $resultado->fetch_assoc()) { // recorre cada fila devuelta
    $competencias[] = $fila; // guarda cada competencia en la lista
}


$id_docente = $_SESSION['id'] ?? 0; // toma el id del docente desde la sesión o 0 si no hay
$mensaje = ''; // variable para guardar mensajes al usuario
$id_modulo = $_GET['id_modulo'] ?? 0; // toma id_modulo desde la URL o 0 si no viene

// Guardar tablero
if ($_SERVER["REQUEST_METHOD"] === "POST") { // si el formulario fue enviado
    $titulo = trim($_POST['titulo'] ?? ''); // toma el título y quita espacios al inicio/final
    $descripcion = trim($_POST['descripcion'] ?? ''); // toma la descripción y la limpia
    $id_competencia = $_POST['id_competencia'] ?? 0; // toma la competencia elegida

    if ($titulo && $descripcion && $id_competencia && $id_modulo && $id_docente) { // si todos los datos obligatorios están presentes
        $stmt = $conn->prepare("INSERT INTO tableros_virtuales (titulo, descripcion, tipo, id_competencia, id_modulo, id_docente) VALUES (?, ?, 'individual', ?, ?, ?)"); // prepara la inserción
        $stmt->bind_param("ssiii", $titulo, $descripcion, $id_competencia, $id_modulo, $id_docente); // une los valores a la petición

        if ($stmt->execute()) { // intenta guardar en la base
            $mensaje = "✅ Tablero guardado correctamente."; // mensaje de éxito
        } else {
            $mensaje = "❌ Error al guardar el tablero: " . $stmt->error; // mensaje con el error si falla
        }
        $stmt->close(); // cierra la consulta
    } else {
        $mensaje = "⚠️ Por favor completa todos los campos."; // si faltó algo, avisa al usuario
    }
}

// Obtener historial
$tableros = []; // prepara lista vacía para los tableros guardados
if ($id_docente) { // si hay docente identificado
    $resultado = $conn->prepare("
        SELECT t.id, t.titulo, t.descripcion, t.fecha_creacion, c.nombre AS competencia 
        FROM tableros_virtuales t 
        JOIN competencias c ON t.id_competencia = c.id_competencia
        WHERE t.id_docente = ? AND t.id_modulo = ?
        ORDER BY t.fecha_creacion DESC
    "); // pide los tableros de este docente y módulo, ordenados por fecha
    $resultado->bind_param("ii", $id_docente, $id_modulo); // une los parámetros a la consulta
    $resultado->execute(); // ejecuta la consulta
    $resultado_tableros = $resultado->get_result(); // obtiene los resultados
    while ($fila = $resultado_tableros->fetch_assoc()) { // recorre cada tablero
        $tableros[] = $fila; // añade la fila a la lista de tableros
    }
    $resultado->close(); // cierra la consulta preparada
}
?>

<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es">
<head>
    <meta charset="UTF-8"> <!-- define la codificación de caracteres -->
    <title>Tablero Virtual</title> <!-- título que se muestra en la pestaña -->
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- trae estilos de Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- Bootstrap Icons -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia -->
    <style>
         body{ /* estilo del cuerpo */
  background-color: #e5e6ffff; /* color de fondo suave */
}
   .titulo { /* estilo para el título principal */
      background: linear-gradient(to right, #7664daff,rgba(12, 54, 222, 1)); /* degradado de color */
      color: white; /* texto en blanco */
      padding: 1.5rem; /* espacio dentro del bloque */
      border-radius: 20px; /* esquinas redondeadas */
      margin: 2rem 2rem 1.5rem; /* separación alrededor */
      text-align: center; /* centra el texto */
      font-weight: 600; /* texto un poco más grueso */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra alrededor */
    }
        h2 { /* estilo para los h2 */
            color: #2c3e50;
        }
        form { /* estilo del formulario */
          background: white;
      padding: 2.5rem;
      border-radius: 20px;
      margin: auto;
      box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
      animation: fadeIn 0.8s ease;
        }
        label { /* estilo para etiquetas */
            display: block;
            margin-bottom: 10px;
            color: #333;
        }
        input[type="text"],
        textarea,
        select { /* estilo para campos de entrada */
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
            margin-top: 5px;
            margin-bottom: 15px;
        }
        button { /* estilo para botones */
            background: #2980b9;
            color: #fff;
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover { /* efecto al pasar el ratón */
            background: #1c5980;
        }
        .mensaje { /* estilo para el mensaje de estado */
            margin-bottom: 20px;
            font-weight: bold;
            color: #27ae60;
        }
        .tablero-item { /* estilo para cada tablero en la lista (si se mostrara) */
            background: #ffffff;
            border-left: 5px solid #2980b9;
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .tablero-item h3 { /* título dentro del item */
            margin: 0;
            color: #2c3e50;
        }
        .tablero-item p { /* párrafo dentro del item */
            margin: 5px 0;
            color: #555;
        }
        .tablero-item .boton-ver { /* estilo para el botón ver */
            display: inline-block;
            margin-top: 10px;
            background: #3498db;
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            transition: background 0.3s;
        }
        .tablero-item .boton-ver:hover { /* hover para botón ver */
            background: #21618c;
        }
    </style>
</head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i>  <!-- icono para el botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del menú lateral -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar -->
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace Inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace Módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace Simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace Tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace Foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace Clases -->
      <a href="eestadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace Estadísticas (nota: ruta tiene doble 'e') -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace Configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que evita que las columnas se rompan -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral para pantallas grandes -->
      <h4 class="text-center text-white">DOCENTE</h4> <!-- rótulo DOCENTE -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace Inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace Módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace Simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace Tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace Foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace Clases -->
      <a href="eestadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace Estadísticas (nota: ruta tiene doble 'e') -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace Configuración -->
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con espacio interno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono mensajes -->
          </a>
        <a href="Configuracion_docente.php"> <!-- enlace a configuración -->
  <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario -->
</a>

          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario protegido -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
        <!--Volver-->
 <div>
  <a href="contenido_modulos.php?id_modulo=<?php echo $id_modulo; ?>" class="btn-circle mt-3"> <!-- enlace para volver al contenido del módulo -->
    <i class="bi bi-arrow-left"></i> <!-- icono flecha izquierda -->
  </a>
  </div>
    <h2 class="titulo">Tablero virtual</h2> <!-- título de la sección -->

    <form method="POST"> <!-- formulario para crear un tablero -->
        <label>Título: <!-- etiqueta para el campo título -->
            <input type="text" name="titulo" required> <!-- campo donde escribir el título -->
        </label>
        <label>Descripción: <!-- etiqueta para la descripción -->
            <textarea name="descripcion" rows="4" required></textarea> <!-- área para escribir la descripción -->
        </label>
        <label for="id_competencia">Selecciona una competencia:</label> <!-- instrucción para elegir una competencia -->
<select name="id_competencia" required> <!-- selector de competencias -->
    <option value="">Selecciona una competencia</option> <!-- opción por defecto -->
    <?php foreach ($competencias as $comp): ?> <!-- recorre la lista de competencias -->
        <option value="<?= $comp['id_competencia'] ?>"><?= htmlspecialchars($comp['nombre']) ?></option> <!-- crea una opción por cada competencia -->
    <?php endforeach; ?>
</select>


        <button type="submit">Guardar tablero</button> <!-- botón para enviar el formulario -->
    </form>

    <?php if ($mensaje): ?> <!-- si hay un mensaje para mostrar -->
        <p class="mensaje"><?= $mensaje ?></p> <!-- muestra el mensaje -->
    <?php endif; ?>


</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- scripts de Bootstrap necesarios -->
</html>
```// filepath: c:\xampp\htdocs\Minerva Education\php\Docente\tablero_virtual_docente.php
<?php
if (session_status() === PHP_SESSION_NONE) { // mira si no hay una sesión activa
    session_start(); // abre la sesión para poder usar datos guardados del usuario
}
include '../conectar.php'; // trae el archivo que conecta con la base de datos
include '../auth.php'; // verifica que el usuario tenga permiso para ver esta página
// Mostrar errores (opcional en producción)
ini_set('display_errors', 1); // pide que se muestren errores en pantalla para ayudar a ver fallos
ini_set('display_startup_errors', 1); // muestra errores que pasan al inicio de PHP
error_reporting(E_ALL); // activa que se muestren todos los errores

// Obtener el ID del usuario desde la sesión
$id_usuario = $_SESSION['id'] ?? 0; // toma el id guardado en la sesión o 0 si no hay

// Información por defecto del usuario
$usuario = [ // datos que se usarán si falta información real
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de foto por defecto
];

// Si el usuario está autenticado, cargar sus datos
if ($id_usuario) { // si existe un id de usuario válido
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // pide estos datos de la base
    $stmt = $conn->prepare($sql); // prepara la petición a la base de datos
    if ($stmt) { // si la preparación fue correcta
        $stmt->bind_param("i", $id_usuario); // coloca el id dentro de la petición
        $stmt->execute(); // envía la petición a la base
        $res = $stmt->get_result(); // guarda la respuesta

        if ($res && $res->num_rows > 0) { // si encontró datos del usuario
            $usuario_bd = $res->fetch_assoc(); // toma la fila con la información

            // Asegurar que no haya campos nulos
            $usuario['nombre'] = $usuario_bd['nombre'] ?? 'Usuario'; // usa el nombre real o el por defecto
            $usuario['apellido'] = $usuario_bd['apellido'] ?? ''; // usa el apellido real o vacío
            $usuario['tipo_usuario'] = $usuario_bd['tipo_usuario'] ?? ''; // tipo real o vacío
            $usuario['foto'] = !empty($usuario_bd['foto']) ? $usuario_bd['foto'] : 'Recursos/Perfil/fotoperfil.png'; // usa la foto real o la por defecto
        }

        $stmt->close(); // cierra la consulta preparada para liberar recursos
    }
}

$competencias = []; // prepara una lista vacía para competencias

$resultado = $conn->query("SELECT id_competencia, nombre FROM competencias"); // trae las competencias de la base

while ($fila = $resultado->fetch_assoc()) { // recorre cada fila devuelta
    $competencias[] = $fila; // guarda cada competencia en la lista
}


$id_docente = $_SESSION['id'] ?? 0; // toma el id del docente desde la sesión o 0 si no hay
$mensaje = ''; // variable para guardar mensajes al usuario
$id_modulo = $_GET['id_modulo'] ?? 0; // toma id_modulo desde la URL o 0 si no viene

// Guardar tablero
if ($_SERVER["REQUEST_METHOD"] === "POST") { // si el formulario fue enviado
    $titulo = trim($_POST['titulo'] ?? ''); // toma el título y quita espacios al inicio/final
    $descripcion = trim($_POST['descripcion'] ?? ''); // toma la descripción y la limpia
    $id_competencia = $_POST['id_competencia'] ?? 0; // toma la competencia elegida

    if ($titulo && $descripcion && $id_competencia && $id_modulo && $id_docente) { // si todos los datos obligatorios están presentes
        $stmt = $conn->prepare("INSERT INTO tableros_virtuales (titulo, descripcion, tipo, id_competencia, id_modulo, id_docente) VALUES (?, ?, 'individual', ?, ?, ?)"); // prepara la inserción
        $stmt->bind_param("ssiii", $titulo, $descripcion, $id_competencia, $id_modulo, $id_docente); // une los valores a la petición

        if ($stmt->execute()) { // intenta guardar en la base
            $mensaje = "✅ Tablero guardado correctamente."; // mensaje de éxito
        } else {
            $mensaje = "❌ Error al guardar el tablero: " . $stmt->error; // mensaje con el error si falla
        }
        $stmt->close(); // cierra la consulta
    } else {
        $mensaje = "⚠️ Por favor completa todos los campos."; // si faltó algo, avisa al usuario
    }
}

// Obtener historial
$tableros = []; // prepara lista vacía para los tableros guardados
if ($id_docente) { // si hay docente identificado
    $resultado = $conn->prepare("
        SELECT t.id, t.titulo, t.descripcion, t.fecha_creacion, c.nombre AS competencia 
        FROM tableros_virtuales t 
        JOIN competencias c ON t.id_competencia = c.id_competencia
        WHERE t.id_docente = ? AND t.id_modulo = ?
        ORDER BY t.fecha_creacion DESC
    "); // pide los tableros de este docente y módulo, ordenados por fecha
    $resultado->bind_param("ii", $id_docente, $id_modulo); // une los parámetros a la consulta
    $resultado->execute(); // ejecuta la consulta
    $resultado_tableros = $resultado->get_result(); // obtiene los resultados
    while ($fila = $resultado_tableros->fetch_assoc()) { // recorre cada tablero
        $tableros[] = $fila; // añade la fila a la lista de tableros
    }
    $resultado->close(); // cierra la consulta preparada
}
?>

<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es">
<head>
    <meta charset="UTF-8"> <!-- define la codificación de caracteres -->
    <title>Tablero Virtual</title> <!-- título que se muestra en la pestaña -->
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- trae estilos de Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- Bootstrap Icons -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia -->
    <style>
         body{ /* estilo del cuerpo */
  background-color: #e5e6ffff; /* color de fondo suave */
}
   .titulo { /* estilo para el título principal */
      background: linear-gradient(to right, #7664daff,rgba(12, 54, 222, 1)); /* degradado de color */
      color: white; /* texto en blanco */
      padding: 1.5rem; /* espacio dentro del bloque */
      border-radius: 20px; /* esquinas redondeadas */
      margin: 2rem 2rem 1.5rem; /* separación alrededor */
      text-align: center; /* centra el texto */
      font-weight: 600; /* texto un poco más grueso */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra alrededor */
    }
        h2 { /* estilo para los h2 */
            color: #2c3e50;
        }
        form { /* estilo del formulario */
          background: white;
      padding: 2.5rem;
      border-radius: 20px;
      margin: auto;
      box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15);
      animation: fadeIn 0.8s ease;
        }
        label { /* estilo para etiquetas */
            display: block;
            margin-bottom: 10px;
            color: #333;
        }
        input[type="text"],
        textarea,
        select { /* estilo para campos de entrada */
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
            margin-top: 5px;
            margin-bottom: 15px;
        }
        button { /* estilo para botones */
            background: #2980b9;
            color: #fff;
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover { /* efecto al pasar el ratón */
            background: #1c5980;
        }
        .mensaje { /* estilo para el mensaje de estado */
            margin-bottom: 20px;
            font-weight: bold;
            color: #27ae60;
        }
        .tablero-item { /* estilo para cada tablero en la lista (si se mostrara) */
            background: #ffffff;
            border-left: 5px solid #2980b9;
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .tablero-item h3 { /* título dentro del item */
            margin: 0;
            color: #2c3e50;
        }
        .tablero-item p { /* párrafo dentro del item */
            margin: 5px 0;
            color: #555;
        }
        .tablero-item .boton-ver { /* estilo para el botón ver */
            display: inline-block;
            margin-top: 10px;
            background: #3498db;
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: bold;
            transition: background 0.3s;
        }
        .tablero-item .boton-ver:hover { /* hover para botón ver */
            background: #21618c;
        }
    </style>
</head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i>  <!-- icono para el botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del menú lateral -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar -->
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace Inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace Módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace Simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace Tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace Foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace Clases -->
      <a href="eestadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace Estadísticas (nota: ruta tiene doble 'e') -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace Configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que evita que las columnas se rompan -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral para pantallas grandes -->
      <h4 class="text-center text-white">DOCENTE</h4> <!-- rótulo DOCENTE -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace Inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace Módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace Simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace Tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace Foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace Clases -->
      <a href="eestadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace Estadísticas (nota: ruta tiene doble 'e') -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace Configuración -->
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con espacio interno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono mensajes -->
          </a>
        <a href="Configuracion_docente.php"> <!-- enlace a configuración -->
  <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario -->
</a>

          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario protegido -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
        <!--Volver-->
 <div>
  <a href="contenido_modulos.php?id_modulo=<?php echo $id_modulo; ?>" class="btn-circle mt-3"> <!-- enlace para volver al contenido del módulo -->
    <i class="bi bi-arrow-left"></i> <!-- icono flecha izquierda -->
  </a>
  </div>
    <h2 class="titulo">Tablero virtual</h2> <!-- título de la sección -->

    <form method="POST"> <!-- formulario para crear un tablero -->
        <label>Título: <!-- etiqueta para el campo título -->
            <input type="text" name="titulo" required> <!-- campo donde escribir el título -->
        </label>
        <label>Descripción: <!-- etiqueta para la descripción -->
            <textarea name="descripcion" rows="4" required></textarea> <!-- área para escribir la descripción -->
        </label>
        <label for="id_competencia">Selecciona una competencia:</label> <!-- instrucción para elegir una competencia -->
<select name="id_competencia" required> <!-- selector de competencias -->
    <option value="">Selecciona una competencia</option> <!-- opción por defecto -->
    <?php foreach ($competencias as $comp): ?> <!-- recorre la lista de competencias -->
        <option value="<?= $comp['id_competencia'] ?>"><?= htmlspecialchars($comp['nombre']) ?></option> <!-- crea una opción por cada competencia -->
    <?php endforeach; ?>
</select>


        <button type="submit">Guardar tablero</button> <!-- botón para enviar el formulario -->
    </form>

    <?php if ($mensaje): ?> <!-- si hay un mensaje para mostrar -->
        <p class="mensaje"><?= $mensaje ?></p> <!-- muestra el mensaje -->
    <?php endif; ?>


</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- scripts de Bootstrap necesarios -->
</html>