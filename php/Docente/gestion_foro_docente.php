<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si no hay una sesión iniciada
    session_start(); // inicia la sesión para poder usar datos guardados del usuario
}
include '../conectar.php'; // trae el código que conecta con la base de datos
include '../auth.php'; // trae el código que verifica si el usuario puede ver esta página
// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide que PHP muestre errores en pantalla (útil al desarrollar)
ini_set('display_startup_errors', 1); // pide que se muestren errores que ocurren al arrancar PHP
error_reporting(E_ALL); // indica que muestre todo tipo de errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión o usa 0 si no hay
$usuario = [ // crea un arreglo con valores por defecto del usuario
    'nombre' => 'Usuario', // nombre por defecto si no se encuentra en la base
    'apellido' => '', // apellido por defecto
    'tipo_usuario' => '', // tipo de usuario por defecto
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un usuario logueado
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // prepara la consulta para traer datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta en la conexión
    $stmt->bind_param("i", $id_usuario); // pone el id del usuario en la consulta
    $stmt->execute(); // ejecuta la consulta
    $res = $stmt->get_result(); // guarda el resultado de la consulta
    if ($res->num_rows > 0) { // si encontró al usuario en la base
        $usuario = $res->fetch_assoc(); // guarda los datos del usuario en $usuario
        if (empty($usuario['foto'])) { // si la foto está vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usar la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada
}

$id_docente = $_SESSION['id'] ?? 0; // guarda el id del docente (usuario conectado) o 0 si no existe
$mensaje = ''; // variable para mensajes que se mostrarán en la página

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // si llegó un formulario por POST
    if (isset($_POST['editar_foro'])) { // si se pidió editar un foro
        $foro_id = (int)$_POST['foro_id']; // toma el id del foro y lo asegura como número
        $titulo = $conn->real_escape_string($_POST['titulo']); // toma el título y limpia caracteres peligrosos
        $instrucciones = $conn->real_escape_string($_POST['instrucciones']); // toma las instrucciones y las limpia
        $conn->query("UPDATE foro_social SET titulo = '$titulo', instrucciones = '$instrucciones' WHERE id = $foro_id"); // actualiza el foro en la base
        $mensaje = "✅ Foro actualizado correctamente."; // prepara mensaje de éxito
    } elseif (isset($_POST['eliminar_foro'])) { // si se pidió eliminar un foro
        $foro_id = (int)$_POST['foro_id']; // toma el id del foro a eliminar
        $conn->query("DELETE FROM foro_social WHERE id = $foro_id"); // borra el foro de la base
        $mensaje = "🗑 Foro eliminado."; // prepara mensaje de eliminación
    } elseif (isset($_POST['crear_foro'])) { // si se pidió crear un foro nuevo
        $titulo = $_POST['titulo'] ?? ''; // toma el título enviado o cadena vacía
        $instrucciones = $_POST['instrucciones'] ?? ''; // toma las instrucciones o cadena vacía
        $imagen = ''; // inicializa la variable de imagen vacía

        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === 0) { // si se subió una imagen sin error
            $nombreImg = uniqid() . '_' . $_FILES['imagen']['name']; // crea un nombre único para la imagen

// Ruta física para guardar el archivo desde PHP/Docente/
$ruta = '../../Recursos/foros/' . $nombreImg; // ruta en el servidor donde se guardará la imagen

// Ruta que se guarda en la base de datos (accesible desde navegador)
$guardarEnBD = 'Recursos/foros/' . $nombreImg; // ruta relativa que se almacenará en la BD

// Crear carpeta si no existe
if (!file_exists('../../Recursos/foros')) { // si la carpeta no existe aún
    mkdir('../../Recursos/foros', 0777, true); // crear la carpeta con permisos
}

move_uploaded_file($_FILES['imagen']['tmp_name'], $ruta); // mueve el archivo subido a la ruta final
$imagen = $guardarEnBD; // guarda la ruta relativa para la base de datos

        }

        $stmt = $conn->prepare("INSERT INTO foro_social (id_docente, titulo, instrucciones, imagen) VALUES (?, ?, ?, ?)"); // prepara la inserción del foro
        $stmt->bind_param("isss", $id_docente, $titulo, $instrucciones, $imagen); // liga los valores a la consulta
        $stmt->execute(); // ejecuta la inserción en la base
        $mensaje = "📌 Foro creado."; // prepara mensaje de creación
    }
}

