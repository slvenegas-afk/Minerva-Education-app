<?php
if (session_status() === PHP_SESSION_NONE) { // si no hay una sesión activa
    session_start(); // iniciar una sesión para usar datos del usuario
}
include '../conectar.php'; // incluir archivo que conecta con la base de datos
include '../auth.php'; // incluir archivo que comprueba si el usuario está autorizado
// Mostrar errores (opcional en producción)
ini_set('display_errors', 1); // activar mostrar errores en pantalla
ini_set('display_startup_errors', 1); // mostrar errores que aparecen al iniciar PHP
error_reporting(E_ALL); // pedir que se muestren todos los tipos de error

// Obtener el ID del usuario desde la sesión
$id_usuario = $_SESSION['id'] ?? 0; // tomar id del usuario o 0 si no existe

// Información por defecto del usuario
$usuario = [ // arreglo con valores por defecto para evitar fallos si falta info
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '', // apellido por defecto
    'tipo_usuario' => '', // tipo de usuario por defecto
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de foto por defecto
];

// Si el usuario está autenticado, cargar sus datos
if ($id_usuario) { // si hay un id de usuario
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // preparar consulta para traer datos
    $stmt = $conn->prepare($sql); // preparar la consulta para mayor seguridad
    if ($stmt) { // si la preparación fue correcta
        $stmt->bind_param("i", $id_usuario); // enlazar el id del usuario a la consulta
        $stmt->execute(); // ejecutar la consulta
        $res = $stmt->get_result(); // obtener resultado

        if ($res && $res->num_rows > 0) { // si la consulta devolvió al menos una fila
            $usuario_bd = $res->fetch_assoc(); // obtener la fila como arreglo

            // Asegurar que no haya campos nulos
            $usuario['nombre'] = $usuario_bd['nombre'] ?? 'Usuario'; // usar nombre de BD o por defecto
            $usuario['apellido'] = $usuario_bd['apellido'] ?? ''; // usar apellido o vacío
            $usuario['tipo_usuario'] = $usuario_bd['tipo_usuario'] ?? ''; // usar tipo o vacío
            $usuario['foto'] = !empty($usuario_bd['foto']) ? $usuario_bd['foto'] : 'Recursos/Perfil/fotoperfil.png'; // usar foto guardada o la por defecto
        }

        $stmt->close(); // cerrar la consulta preparada
    }
}



// Verifica si el usuario es docente
if (!isset($_SESSION['id']) || $_SESSION['tipo_usuario'] != 'docente') { // si no hay sesión o no es docente
    echo "<script>alert('Acceso no autorizado');window.location.href='../login.php';</script>"; // avisar y mandar al login
    exit; // detener ejecución
}

$id_usuario = $_SESSION['id']; // asegurarse de tener el id del usuario en una variable local
$mensaje = ""; // variable para mensajes que se mostrarán en la página

