<?php
if (session_status() === PHP_SESSION_NONE) { // si no hay sesión activa
    session_start(); // iniciar sesión para usar datos guardados del usuario
}
include '../conectar.php'; // traer la conexión a la base de datos ($conn)
include '../auth.php'; // verificar que el usuario esté autorizado
// Mostrar errores por si acaso
ini_set('display_errors', 1); // permitir ver errores en pantalla (útil mientras se desarrolla)
ini_set('display_startup_errors', 1); // mostrar errores que ocurren al iniciar PHP
error_reporting(E_ALL); // pedir que se muestren todos los tipos de error

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // tomar id del usuario desde la sesión, o 0 si no existe
$usuario = [ // datos por defecto para evitar avisos si no hay info
    'nombre' => 'Usuario',
    'apellido' => '',
    'tipo_usuario' => '',
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta por defecto de la foto
];

// Cargar datos del usuario
if ($id_usuario) { // si tenemos id del usuario
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // consulta para traer datos del usuario
    $stmt = $conn->prepare($sql); // preparar la consulta (más segura)
    $stmt->bind_param("i", $id_usuario); // poner el id dentro de la consulta
    $stmt->execute(); // ejecutar la consulta
    $res = $stmt->get_result(); // obtener el resultado
    if ($res->num_rows > 0) { // si se encontró el usuario
        $usuario = $res->fetch_assoc(); // guardar los datos en $usuario
        if (empty($usuario['foto'])) {
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usar foto por defecto si no hay
        }
    }
    $stmt->close(); // liberar recursos de la consulta
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') { // si el formulario se envió con POST
  $tabla = $_POST['tabla']; // saber si editamos 'modulos' o 'preguntas'
  $id = intval($_POST['id']); // id del registro que vamos a editar, asegurado como número

  if ($tabla === 'modulos') { // si editamos un módulo
    $titulo = $_POST['titulo']; // nuevo título
    $descripcion = $_POST['descripcion']; // nueva descripción
    $nivel = $_POST['nivel']; // nuevo nivel

    if (!empty($_FILES['archivo']['name'])) { // si se subió un archivo
      $archivo = time() . '_' . basename($_FILES['archivo']['name']); // crear nombre único para el archivo
      move_uploaded_file($_FILES['archivo']['tmp_name'], "../../Recursos/Módulos/" . $archivo); // mover archivo al servidor
      $sql = "UPDATE modulos SET titulo=?, descripcion=?, nivel=?, archivo=? WHERE id=?"; // consulta con archivo
      $stmt = $conn->prepare($sql); // preparar consulta
      $stmt->bind_param("ssisi", $titulo, $descripcion, $nivel, $archivo, $id); // enlazar valores para la consulta
    } else { // si no se subió archivo
      $sql = "UPDATE modulos SET titulo=?, descripcion=?, nivel=? WHERE id=?"; // consulta sin archivo
      $stmt = $conn->prepare($sql); // preparar consulta
      $stmt->bind_param("ssii", $titulo, $descripcion, $nivel, $id); // enlazar valores
    }

  } elseif ($tabla === 'preguntas') { // si editamos una pregunta
    $enunciado = $_POST['enunciado']; // texto de la pregunta
    $opcion_correcta = $_POST['opcion_correcta']; // respuesta correcta
    $opcion_incorrecta = $_POST['opcion_incorrecta']; // respuesta incorrecta
    $opcion_lleva_error = $_POST['opcion_lleva_error']; // opción que induce a error
    $opcion_error_comun = $_POST['opcion_error_comun']; // opción con error común
    $clave = $_POST['clave']; // pista o clave
    $retroalimentacion = $_POST['retroalimentacion'] ?? ''; // texto de retroalimentación (puede venir vacío)
    $competencia = $_POST['competencia']; // competencia asociada

    if (!empty($_FILES['archivo']['name'])) { // si hay archivo adjunto
      $archivo = time() . '_' . basename($_FILES['archivo']['name']); // nombre único
      move_uploaded_file($_FILES['archivo']['tmp_name'], "../../Recursos/Módulos/" . $archivo); // guardar archivo
      $sql = "UPDATE preguntas SET enunciado=?, opcion_correcta=?, opcion_incorrecta=?, opcion_lleva_error=?, opcion_error_comun=?, clave=?, competencia=?, archivo=?, retroalimentacion=? WHERE id=?"; // consulta con archivo
      $stmt = $conn->prepare($sql); // preparar consulta
      $stmt->bind_param("sssssssssi", $enunciado, $opcion_correcta, $opcion_incorrecta, $opcion_lleva_error, $opcion_error_comun, $clave, $competencia, $archivo, $retroalimentacion, $id); // enlazar valores
    } else { // sin archivo
      $sql = "UPDATE preguntas SET enunciado=?, opcion_correcta=?, opcion_incorrecta=?, opcion_lleva_error=?, opcion_error_comun=?, clave=?, competencia=?, retroalimentacion=? WHERE id=?"; // consulta sin archivo
      $stmt = $conn->prepare($sql); // preparar consulta
      $stmt->bind_param("ssssssssi", $enunciado, $opcion_correcta, $opcion_incorrecta, $opcion_lleva_error, $opcion_error_comun, $clave, $competencia, $retroalimentacion, $id); // enlazar valores
    }
  } else {
    die("❌ Tabla no válida."); // si llega otro valor, detener con mensaje
  }

  if ($stmt->execute()) { // intentar ejecutar la actualización
    header("Location: gestion_modulos_docente.php?edicion=ok"); // si todo va bien, volver a la lista con indicador
    exit; // terminar script
  } else {
    echo "❌ Error al guardar: " . $conn->error; // mostrar error si falla
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') { // si la petición es GET (abrir el formulario)
  $tabla = $_GET['tabla']; // obtener qué tabla editar
  $id = intval($_GET['id']); // obtener id del registro

  if ($tabla === 'modulos') { // preparar consulta según tabla
    $sql = "SELECT titulo, descripcion, nivel, archivo FROM modulos WHERE id = ?";
  } elseif ($tabla === 'preguntas') {
    $sql = "SELECT enunciado, opcion_correcta, opcion_incorrecta, opcion_lleva_error, opcion_error_comun, clave, competencia, archivo, retroalimentacion FROM preguntas WHERE id = ?";
  } else {
    die("❌ Tabla no válida."); // si no es modulos ni preguntas, salir
  }

  $stmt = $conn->prepare($sql); // preparar consulta para traer datos del registro
  $stmt->bind_param("i", $id); // enlazar id
  $stmt->execute(); // ejecutar consulta
  $resultado = $stmt->get_result(); // obtener resultado

  if ($resultado->num_rows === 0) { // si no se encontró nada
    die("❌ No se encontró el registro."); // mostrar mensaje y terminar
  }

  $registro = $resultado->fetch_assoc(); // guardar datos del registro para mostrarlos en el formulario
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"> <!-- definir caracteres -->
  <title>Editar <?php echo ucfirst($tabla); ?></title> <!-- título de la pestaña con el tipo que se edita -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- estilos Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- iconos FontAwesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- iconos Bootstrap -->
      <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon -->
 <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia -->
  <style>
    body {
      background: linear-gradient(to right, #3498db,rgb(11, 41, 212)); /* fondo degradado */
      font-family: 'Poppins', sans-serif; /* tipo de letra */
    }
    .form-container {
      background: #ffffff; /* fondo blanco del formulario */
      border-radius: 20px; /* esquinas redondeadas */
      box-shadow: 0 8px 24px rgba(0,0,0,0.1); /* sombra alrededor */
      max-width: 800px; /* ancho máximo */
      margin: 4rem auto; /* centrar vertical/horizontal con margen */
      padding: 2.5rem 3rem; /* espacio interno */
    }
    h1 {
      text-align: center; /* centrar título */
      margin-bottom: 2rem; /* espacio abajo */
      color: #2c3e50; /* color del texto */
    }
    label {
      font-weight: 500; /* poner etiquetas un poco más marcadas */
      color: #34495e; /* color de las etiquetas */
    }
    .btn-primary {
      background-color: #3498db; /* color principal del botón */
      border: none; /* quitar borde */
      transition: background-color 0.3s; /* suave cambio de color al pasar el ratón */
    }
    .btn-primary:hover {
      background-color: #2980b9; /* color al pasar el ratón */
    }
    .form-control, .form-select {
      border-radius: 10px; /* redondear campos del formulario */
    }
    .form-label {
      margin-top: 1rem; /* espacio arriba de etiquetas */
    }
    a {
      color: #2c3e50; /* color por defecto para enlaces */
    }
  </style>
</head>
<body>

<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i>  <!-- icono de lista dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del menú -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar -->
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
      <h4 class="text-center text-white">DOCENTE</h4> <!-- etiqueta fija en la barra lateral -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a>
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
           <i class="bi bi-envelope-fill  fs-3"></i>

          </a>
          <a href="Configuracion_docente.php">
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- foto del docente -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- mostrar nombre del docente -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- botón para cerrar sesión -->
        </div>
      </header>
      <!--Volver-->
 <div>
  <a href="gestion_modulos_docente.php" class="btn-circle mt-3">
    <i class="bi bi-arrow-left"></i> <!-- icono para volver atrás -->
  </a>
  </div>
<div class="form-container">
  <h1>Editar <?php echo ucfirst($tabla); ?></h1> <!-- título que muestra qué se está editando -->
  <form action="" method="post" enctype="multipart/form-data"> <!-- formulario para enviar cambios -->

    <input type="hidden" name="tabla" value="<?php echo htmlspecialchars($tabla); ?>"> <!-- decir qué tabla editar -->
    <input type="hidden" name="id" value="<?php echo $id; ?>"> <!-- id del registro -->

    <?php if ($tabla === 'modulos'): ?> <!-- si editamos un módulo mostrar estos campos -->
      <label class="form-label" for="titulo">Título</label>
      <input type="text" class="form-control" id="titulo" name="titulo" value="<?php echo htmlspecialchars($registro['titulo']); ?>" required>

      <label class="form-label" for="descripcion">Descripción</label>
      <textarea class="form-control" id="descripcion" name="descripcion" rows="3" required><?php echo htmlspecialchars($registro['descripcion']); ?></textarea>

      <label class="form-label" for="nivel">Nivel</label>
      <select class="form-select" id="nivel" name="nivel">
        <option value="1" <?php if($registro['nivel']==1) echo 'selected'; ?>>Nivel 1</option>
        <option value="2" <?php if($registro['nivel']==2) echo 'selected'; ?>>Nivel 2</option>
        <option value="3" <?php if($registro['nivel']==3) echo 'selected'; ?>>Nivel 3</option>
        <option value="4" <?php if($registro['nivel']==4) echo 'selected'; ?>>Nivel 4</option>
      </select>

      <label class="form-label" for="archivo">Archivo (opcional)</label>
      <input type="file" class="form-control" id="archivo" name="archivo">
      <?php if ($registro['archivo']): ?> <!-- si ya había un archivo mostrar enlace -->
        <p class="mt-2">Archivo actual: <a href="../../Recursos/Módulos/<?php echo $registro['archivo']; ?>" target="_blank">📎 Ver</a>

      <?php endif; ?>

    <?php elseif ($tabla === 'preguntas'): ?> <!-- si editamos una pregunta mostrar estos campos -->
      <label class="form-label" for="enunciado">Enunciado</label>
      <textarea class="form-control" id="enunciado" name="enunciado" rows="3" required><?php echo htmlspecialchars($registro['enunciado']); ?></textarea>

      <label class="form-label">Opción Correcta</label>
      <input type="text" class="form-control" name="opcion_correcta" value="<?php echo htmlspecialchars($registro['opcion_correcta']); ?>" required>

      <label class="form-label">Opción Incorrecta</label>
      <input type="text" class="form-control" name="opcion_incorrecta" value="<?php echo htmlspecialchars($registro['opcion_incorrecta']); ?>" required>

      <label class="form-label">Opción que lleva al error</label>
      <input type="text" class="form-control" name="opcion_lleva_error" value="<?php echo htmlspecialchars($registro['opcion_lleva_error']); ?>" required>

      <label class="form-label">Opción con error común</label>
      <input type="text" class="form-control" name="opcion_error_comun" value="<?php echo htmlspecialchars($registro['opcion_error_comun']); ?>" required>

      <label class="form-label">Clave o Ayuda</label>
      <textarea class="form-control" name="clave" rows="2"><?php echo htmlspecialchars($registro['clave']); ?></textarea>

      <label class="form-label">Retroalimentación</label>
      <textarea class="form-control" name="retroalimentacion" rows="3"><?php echo htmlspecialchars($registro['retroalimentacion'] ?? ''); ?></textarea>

      <label class="form-label">Competencia</label>
      <select name="competencia" class="form-select" required>
        <option value="identificar" <?php if($registro['competencia']=='identificar') echo 'selected'; ?>>Identificar</option>
        <option value="comprender" <?php if($registro['competencia']=='comprender') echo 'selected'; ?>>Comprender</option>
        <option value="reflexionar" <?php if($registro['competencia']=='reflexionar') echo 'selected'; ?>>Reflexionar</option>
      </select>

      <label class="form-label" for="archivo">Archivo (opcional)</label>
      <input type="file" class="form-control" id="archivo" name="archivo">
      <?php if ($registro['archivo']): ?> <!-- mostrar archivo actual si existe -->
        <p class="mt-2">Archivo actual: <a href="../../Recursos/Módulos/<?php echo $registro['archivo']; ?>" target="_blank">📎 Ver</a>
      <?php endif; ?>
    <?php endif; ?>

    <div class="text-center mt-4">
      <button type="submit" class="btn btn-primary px-4 py-2">💾 Guardar cambios</button> <!-- botón para enviar los cambios -->
    </div>
  </form>
</div>
<footer class="text-center mt-5">
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a>
      </footer>
      </main>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- scripts de Bootstrap (para menús y componentes) -->
</html>