// Buscar foros del docente
$buscar = $_GET['buscar'] ?? ''; // toma el texto de búsqueda desde la URL o cadena vacía
$sql = "SELECT * FROM foro_social WHERE id_docente = ? AND titulo LIKE ?"; // consulta para buscar foros por título del docente
$stmt = $conn->prepare($sql); // prepara la consulta
$like = "%$buscar%"; // agrega comodines para buscar dentro del título
$stmt->bind_param("is", $id_docente, $like); // liga el id del docente y el texto de búsqueda
$stmt->execute(); // ejecuta la búsqueda
$foros = $stmt->get_result(); // guarda el resultado de la búsqueda
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"> <!-- define la codificación de caracteres -->
  <title>Foro Social - Minerva</title> <!-- texto que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- carga estilos Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- carga iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- carga Bootstrap Icons -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->
 <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- carga tu hoja de estilos personalizada -->
  <style>
  
    .titulo { /* estilo del bloque de título principal */
      background: linear-gradient(to right, #FF88B7,rgb(223, 67, 200)); /* color en degradado */
      color: white; /* color del texto */
      padding: 1.5rem; /* espacio interno */
      border-radius: 20px; /* esquinas redondeadas */
      margin: 2rem 2rem 1.5rem; /* separaciones externas */
      text-align: center; /* centra el texto */
      font-weight: 600; /* hace el texto un poco más grueso */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra suave alrededor */
    }
    .navbar { /* estilo para la barra de búsqueda */
      background-color: #f8f9fa; /* fondo claro */
      border-radius: 10px; /* esquinas redondeadas */
      box-shadow: 0 4px 10px rgba(0,0,0,0.05); /* sombra muy leve */
    }
    .form-nuevo { /* estilo del formulario de nuevo foro cuando está oculto */
      display: none; /* oculto por defecto */
      margin: 1rem 2rem; /* margen alrededor */
      padding: 2rem; /* espacio interno */
      background: white; /* fondo blanco */
      border-radius: 20px; /* esquinas redondeadas */
      box-shadow: 0 4px 12px rgba(0,0,0,0.05); /* sombra leve */
    }
    .btn-success { /* ajustar color del botón crear */
      background-color: #5f67f5; /* color morado-azul */
      border: none; /* quitar borde por defecto */
    }
    .btn-success:hover { /* estado al pasar el ratón */
      background-color: #3e47d8; /* color un poco más oscuro */
    }
    .btn-toggle { /* pequeña clase para botones toggle */
      margin-right: 2rem; /* separación a la derecha */
    }
    .card-foro { /* estilo de cada tarjeta de foro */
      margin: 0 2rem 1.5rem; /* espacio alrededor */
      padding: 1.5rem; /* espacio interno */
      background: white; /* fondo blanco */
      border-radius: 20px; /* esquinas redondeadas */
      box-shadow: 0 6px 15px rgba(0,0,0,0.05); /* sombra suave */
      position: relative; /* para colocar botones encima */
    }
    .img-mini { /* imagen pequeña dentro del foro */
      max-width: 200px; /* ancho máximo */
      margin-top: 1rem; /* espacio arriba */
      border-radius: 12px; /* esquinas redondeadas */
      border: 2px solid #ddd; /* borde claro */
    }
    .acciones { /* zona de iconos en la esquina de la tarjeta */
      position: absolute; /* colocarlo sobre la tarjeta */
      top: 1rem; /* separación superior */
      right: 1rem; /* separación derecha */
    }
    .acciones i { /* estilo de los iconos de acciones */
      font-size: 1.2rem; /* tamaño */
      margin-left: 10px; /* separación entre iconos */
      cursor: pointer; /* cursor mano al pasar */
      color: #555; /* color gris */
    }
    .acciones i:hover { /* al pasar el ratón */
      color: #000; /* color negro al pasar */
    }
        /* Botones de acción con animación */
.btn-icono-ver,
.btn-icono-editar,
.btn-icono-eliminar { /* clases compartidas para botones */
  color: white; /* texto blanco */
  border: none; /* sin borde */
  border-radius: 8px; /* esquinas redondeadas */
  padding: 8px 14px; /* espacio interno */
  font-weight: 500; /* peso de la letra */
  text-decoration: none; /* quitar subrayado */
  transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.3s ease; /* animación suave */
  display: inline-block; /* comportarse como botón en línea */
}

.btn-icono-ver { /* color del botón ver */
  background-color: #34495e; /* color gris oscuro-azulado */
}
.btn-icono-editar { /* color del botón editar */
  background-color: #16a085; /* color verde */
}
.btn-icono-eliminar { /* color del botón eliminar */
  background-color: #555; /* color gris */
}

.btn-icono-ver:hover,
.btn-icono-editar:hover,
.btn-icono-eliminar:hover { /* efecto al pasar el ratón para todos */
  transform: scale(1.05); /* agrandar un poco */
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15); /* sombra más visible */
}