// Si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // si llegó un POST (crear clase en vivo)
    $titulo = $_POST['titulo'] ?? ''; // tomar título enviado o vacío
    $descripcion = $_POST['descripcion'] ?? ''; // tomar descripción enviada o vacío
    $fecha = $_POST['fecha'] ?? ''; // tomar fecha enviada o vacío
    $hora = $_POST['hora'] ?? ''; // tomar hora enviada o vacío
    $enlace = $_POST['enlace'] ?? ''; // tomar enlace enviado o vacío

    if ($titulo && $fecha && $hora && $enlace) { // comprobar campos obligatorios
        $stmt = $conn->prepare("INSERT INTO clases_virtuales (id_usuario, titulo, descripcion, fecha, hora, enlace_reunion) VALUES (?, ?, ?, ?, ?, ?)"); // preparar inserción
        $stmt->bind_param("isssss", $id_usuario, $titulo, $descripcion, $fecha, $hora, $enlace); // enlazar valores

        if ($stmt->execute()) { // intentar guardar en la base
            echo "<script>alert('Clase creada con éxito'); window.location.href='gestion_clases_docente.php';</script>"; // avisar y recargar la página
            exit; // detener ejecución para evitar más salida
        } else {
            $mensaje = "Error al guardar la clase."; // mensaje de error si falla guardar
        }
    } else {
        $mensaje = "Faltan datos obligatorios."; // mensaje si faltan campos
    }
}
// Procesar subida de video
if (isset($_POST['subir_video'])) { // si se envió el formulario de subir video
    $titulo = $_POST['titulo_video']; // tomar título del video
    $descripcion = $_POST['descripcion_video']; // tomar descripción del video
    $archivo = $_FILES['archivo_video']; // tomar archivo subido

    if ($titulo && $descripcion && $archivo['name']) { // comprobar que haya título, descripción y archivo
        // Ruta del servidor
        $ruta_servidor = __DIR__ . '/../../Recursos/Clases'; // carpeta donde guardar el video en el servidor
        
        // Crear carpeta si no existe
        if (!is_dir($ruta_servidor)) { // si la carpeta no existe
            mkdir($ruta_servidor, 0777, true); // crearla con permisos
        }

        // Nombre único para el archivo
        $nombreArchivo = uniqid() . '_' . basename($archivo['name']); // evitar nombres repetidos
        
        // Ruta completa donde se moverá el archivo en el servidor
        $rutaCompletaServidor = $ruta_servidor . '/' . $nombreArchivo; // ruta absoluta en disco

        // Ruta que se guardará en la base de datos (visible desde el navegador)
       $ruta_visible = '/Minerva Education/Recursos/Clases/' . $nombreArchivo; // ruta relativa para usar en enlaces



        // Mover el archivo a la carpeta deseada
        if (move_uploaded_file($archivo['tmp_name'], $rutaCompletaServidor)) { // mover archivo desde la carpeta temporal
            $stmt = $conn->prepare("INSERT INTO clases_virtuales (id_usuario, titulo, descripcion, archivo_video) VALUES (?, ?, ?, ?)"); // preparar inserción con ruta del video
            $stmt->bind_param("isss", $id_usuario, $titulo, $descripcion, $ruta_visible); // enlazar valores

            if ($stmt->execute()) { // intentar guardar registro en la base
                echo "<script>alert('Clase pregrabada subida correctamente'); window.location.href='gestion_clases_docente.php';</script>"; // avisar y recargar
                exit; // detener ejecución
            } else {
                $mensaje = "❌ Error al guardar en la base de datos."; // mensaje si falla insertar registro
            }

            $stmt->close(); // cerrar la consulta preparada
        } else {
            $mensaje = "❌ Error al subir el archivo al servidor."; // mensaje si mover el archivo falla
        }
    } else {
        $mensaje = "⚠️ Faltan datos del video."; // mensaje si faltan datos del formulario del video
    }
}


// Eliminar clase
if (isset($_GET['eliminar'])) { // si se pidió eliminar por GET
    $id = intval($_GET['eliminar']); // tomar id y convertirlo a número
    $conn->query("DELETE FROM clases_virtuales WHERE id = $id AND id_usuario = $id_usuario"); // borrar solo si pertenece al docente
    header("Location: gestion_clases_docente.php"); // recargar la página principal de gestión
    exit; // detener ejecución
}
// Obtener clases creadas por el docente
$stmt = $conn->prepare("SELECT * FROM clases_virtuales WHERE id_usuario = ?"); // preparar consulta para sacar las clases propias
$stmt->bind_param("i", $id_usuario); // enlazar el id del docente
$stmt->execute(); // ejecutar la consulta
$resultado = $stmt->get_result(); // obtener resultados
$clases = $resultado->fetch_all(MYSQLI_ASSOC); // meter todo en un arreglo asociativo
?>

