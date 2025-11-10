<?php
// Si no hay una sesión activa, iniciarla.
// session_status() devuelve el estado de la sesión; PHP_SESSION_NONE significa que no hay sesión.
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Inicia la sesión para poder usar $_SESSION.
}

// Incluir el archivo que conecta con la base de datos.
// '../conectar.php' debe definir $conn (mysqli) u otra conexión.
include '../conectar.php';

// Incluir archivo que valida autenticación (por ejemplo verifica si el usuario está logueado).
include '../auth.php';

// Mostrar errores para desarrollo: activa la visualización de errores PHP.
// Útil para depurar; en producción debería estar desactivado.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL); // Configura el nivel de errores a mostrar (todos).

// Usuario por defecto en caso de no haber sesión o id.
// Se toma id desde la sesión si existe; si no, se pone 0.
$id_usuario = $_SESSION['id'] ?? 0;

// Array con datos por defecto del usuario (se muestran mientras no se carguen reales).
$usuario = [
    'nombre' => 'Usuario', // Nombre por defecto
    'apellido' => '',      // Apellido por defecto vacío
    'tipo_usuario' => '',  // Tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // Ruta por defecto de la foto de perfil
];

// Si hay un id de usuario (sesión valida), cargar datos reales desde la BD.
if ($id_usuario) {
    // Preparar consulta para obtener nombre, apellido, tipo_usuario y foto del usuario con id dado.
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql); // Preparar la sentencia para evitar inyección SQL.
    $stmt->bind_param("i", $id_usuario); // Vincular el parámetro como entero.
    $stmt->execute(); // Ejecutar la consulta.
    $res = $stmt->get_result(); // Obtener el resultado como objeto mysqli_result.
    if ($res->num_rows > 0) {
        // Si existe el usuario, obtener los datos en un array asociativo.
        $usuario = $res->fetch_assoc();
        // Si la ruta de foto está vacía en la BD, asignar la foto por defecto.
        if (empty($usuario['foto'])) {
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png';
        }
    }
    $stmt->close(); // Cerrar el statement para liberar recursos.
}

// Consulta para obtener módulos de nivel 3, con su id, título, descripción, nivel y fecha de creación.
// Ordena por fecha de creación descendente (más recientes primero).
$sql = "SELECT m.id, m.titulo, m.descripcion, m.nivel, m.fecha_creacion
        FROM modulos m
        WHERE m.nivel = 3
        ORDER BY m.fecha_creacion DESC";
$resultado = $conn->query($sql); // Ejecutar la consulta (sin prepare porque no hay parámetros).
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"> <!-- Define codificación UTF-8 -->
  <title>Contenido de Módulos</title> <!-- Título de la pestaña -->
  <!-- Fuente Nunito desde Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Nunito&display=swap" rel="stylesheet">
  <!-- Bootstrap CSS desde CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome para iconos (opcional aquí porque usa bootstrap-icons también) -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <!-- Favicon del sitio -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png">
  <!-- Estilos personalizados (archivo local) -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2">
  <!-- Estilos específicos insertados directamente -->
  <style>
  /* .titulo: estilo para el encabezado principal del contenido */
