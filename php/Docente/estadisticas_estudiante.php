<?php
// Si no hay una sesión activa, iniciar una para poder usar datos del usuario
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Incluir el archivo que crea la conexión a la base de datos
include '../conectar.php';
// Incluir el archivo que comprueba si el usuario tiene permiso para entrar
include '../auth.php';
// Mostrar errores en pantalla mientras se desarrolla (se puede quitar en producción)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Tomar el id del usuario desde la sesión (si existe), o 0 si no
$id_usuario = $_SESSION['id'] ?? 0;

// Datos por defecto del usuario para no romper la página si faltan cosas
$usuario = [
    'nombre' => 'Usuario',
    'apellido' => '',
    'tipo_usuario' => '',
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta por defecto de la foto
];

// Si hay un usuario logueado, traer sus datos desde la base
if ($id_usuario) {
    // Consulta para traer nombre, apellido, tipo y foto del usuario
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        // Poner el id en la consulta y ejecutarla
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        // Guardar el resultado para usarlo
        $res = $stmt->get_result();

        // Si la consulta devolvió datos, asignarlos a $usuario
        if ($res && $res->num_rows > 0) {
            $usuario_bd = $res->fetch_assoc();

            // Evitar valores nulos: usar los datos si existen, o los por defecto si no
            $usuario['nombre'] = $usuario_bd['nombre'] ?? 'Usuario';
            $usuario['apellido'] = $usuario_bd['apellido'] ?? '';
            $usuario['tipo_usuario'] = $usuario_bd['tipo_usuario'] ?? '';
            $usuario['foto'] = !empty($usuario_bd['foto']) ? $usuario_bd['foto'] : 'Recursos/Perfil/fotoperfil.png';
        }

        // Cerrar la consulta preparada para liberar recursos
        $stmt->close();
    }
}

// Preparar una consulta que saca un resumen para cada estudiante
$sql = "SELECT u.id, u.nombre, 
               COUNT(r.id) AS total_preguntas,
               SUM(r.correcta = 1) AS correctas,
               SUM(r.correcta = 0) AS incorrectas
        FROM usuarios u
        LEFT JOIN respuestas_estudiante r ON u.id = r.id_estudiante
        WHERE u.tipo_usuario = 'estudiante'
        GROUP BY u.id";

// Ejecutar la consulta y guardar el resultado
$resultado = $conn->query($sql);

