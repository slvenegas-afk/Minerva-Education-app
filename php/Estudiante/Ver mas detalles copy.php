<?php
if (session_status() === PHP_SESSION_NONE) { // Comprueba si no hay una sesión activa
    session_start(); // Si no hay sesión, la inicia para poder usar datos del usuario
}
include '../conectar.php'; // Incluye el archivo que conecta con la base de datos
include '../auth.php'; // Incluye el archivo que verifica que el usuario tiene permiso para acceder a esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // Configura PHP para mostrar errores en pantalla
ini_set('display_startup_errors', 1); // Configura PHP para mostrar errores al iniciar
error_reporting(E_ALL); // Configura para que se muestren todos los errores posibles

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // Toma el id del usuario desde la sesión o usa 0 si no existe
$usuario = [ // Prepara datos por defecto para el usuario
    'nombre' => 'Usuario', // Nombre por defecto
    'apellido' => '', // Apellido vacío por defecto
    'tipo_usuario' => '', // Tipo de usuario vacío por defecto
    'foto' => 'Recursos/Perfil/fotoperfil.png' // Ruta de la foto por defecto
];

// Cargar datos del usuario
if ($id_usuario) { // Si hay un id de usuario válido
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // Consulta para obtener los datos del usuario
    $stmt = $conn->prepare($sql); // Prepara la consulta para ejecutarla
    $stmt->bind_param("i", $id_usuario); // Asocia el id del usuario a la consulta
    $stmt->execute(); // Ejecuta la consulta
    $res = $stmt->get_result(); // Obtiene el resultado de la consulta
    if ($res->num_rows > 0) { // Si encontró datos del usuario
        $usuario = $res->fetch_assoc(); // Guarda los datos del usuario en la variable
        if (empty($usuario['foto'])) { // Si la foto está vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // Usa la foto por defecto
        }
    }
    $stmt->close(); // Cierra la consulta para liberar recursos
}

// Verificamos que el usuario esté autenticado y sea estudiante
if (!isset($_SESSION['id']) || $_SESSION['tipo_usuario'] !== 'estudiante') {
    echo "No se ha detectado sesión activa como estudiante. Por favor vuelve a iniciar sesión.";
    exit;
}

$id_estudiante = $_SESSION['id'];

// -------- PROGRESO POR COMPETENCIA --------
$habilidadesLabels = []; // Arreglo para guardar las competencias
$progresoHabilidades = []; // Arreglo para guardar el progreso de cada competencia

