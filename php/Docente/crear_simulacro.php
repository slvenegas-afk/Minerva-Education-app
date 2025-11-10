
<?php // abre bloque PHP
if (session_status() === PHP_SESSION_NONE) { // verifica si no existe una sesión activa
    session_start(); // inicia la sesión para usar $_SESSION
}
include '../conectar.php'; // incluye archivo que crea la conexión a la BD y define $conn
include '../auth.php'; // incluye lógica de autenticación/autorización (puede redirigir si no está autenticado)
// Mostrar errores por si acaso
ini_set('display_errors', 1); // activa la visualización de errores en tiempo de ejecución (útil en desarrollo)
ini_set('display_startup_errors', 1); // muestra errores que ocurren en el inicio de PHP
error_reporting(E_ALL); // configura el nivel de reporte de errores a mostrar todos

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // obtiene id de usuario desde la sesión o 0 si no existe
$usuario = [ // arreglo con valores por defecto para evitar avisos si no hay datos en BD
    'nombre' => 'Usuario',
    'apellido' => '',
    'tipo_usuario' => '',
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta relativa por defecto de la foto de perfil
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un id de usuario válido
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // consulta parametrizada
    $stmt = $conn->prepare($sql); // prepara la consulta para evitar inyección SQL
    $stmt->bind_param("i", $id_usuario); // vincula el parámetro id como entero
    $stmt->execute(); // ejecuta la consulta preparada
    $res = $stmt->get_result(); // obtiene el resultado de la consulta
    if ($res->num_rows > 0) { // si se encontró el usuario en la BD
        $usuario = $res->fetch_assoc(); // asigna los datos del usuario al arreglo $usuario
        if (empty($usuario['foto'])) { // si la columna foto está vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // asigna imagen por defecto
        }
    }
    $stmt->close(); // cierra el statement para liberar recursos
}
?> <!-- cierra bloque PHP -->

<!DOCTYPE html> <!-- declara el tipo de documento como HTML5 -->
<html lang="es"> <!-- establece el idioma del documento a español -->
<head>
  <meta charset="UTF-8"> <!-- define la codificación de caracteres como UTF-8 -->
  <title>Crear Simulacro - Minerva</title> <!-- texto que aparece en la pestaña del navegador -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/> <!-- hace la página responsiva en dispositivos móviles -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- carga Bootstrap CSS desde CDN -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- carga Font Awesome para iconos -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- carga iconos de Bootstrap -->
  
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->
 <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilo principal del proyecto con query string para evitar caché -->

  <!-- estilos en línea específicos para esta página --> <style> 
    body {
        background: linear-gradient(to right, #6EE7B7,rgb(27, 169, 124)); /* fondo degradado de la página */
    }

    .form-container {
      background: white; /* fondo del contenedor del formulario */
      padding: 2.5rem; /* espaciado interno */
      border-radius: 20px; /* bordes redondeados */
      max-width: 650px; /* ancho máximo del contenedor */
      margin: auto; /* centra horizontalmente */
      box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15); /* sombra para dar profundidad */
      animation: fadeIn 0.8s ease; /* animación de entrada */
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(-20px); } /* estado inicial: invisible y desplazado hacia arriba */
      to { opacity: 1; transform: translateY(0); } /* estado final: visible en su posición */
    }

    .form-title {
      text-align: center; /* centra el título */
      margin-bottom: 2rem; /* espacio inferior */
      font-size: 1.8rem; /* tamaño de fuente */
      font-weight: 600; /* peso de fuente */
      color:rgb(0, 94, 102); /* color del título */
    }

    label.form-label {
      font-weight: 500; /* peso de las etiquetas del formulario */
      color: #333; /* color de texto de las etiquetas */
    }

    .form-control {
      border-radius: 12px; /* esquinas redondeadas en inputs */
      border: 1px solid #ddd; /* borde ligero */
      padding: 0.75rem; /* espaciado interno de inputs */
    }

    .form-check-label {
      font-weight: 500; /* peso de etiquetas de radio/checkbox */
    }

    .btn-primary {
      background-color:rgb(0, 150, 133); /* color personalizado para botón primario */
      border: none; /* sin borde */
      padding: 0.75rem 1.5rem; /* padding vertical y horizontal */
      border-radius: 30px; /* bordes redondeados */
      font-weight: 500; /* peso de fuente */
      transition: background-color 0.3s ease, transform 0.2s ease; /* transición para hover */
    }

    .btn-primary:hover {
      background-color:rgb(4, 215, 187); /* color al pasar el mouse */
      transform: scale(1.05); /* pequeño escalado en hover */
    }

    .text-end {
      margin-top: 2rem; /* margen superior para el área de botones alineados a la derecha */
    }

    .icono {
      color:rgb(19, 216, 255); /* color para iconos dentro del título */
      margin-right: 8px; /* margen a la derecha del icono */
    }
  </style> <!-- fin de estilos en línea -->
</head>

<body> <!-- inicio del cuerpo del documento -->