// Si la consulta falla, mostrar un mensaje y detener
if (!$resultado) {
    die("<strong>Error en la consulta:</strong> " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" /> <!-- indicar juego de caracteres -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/> <!-- hacerla responsive -->
  <title>Estadísticas de los Estudiantes - Minerva Education</title> <!-- título de la pestaña -->
  <!-- Cargar estilos de Bootstrap para que la página se vea bien -->
   <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <!-- Cargar iconos útiles -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <!-- Icono de la página -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png">
  <!-- Tus estilos personalizados -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2">

  <style>
    /* Estilos locales para la página */
    main {
      flex: 1;
      padding: 2rem;
    }

    .header {
      background: linear-gradient(to right, #FF7A29, #4da0ffff);
      color: white;
      padding: 1.5rem;
      text-align: center;
      font-size: 2rem;
      border-radius: 12px;
      margin-bottom: 2rem;
      box-shadow: 0 4px 10px var(--shadow);
      position="center" /* nota: aquí queda como atributo visual, no afecta funcionalmente */
    }

    .simulacro-result {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
      gap: 2rem;
      padding: 0 1rem;
    }

    .result-card {
      background-color: white; /* fondo de cada tarjeta */
      padding: 2rem; /* espacio dentro */
      border-radius: 16px; /* esquinas redondeadas */
      box-shadow: 0 6px 12px rgba(0,0,0,0.1); /* sombra suave */
      text-align: center; /* centrar texto */
      transition: transform 0.3s ease, box-shadow 0.3s ease; /* animación al pasar el ratón */
    }

    .result-card:hover {
      transform: translateY(-5px); /* levantar un poco la tarjeta al pasar el ratón */
      box-shadow: 0 10px 20px rgba(0,0,0,0.15); /* sombra más grande al pasar el ratón */
    }

    .result-card i {
      font-size: 3rem; /* tamaño de los iconos dentro de la tarjeta */
      color: var(--orange);
      margin-bottom: 1rem;
    }

    .result-card h3 {
      font-size: 1.5rem;
      font-weight: bold;
      color: #333;
      margin-bottom: 1rem;
    }

    .result-card p {
      font-size: 1.1rem;
      margin: 0.5rem 0;
    }

    .btn-outline-primary {
      border-color: var(--orange);
      color: var(--orange);
    }

    .btn-outline-primary:hover {
      background-color: var(--orange);
      color: white;
    }

    footer {
      margin-top: 2rem;
      text-align: center;
      font-size: 0.9rem;
      color: #777;
    }

    footer a {
      color: var(--orange);
      text-decoration: none;
    }
  
  </style>
</head>
<body>

<!-- Botón que aparece solo en móvil para abrir el menú lateral -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>

<!-- Menú lateral que se muestra en móviles -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
  <!-- Enlaces rápidos del menú -->
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a>
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i> Clases</a>
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a>
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a>
  </div>
</div>

<div class="container-fluid">
  <div class="row flex-nowrap">
    <!-- Barra lateral fija en pantallas grandes -->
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

    <!-- Área principal de la página -->
    <div class="col py-3 px-4">
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <!-- Logo del proyecto -->
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3">
          <div class="logo-text mb-0">MINERVA EDUCATION</div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i>
          </a>
        <a href="Configuracion_docente.php">
  <!-- Mostrar la foto del usuario en la cabecera -->
  <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img">
</a>

          <!-- Mostrar el nombre del usuario en la cabecera -->
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span>
          <!-- Enlace para cerrar sesión -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      
      </header>

    <!-- Contenido principal: tarjeta por cada estudiante -->
    <main>
      <h1 class="header">Estadísticas de los Estudiantes</h1>

      <div class="simulacro-result">
  <?php while($fila = $resultado->fetch_assoc()): 
    // Calcular porcentaje de aciertos (si no hay preguntas, poner 0)
    $porcentaje = ($fila['total_preguntas'] > 0) ? round(($fila['correctas'] / $fila['total_preguntas']) * 100) : 0;
  ?>
  <div class="result-card">
    <div class="emoji-3d">
      <!-- Imagen pequeña para decorar la tarjeta -->
      <img src="../../Recursos/Student emoji.png" alt="Student emoji" width="50" height="50">
    </div>
    <!-- Nombre del estudiante -->
    <h3><?= htmlspecialchars($fila['nombre']) ?></h3>
    <!-- Mostrar número de correctas y total -->
    <p><strong>Correctas:</strong> <?= $fila['correctas'] ?> / <strong>Total:</strong> <?= $fila['total_preguntas'] ?></p>
    <!-- Mostrar porcentaje calculado -->
    <p><strong>Porcentaje:</strong> <?= $porcentaje ?>%</p>
    <!-- Enlace para ver más detalles de ese estudiante -->
    <a href="detalles_estudiante.php?id=<?= $fila['id'] ?>" class="btn btn-outline-primary mt-3">Ver respuestas</a>
  </div>
  <?php endwhile; ?>

  <!-- Tarjeta adicional para ver el progreso general -->
  <div class="result-card d-flex flex-column align-items-center justify-content-center text-center p-3">
  <div class="emoji-3d-center mb-2">
    <img src="../../Recursos/history.png" alt="history emoji" width="90" height="90">
  </div>
  <!-- Botón que lleva a la vista general de progreso -->
  <a href="Progreso_general.php" class="btn btn-outline-primary mt-2">Ver General</a>
</div>

</div>
<!-- Cargar scripts de Bootstrap para componentes como offcanvas -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>