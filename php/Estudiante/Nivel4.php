<?php
// Verifica si no hay una sesión activa
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Si no hay sesión, se inicia una nueva
}

// Incluye el archivo de conexión a la base de datos
include '../conectar.php';

// Incluye el archivo que maneja la autenticación del usuario
include '../auth.php';

// ------------------- CONFIGURACIÓN DE ERRORES -------------------
// Estas líneas activan la visualización de errores para ayudar en la depuración
ini_set('display_errors', 1); // Muestra errores en pantalla
ini_set('display_startup_errors', 1); // Muestra errores que ocurren al iniciar PHP
error_reporting(E_ALL); // Muestra todos los tipos de errores posibles

// ------------------- DATOS DEL USUARIO -------------------
// Obtiene el id del usuario almacenado en la sesión. Si no existe, se asigna 0
$id_usuario = $_SESSION['id'] ?? 0;

// Crea un arreglo con los datos por defecto del usuario
$usuario = [
    'nombre' => 'Usuario', // Nombre por defecto
    'apellido' => '', // Apellido vacío
    'tipo_usuario' => '', // Tipo de usuario vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // Imagen por defecto del perfil
];

// ------------------- CARGAR DATOS DEL USUARIO DESDE LA BD -------------------
if ($id_usuario) { // Si existe un id de usuario válido
    // Prepara una consulta SQL para obtener los datos del usuario
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql); // Prepara la sentencia para evitar inyecciones SQL
    $stmt->bind_param("i", $id_usuario); // Asocia el parámetro (id) con el valor del usuario actual
    $stmt->execute(); // Ejecuta la consulta
    $res = $stmt->get_result(); // Obtiene el resultado de la consulta

    // Si se encontró el usuario en la base de datos
    if ($res->num_rows > 0) {
        $usuario = $res->fetch_assoc(); // Almacena los datos obtenidos en el arreglo $usuario
        // Si el campo de foto está vacío, se usa una imagen por defecto
        if (empty($usuario['foto'])) {
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png';
        }
    }
    $stmt->close(); // Cierra la consulta preparada
}

// ------------------- CONSULTA DE MÓDULOS DEL NIVEL 4 -------------------
$sql = "SELECT m.id, m.titulo, m.descripcion, m.nivel, m.fecha_creacion
        FROM modulos m
        WHERE m.nivel = 4
        ORDER BY m.fecha_creacion DESC"; // Selecciona todos los módulos del nivel 4 ordenados por fecha (más recientes primero)
$resultado = $conn->query($sql); // Ejecuta la consulta y guarda el resultado
?>
<!DOCTYPE html>
<html lang="es"> <!-- Define que el documento está en español -->
<head>
  <meta charset="UTF-8"> <!-- Establece la codificación de caracteres a UTF-8 -->
  <title>Contenido de Módulos</title> <!-- Título de la pestaña del navegador -->

  <!-- Fuente externa "Nunito" desde Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Nunito&display=swap" rel="stylesheet">

  <!-- Enlace al framework Bootstrap para estilos y diseño responsivo -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Íconos de FontAwesome -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

  <!-- Íconos de Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

  <!-- Ícono que aparece en la pestaña del navegador -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png">

  <!-- Enlace al archivo de estilos principal del proyecto -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2">

  <!-- Estilos personalizados para esta página -->
  <style>
  
