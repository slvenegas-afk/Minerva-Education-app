<?php
include '../conectar.php'; // trae el archivo que conecta con la base de datos
include '../auth.php'; // verifica que el usuario tenga permiso para ver esta página
// Consulta de datos de todos los estudiantes
$sql = "SELECT u.id, u.nombre, 
               COUNT(r.id) AS total_preguntas,
               SUM(r.correcta = 1) AS correctas,
               SUM(r.correcta = 0) AS incorrectas
        FROM usuarios u
        LEFT JOIN respuestas_estudiante r ON u.id = r.id_estudiante
        WHERE u.tipo_usuario = 'estudiante'
        GROUP BY u.id, u.nombre"; // pide nombre e resumen de respuestas por cada estudiante

$result = $conn->query($sql); // ejecuta la consulta y guarda el resultado

// Preparamos arrays para pasar a JavaScript
$nombres = []; // lista vacía que guardará los nombres
$porcentajes = []; // lista vacía que guardará los porcentajes de aciertos

if ($result) { // si la consulta devolvió algo
  while ($row = $result->fetch_assoc()) { // recorre cada fila del resultado
    $nombres[] = $row['nombre']; // añade el nombre a la lista
    $porcentaje = $row['total_preguntas'] > 0
                ? round(($row['correctas'] / $row['total_preguntas']) * 100, 1)
                : 0; // calcula el porcentaje de respuestas correctas o pone 0 si no hay preguntas
    $porcentajes[] = $porcentaje; // añade el porcentaje a la lista
  }
}
?>
<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es">
<head>
  <meta charset="UTF-8"> <!-- usa codificación UTF-8 para los textos -->
  <title>Progreso General Estudiante</title> <!-- título de la pestaña del navegador -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/> <!-- hace que se vea bien en móviles -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- trae estilos rápidos con Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- trae iconos -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- más iconos -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon del sitio -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos del proyecto -->
  <style>
    .card { /* estilo para tarjetas */
      border-radius: 20px; /* esquinas redondeadas */
      box-shadow: 0 5px 15px rgba(0,0,0,0.1); /* sombra suave */
      margin-bottom: 1.5rem; /* separación debajo */
    }
  
    .search-box { /* estilo de la caja de búsqueda */
      margin-bottom: 20px;
    }
    .highlight { /* estilo para nombre destacado */
      font-weight: bold;
      color: #3485efff;
    }
    #graficaProgresoEstudiantes { /* tamaño máximo de la gráfica */
      max-height: 400px;
    }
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
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del menú -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- cerrar menú -->
  </div>
  <div class="offcanvas-body">
    <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace a inicio -->
    <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace a módulos -->
    <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
    <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace a tips -->
    <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace al foro -->
    <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
    <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace a estadísticas -->
    <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid">
  <div class="row flex-nowrap">
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">DOCENTE</h4> <!-- rótulo fijo -->
      <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- acceso inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- acceso módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- acceso simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- acceso tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- acceso foro -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- acceso clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- acceso estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- acceso configuración -->
    </div>

    <div class="col-md-9 col-lg-10 px-4"> <!-- área principal -->
      <br>
      <div class="bg-primary text-white text-center rounded-4 p-3 mb-4">
        <h2>📊 Progreso General de Estudiantes</h2> <!-- encabezado principal -->
      </div>

      <input type="text" id="searchInput" class="form-control search-box" placeholder="🔍 Buscar estudiante por nombre..."> <!-- campo para filtrar estudiantes -->

      <?php
      $result = $conn->query($sql); // vuelve a ejecutar la misma consulta para mostrar tarjetas
      while ($row = $result->fetch_assoc()): // recorre cada estudiante
        $porcentaje = $row['total_preguntas'] > 0 
                    ? round(($row['correctas'] / $row['total_preguntas']) * 100, 1) 
                    : 0; // calcula el porcentaje de aciertos por estudiante
      ?>
      
      <div class="card p-3 estudiante" data-nombre="<?php echo strtolower($row['nombre']); ?>"> <!-- tarjeta por estudiante con atributo para búsqueda -->
        <h5 class="highlight"><?php echo $row['nombre']; ?></h5> <!-- nombre del estudiante -->
        <p>✅ Correctas: <?php echo $row['correctas']; ?> | ❌ Incorrectas: <?php echo $row['incorrectas']; ?> | 🧠 Total: <?php echo $row['total_preguntas']; ?></p> <!-- resumen rápido -->
        <div class="progress mb-2 w-100" style="height: 25px;" role="progressbar" aria-valuenow="<?php echo $porcentaje; ?>" aria-valuemin="0" aria-valuemax="100"> <!-- barra visual del progreso -->
  <div class="progress-bar bg-success text-center" style="width: <?php echo $porcentaje; ?>%;"> <!-- relleno según porcentaje -->
    <?php echo $porcentaje; ?>% <!-- muestra el número dentro de la barra -->
  </div>
