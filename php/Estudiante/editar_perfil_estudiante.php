<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si ya hay una sesión abierta
    session_start(); // si no, la inicia para poder usar datos del usuario
}
include '../conectar.php'; // trae el archivo que conecta con la base de datos
include '../auth.php'; // incluye el archivo que verifica que el usuario está autorizado

// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide que se muestren errores en pantalla (útil mientras desarrollas)
ini_set('display_startup_errors', 1); // pide mostrar errores que ocurren al arrancar PHP
error_reporting(E_ALL); // configura para que se muestren todos los tipos de errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión, o 0 si no existe
$usuario = [ // prepara datos por defecto por si la base no tiene información
    'nombre' => 'Usuario', // nombre por defecto que se mostrará si no hay real
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta por defecto a la foto de perfil
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un id de usuario en la sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // prepara la consulta para pedir datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta en la conexión
    $stmt->bind_param("i", $id_usuario); // pone el id del usuario en la consulta preparada
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // recoge el resultado que devuelve la base
    if ($res->num_rows > 0) { // si encontró datos del usuario
        $usuario = $res->fetch_assoc(); // guarda esos datos en la variable $usuario
        if (empty($usuario['foto'])) { // si no hay foto en los datos
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada para liberar recursos
}

// Si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // comprueba si el formulario fue enviado
    $nombre = $_POST['nombre'] ?? ''; // toma el nombre enviado o cadena vacía si falta
    $apellido = $_POST['apellido'] ?? ''; // toma el apellido enviado o cadena vacía si falta
    $foto = $usuario['foto']; // mantiene la ruta actual de la foto por defecto

    // Si se sube una nueva foto
    if (isset($_FILES['nueva_foto']) && $_FILES['nueva_foto']['error'] === UPLOAD_ERR_OK) { // si llegó un archivo sin errores
        $nombreArchivo = uniqid() . '_' . basename($_FILES['nueva_foto']['name']); // crea un nombre único para evitar choques
        $carpetaDestino = realpath(__DIR__ . '/../../') . '/Recursos/Perfil'; // calcula la carpeta absoluta donde guardar la foto

        if (!is_dir($carpetaDestino)) { // si la carpeta no existe
            mkdir($carpetaDestino, 0777, true); // la crea con permisos para que se pueda escribir
        }

        $rutaServidor = $carpetaDestino . '/' . $nombreArchivo; // ruta completa en el servidor donde quedará el archivo
        $rutaRelativa = 'Recursos/Perfil/' . $nombreArchivo; // ruta relativa que se guarda en la base de datos

        if (move_uploaded_file($_FILES['nueva_foto']['tmp_name'], $rutaServidor)) { // intenta mover el archivo desde la carpeta temporal
            $foto = $rutaRelativa; // si se movió bien, actualiza la ruta de la foto a la nueva
        } else { // si falló mover el archivo
            echo "❌ Error al mover el archivo. Ruta destino: $rutaServidor"; // muestra un mensaje simple de error
            exit; // detiene la ejecución para no seguir con errores
        }
    }

    // Actualizar en la base de datos
    $update = $conn->prepare("UPDATE usuarios SET nombre = ?, apellido = ?, foto = ? WHERE id = ?"); // prepara la consulta para actualizar datos
    $update->bind_param("sssi", $nombre, $apellido, $foto, $id_usuario); // enlaza los valores que se van a guardar

    if ($update->execute()) { // si la actualización fue exitosa
        // Redirigir según el tipo
        if ($usuario['tipo_usuario'] === 'docente') { // si el usuario es docente
            header("Location: ../Docente/Configuracion_docente.php"); // lo manda a la configuración de docente
        } else { // si no es docente (por ejemplo estudiante)
            header("Location: ../Estudiante/Configuracion_estudiante.php"); // lo manda a su configuración
        }
        exit; // termina la ejecución después de la redirección
    } else { // si hubo problema al actualizar
        echo "❌ Error al actualizar perfil."; // muestra mensaje de fallo
    }

    $update->close(); // cierra la consulta preparada
}
?> 


<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es"> <!-- fija el idioma de la página a español -->
<head>
  <meta charset="UTF-8"> <!-- define la codificación para que se vean bien los acentos -->
  <title>Editar Perfil</title> <!-- título que aparece en la pestaña del navegador -->
  
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- añade estilos de Bootstrap desde CDN -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- añade iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- añade iconos de Bootstrap -->
  
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon que aparece en la pestaña -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia del proyecto -->
  <style>
   
    .edit-container { /* contenedor donde está el formulario */
      max-width: 600px; /* ancho máximo para que no sea muy grande */
      margin: 4rem auto; /* centra y separa de arriba */
      background: linear-gradient(135deg, #c2ffd8, #465efb); /* fondo con degradado */
      padding: 2.5rem; /* espacio interno */
      border-radius: 20px; /* esquinas redondeadas */
      box-shadow: 0 8px 24px rgba(0,0,0,0.1); /* sombra suave alrededor */
    }
    h2 { /* estilo del título dentro del contenedor */
      text-align: center; /* centra el texto */
      color: #333; /* color del texto */
      margin-bottom: 1.5rem; /* espacio debajo del título */
    }
    label { /* estilo para las etiquetas de los campos */
      font-weight: 500; /* texto con un poco más de peso */
    }
    .form-control, .form-select { /* estilo para inputs y select */
      border-radius: 10px; /* bordes redondeados */
    }
    .btn-primary { /* estilo del botón principal */
      background-color: #465efb; /* color de fondo */
      border: none; /* quita el borde por defecto */
    }
    .btn-primary:hover { /* efecto al pasar el ratón por encima */
      background-color: #3649c7; /* color más oscuro al posar */
    }
    .foto-preview { /* estilo de la miniatura de la foto actual */
      width: 100px; /* ancho fijo */
      height: 100px; /* alto fijo */
      border-radius: 50%; /* la hace redonda */
      object-fit: cover; /* recorta la imagen para que encaje */
      margin-bottom: 1rem; /* espacio debajo de la imagen */
    }
  </style>
</head>
<body>

   <!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar"> <!-- botón visible solo en móviles -->
  <i class="bi bi-list"></i>  <!-- icono de lista dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral que aparece en móviles -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- título del menú -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
  </div>
  <div class="offcanvas-body"> <!-- cuerpo del menú con enlaces rápidos -->
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace a Aprende -->
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a Simulacros -->
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- enlace a Tips -->
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- enlace al Foro -->
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a Clases -->
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- enlace a Progreso -->
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a Configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que evita que las columnas se rompan -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral visible en pantallas grandes -->
      <h4 class="text-center text-white">ESTUDIANTE</h4> <!-- etiqueta fija en la barra lateral -->
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- enlace -->
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace -->
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- enlace -->
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- enlace -->
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace -->
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- enlace -->
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace -->
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con espacio interno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y zona de usuario -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto del usuario -->
          <a href="notificaciones_estudiante.php" class="position-relative text-dark"> <!-- enlace a notificaciones -->
  <i class="bi bi-envelope-fill  fs-3"></i>          </a> <!-- icono de sobre -->
          <a href="Configuracion_estudiante.php"> <!-- enlace a la misma página de configuración -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario usando htmlspecialchars para seguridad -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario de forma segura -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
  <div class="edit-container"> <!-- inicio del bloque donde está el formulario -->
    <h2>Editar Perfil</h2> <!-- título de la sección -->
    <form method="post" enctype="multipart/form-data"> <!-- formulario que puede subir archivos -->
      <div class="text-center mb-4"> <!-- contenedor centrado para la foto -->
        <img src="<?php echo htmlspecialchars('../../' . $usuario['foto']); ?>" class="foto-preview" alt="Foto actual"> <!-- muestra la foto actual usando una ruta segura -->

      </div>
      <div class="mb-3"> <!-- campo para el nombre -->
        <label for="nombre" class="form-label">Nombre</label> <!-- etiqueta del campo -->
        <input type="text" class="form-control" id="nombre" name="nombre" value="<?php echo htmlspecialchars($usuario['nombre']); ?>" required> <!-- input con el nombre actual -->
      </div>
      <div class="mb-3"> <!-- campo para el apellido -->
        <label for="apellido" class="form-label">Apellido</label> <!-- etiqueta del campo -->
        <input type="text" class="form-control" id="apellido" name="apellido" value="<?php echo htmlspecialchars($usuario['apellido']); ?>" required> <!-- input con el apellido actual -->
      </div>
      <div class="mb-3"> <!-- campo para subir nueva foto -->
        <label for="nueva_foto" class="form-label">Cambiar foto de perfil</label> <!-- etiqueta del campo de archivo -->
        <input type="file" class="form-control" id="nueva_foto" name="nueva_foto"> <!-- campo para elegir un archivo desde el dispositivo -->
      </div>
      <button type="submit" class="btn btn-primary w-100">Guardar Cambios</button> <!-- botón que envía el formulario -->
    </form>
  </div>
<footer class="text-center mt-5"> <!-- pie de página simple -->
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a> <!-- enlaces externos de referencia -->
      </footer>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- añade scripts de Bootstrap necesarios -->
</html>