<!DOCTYPE html>
<html>
<head>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- cargar estilos Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- cargar iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- cargar Bootstrap Icons -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon de la página -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia -->
    <title>Gestión de Clases Virtuales</title> <!-- título de la pestaña -->
   <style>
        .titulo {
      background: linear-gradient(to right, #ec7c5dff,rgba(216, 83, 45, 1)); /* fondo con degradado para el título */
      color: white; /* color del texto */
      padding: 1.5rem; /* espacio interno */
      border-radius: 20px; /* esquinas redondeadas */
      margin: 2rem 2rem 1.5rem; /* margen alrededor */
      text-align: center; /* centrar el texto */
      font-weight: 600; /* peso de la letra */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra alrededor */
    }
        /* Botón y dropdown */
.dropdown {
  width: 100%; /* ancho completo */
  display: flex; /* usar flexbox para alinear */
  justify-content: flex-end; /* alinear contenido a la derecha */
  padding: 0 2rem; /* espacio horizontal */
  margin-top: 1rem; /* margen arriba */
}


.dropdown button {
  background-color: #007bff; /* color del botón principal */
  color: white; /* color del texto del botón */
  padding: 12px 20px; /* espacio interno del botón */
  font-size: 16px; /* tamaño de la letra */
  border: none; /* sin borde visible */
  cursor: pointer; /* cursor mano al pasar */
  border-radius: 8px; /* esquinas redondeadas */
  transition: background-color 0.3s; /* transición suave al cambiar color */
}

.dropdown button:hover {
  background-color: #0056b3; /* color cuando pasa el ratón */
}

.dropdown-content {
  display: none; /* oculto por defecto */
  position: absolute; /* posición por encima del contenido */
  right: 0; /* alineado a la derecha */
  z-index: 1; /* por encima de otros elementos */
  background-color: white; /* fondo blanco */
  min-width: 250px; /* ancho mínimo */
  box-shadow: 0 4px 8px rgba(0,0,0,0.1); /* pequeña sombra */
  border-radius: 8px; /* esquinas redondeadas */
  overflow: hidden; /* recortar contenido sobrante */
}

.dropdown-content button {
  background: none; /* sin fondo en los botones del dropdown */
  border: none; /* sin borde */
  padding: 12px 16px; /* espacio interno */
  width: 100%; /* ancho completo */
  text-align: left; /* alinear texto a la izquierda */
  cursor: pointer; /* cursor mano al pasar */
  transition: background-color 0.2s; /* transición de fondo */
}

.dropdown-content button:hover {
  background-color: #f1f1f1; /* fondo al pasar el ratón */
}

.dropdown:hover .dropdown-content {
  display: block; /* mostrar contenido cuando el usuario pasa por encima */
}

/* Formularios */
.formulario {
  background: #ffffff; /* fondo blanco para formularios */
  padding: 20px; /* espacio interno */
  border-radius: 12px; /* esquinas redondeadas */
  box-shadow: 0 2px 6px rgba(0,0,0,0.1); /* sombra ligera */
  margin: 20px 0; /* separación vertical */
}

input, textarea, select {
  width: 100%; /* campos ocupan todo el ancho */
  padding: 12px; /* espacio interno de los campos */
  margin-top: 10px; /* margen superior */
  margin-bottom: 20px; /* margen inferior */
  border-radius: 8px; /* esquinas redondeadas */
  border: 1px solid #ccc; /* borde gris claro */
  font-size: 15px; /* tamaño de letra */
}

.boton {
  background-color: #28a745; /* color verde para botones principales */
  color: white; /* texto en blanco */
  padding: 10px 20px; /* espacio interno */
  border: none; /* sin borde */
  border-radius: 6px; /* esquinas redondeadas */
  cursor: pointer; /* cursor mano */
  font-weight: 600; /* letra más gruesa */
  transition: background-color 0.3s; /* transición suave */
}

.boton:hover {
  background-color: #218838; /* color al pasar el ratón */
}

.tarjetas {
  display: grid; /* mostrar tarjetas en rejilla */
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); /* columnas adaptables */
  gap: 20px; /* espacio entre tarjetas */
  padding: 2rem; /* espacio interno */
}

.card {
  background: #f0f0f0; /* fondo de cada tarjeta */
  padding: 2rem 1.5rem; /* espacio interno */
  border-radius: 18px; /* esquinas redondeadas */
  text-align: center; /* centrar texto */
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1); /* sombra */
  transition: transform 0.3s ease, box-shadow 0.3s ease; /* animación al pasar el ratón */
  border:none; /* quitar borde por defecto */
}