</div>

      </div>
      <?php endwhile; ?> <!-- fin del bucle de tarjetas -->

      <!-- GRÁFICA COMPARATIVA -->
      <div class="card mt-5 p-4">
        <h5 class="text-center mb-3">📈 Comparativa de Progreso por Estudiante</h5> <!-- título de la gráfica -->
        <canvas id="graficaProgresoEstudiantes"></canvas> <!-- lienzo donde Chart.js dibujará la gráfica -->
      </div>
    </div>
  </div>
</div>

<!-- Búsqueda -->
<script>
  const input = document.getElementById('searchInput'); // selecciona el campo de búsqueda
  const estudiantes = document.querySelectorAll('.estudiante'); // toma todas las tarjetas de estudiantes

  input.addEventListener('input', function() { // cuando se escribe en el campo
    const filtro = this.value.toLowerCase(); // toma el texto y lo pasa a minúsculas
    estudiantes.forEach(est => { // revisa cada tarjeta
      const nombre = est.getAttribute('data-nombre'); // lee el nombre guardado en minúsculas
      est.style.display = nombre.includes(filtro) ? 'block' : 'none'; // muestra u oculta según coincidencia
    });
  });
</script>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script> <!-- trae la librería para gráficos -->
<script>
  const nombres = <?php echo json_encode($nombres); ?>; // pasa la lista de nombres a JavaScript
  const porcentajes = <?php echo json_encode($porcentajes); ?>; // pasa la lista de porcentajes a JavaScript

  // Generar colores aleatorios
  const colores = nombres.map(() => {
    const r = Math.floor(Math.random() * 200);
    const g = Math.floor(Math.random() * 200);
    const b = Math.floor(Math.random() * 200);
    return `rgba(${r}, ${g}, ${b}, 0.7)`; // crea un color con transparencia
  });

  const ctx = document.getElementById('graficaProgresoEstudiantes').getContext('2d'); // obtiene el contexto del canvas
  new Chart(ctx, { // crea la gráfica de barras
    type: 'bar',
    data: {
      labels: nombres, // etiquetas en el eje X
      datasets: [{
        label: '% de aciertos', // leyenda de la serie
        data: porcentajes, // datos a mostrar
        backgroundColor: colores, // colores de las barras
        borderColor: colores.map(c => c.replace('0.7', '1')), // bordes con más opacidad
        borderWidth: 1
      }]
    },
    options: {
      responsive: true, // adaptarse al tamaño de pantalla
      scales: {
        y: {
          beginAtZero: true, // empezar en 0
          max: 100, // máximo 100%
          title: {
            display: true,
            text: 'Porcentaje (%)' // etiqueta del eje Y
          }
        },
        x: {
          ticks: {
            autoSkip: false, // no omitir etiquetas automáticamente
            maxRotation: 90, // rotación máxima de las etiquetas
            minRotation: 45 // rotación mínima de las etiquetas
          }
        }
      },
      plugins: {
        tooltip: {
          callbacks: {
            label: ctx => `${ctx.raw}% correcto` // texto que aparece al pasar el ratón
          }
        },
        legend: {
          display: false // no mostrar leyenda
        },
        title: {
          display: true,
          text: 'Porcentaje de aciertos por estudiante' // título de la gráfica
        }
      }
    }
  });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- scripts de Bootstrap necesarios -->
</body>
</html>