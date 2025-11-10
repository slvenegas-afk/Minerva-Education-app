<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si no hay una sesión iniciada
    session_start(); // inicia la sesión para poder usar datos del usuario
}
include '../conectar.php'; // trae el archivo que crea la conexión a la base de datos
include '../auth.php'; // trae el archivo que verifica si el usuario puede ver esta página
// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide que se muestren errores en pantalla mientras desarrollas
ini_set('display_startup_errors', 1); // pide que se muestren errores al arrancar PHP
error_reporting(E_ALL); // muestra todos los errores para ayudar a depurar

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión o usa 0 si no hay
$usuario = [ // prepara un arreglo con datos por defecto del usuario
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '', // apellido por defecto
    'tipo_usuario' => '', // tipo de usuario por defecto
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de foto por defecto
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un usuario conectado
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // texto de la consulta para traer sus datos
    $stmt = $conn->prepare($sql); // prepara la consulta para ejecutarla de forma segura
    $stmt->bind_param("i", $id_usuario); // pone el id de la sesión en la consulta
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // recoge lo que devolvió la consulta
    if ($res->num_rows > 0) { // si encontró datos del usuario
        $usuario = $res->fetch_assoc(); // guarda esos datos en la variable $usuario
        if (empty($usuario['foto'])) { // si no hay foto guardada
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada
}

// Eliminar simulacro si se envía el parámetro ?eliminar=id
if (isset($_GET['eliminar'])) { // si la URL trae la orden de borrar
  $id_eliminar = (int) $_GET['eliminar']; // toma ese valor y lo convierte a número

  // Primero elimina las preguntas asociadas
  $conn->query("DELETE FROM preguntas_simulacro WHERE id_simulacro = $id_eliminar"); // borra preguntas del simulacro

  // Luego elimina el simulacro
  $conn->query("DELETE FROM simulacros WHERE id = $id_eliminar"); // borra el propio simulacro

  // Redirige para evitar reenvío del formulario al recargar
  header("Location: gestion_simulacros_docente.php?mensaje=eliminado"); // vuelve a la página con un aviso
  exit; // para que no siga ejecutando el resto del código
}


$buscar = $_GET['buscar'] ?? ''; // toma el texto de búsqueda si el usuario lo puso
$condicion_busqueda = $buscar ? "WHERE nombre LIKE '%$buscar%'" : ''; // arma la parte de búsqueda para la consulta
$sql = "SELECT id, nombre, numero_preguntas, tiempo FROM simulacros $condicion_busqueda ORDER BY id DESC"; // consulta inicial
$result = $conn->query($sql); // ejecuta la consulta y guarda el resultado
// Parámetros de paginación
$por_pagina = 6; // cuántos simulacros mostrar por página
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1; // qué página pide el usuario, por defecto la 1
$offset = ($pagina - 1) * $por_pagina; // calcula desde qué registro empezar

// Obtener total de registros (para calcular páginas)
$total_resultado = $conn->query("SELECT COUNT(*) AS total FROM simulacros $condicion_busqueda"); // cuenta cuántos hay según la búsqueda
$total_filas = $total_resultado->fetch_assoc()['total']; // toma el número total de filas
$total_paginas = ceil($total_filas / $por_pagina); // calcula cuántas páginas hacen falta

// Modificar consulta original para limitar resultados
$sql = "SELECT id, nombre, numero_preguntas, tiempo FROM simulacros $condicion_busqueda ORDER BY id DESC LIMIT $por_pagina OFFSET $offset"; // consulta con límite y desplazamiento
$result = $conn->query($sql); // ejecuta la consulta paginada

?>

<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es"> <!-- establece el idioma de la página -->
<head>
  <meta charset="UTF-8" /> <!-- define la codificación de caracteres -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/> <!-- hace la página adaptable a móviles -->
  <title>Gestión de Simulacros - Minerva Education</title> <!-- título que aparece en la pestaña -->
  <script>
function toggleContenido(btn) { // función que muestra u oculta el contenido detallado de una tarjeta
  const contenedor = btn.nextElementSibling; // toma el elemento siguiente al botón (donde está el contenido)
  contenedor.style.display = contenedor.style.display === "none" ? "block" : "none"; // alterna entre oculto y visible
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- carga scripts de Bootstrap -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- carga estilos de Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- carga iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- carga iconos de Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->
 <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia -->
  <style>
   
   .titulo {
      background: linear-gradient(to right, #6EE7B7,rgb(27, 169, 124)); /* fondo con degradado para el título */
      color: #064E3B; /* color del texto del título */
      padding: 1.5rem; /* espacio interno */
      border-radius: 20px; /* esquinas redondeadas */
      margin: 2rem 2rem 1.5rem; /* espacio alrededor */
      text-align: center; /* centra el texto */
      font-weight: 600; /* hace el texto más grueso */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra suave */
    }
    
   
    .simulacros-list {
      display: grid; /* usa rejilla para ordenar tarjetas */
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); /* columnas que se adaptan al ancho */
      gap: 2rem; /* espacio entre tarjetas */
      padding: 0 2rem; /* espacio lateral */
    }
    .simulacro-card {
      background-color:  #f0f0f0; /* fondo de cada tarjeta */
      padding: 2rem 1.5rem; /* espacio interno */
      border-radius: 18px; /* esquinas redondeadas */
      text-align: center; /* centra el texto dentro de la tarjeta */
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.1); /* sombra alrededor */
      transition: transform 0.3s ease; /* anima al pasar el ratón */
      border-top: 5px ; /* línea superior (puede ser más específico) */
    }
    .simulacro-card:hover {
      transform: translateY(-6px); /* levanta la tarjeta al pasar el ratón */
    }
    .simulacro-card i {
      font-size: 3rem; /* tamaño del icono dentro de la tarjeta */
      margin-bottom: 1rem; /* espacio bajo el icono */
      color: rgb(5, 152, 95); /* color del icono */
    }
    .simulacro-card h3 {
      font-size: 1.5rem; /* tamaño del título dentro de la tarjeta */
      font-weight: 600; /* peso del título */
      color:rgb(48, 61, 59); /* color del texto */
    }
    .simulacro-card p {
      font-size: 1rem; /* tamaño del texto descriptivo */
      color: #636e72; /* color del texto */
      margin-bottom: 1.2rem; /* espacio bajo el texto */
    }
    .simulacro-card a {
    
      color: white; /* color del texto de los enlaces-botón */
      padding: 0.6rem 1.2rem; /* espacio dentro del botón */
      border-radius: 10px; /* esquinas redondeadas */
      text-decoration: none; /* quita subrayado */
      font-weight: 500; /* peso de la letra */
      margin: 0.2rem; /* espacio alrededor */
      transition: background-color 0.3s ease; /* transición suave al cambiar color */
    }
  
    .btn-success {
      background-color: #1abc9c; /* color de los botones de acción positiva */
      border: none; /* quita el borde por defecto */
    }
    .btn-success:hover {
      background-color: #16a085; /* color al pasar el ratón */
    }
    /* Botones de acción con animación */
.btn-icono-ver,
.btn-icono-editar,
.btn-icono-eliminar {
  color: white; /* texto blanco en los botones */
  border: none; /* sin borde */
  border-radius: 8px; /* esquinas redondeadas */
  padding: 8px 14px; /* espacio interno */
  font-weight: 500; /* peso de la letra */
  text-decoration: none; /* sin subrayado */
  transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.3s ease; /* animación suave */
  display: inline-block; /* se comporta como botón en línea */
}

.btn-icono-ver {
  background-color: #34495e; /* color del botón ver */
}
.btn-icono-editar {
  background-color: #16a085; /* color del botón editar */
}
.btn-icono-eliminar {
  background-color: #555; /* color del botón eliminar */
}



/* Colores al hacer hover */
.btn-icono-ver:hover {
  background-color: #2c3e50; /* color cuando hover ver */
}
.btn-icono-editar:hover {
  background-color: #138d75; /* color cuando hover editar */
}
.btn-icono-eliminar:hover {
  background-color: #333; /* color cuando hover eliminar */
}
  .contenido-modulo {
  background-color: #f8f9fa; /* fondo del bloque de contenido */
  border-left: 4px solid #1abc9c; /* barra a la izquierda para destacar */
  padding: 1rem 1.5rem; /* espacio dentro del bloque */
  margin-top: 1rem; /* separación arriba */
  border-radius: 12px; /* esquinas redondeadas */
  font-size: 0.95rem; /* tamaño de letra */
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08); /* sombra suave */
}

.pregunta-box {
  background-color: #fff; /* fondo de cada caja de pregunta */
  padding: 1rem; /* espacio interno */
  margin-bottom: 1rem; /* separación abajo */
  border-radius: 10px; /* esquinas redondeadas */
  border: 1px solid #e0e0e0; /* borde claro */
  box-shadow: 0 1px 6px rgba(0, 0, 0, 0.05); /* sombra ligera */
}

.pregunta-box strong {
  color: #2c3e50; /* color del texto en negrita */
}

.pregunta-box span {
  display: block; /* muestra cada span en su propia línea */
  margin: 3px 0; /* espacio arriba y abajo */
  padding-left: 1rem; /* sangría a la izquierda */
}
   .paginacion {
      margin-top: 2rem; /* espacio arriba de la paginación */
      display: flex; /* usa flex para centrar los enlaces de página */
      justify-content: center; /* centra los enlaces */
      gap: 0.5rem; /* espacio entre botones */
    }

    .paginacion a {
      padding: 8px 12px; /* espacio dentro de cada enlace de página */
      background-color: var(--orange); /* color de fondo (usa variable definida en otro lado) */
      color: white; /* color del texto */
      border-radius: 6px; /* esquinas redondeadas */
      text-decoration: none; /* quita subrayado */
    }

    .paginacion a.activa {
      background-color: #e67e22; /* color distinto para la página actual */
    }
  </style>
</head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar"> <!-- botón visible en móvil para abrir menú -->
  <i class="bi bi-list"></i>  <!-- icono de lista dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral para móvil -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del panel -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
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

<div class="container-fluid"> <!-- contenedor principal que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que no deja que las columnas salgan de línea -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral para pantallas grandes -->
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
    <div class="col py-3 px-4"> <!-- columna principal con espacios arriba/los lados -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- muestra el logo -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- área con iconos y foto -->
          <a href="mensajes.php" class="position-relative text-dark"> <!-- enlace a mensajes -->
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono de mensajes -->
          </a>
          <a href="Configuracion_docente.php"> <!-- enlace a configuración -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario cuidando caracteres -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario con protección -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>

  <div>
      <h1 class="titulo">Gestión de Simulacros</h1> <!-- título principal de la sección -->
      

       <!-- Barra búsqueda -->
      <nav class="navbar mb-4 p-3"> <!-- barra que contiene la búsqueda -->
        <form class="d-flex w-100" role="search" method="GET" action=""> <!-- formulario de búsqueda que usa GET -->
          <input class="form-control me-2" type="search" name="buscar" placeholder="Buscar simulacro por título..." aria-label="Buscar" value="<?php echo htmlspecialchars($buscar); ?>"> <!-- campo para escribir la búsqueda -->
          <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button> <!-- botón para enviar la búsqueda -->
        </form>
      </nav>

  <div class="text-end px-4 mb-4"> <!-- área alineada a la derecha para el botón -->
    <a href="crear_simulacro.php" class="btn btn-success"> <!-- enlace para crear un nuevo simulacro -->
      <i class="fas fa-plus-circle"></i> Crear nuevo simulacro <!-- texto e icono del botón -->
    </a>
  </div>
<div class="simulacros-list"> <!-- contenedor en rejilla para las tarjetas -->
  <?php if ($result->num_rows > 0): ?> <!-- si hay simulacros para mostrar -->
    <?php while($row = $result->fetch_assoc()): ?> <!-- recorre cada simulacro obtenido -->
      <div class="simulacro-card"> <!-- tarjeta por cada simulacro -->
        <!-- Contenido de la tarjeta -->
        <i class="fa fa-clipboard-list"></i> <!-- icono representativo -->
        <h3><?php echo htmlspecialchars($row['nombre']); ?></h3> <!-- muestra el nombre seguro contra caracteres extraños -->
        <p><?php echo $row['numero_preguntas']; ?> preguntas &middot; 
          <?php echo ($row['tiempo'] > 0) ? $row['tiempo'] . ' min' : 'Sin tiempo'; ?></p> <!-- muestra número de preguntas y tiempo si existe -->
        
        <a href="editar_simulacro.php?id=<?php echo $row['id']; ?>" class="btn btn-icono-editar">✏️ Editar</a> <!-- enlace para editar el simulacro -->
        <a href="gestion_simulacros_docente.php?eliminar=<?= $row['id'] ?>" class="btn btn-icono-eliminar" onclick="return confirm('¿Estás seguro de eliminar este simulacro?')">🗑 Eliminar</a> <!-- enlace para eliminar con confirmación -->
        <button class="btn btn-icono-ver" onclick="toggleContenido(this)">Ver contenido</button> <!-- botón que muestra las preguntas del simulacro -->

        <div class="contenido-modulo" style="display:none;"> <!-- bloque oculto con las preguntas del simulacro -->
          <?php
            $id_sim = $row['id']; // guarda el id del simulacro actual
            $pregs_sim = $conn->query("SELECT * FROM preguntas_simulacro WHERE id_simulacro = $id_sim"); // obtiene las preguntas relacionadas
            if ($pregs_sim->num_rows > 0): // si hay preguntas
          ?>
            <h6 class="mb-3 fw-bold text-success">📋 Preguntas del simulacro:</h6> <!-- subtítulo para la lista -->
            <?php while ($ps = $pregs_sim->fetch_assoc()): ?> <!-- recorre cada pregunta -->
              <div class="pregunta-box"> <!-- caja para cada pregunta -->
                <strong>📝 Enunciado:</strong><br> <!-- etiqueta Enunciado -->
                <?php echo htmlspecialchars($ps['enunciado']); ?> <!-- muestra el texto de la pregunta protegido -->
                <span>✔️ <strong>Correcta:</strong> <?php echo htmlspecialchars($ps['opcion_correcta']); ?></span> <!-- opción correcta -->
                <span>❌ <strong>Incorrecta:</strong> <?php echo htmlspecialchars($ps['opcion_incorrecta']); ?></span> <!-- opción incorrecta -->
                <span>⚠️ <strong>Lleva al error:</strong> <?php echo htmlspecialchars($ps['opcion_lleva_error']); ?></span> <!-- opción que lleva al error -->
                <span>🔁 <strong>Error común:</strong> <?php echo htmlspecialchars($ps['opcion_error_comun']); ?></span> <!-- opción con error común -->
                <?php
                  $comp_id = $ps['competencias_id']; // id de la competencia asociada a la pregunta
                  $comp_nombre = "Desconocida"; // valor por defecto si no se encuentra el nombre
                  $comp_res = $conn->query("SELECT nombre FROM competencias WHERE id_competencia = $comp_id"); // busca el nombre de la competencia
                  if ($comp_res && $comp_res->num_rows > 0) { // si encontró la competencia
                      $comp_data = $comp_res->fetch_assoc(); // obtiene la fila con el nombre
                      $comp_nombre = $comp_data['nombre']; // guarda el nombre real
                  }
                ?>
                <span>📌 <strong>Competencia:</strong> <?= htmlspecialchars($comp_nombre); ?></span> <!-- muestra el nombre de la competencia -->
              </div>
            <?php endwhile; ?> <!-- fin del bucle de preguntas -->
          <?php else: ?> <!-- si no hay preguntas -->
            <p class="text-muted">No hay preguntas asociadas a este simulacro aún.</p> <!-- mensaje informativo -->
          <?php endif; ?> <!-- fin de la comprobación de preguntas -->
        </div>
      </div> <!-- cierra la tarjeta del simulacro -->
    <?php endwhile; ?> <!-- fin del bucle principal -->
  <?php else: ?> <!-- si no hay simulacros -->
    <p class="text-center text-white">No hay simulacros creados aún.</p> <!-- mensaje para el usuario -->
  <?php endif; ?> <!-- fin de la condición que revisa si hay resultados -->
</div> <!-- cierra la rejilla de simulacros -->

  <!-- Paginación -->
      <div class="paginacion"> <!-- bloque con enlaces a páginas -->
        <?php for ($i = 1; $i <= $total_paginas; $i++): ?> <!-- recorre cada número de página -->
          <a class="<?php echo $i == $pagina ? 'activa' : ''; ?>" href="?pagina=<?php echo $i; ?>&buscar=<?php echo urlencode($buscar); ?>"><?php echo $i; ?></a> <!-- enlace a cada página y marca la actual -->
        <?php endfor; ?> <!-- fin del bucle de paginación -->
      </div>

<footer class="text-center mt-5"> <!-- pie de página -->
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a></p> <!-- enlaces de pie -->
      </footer>


</body>

</html>