/* ----- Estilos del título principal ----- */
.titulo {
      background: linear-gradient(to right, #26de81,rgba(61, 202, 120, 1)); /* Degradado verde */
      color: white; /* Texto blanco */
      padding: 1.5rem; /* Espaciado interno */
      border-radius: 20px; /* Bordes redondeados */
      margin: 2rem 2rem 1.5rem; /* Márgenes externos */
      text-align: center; /* Centrar texto */
      font-weight: 600; /* Texto más grueso */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* Sombra suave */
    }

    /* Contenedor general centrado */
    .contenedor {
      max-width: 1200px; /* Ancho máximo */
      margin: auto; /* Centrado horizontal */
      text-align: center;
    }

    /* Estilos del título h1 */
    h1 {
      font-size: 2.5em; /* Tamaño grande */
      margin-bottom: 30px;
      color: #333;
    }

    /* ----- Cuadrícula de módulos ----- */
    .modulos-grid {
      display: grid; /* Diseño tipo cuadrícula */
      grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); /* Columnas automáticas */
      gap: 25px; /* Espaciado entre tarjetas */
    }

    /* ----- Estilo general de las tarjetas de módulo ----- */
    .tarjeta {
      padding: 25px;
      border-radius: 20px;
      color: white;
      box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
      transition: transform 0.3s ease, box-shadow 0.3s ease; /* Animación suave al pasar el cursor */
      position: relative;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      min-height: 280px; /* Altura mínima */
    }

    /* Efecto al pasar el mouse sobre la tarjeta */
    .tarjeta:hover {
      transform: translateY(-8px);
      box-shadow: 0 12px 25px rgba(0, 0, 0, 0.3);
    }

    /* Tamaño y espacio del ícono dentro de la tarjeta */
    .icono {
      font-size: 40px;
      margin-bottom: 10px;
    }

    /* ----- Colores de los módulos según el nivel ----- */
    .modulo-rojo { background: #ff6b6b; }
    .modulo-naranja { background: #f7b731; }
    .modulo-amarillo { background: #fdd835; color: #000; }
    .modulo-verde { background: #26de81; }
    .modulo-neutro { background: #95a5a6; }

    /* Estilo de los títulos dentro de las tarjetas */
    h3 {
      margin: 10px 0;
      font-size: 1.5em;
    }

    /* Texto descriptivo de la tarjeta */
    p {
      font-size: 1em;
      margin: 10px 0 15px;
    }

    /* Fecha de creación */
    small {
      font-size: 0.85em;
      opacity: 0.9;
      margin-bottom: 10px;
    }

    /* Botón de “Ir al módulo” */
    .btn-ir {
      background-color: #ffffff;
      color: #333;
      padding: 10px 18px;
      border: none;
      border-radius: 30px;
      font-weight: bold;
      margin-top: 15px;
      cursor: pointer;
      transition: background-color 0.3s, transform 0.2s;
      text-decoration: none;
      display: inline-block;
    }

    /* Efecto al pasar el mouse sobre el botón */
    .btn-ir:hover {
      background-color: #f1f1f1;
      transform: scale(1.05);
    }
  </style>
</head>
<body>
  <!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i>  <!-- Icono del menú -->
</button>

<!-- ----- MENÚ LATERAL OCULTO (OFFCANVAS) PARA CELULARES ----- -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- Botón para cerrar -->
  </div>
  <div class="offcanvas-body">
    <!-- Enlaces del menú para el estudiante -->
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
  </div>
</div>
<!-- ----- CONTENEDOR PRINCIPAL DE LA PÁGINA ----- -->
<div class="container-fluid">
  <div class="row flex-nowrap">
  
    <!-- ----- SIDEBAR PARA PANTALLAS GRANDES ----- -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">ESTUDIANTE</h4>
      <!-- Enlaces de navegación -->
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- ----- CONTENIDO PRINCIPAL ----- -->
    <div class="col py-3 px-4">
      <!-- Encabezado con logo, nombre y foto del usuario -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3">
          <div class="logo-text mb-0">MINERVA EDUCATION</div>
        </div>

        <!-- Sección derecha: notificaciones, foto de perfil y logout -->
        <div class="d-flex align-items-center gap-3">
          <a href="notificaciones_estudiante.php" class="position-relative text-dark">
            <i class="bi bi-envelope-fill fs-3"></i> <!-- Icono de notificaciones -->
          </a>
          <a href="Configuracion_estudiante.php">
            <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- Foto del usuario -->
          </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- Nombre del usuario -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- Botón de cerrar sesión -->
        </div>
      </header>

  <!-- ----- SECCIÓN PRINCIPAL DE MÓDULOS ----- -->
  <div class="contenedor">
    <h1 class="titulo">Módulos Nivel 1</h1> <!-- Título de la página -->
    <div class="modulos-grid">
      <!-- Bucle que recorre todos los módulos obtenidos de la base de datos -->
      <?php while($row = $resultado->fetch_assoc()): ?>
        <?php
          // Asocia colores y emojis según el nivel del módulo
          $colores = [
            1 => 'modulo-rojo',
            2 => 'modulo-naranja',
            3 => 'modulo-amarillo',
            4 => 'modulo-verde'
          ];
          $iconos = [
            1 => '⭐',
            2 => '📘',
            3 => '🔍',
            4 => '🚀'
          ];
          // Determina el color y el ícono a usar para la tarjeta
          $colorClase = $colores[$row['nivel']] ?? 'modulo-neutro';
          $icono = $iconos[$row['nivel']] ?? '📦';
        ?>

        <!-- ----- TARJETA DE MÓDULO ----- -->
        <div class="tarjeta <?php echo $colorClase; ?>">
          <div>
            <div class="icono"><?php echo $icono; ?></div> <!-- Ícono del módulo -->
            <h3><?php echo htmlspecialchars($row['titulo']); ?></h3> <!-- Título del módulo -->
            <p><?php echo htmlspecialchars($row['descripcion']); ?></p> <!-- Descripción -->
            <small>Creado el <?php echo date('d/m/Y', strtotime($row['fecha_creacion'])); ?></small> <!-- Fecha -->
          </div>
          <!-- Botón para abrir el módulo seleccionado -->
          <a href="ver_submodulos_estudiante.php?id_modulo=<?php echo $row['id']; ?>" class="btn-ir">Ir al módulo</a>
        </div>
      <?php endwhile; ?>
    </div>
  </div>
</body>

<!-- Script de Bootstrap que activa los componentes dinámicos (como el menú offcanvas) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>