.titulo {
      background: linear-gradient(to right, #fdd835,rgba(7, 191, 108, 1)); /* degradado */
      color: white;
      padding: 1.5rem;
      border-radius: 20px;
      margin: 2rem 2rem 1.5rem;
      text-align: center;
      font-weight: 600;
      box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }
    /* Contenedor centrado con ancho máximo */
    .contenedor {
      max-width: 1200px;
      margin: auto;
      text-align: center;
    }

    /* H1 global dentro del contenedor */
    h1 {
      font-size: 2.5em;
      margin-bottom: 30px;
      color: #333;
    }

    /* Grid responsivo para tarjetas de módulos */
    .modulos-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); /* columnas adaptables */
      gap: 25px;
    }

    /* Estilo base para cada tarjeta (tarjeta de módulo) */
    .tarjeta {
      padding: 25px;
      border-radius: 20px;
      color: white;
      box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      position: relative;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      min-height: 280px;
    }

    /* Efecto hover para levantar la tarjeta */
    .tarjeta:hover {
      transform: translateY(-8px);
      box-shadow: 0 12px 25px rgba(0, 0, 0, 0.3);
    }

    /* Icono grande dentro de la tarjeta */
    .icono {
      font-size: 40px;
      margin-bottom: 10px;
    }

    /* Clases de color por nivel (1..4) */
    .modulo-rojo { background: #ff6b6b; }
    .modulo-naranja { background: #f7b731; }
    .modulo-amarillo { background: #fdd835; color: #000; } /* amarillo con texto oscuro */
    .modulo-verde { background: #26de81; }
    .modulo-neutro { background: #95a5a6; } /* color por defecto si no hay nivel válido */

    /* Títulos (h3) dentro de tarjetas */
    h3 {
      margin: 10px 0;
      font-size: 1.5em;
    }

    /* Párrafos dentro de tarjetas */
    p {
      font-size: 1em;
      margin: 10px 0 15px;
    }

    /* Texto pequeño (fecha, etc.) */
    small {
      font-size: 0.85em;
      opacity: 0.9;
      margin-bottom: 10px;
    }

    /* Botón estilo "Ir al módulo" */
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

    /* Hover del botón */
    .btn-ir:hover {
      background-color: #f1f1f1;
      transform: scale(1.05);
    }
  </style>
</head>
<body>
  <!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>

<!-- Menú offcanvas (sidebar móvil) -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- Botón para cerrar -->
  </div>
  <div class="offcanvas-body">
    <!-- Enlaces del menú móvil -->
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
  </div>
</div>

<div class="container-fluid">
  <div class="row flex-nowrap">
    <!-- Sidebar para pantallas medianas/grandes -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">ESTUDIANTE</h4>
      <!-- Enlaces del sidebar (versión escritorio) -->
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Área de contenido principal -->
    <div class="col py-3 px-4">
      <!-- Header superior con logo y perfil -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <!-- Logo -->
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3">
          <div class="logo-text mb-0">MINERVA EDUCATION</div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <!-- Enlace a notificaciones -->
          <a href="notificaciones_estudiante.php" class="position-relative text-dark">
            <i class="bi bi-envelope-fill  fs-3"></i>
          </a>
          <!-- Enlace a configuración con imagen de perfil -->
          <a href="Configuracion_estudiante.php">
            <!-- Mostrar foto del usuario; htmlspecialchars evita XSS -->
            <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img">
          </a>
          <!-- Mostrar nombre del usuario (escape por seguridad) -->
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span>
          <!-- Enlace para cerrar sesión -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      </header>

  <div class="contenedor">
    <!-- Título principal de la página -->
    <h1 class="titulo">Módulos Nivel 3</h1>

    <!-- Grid donde se mostrarán las tarjetas de cada módulo -->
    <div class="modulos-grid">
      <!-- Bucle PHP: recorrer los resultados de la consulta $resultado -->
      <?php while($row = $resultado->fetch_assoc()): ?>
        <?php
          // Array que asigna una clase CSS de color según el nivel del modulo.
          $colores = [
            1 => 'modulo-rojo',
            2 => 'modulo-naranja',
            3 => 'modulo-amarillo',
            4 => 'modulo-verde'
          ];
          // Array de iconos (aquí simples emojis) por nivel.
          $iconos = [
            1 => '⭐',
            2 => '📘',
            3 => '🔍',
            4 => '🚀'
          ];
          // Selecciona la clase de color basada en el nivel; si no existe, usa neutro.
          $colorClase = $colores[$row['nivel']] ?? 'modulo-neutro';
          // Selecciona ícono basado en nivel; si no existe, usa un icono por defecto.
          $icono = $iconos[$row['nivel']] ?? '📦';
        ?>
        <!-- Tarjeta del módulo con la clase de color determinada -->
        <div class="tarjeta <?php echo $colorClase; ?>">
          <div>
            <!-- Mostrar icono (emoji) -->
            <div class="icono"><?php echo $icono; ?></div>
            <!-- Título del módulo (escapado para seguridad) -->
            <h3><?php echo htmlspecialchars($row['titulo']); ?></h3>
            <!-- Descripción del módulo (escapada para seguridad) -->
            <p><?php echo htmlspecialchars($row['descripcion']); ?></p>
            <!-- Fecha de creación formateada (día/mes/año) -->
            <small>Creado el <?php echo date('d/m/Y', strtotime($row['fecha_creacion'])); ?></small>
          </div>
          <!-- Botón/enlace para ver submódulos; se pasa id_modulo por GET -->
          <a href="ver_submodulos_estudiante.php?id_modulo=<?php echo $row['id']; ?>" class="btn-ir">Ir al módulo</a>
        </div>
      <?php endwhile; // Fin del while que recorre $resultado ?>
    </div> <!-- Fin .modulos-grid -->
  </div> <!-- Fin .contenedor -->
</body>
<!-- Cargar bundle JS de Bootstrap (incluye Popper) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>
