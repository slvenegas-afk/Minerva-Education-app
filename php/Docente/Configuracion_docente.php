<?php
if (session_status() === PHP_SESSION_NONE) { // verifica si no hay sesión iniciada
    session_start(); // inicia la sesión PHP para usar $_SESSION
}
include '../conectar.php'; // incluye el archivo que crea la conexión a la base de datos ($conn)
include '../auth.php'; // incluye lógica de autenticación/permiso (p. ej. redirección si no está autenticado)
// Mostrar errores por si acaso
ini_set('display_errors', 1); // activa la visualización de errores en tiempo de ejecución
ini_set('display_startup_errors', 1); // muestra errores ocurridos en el arranque de PHP
error_reporting(E_ALL); // establece el reporte de errores para mostrar todos los niveles

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión o 0 si no existe
$usuario = [ // arreglo con valores por defecto para evitar avisos si no hay datos en BD
    'nombre' => 'Usuario',
    'apellido' => '',
    'tipo_usuario' => '',
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta relativa por defecto para la foto
];

// Cargar datos del usuario
if ($id_usuario) { // si hay un ID válido de usuario
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // consulta parametrizada para obtener datos del usuario
    $stmt = $conn->prepare($sql); // prepara la sentencia usando la conexión ($conn)
    $stmt->bind_param("i", $id_usuario); // enlaza el parámetro (entero) con el id del usuario
    $stmt->execute(); // ejecuta la consulta preparada
    $res = $stmt->get_result(); // obtiene el conjunto de resultados
    if ($res->num_rows > 0) { // si se encontró un registro
        $usuario = $res->fetch_assoc(); // obtiene los datos como arreglo asociativo
        if (empty($usuario['foto'])) { // si la columna foto está vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // asigna la foto por defecto
        }
    }
    $stmt->close(); // cierra el statement para liberar recursos
}




// Obtener estudiantes registrados
$estudiantes = []; // inicializa el arreglo que contendrá la lista de estudiantes
$sql_est = "SELECT nombre, apellido, foto FROM usuarios WHERE tipo_usuario = 'estudiante'"; // consulta para obtener estudiantes
$res_est = $conn->query($sql_est); // ejecuta la consulta (no preparada) y obtiene el resultado
while ($row = $res_est->fetch_assoc()) { // recorre cada fila del resultado
  $estudiantes[] = $row; // agrega cada estudiante al arreglo $estudiantes
}
?>