.card:hover {
  transform: translateY(-6px); /* levantar la tarjeta al pasar el ratón */
}


        .card h3 {
            margin-top: 0; /* eliminar margen superior del título */
        }

        .icono {
            font-size: 40px; /* tamaño del icono */
            color: #cb240dff; /* color del icono */
            margin-bottom: 10px; /* margen bajo el icono */
        }

        

        .acciones a, .acciones form {
            display: inline-block; /* mostrar acciones en línea */
        }

        .acciones a {
            margin-right: 10px; /* espacio entre enlaces */
            color: #007bff; /* color azul para enlaces */
            text-decoration: none; /* quitar subrayado */
        }

       
        .acciones {
    width: 100%; /* ancho completo para la zona de acciones */
    display: flex; /* usar flexbox */
    justify-content: center; /* centrar horizontalmente */
    margin: 1rem 2rem 0; /* espacio arriba y lateral */
}

.boton-nueva-clase {
     justify-content: flex-end; /* alinear contenido a la derecha dentro del botón */
    background-color: #007bff; /* color azul */
    color: white; /* texto en blanco */
    border: none; /* sin borde */
    padding: 12px 20px; /* espacio interno */
    border-radius: 8px; /* esquinas redondeadas */
    font-weight: bold; /* letra en negrita */
    cursor: pointer; /* cursor mano */
    box-shadow: 0 4px 12px rgba(0,0,0,0.1); /* sombra ligera */
    transition: background-color 0.3s ease; /* transición suave */
}

.boton-nueva-clase:hover {
    background-color: #0056b3; /* color al pasar el ratón */
}

.btn-eliminar {
  color: white; /* texto blanco para el botón eliminar */
  border: none; /* sin borde */
  border-radius: 8px; /* esquinas redondeadas */
  padding: 8px 14px; /* espacio interno */
  font-weight: 500; /* peso de letra */
  text-decoration: none; /* sin subrayado */
  transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.3s ease; /* transiciones */
  display: inline-block; /* mostrar en línea */
  
}
.btn-eliminar {
  background-color: #555; /* color gris para el botón eliminar */
  color: white; /* texto blanco */
}
.btn-eliminar:hover {
  background-color: #3e3636ff; /* color un poco más oscuro al pasar el ratón */
  color: #282626ff; /* cambiar color del texto ligeramente */
}
@media (max-width: 768px) { /* estilos para pantallas pequeñas */
  .tarjeta-clase {
    width: 100%; /* tarjeta ocupa todo el ancho */
  }
}
    </style>

</head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i>  <!-- icono de lista -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del panel -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar -->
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

<div class="container-fluid"> <!-- contenedor principal fluido -->
  <div class="row flex-nowrap"> <!-- fila que no permite que las columnas se rompan -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral visible en pantallas grandes -->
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
    <div class="col py-3 px-4"> <!-- columna principal con padding -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona de perfil y acciones -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono de mensajes -->
          </a>
        <a href="Configuracion_docente.php"> <!-- enlace a configuración -->
  <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- mostrar foto del usuario -->
</a>

          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- mostrar nombre del usuario -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>



<h1 class="titulo">Gestión de Clases Virtuales</h1> <!-- título principal -->

<?php if ($mensaje): ?> <!-- si hay mensaje, mostrarlo -->
    <div class="mensaje"><?= $mensaje ?></div> <!-- contenedor del mensaje -->
<?php endif; ?>

<div class="dropdown"> <!-- bloque para botón y opciones -->
    <button class="boton-nueva-clase"><i class="fas fa-plus-circle "></i> Nueva Clase</button> <!-- botón principal -->
    <div class="dropdown-content"> <!-- contenido oculto del dropdown -->
        <button class="text-dark" onclick="mostrarFormulario('form_clase')">📡 Clase en Vivo</button> <!-- opción para mostrar formulario en vivo -->
        <button class="text-dark" onclick="mostrarFormulario('form_video')">🎥 Subir Clase Pregrabada</button> <!-- opción para mostrar formulario video -->
    </div>
</div>