<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> <!-- ícono de lista dentro del botón -->
</button>

<!-- Menú offcanvas (navegación móvil) -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del menú lateral -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el offcanvas -->
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace a inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace a módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace a tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace a foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace a estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor fluido para todo el layout -->
  <div class="row flex-nowrap"> <!-- fila sin wrap para mantener sidebar y contenido alineados -->
    <!-- Sidebar visible en pantallas md+ -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">DOCENTE</h4> <!-- título fijo del sidebar -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace al inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace a módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace a tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace a foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace a estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
    </div>

    <!-- Contenido principal -->
    <div class="col py-3 px-4"> <!-- columna principal con padding -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center"> <!-- bloque izquierdo con logo -->
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del sitio -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- bloque derecho con acciones y perfil -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono de mensajes -->
          </a>
          <a href="Configuracion_docente.php"> <!-- enlace a configuración/editar perfil -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra foto del usuario escapada para seguridad -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra nombre del usuario escapado -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>

  <div class="form-container shadow"> <!-- contenedor blanco para el formulario con sombra -->
    <h2 class="form-title"><i class="fas fa-clipboard-list icono"></i>Crear nuevo simulacro</h2> <!-- título del formulario con icono -->

    <form id="formSimulacro" method="POST" action="agregar_preguntas_simulacro.php"> <!-- formulario que enviará datos por POST a agregar_preguntas_simulacro.php -->
      <div class="mb-3"> <!-- grupo de formulario -->
        <label for="nombre" class="form-label">Nombre del simulacro</label> <!-- etiqueta para el campo nombre -->
        <input type="text" class="form-control" name="nombre" required placeholder="Ej: Simulacro de prueba 1"> <!-- input para el nombre, requerido -->
      </div>

      <div class="mb-3"> <!-- grupo para número de preguntas -->
        <label for="numero_preguntas" class="form-label">¿Cuántas preguntas tendrá?</label> <!-- etiqueta -->
        <input type="number" class="form-control" name="numero_preguntas" id="numero_preguntas" min="1" required placeholder="Ej: 10"> <!-- input numérico con mínimo 1 y requerido -->
      </div>

      <div class="mb-3"> <!-- grupo para elegir si habrá tiempo -->
        <label class="form-label">¿Deseas que tenga tiempo?</label><br> <!-- pregunta -->
        <div class="form-check form-check-inline"> <!-- opción sí -->
          <input class="form-check-input" type="radio" name="con_tiempo" id="tiempo_si" value="si" checked> <!-- radio por defecto en sí -->
          <label class="form-check-label" for="tiempo_si">Sí</label> <!-- etiqueta para sí -->
        </div>
        <div class="form-check form-check-inline"> <!-- opción no -->
          <input class="form-check-input" type="radio" name="con_tiempo" id="tiempo_no" value="no"> <!-- radio para no -->
          <label class="form-check-label" for="tiempo_no">No</label> <!-- etiqueta para no -->
        </div>
      </div>

      <div class="mb-3"> <!-- muestra el tiempo calculado según preguntas -->
        <label class="form-label">Tiempo total asignado (minutos):</label> <!-- etiqueta -->
        <input type="text" class="form-control" id="tiempo_calculado" name="tiempo" readonly value="0"> <!-- campo readonly que contiene el tiempo enviado al servidor -->
      </div>

      <div class="text-end"> <!-- botón alineado a la derecha -->
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-arrow-right"></i> Continuar con las preguntas <!-- texto del botón -->
        </button>
      </div>
    </form>
  </div> <!-- fin form-container -->
 <footer class="text-center mt-5"> <!-- pie de página centrado -->
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a> <!-- enlaces del footer -->
      </footer>
  <script> <!-- script inline para calcular tiempo según número de preguntas -->
    const preguntasInput = document.getElementById('numero_preguntas'); // referencia al input de número de preguntas
    const tiempoInput = document.getElementById('tiempo_calculado'); // referencia al input que muestra el tiempo calculado
    const radios = document.getElementsByName('con_tiempo'); // colección de radios que indican si hay tiempo

    function calcularTiempo() { // función que calcula el tiempo total
      const numero = parseInt(preguntasInput.value); // convierte el valor a entero
      const tiempoActivado = document.querySelector('input[name="con_tiempo"]:checked').value === 'si'; // verifica si la opción "si" está seleccionada
      if (tiempoActivado && numero > 0) { // si hay tiempo activado y número válido
        tiempoInput.value = numero * 2; // asigna 2 minutos por pregunta (regla de negocio)
      } else {
        tiempoInput.value = 0; // si no, pone 0 minutos
      }
    }

    preguntasInput.addEventListener('input', calcularTiempo); // recalcula al cambiar el número de preguntas
    radios.forEach(r => r.addEventListener('change', calcularTiempo)); // recalcula al cambiar la selección de tiempo
  </script>

</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- carga JS de Bootstrap -->
</html> <!-- cierra documento HTML -->