$res = $conn->query("SELECT competencia, progreso 
                     FROM progreso_competencia 
                     WHERE id_estudiante = $id_estudiante"); // Consulta para obtener el progreso por competencia
while ($row = $res->fetch_assoc()) { // Recorre los resultados de la consulta
    $habilidadesLabels[] = $row['competencia']; // Guarda el nombre de la competencia
    $progresoHabilidades[] = (int)$row['progreso']; // Guarda el progreso como un número entero
}

// -------- EVOLUCIÓN (line chart) --------
$evolucionSemanas = []; // Arreglo para guardar las semanas
$puntajesEvolucion = []; // Arreglo para guardar los puntajes por semana

$res = $conn->query("SELECT semana, puntaje 
                     FROM evolucion_rendimiento 
                     WHERE id_estudiante = $id_estudiante 
                     ORDER BY semana"); // Consulta para obtener la evolución del rendimiento
while ($row = $res->fetch_assoc()) { // Recorre los resultados de la consulta
    $evolucionSemanas[] = "Semana " . $row['semana']; // Guarda la semana como texto
    $puntajesEvolucion[] = (int)$row['puntaje']; // Guarda el puntaje como un número entero
}

// -------- EJERCICIOS RESUELTOS --------
$res = $conn->query("SELECT COUNT(*) AS total 
                     FROM respuestas_estudiante 
                     WHERE id_estudiante = $id_estudiante"); // Consulta para contar los ejercicios resueltos
$total_resueltos = ($res) ? (int)$res->fetch_assoc()['total'] : 0; // Guarda el total de ejercicios resueltos
$total_preguntas = 50; // Total de preguntas disponibles (valor fijo)

// Listado de ejercicios respondidos
$sql = "SELECT p.enunciado, r.respuesta, r.correcta 
        FROM respuestas_estudiante r
        INNER JOIN preguntas p ON r.id_pregunta = p.id_pregunta
        WHERE r.id_estudiante = ?"; // Consulta para obtener los detalles de los ejercicios respondidos
$stmt = $conn->prepare($sql); // Prepara la consulta
$stmt->bind_param("i", $id_estudiante); // Asocia el id del estudiante a la consulta
$stmt->execute(); // Ejecuta la consulta
$ejercicios = $stmt->get_result(); // Obtiene los resultados de la consulta
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Minerva Education</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png">
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2">
  <style>
    body { font-family: 'Segoe UI', sans-serif; background-color: #f8fbff; }
    nav a { margin: 0 1rem; color: #002c5f; text-decoration: none; }
    .hero-box { background: #6fa6da; color: white; padding: 2rem 3rem; border-radius: 8px; margin-bottom: 2rem; }
    .respuesta-correcta { color: green; font-weight: bold; }
    .respuesta-incorrecta { color: red; font-weight: bold; }
  </style>
</head>
<body>
  
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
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
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">ESTUDIANTE</h4>
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4">
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3">
          <div class="logo-text mb-0">MINERVA EDUCATION</div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <a href="notificaciones_estudiante.php" class="position-relative text-dark">
  <i class="bi bi-envelope-fill  fs-3"></i>          </a>
          <a href="Configuracion_estudiante.php">
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img">
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span>
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      </header>
       <div><a href="Progreso_estudiante.php" class="btn-circle mt-3"><i class="bi bi-arrow-left"></i></a></div>
<div class="container my-5">
  <h1 class="mb-4 text-center fw-bold">Detalles de la Competencia en Comprensión Lectora</h1>
  <!-- Título principal de la sección -->

  <div class="row g-4">
    <div class="col-md-6">
      <div class="p-4 rounded shadow" style="background-color: #e3f2fd;">
        <h4 class="text-primary mb-3">Progreso por habilidad</h4>
        <canvas id="progressBarChart"></canvas>
        <!-- Gráfico de barras para mostrar el progreso por habilidad -->
      </div>
    </div>
    <div class="col-md-6">
      <div class="p-4 rounded shadow" style="background-color: #fff3e0;">
        <h4 class="text-warning mb-3">Evolución del rendimiento</h4>
        <canvas id="evolutionLineChart"></canvas>
        <!-- Gráfico de líneas para mostrar la evolución del rendimiento -->
      </div>
    </div>
  </div>

<div class="mt-5 p-4 rounded shadow" style="background-color: #e8f5e9;">
    <!-- Contenedor con estilo para mostrar los ejercicios resueltos -->
    <h4 class="text-success">Ejercicios resueltos</h4>
    <!-- Título de la sección con estilo en color verde -->
    <p class="fs-5"><strong><?= $total_resueltos ?> / <?= $total_preguntas ?></strong> ejercicios completados.</p>
    <!-- Muestra el total de ejercicios resueltos y el total disponible -->

    <ul>
      <?php while ($row = $ejercicios->fetch_assoc()): ?>
        <!-- Recorre cada ejercicio resuelto obtenido de la base de datos -->
        <li>
          <b>Ejercicio:</b> <?= htmlspecialchars($row['enunciado']) ?><br>
          <!-- Muestra el enunciado del ejercicio, escapando caracteres especiales para evitar problemas de seguridad -->
          <b>Tu respuesta:</b> <?= htmlspecialchars($row['respuesta']) ?><br>
          <!-- Muestra la respuesta del estudiante, escapando caracteres especiales -->
          <span class="<?= $row['correcta'] ? 'respuesta-correcta' : 'respuesta-incorrecta' ?>">
            <!-- Aplica una clase CSS dependiendo de si la respuesta fue correcta o incorrecta -->
            <?= $row['correcta'] ? 'Correcta ✅' : 'Incorrecta ❌' ?>
            <!-- Muestra un mensaje indicando si la respuesta fue correcta o incorrecta -->
          </span>
        </li>
        <hr>
        <!-- Línea divisoria entre ejercicios -->
      <?php endwhile; ?>
    </ul>
    <!-- Lista de ejercicios resueltos -->
</div>
  

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<!-- Incluye la biblioteca Chart.js desde un CDN para crear gráficos -->

<script>
const progresoLabels = <?= json_encode($habilidadesLabels) ?>;// Convierte las etiquetas de habilidades desde PHP a un formato JSON para que puedan ser usadas en JavaScript -->

const progresoDatos = <?= json_encode($progresoHabilidades) ?>; // Convierte los datos de progreso desde PHP a un formato JSON para que puedan ser usados en JavaScript

const semanas = <?= json_encode($evolucionSemanas) ?>; // Convierte las semanas desde PHP a un formato JSON para que puedan ser usadas en JavaScript

const evolucionDatos = <?= json_encode($puntajesEvolucion) ?>;//Convierte los puntajes de evolución desde PHP a un formato JSON para que puedan ser usados en JavaScript -->

const colores = [
  'rgba(255, 99, 132, 0.7)', // Color rojo con transparencia
  'rgba(54, 162, 235, 0.7)', // Color azul con transparencia
  'rgba(255, 206, 86, 0.7)', // Color amarillo con transparencia
  'rgba(75, 192, 192, 0.7)'  // Color verde con transparencia
];
// Define una lista de colores que se usarán para las barras del gráfico -->

new Chart(document.getElementById('progressBarChart'), {
  type: 'bar', // Define el tipo de gráfico como barras
  data: {
    labels: progresoLabels, // Etiquetas para el eje X (habilidades)
    datasets: [{
      label: 'Progreso (%)', // Etiqueta del conjunto de datos
      data: progresoDatos, // Datos del progreso en porcentaje
      backgroundColor: progresoLabels.map((_, i) => colores[i % colores.length]), 
      // Asigna un color a cada barra, reutilizando los colores si hay más habilidades que colores -->
      borderColor: progresoLabels.map((_, i) => colores[i % colores.length].replace('0.7', '1')),
      //Asigna un color más opaco para los bordes de las barras -->
      borderWidth: 2, // Grosor del borde de las barras
      borderRadius: 8 // Bordes redondeados de las barras
    }]
  },
  options: {
    plugins: {
      title: {
        display: true, // Muestra el título del gráfico
        text: 'Progreso por habilidad', // Texto del título
        font: { size: 18 } // Tamaño de la fuente del título
      }
    },
    scales: {
      y: {
        beginAtZero: true, // El eje Y comienza en 0
        max: 100 // El eje Y tiene un máximo de 100
      }
    }
  }
});
//Configura el gráfico de barras con las opciones definidas -->

const ctx2 = document.getElementById('evolutionLineChart').getContext('2d');
// Obtiene el contexto del lienzo (canvas) donde se dibujará el gráfico de líneas.

const gradient = ctx2.createLinearGradient(0, 0, 0, 400);
// Crea un degradado de color que se usará como fondo debajo de la línea del gráfico.

gradient.addColorStop(0, 'rgba(54, 162, 235, 0.4)');
// Define el color inicial del degradado (azul claro con transparencia).

gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');
// Define el color final del degradado (transparente).

new Chart(ctx2, {
  type: 'line', // Especifica que el gráfico será de tipo línea.
  data: {
    labels: semanas, // Etiquetas para el eje X (semanas).
    datasets: [{
      label: 'Puntaje', // Etiqueta del conjunto de datos.
      data: evolucionDatos, // Datos del puntaje por semana.
      fill: true, // Habilita el relleno debajo de la línea.
      backgroundColor: gradient, // Usa el degradado como fondo debajo de la línea.
      borderColor: 'rgba(54, 162, 235, 1)', // Color de la línea (azul sólido).
      borderWidth: 3, // Grosor de la línea.
      pointBackgroundColor: 'rgba(255, 99, 132, 1)', // Color de los puntos en la línea (rojo).
      tension: 0.4 // Suaviza las curvas de la línea.
    }]
  }
});
// Crea el gráfico de líneas con los datos y configuraciones especificadas.
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>