<!-- Formulario Clase en Vivo -->
<div class="formulario" id="form_clase" style="display:none;"> <!-- formulario oculto por defecto -->
    <form method="POST"> <!-- formulario para crear clase en vivo -->
        <h3>📡 Crear Clase en Vivo</h3> <!-- subtítulo -->
        <label>Título:</label> <!-- etiqueta título -->
        <input type="text" name="titulo" required> <!-- campo título -->

        <label>Descripción:</label> <!-- etiqueta descripción -->
        <textarea name="descripcion" rows="4"></textarea> <!-- campo descripción -->

        <label>Fecha:</label> <!-- etiqueta fecha -->
        <input type="date" name="fecha" required> <!-- campo fecha -->

        <label>Hora:</label> <!-- etiqueta hora -->
        <input type="time" name="hora" required> <!-- campo hora -->

        <label>Enlace de reunión:</label> <!-- etiqueta enlace -->
        <input type="url" name="enlace" required> <!-- campo enlace -->

        <button class="boton" name="crear_clase">Crear Clase</button> <!-- botón para enviar el formulario -->
    </form>
</div>

<!-- Formulario Subir Clase Pregrabada -->
<div class="formulario" id="form_video" style="display:none;"> <!-- formulario oculto para subir video -->
    <form method="POST" enctype="multipart/form-data"> <!-- permitir subir archivos -->
        <h3>🎥 Subir Clase Pregrabada</h3> <!-- subtítulo -->
        <label>Título:</label> <!-- etiqueta título del video -->
        <input type="text" name="titulo_video" required> <!-- campo título del video -->

        <label>Descripción:</label> <!-- etiqueta descripción del video -->
        <textarea name="descripcion_video" required></textarea> <!-- campo descripción -->

        <label>Archivo de video (hasta 2 GB):</label> <!-- etiqueta archivo -->
        <input type="file" name="archivo_video" accept="video/*" required> <!-- campo para subir el video -->

        <button class="boton" name="subir_video">Subir Video</button> <!-- botón para enviar el video -->
    </form>
</div>





    <div class="tarjetas"> <!-- contenedor de tarjetas con las clases -->
        <?php foreach ($clases as $clase): ?> <!-- recorrer cada clase obtenida de la base -->
            <div class="card"> <!-- tarjeta individual -->
                <i class="bi bi-easel icono"></i> <!-- icono decorativo -->
                <h3><?= htmlspecialchars($clase['titulo']) ?></h3> <!-- mostrar título de la clase -->
                <p><?= htmlspecialchars($clase['descripcion']) ?></p> <!-- mostrar descripción -->
                <p><i class="bi bi-calendar2-week"></i> <?= $clase['fecha'] ?> &nbsp; <i class="bi bi-clock"></i> <?= date("g:i A", strtotime($clase['hora'])) ?></p> <!-- mostrar fecha y hora formateada -->
                <div class="acciones"> <!-- zona con acciones (ir, ver, eliminar) -->
                    <?php if (!empty($clase['enlace_reunion'])): ?> <!-- si hay enlace de reunión -->
                        <a href="<?= $clase['enlace_reunion'] ?>" target="_blank"><i class="bi bi-link-45deg"></i> Ir a la clase</a> <!-- enlace hacia la reunión -->
                    <?php elseif (!empty($clase['archivo_video'])): ?> <!-- si hay video pregrabado -->
                        <a href="<?= $clase['archivo_video'] ?>" target="_blank"><i class="bi bi-play-btn"></i> Ver video</a> <!-- enlace al video -->
                    <?php endif; ?>
                    <form method="GET" onsubmit="return confirm('¿Seguro que deseas eliminar esta clase?');"> <!-- formulario para eliminar -->
                        <input type="hidden" name="eliminar" value="<?= $clase['id'] ?>"> <!-- id de la clase a eliminar -->
                        <button class="btn btn-eliminar"title="Eliminar">🗑Eliminar</button> <!-- botón para eliminar -->
                    </form>
                </div>
            </div>
        <?php endforeach; ?> <!-- fin del bucle de clases -->
    </div>


</body>
<script>
    function mostrarFormulario(id) { // función para mostrar uno de los dos formularios
        document.getElementById("form_clase").style.display = "none"; // ocultar formulario de clase en vivo
        document.getElementById("form_video").style.display = "none"; // ocultar formulario de video
        document.getElementById(id).style.display = "block"; // mostrar el que pidió el usuario
    }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- scripts de Bootstrap -->
</html>
