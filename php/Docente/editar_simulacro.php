<?php
if (session_status() === PHP_SESSION_NONE) { // si no hay una sesión activa
    session_start(); // inicia la sesión para poder usar datos guardados del usuario
}
include '../conectar.php'; // trae la conexión a la base de datos para poder consultar/guardar info
include '../auth.php'; // revisa si el usuario está autorizado a ver esta página
// Mostrar errores por si acaso
ini_set('display_errors', 1); // permite ver errores en pantalla (útil al desarrollar)
ini_set('display_startup_errors', 1); // muestra errores que ocurren al arrancar PHP
error_reporting(E_ALL); // pide que se muestren todos los errores

// Usuario por defecto

$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión, o 0 si no existe
$usuario = [ // valores por defecto para evitar avisos si no se encuentra info
    'nombre' => 'Usuario',
    'apellido' => '',
    'tipo_usuario' => '',
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta por defecto de la foto de perfil
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un usuario logueado
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql); // prepara la consulta para traer los datos del usuario
    $stmt->bind_param("i", $id_usuario); // pone el id en la consulta
    $stmt->execute(); // ejecuta la consulta
    $res = $stmt->get_result(); // obtiene el resultado
    if ($res->num_rows > 0) { // si encontró datos
        $usuario = $res->fetch_assoc(); // guarda los datos en $usuario
        if (empty($usuario['foto'])) { // si no hay foto en la base de datos
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada
}

if (!isset($_GET['id'])) { // si no llegó el id del simulacro por URL
    header("Location: gestion_simulacros_docente.php"); // vuelve a la lista de simulacros
    exit; // detiene la ejecución
}

$id = (int)$_GET['id']; // toma el id del simulacro y lo asegura como número
$mensaje = ''; // variable para mensajes que se mostrarán al usuario

$simulacro = $conn->query("SELECT * FROM simulacros WHERE id = $id")->fetch_assoc(); // trae los datos del simulacro
if (!$simulacro) { // si no existe ese simulacro
    echo "Simulacro no encontrado."; // muestra mensaje
    exit; // detiene la ejecución
}

$preguntas = $conn->query("SELECT ps.*, c.nombre as competencia FROM preguntas_simulacro ps JOIN competencias c ON ps.competencias_id = id_competencia WHERE ps.id_simulacro = $id"); // trae las preguntas del simulacro y su competencia

// Procesar edición o adición
if ($_SERVER["REQUEST_METHOD"] == "POST") { // si se envió el formulario
    if (isset($_POST['editar_pregunta'])) { // si se pidió editar una pregunta
        $pid = (int)$_POST['pregunta_id']; // id de la pregunta a editar
        $enunciado = $conn->real_escape_string($_POST['enunciado']); // toma el texto del enunciado (limpia caracteres problemáticos)
        $op1 = $conn->real_escape_string($_POST['opcion_correcta']); // toma opción correcta
        $op2 = $conn->real_escape_string($_POST['opcion_incorrecta']); // toma opción incorrecta
        $op3 = $conn->real_escape_string($_POST['opcion_lleva_error']); // toma opción que confunde
        $op4 = $conn->real_escape_string($_POST['opcion_error_comun']); // toma opción con error común
        $competencia_id = (int)$_POST['competencias_id']; // id de la competencia seleccionada

        $conn->query("UPDATE preguntas_simulacro SET enunciado='$enunciado', opcion_correcta='$op1', opcion_incorrecta='$op2', opcion_lleva_error='$op3', opcion_error_comun='$op4', competencias_id=$competencia_id WHERE id=$pid"); // actualiza la pregunta en la BD
        $mensaje = "✅ Pregunta actualizada."; // mensaje para mostrar
    } elseif (isset($_POST['agregar_pregunta'])) { // si se pidió agregar una nueva pregunta
        $enunciado = $conn->real_escape_string($_POST['enunciado']); // toma el enunciado nuevo
        $op1 = $conn->real_escape_string($_POST['opcion_correcta']); // opción correcta
        $op2 = $conn->real_escape_string($_POST['opcion_incorrecta']); // opción incorrecta
        $op3 = $conn->real_escape_string($_POST['opcion_lleva_error']); // opción que confunde
        $op4 = $conn->real_escape_string($_POST['opcion_error_comun']); // opción de error común
        $competencia_id = (int)$_POST['competencias_id']; // competencia elegida

        $conn->query("INSERT INTO preguntas_simulacro (id_simulacro, enunciado, opcion_correcta, opcion_incorrecta, opcion_lleva_error, opcion_error_comun, competencias_id) VALUES ($id, '$enunciado', '$op1', '$op2', '$op3', '$op4', $competencia_id)"); // inserta la nueva pregunta en la BD
        $mensaje = "✅ Nueva pregunta agregada."; // mensaje para mostrar
    } elseif (isset($_POST['guardar_edicion'])) { // si se guardaron cambios del simulacro (ej. título)
        $nombre = $conn->real_escape_string($_POST['nombre']); // nuevo nombre del simulacro
        $conn->query("UPDATE simulacros SET nombre = '$nombre' WHERE id = $id"); // actualiza el nombre en la BD
        $mensaje = "✅ Simulacro actualizado."; // mensaje para mostrar
        header("Location: gestion_simulacros_docente.php"); // vuelve a la lista de simulacros
        exit; // detiene la ejecución
    }

    // Recalcular preguntas y tiempo
    $total_preguntas = $conn->query("SELECT COUNT(*) as total FROM preguntas_simulacro WHERE id_simulacro = $id")->fetch_assoc()['total']; // cuenta cuántas preguntas hay ahora
    $tiempo_total = $total_preguntas * 2; // regla: 2 minutos por pregunta
    $conn->query("UPDATE simulacros SET numero_preguntas = $total_preguntas, tiempo = $tiempo_total WHERE id = $id"); // guarda cantidad y tiempo en la BD

    header("Location: editar_simulacro.php?id=$id"); // recarga la página para actualizar la lista
    exit; // detiene la ejecución
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"> <!-- define la codificación de la página -->
  <title>Editar Simulacro</title> <!-- título que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- trae estilos de Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- trae iconos -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- más iconos -->
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon -->
 <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos del proyecto -->
  <style>
    body {
         background: linear-gradient(to right, #6EE7B7,rgb(27, 169, 124)); /* fondo degradado agradable */
    }
    .container {
      max-width: 800px; /* ancho máximo del contenido central */
      margin: 3rem auto; /* separa y centra el contenedor */
      background-color: #fff; /* fondo blanco dentro del recuadro */
      border-radius: 15px; /* esquinas redondeadas */
      padding: 2rem; /* espacio interno */
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.1); /* sombra para destacar */
    }
    .form-label {
      font-weight: bold; /* hace las etiquetas un poco más marcadas */
    }
    .btn-primary {
      background-color: #16a085; /* color principal de botones */
      border: none; /* quita el borde */
    }
    .btn-primary:hover {
      background-color: #138d75; /* color al pasar el cursor */
    }
    .pregunta-box {
      margin-top: 2rem; /* separación arriba de cada pregunta */
      padding: 1rem; /* espacio dentro de la caja de pregunta */
      background-color: #f8f9fa; /* fondo claro para cada pregunta */
      border-radius: 10px; /* esquinas redondeadas */
      border: 1px solid #dee2e6; /* borde sutil */
    }
  </style>
</head>
<body>

<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i>  <!-- icono que muestra una lista -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del menú lateral -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el menú -->
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a>
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a>
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a>
  </div>
</div>

<div class="container-fluid">
  <div class="row flex-nowrap">
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">DOCENTE</h4>
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a>
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a>
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4">
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3">
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono de mensajes -->
          </a>
          <a href="Configuracion_docente.php">
         <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del docente -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del docente -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>

   <div class="container"> <!-- contenedor central donde aparece el formulario y las preguntas -->
  <h2 class="mb-4 text-center text-success">✏️ Editar Simulacro</h2> <!-- título de la página -->

  <?php if ($mensaje): ?> <!-- si hay un mensaje para mostrar -->
    <div class="alert alert-info text-center"><?php echo $mensaje; ?></div> <!-- lo muestra en una caja -->
  <?php endif; ?>

  <form method="POST"> <!-- formulario para guardar cambios del simulacro -->
    <div class="mb-3">
      <label for="nombre" class="form-label">Título del simulacro:</label> <!-- etiqueta -->
      <input type="text" name="nombre" id="nombre" class="form-control" value="<?php echo htmlspecialchars($simulacro['nombre']); ?>" required> <!-- campo con el nombre actual -->
    </div>
    <div class="d-flex justify-content-between mt-3">
      <button class="btn btn-success" type="button" onclick="toggleAgregarForm()">➕ Agregar pregunta</button> <!-- botón que muestra el formulario para añadir pregunta -->
      <button class="btn btn-primary" type="submit" name="guardar_edicion">Guardar edición</button> <!-- botón para guardar cambios del simulacro -->
    </div>
  </form>

  <form method="POST" id="agregar-pregunta-form" style="display:none" class="mt-4 border rounded p-3"> <!-- formulario oculto para crear nueva pregunta -->
    <input type="hidden" name="agregar_pregunta" value="1"> <!-- indicador para el servidor -->
    <input type="text" name="enunciado" class="form-control mb-2" placeholder="Enunciado" required> <!-- campo enunciado -->
    <input type="text" name="opcion_correcta" class="form-control mb-2" placeholder="Opción correcta" required> <!-- opción correcta -->
    <input type="text" name="opcion_incorrecta" class="form-control mb-2" placeholder="Opción incorrecta" required> <!-- opción incorrecta -->
    <input type="text" name="opcion_lleva_error" class="form-control mb-2" placeholder="Opción que lleva al error" required> <!-- opción confusa -->
    <input type="text" name="opcion_error_comun" class="form-control mb-2" placeholder="Opción de error común" required> <!-- opción de error común -->
    <select name="competencias_id" class="form-control mb-2" required> <!-- lista de competencias para elegir -->
      <option value="">Seleccione una competencia</option>
      <?php $comps = $conn->query("SELECT * FROM competencias"); while($c = $comps->fetch_assoc()): ?> <!-- trae competencias y las muestra como opciones -->
        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nombre']) ?></option>
      <?php endwhile; ?>
    </select>
    <button type="submit" class="btn btn-primary">Guardar pregunta</button> <!-- guarda la nueva pregunta -->
  </form>

  <?php while($p = $preguntas->fetch_assoc()): ?> <!-- recorre todas las preguntas del simulacro -->
    <div class="pregunta-box mt-4 p-3 border rounded">
      <strong>Enunciado:</strong> <?= htmlspecialchars($p['enunciado']) ?><br> <!-- muestra el enunciado -->
      ✅ <?= htmlspecialchars($p['opcion_correcta']) ?><br> <!-- muestra la opción correcta -->
      ❌ <?= htmlspecialchars($p['opcion_incorrecta']) ?><br> <!-- muestra la opción incorrecta -->
      ⚠️ <?= htmlspecialchars($p['opcion_lleva_error']) ?><br> <!-- muestra la opción que confunde -->
      🔁 <?= htmlspecialchars($p['opcion_error_comun']) ?><br> <!-- muestra la opción de error común -->
      📌 <strong>Competencia:</strong> <?= htmlspecialchars($p['competencia']) ?><br> <!-- muestra la competencia asociada -->

      <div class="mt-2">
        <button class="btn btn-sm btn-warning" onclick="toggleEditarForm(<?= $p['id'] ?>)">✏️ Editar</button> <!-- botón para mostrar el formulario de edición de esta pregunta -->
        <a href="eliminar_pregunta_sim.php?id=<?= $p['id'] ?>&sim=<?= $id ?>" class="btn btn-sm btn-danger">🗑 Eliminar</a> <!-- enlace para borrar la pregunta -->
      </div>

      <form method="POST" class="mt-2" id="editar-form-<?= $p['id'] ?>" style="display:none"> <!-- formulario oculto para editar esta pregunta -->
        <input type="hidden" name="editar_pregunta" value="1"> <!-- indicador para el servidor -->
        <input type="hidden" name="pregunta_id" value="<?= $p['id'] ?>"> <!-- id de la pregunta -->
        <input type="text" name="enunciado" class="form-control mb-2" value="<?= htmlspecialchars($p['enunciado']) ?>" required> <!-- enunciado editable -->
        <input type="text" name="opcion_correcta" class="form-control mb-2" value="<?= htmlspecialchars($p['opcion_correcta']) ?>" required> <!-- opción correcta editable -->
        <input type="text" name="opcion_incorrecta" class="form-control mb-2" value="<?= htmlspecialchars($p['opcion_incorrecta']) ?>" required> <!-- opción incorrecta editable -->
        <input type="text" name="opcion_lleva_error" class="form-control mb-2" value="<?= htmlspecialchars($p['opcion_lleva_error']) ?>" required> <!-- opción confusa editable -->
        <input type="text" name="opcion_error_comun" class="form-control mb-2" value="<?= htmlspecialchars($p['opcion_error_comun']) ?>" required> <!-- opción de error común editable -->
        <select name="competencias_id" class="form-control mb-2"> <!-- lista de competencias para editar -->
          <?php $comps = $conn->query("SELECT * FROM competencias"); while($c = $comps->fetch_assoc()): ?> <!-- trae competencias otra vez -->
            <option value="<?= $c['id_competencia'] ?>" <?= ($p['competencias_id'] == $c['id_competencia']) ? 'selected' : '' ?>><?= htmlspecialchars($c['nombre']) ?></option> <!-- marca la seleccionada -->
          <?php endwhile; ?>
        </select>
        <button type="submit" class="btn btn-primary">Guardar cambios</button> <!-- guarda los cambios de la pregunta -->
      </form>
    </div>
  <?php endwhile; ?> <!-- fin del bucle de preguntas -->
</div>
<footer class="text-center mt-5">
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a>
      </footer>
<script>
function toggleEditarForm(id) { // muestra/oculta el formulario de editar para una pregunta
    const form = document.getElementById('editar-form-' + id); // busca el formulario por id
    form.style.display = (form.style.display === 'none') ? 'block' : 'none'; // alterna su visibilidad
}
function toggleAgregarForm() { // muestra/oculta el formulario para agregar pregunta
    const form = document.getElementById('agregar-pregunta-form'); // busca el formulario de agregar
    form.style.display = (form.style.display === 'none') ? 'block' : 'none'; // alterna su visibilidad
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- scripts de Bootstrap para interacciones -->
</body>
</html>