<!DOCTYPE html> <!-- declara documento HTML5 -->
<html lang="es"> <!-- establece el idioma del documento en español -->
<head>
  <meta charset="UTF-8"> <!-- define la codificación de caracteres a UTF-8 -->
  <title>Configuración</title> <!-- título que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- carga Bootstrap CSS desde CDN -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- carga iconos de Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- carga Font Awesome -->
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->
 <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos principal con versionado para cache-busting -->
  <!-- estilos CSS específicos para esta página --><style> 
   
    .perfil-container { /* contenedor principal del perfil */
      background: linear-gradient(135deg, #ffd3a5, #fd6585); /* fondo degradado */
      max-width: 650px; /* ancho máximo del contenedor */
      margin: 4rem auto; /* margen superior/inferior y centrado horizontal */
      flex-direction: column; /* dirección de flex (en caso de uso) */
      padding: 2.5rem; /* espacio interno */
      border-radius: 20px; /* bordes redondeados */
      box-shadow: 0 10px 25px rgba(0,0,0,0.1); /* sombra para dar profundidad */
      text-align: center; /* centra el texto */
      animation: fadeIn 0.8s ease-in-out; /* animación de entrada */
      align-items: center; /* alinea elementos centrados (flex) */
    }
    @keyframes fadeIn { /* define la animación fadeIn */
      from {opacity: 0; transform: translateY(20px);} /* inicio: invisible y desplazado */
      to {opacity: 1; transform: translateY(0);} /* fin: visible y en posición */
    }
    .perfil-img-CON { /* estilo para la imagen de perfil en el contenedor */
      width: 130px; /* ancho fijo */
      height: 130px; /* alto fijo */
      object-fit: cover; /* recorta la imagen manteniendo proporción */
      border-radius: 50%; /* hace la imagen circular */
      border: 5px solid #fd6585; /* borde decorativo */
      margin-bottom: 1rem; /* espacio debajo de la imagen */
    }
    h2 { /* estilo para el título del nombre */
      color: #2c3e50; /* color del texto */
      font-weight: bold; /* texto en negrita */
    }
    p { /* estilo para párrafos */
      font-size: 1.1rem; /* tamaño de fuente */
      color: #555; /* color gris */
    }
    .badge-custom { /* estilo para la insignia del tipo de usuario */
      background-color: #ff6f61; /* fondo */
      color: white; /* texto blanco */
      font-size: 1rem; /* tamaño de fuente */
      border-radius: 10px; /* bordes redondeados */
      padding: 0.4rem 1rem; /* relleno interno */
    }
    .btn-editar { /* estilo para el botón editar perfil */
      margin-top: 2rem; /* margen superior */
      background-color: #fd6585; /* color de fondo */
      color: white; /* color del texto */
      font-weight: bold; /* texto en negrita */
      border-radius: 30px; /* bordes redondeados */
      padding: 0.6rem 1.8rem; /* padding */
      transition: background-color 0.3s ease; /* transición al hover */
    }
    .btn-editar:hover { /* estado hover del botón */
      background-color: #d94a6e; /* color al pasar el mouse */
      color: #fff; /* asegura texto blanco */
    }
    .student-list { /* contenedor de la lista de estudiantes */
      margin-top: 3rem; /* separación superior */
      background: linear-gradient(135deg, #ffd3a5, #fd6585); /* fondo degradado */
      border-radius: 15px; /* bordes redondeados */
      padding: 1.5rem; /* relleno */
      box-shadow: 0 6px 12px rgba(0, 0, 0, 0.05); /* sombra ligera */
    }
    .student-item { /* estilo para cada elemento de estudiante */
      display: flex; /* usa flexbox para alinear imagen y texto */
      align-items: center; /* centra verticalmente */
      gap: 1rem; /* espacio entre elementos */
      border-bottom: 1px solid #eee; /* línea divisoria inferior */
      padding: 1rem 0; /* padding vertical */
    }
    .student-item:last-child { /* remueve la línea en el último elemento */
      border-bottom: none;
    }
    .student-img { /* estilo para la foto de cada estudiante */
      width: 60px; /* ancho fijo */
      height: 60px; /* alto fijo */
      object-fit: cover; /* recorte proporcional */
      border-radius: 50%; /* hace la imagen circular */
      border: 3px solid #fd6585; /* borde decorativo */
    }
  </style>
</head>
<body>
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> <!-- icono de lista para el botón -->
</button>

<!-- Menú offcanvas -->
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
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace a foro -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace a estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor fluido de la página -->
  <div class="row flex-nowrap"> <!-- fila con no wrap para layout del sidebar y contenido -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- sidebar visible en pantallas md+ -->
      <h4 class="text-center text-white">DOCENTE</h4> <!-- título del sidebar -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace a inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace a módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace a tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace a foro -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace a estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con padding -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center"> <!-- bloque con logo e texto -->
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del sitio -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- bloque con iconos y perfil -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono de mensajes -->
          </a>
         <a href="Configuracion_docente.php"> <!-- enlace a la misma página de configuración -->
 <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario (escapada) -->


</a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario (escapado para seguridad) -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
    
<div class=" perfil-container"> <!-- contenedor principal del perfil con estilos definidos -->
  <!-- FOTO DEL USUARIO (DOCENTE) -->
<img src="<?php echo "../../" . (!empty($usuario['foto']) ? htmlspecialchars($usuario['foto']) : 'Recursos/Perfil/fotoperfil.png'); ?>" alt="Foto de perfil" class="perfil-img-CON"> <!-- muestra la foto del usuario o la por defecto, anteponiendo ../../ para ruta correcta -->

  <h2><?php echo htmlspecialchars($usuario['nombre'] . ' ' . $usuario['apellido']); ?></h2> <!-- muestra el nombre completo del usuario escapado -->
  <p><span class="badge-custom"><i class="fas fa-user"></i> <?php echo ucfirst($usuario['tipo_usuario']); ?></span></p> <!-- muestra el tipo de usuario formateado -->
  <a href="editar_perfil_docente.php" class="btn btn-editar"><i class="fas fa-pen"></i> Editar perfil</a> <!-- botón que enlaza a la página de edición de perfil -->
</div>

<div class="container student-list"> <!-- contenedor para la lista de estudiantes -->
  <h4 class="text-center mb-4">👨‍🎓 Estudiantes registrados</h4> <!-- título de la sección -->
  <!-- LISTA DE ESTUDIANTES -->
<?php foreach ($estudiantes as $est): ?> <!-- inicia un bucle para iterar cada estudiante en $estudiantes -->
  <div class="student-item"> <!-- elemento de lista para cada estudiante -->
    <img src="<?php echo "../../" . (!empty($est['foto']) ? htmlspecialchars($est['foto']) : 'Recursos/Perfil/fotoperfil.png'); ?>" class="student-img" alt="Estudiante"> <!-- muestra la foto del estudiante o la por defecto -->
    <div>
      <strong><?php echo htmlspecialchars($est['nombre'] . ' ' . $est['apellido']); ?></strong> <!-- muestra el nombre completo del estudiante -->
    </div>
  </div>
<?php endforeach; ?> <!-- fin del bucle foreach -->

</div>
<footer class="text-center mt-5"> <!-- pie de página -->
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a> <!-- enlaces del footer -->
      </footer>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- carga el bundle JS de Bootstrap-->
</html>
