<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include '../conectar.php';
include '../auth.php';
// Mostrar errores por si acaso
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0;
$usuario = [
    'nombre' => 'Usuario',
    'apellido' => '',
    'tipo_usuario' => '',
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta relativa que se guarda en la BD
];

// Cargar datos del usuario
if ($id_usuario) {
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_usuario);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res->num_rows > 0) {
        $usuario = $res->fetch_assoc();
        if (empty($usuario['foto'])) {
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png';
        }
    }
    $stmt->close();
}

// Verificamos que el usuario esté autenticado y sea estudiante
if (!isset($_SESSION['id']) || $_SESSION['tipo_usuario'] !== 'estudiante') {
    echo "No se ha detectado sesión activa como estudiante. Por favor vuelve a iniciar sesión.";
    exit;
}

$id_estudiante = $_SESSION['id'];

$habilidadesLabels = [];
$progresoHabilidades = [];
$evolucionSemanas = [];
$puntajesEvolucion = [];
$errores = [];
$logros = [];
$recomendaciones = [];

$res = $conn->query("SELECT competencia, progreso FROM progreso_competencia WHERE id_estudiante = $id_estudiante");
while ($row = $res->fetch_assoc()) {
    $habilidadesLabels[] = $row['competencia'];
    $progresoHabilidades[] = (int)$row['progreso'];
}

$res = $conn->query("SELECT semana, puntaje FROM evolucion_rendimiento WHERE id_estudiante = $id_estudiante ORDER BY semana");
while ($row = $res->fetch_assoc()) {
    $evolucionSemanas[] = "Semana " . $row['semana'];
    $puntajesEvolucion[] = (int)$row['puntaje'];
}

$res = $conn->query("SELECT COUNT(*) AS total FROM respuestas_estudiante WHERE id_estudiante = $id_estudiante");
$total_resueltos = ($res) ? (int)$res->fetch_assoc()['total'] : 0;
$total_preguntas = 50;

$res = $conn->query("SELECT ps.opcion_error_comun AS error, COUNT(*) AS veces 
                     FROM respuestas_estudiante r
                     JOIN preguntas_simulacro ps ON r.id_pregunta = ps.id
                     WHERE r.correcta = 0 AND r.id_estudiante = $id_estudiante
                     GROUP BY ps.opcion_error_comun 
                     ORDER BY veces DESC 
                     LIMIT 3");
while ($row = $res->fetch_assoc()) {
    $errores[] = $row['error'];
}

$res = $conn->query("SELECT logro FROM logros_estudiante WHERE id_estudiante = $id_estudiante");
while ($row = $res->fetch_assoc()) {
    $logros[] = $row['logro'];
}

$res = $conn->query("SELECT recomendacion FROM recomendaciones WHERE id_estudiante = $id_estudiante");
while ($row = $res->fetch_assoc()) {
    $recomendaciones[] = $row['recomendacion'];
}
?>

<!-- HTML empieza aquí -->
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
    .hero-box { background: #6fa6da; color: white; padding: 2rem 3rem; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; }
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
            <i class="bi bi-bell-fill fs-4"></i>
            <span class="position-absolute top-0 start-100 translate-middle badge bg-danger rounded-pill">1</span>
          </a>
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
      <div class="row g-4">
        <div class="col-md-6">
          <div class="p-4 rounded shadow" style="background-color: #e3f2fd;">
            <h4 class="text-primary mb-3">Progreso por habilidad</h4>
            <canvas id="progressBarChart"></canvas>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-4 rounded shadow" style="background-color: #fff3e0;">
            <h4 class="text-warning mb-3">Evolución del rendimiento</h4>
            <canvas id="evolutionLineChart"></canvas>
          </div>
        </div>
      </div>
      <div class="mt-5 p-4 rounded shadow" style="background-color: #e8f5e9;">
        <h4 class="text-success">Ejercicios resueltos</h4>
        <p class="fs-5"><strong><?= $total_resueltos ?> / <?= $total_preguntas ?></strong> ejercicios completados en esta competencia.</p>
      </div>
      <div class="mt-4 p-4 rounded shadow" style="background-color: #ffebee;">
        <h4 class="text-danger">Errores más comunes</h4>
        <ul>
          <?php foreach($errores as $e) echo "<li>$e</li>"; ?>
        </ul>
      </div>
      <div class="mt-4 p-4 rounded shadow" style="background-color: #ede7f6;">
        <h4 class="text-purple">Logros obtenidos</h4>
        <ul>
          <?php foreach($logros as $l) echo "<li>⭐ $l</li>"; ?>
        </ul>
      </div>
      <div class="mt-4 p-4 rounded shadow" style="background-color: #f3e5f5;">
        <h4 class="text-primary">Recomendaciones para mejorar</h4>
        <ul>
          <?php foreach($recomendaciones as $r) echo "<li><strong>$r</strong></li>"; ?>
        </ul>
      </div>
    </div>

  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const progresoLabels = <?= json_encode($habilidadesLabels) ?>;
const progresoDatos = <?= json_encode($progresoHabilidades) ?>;
const semanas = <?= json_encode($evolucionSemanas) ?>;
const evolucionDatos = <?= json_encode($puntajesEvolucion) ?>;

const colores = [
  'rgba(255, 99, 132, 0.7)',
  'rgba(54, 162, 235, 0.7)',
  'rgba(255, 206, 86, 0.7)',
  'rgba(75, 192, 192, 0.7)'
];

new Chart(document.getElementById('progressBarChart'), {
  type: 'bar',
  data: {
    labels: progresoLabels,
    datasets: [{
      label: 'Puntaje',
      data: progresoDatos,
      backgroundColor: progresoLabels.map((_, i) => colores[i % colores.length]),
      borderColor: progresoLabels.map((_, i) => colores[i % colores.length].replace('0.7', '1')),
      borderWidth: 2,
      borderRadius: 8
    }]
  },
  options: {
    plugins: {
      title: {
        display: true,
        text: 'Progreso por habilidad',
        font: { size: 18 }
      }
    },
    scales: {
      y: {
        beginAtZero: true,
        max: 100
      }
    }
  }
});

const ctx2 = document.getElementById('evolutionLineChart').getContext('2d');
const gradient = ctx2.createLinearGradient(0, 0, 0, 400);
gradient.addColorStop(0, 'rgba(54, 162, 235, 0.4)');
gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');
new Chart(ctx2, {
  type: 'line',
  data: {
    labels: semanas,
    datasets: [{
      label: 'Puntaje',
      data: evolucionDatos,
      fill: true,
      backgroundColor: gradient,
      borderColor: 'rgba(54, 162, 235, 1)',
      borderWidth: 3,
      pointBackgroundColor: 'rgba(255, 99, 132, 1)',
      tension: 0.4
    }]
  }
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