/* Colores al hacer hover */
.btn-icono-ver:hover { /* color cuando pasa el ratón sobre ver */
  background-color: #2c3e50;
}
.btn-icono-editar:hover { /* color cuando pasa el ratón sobre editar */
  background-color: #138d75;
}
.btn-icono-eliminar:hover { /* color cuando pasa el ratón sobre eliminar */
  background-color: #333;
}
  </style>
  </head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar"> <!-- botón móvil para menú -->
  <i class="bi bi-list"></i> <!-- icono de lista dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral para móvil -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del panel -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar -->
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace al inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace a módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor principal fluido -->
  <div class="row flex-nowrap"> <!-- fila que evita que las columnas se rompan -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral para pantallas grandes -->
      <h4 class="text-center text-white">DOCENTE</h4> <!-- rótulo del menú lateral -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace foro -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace configuración -->
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con espacio interno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- muestra el logo -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- zona con iconos y foto -->
          <a href="mensajes.php" class="position-relative text-dark"> <!-- enlace a mensajes -->
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono de correo -->
          </a>
          <a href="Configuracion_docente.php"> <!-- enlace a configuración -->
         <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>

    <div class="container mt-4"> <!-- contenedor principal dentro del contenido -->
      <h1 class="titulo">Gestión de Foro</h1> <!-- título grande de la sección -->
      <?php if ($mensaje): ?> <!-- si hay un mensaje preparado -->
        <div class="alert alert-info text-center"> <?= $mensaje ?> </div> <!-- mostrar mensaje en alerta -->
      <?php endif; ?>
       <nav class="navbar mb-4 p-3"> <!-- barra que contiene la búsqueda -->
        <form class="d-flex w-100" role="search" method="GET" action=""> <!-- formulario de búsqueda -->
        <input type="text" name="buscar" class="form-control me-2" placeholder="🔍 Buscar foro..." value="<?= htmlspecialchars($buscar) ?>"> <!-- campo de texto para buscar -->
        <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button> <!-- botón para enviar la búsqueda -->
      </form>
 </nav>

      <div class="text-end mb-3"> <!-- zona alineada a la derecha para botones -->
        <button class="btn btn-success" onclick="toggleFormulario()"><i class="fas fa-plus-circle"></i> Crear nuevo Foro</button> <!-- botón que muestra el formulario para nuevo foro -->
      </div>

      <form method="POST" enctype="multipart/form-data" class="border p-3 rounded mb-4" style="display:none" id="form-nuevo"> <!-- formulario oculto para crear foro -->
        <input type="hidden" name="crear_foro" value="1"> <!-- campo oculto que indica acción crear foro -->
        <input type="text" name="titulo" class="form-control mb-2" placeholder="Título del foro" required> <!-- campo título -->
        <textarea name="instrucciones" class="form-control mb-2" placeholder="Descripción o instrucciones" required></textarea> <!-- campo instrucciones -->
        <input type="file" name="imagen" class="form-control mb-2"> <!-- campo para subir imagen -->
        <button type="submit" class="btn btn-primary">📌 Publicar</button> <!-- botón para publicar el foro -->
      </form>

      <?php while ($foro = $foros->fetch_assoc()): ?> <!-- recorre cada foro obtenido de la base -->
        <div class="border rounded p-3 mb-3"> <!-- tarjeta simple por cada foro -->
          <h5 class="text-dark">📄 <?= htmlspecialchars($foro['titulo']) ?></h5> <!-- muestra el título del foro -->
          <p><?= nl2br(htmlspecialchars($foro['instrucciones'])) ?></p> <!-- muestra las instrucciones respetando saltos de línea -->
          <?php if ($foro['imagen']): ?><img src="../../<?= $foro['imagen'] ?>" class="img-fluid rounded" style="max-width: 200px;"> <!-- si hay imagen, mostrarla -->
 <?php endif; ?>
          <small class="text-muted">📅 <?= date('d/m/Y H:i', strtotime($foro['fecha'])) ?></small> <!-- muestra la fecha del foro -->

          <form method="POST" class="mt-3"> <!-- formulario para editar o eliminar este foro -->
            <input type="hidden" name="foro_id" value="<?= $foro['id'] ?>"> <!-- id del foro para las acciones -->
            <input type="text" name="titulo" class="form-control mb-1" value="<?= htmlspecialchars($foro['titulo']) ?>" required> <!-- campo para editar título -->
            <textarea name="instrucciones" class="form-control mb-1" required><?= htmlspecialchars($foro['instrucciones']) ?></textarea> <!-- campo para editar instrucciones -->

            <button class="btn btn-icono-editar" name="editar_foro">✏️ Editar</button> <!-- botón para guardar edición -->
            <button class="btn btn-icono-eliminar" name="eliminar_foro" onclick="return confirm('¿Eliminar este foro?')">🗑 Eliminar</button> <!-- botón para eliminar con confirmación -->
            <a href="ver_respuestas.php?id=<?= $foro['id'] ?>" class="btn btn-icono-ver">💬 Ver respuestas</a> <!-- enlace para ver respuestas al foro -->
          </form>
        </div>
      <?php endwhile; ?> <!-- fin del bucle que muestra los foros -->

    </div>

<footer class="text-center mt-5"> <!-- pie de página -->
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a>
      </footer>
  </div>
</div>
<script>
function toggleFormulario() { // función que muestra u oculta el formulario de nuevo foro
  const form = document.getElementById('form-nuevo'); // busca el formulario por su id
  form.style.display = form.style.display === 'block' ? 'none' : 'block'; // cambiar entre visible y oculto
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- carga los scripts de Bootstrap -->
</body>
</html>

