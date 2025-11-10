<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si no hay sesión iniciada
    session_start(); // inicia la sesión para usar $_SESSION
}
include '../conectar.php'; // incluye el archivo que crea la conexión a la BD y deja $conn disponible
include '../auth.php'; // incluye lógica de autenticación/autorización (p. ej. verifica permisos)
ini_set('display_errors', 1); // habilita la visualización de errores (útil en desarrollo)
ini_set('display_startup_errors', 1); // muestra errores ocurridos al iniciar PHP
error_reporting(E_ALL); // configura el nivel de reporte de errores a mostrar todos

// Obtener el ID del usuario desde la sesión
$id_usuario = $_SESSION['id'] ?? 0; // toma id de sesión o 0 si no existe

// Información por defecto del usuario (evita avisos si la BD no devuelve datos)
$usuario = [
    'nombre' => 'Usuario', // nombre por defecto
    'apellido' => '', // apellido por defecto
    'tipo_usuario' => '', // tipo por defecto
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta por defecto de la foto
];

// Si el usuario está autenticado, cargar sus datos
if ($id_usuario) { // si existe un id de sesión válido
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // consulta parametrizada
    $stmt = $conn->prepare($sql); // prepara la consulta para evitar inyección SQL
    if ($stmt) { // verifica que la preparación haya sido exitosa
        $stmt->bind_param("i", $id_usuario); // enlaza el parámetro id (entero)
        $stmt->execute(); // ejecuta la consulta preparada
        $res = $stmt->get_result(); // obtiene el conjunto de resultados

        if ($res && $res->num_rows > 0) { // si hay resultados
            $usuario_bd = $res->fetch_assoc(); // obtiene la fila como arreglo asociativo

            // Asegurar que no haya campos nulos y asignar al arreglo $usuario
            $usuario['nombre'] = $usuario_bd['nombre'] ?? 'Usuario'; // asigna nombre o valor por defecto
            $usuario['apellido'] = $usuario_bd['apellido'] ?? ''; // asigna apellido o vacío
            $usuario['tipo_usuario'] = $usuario_bd['tipo_usuario'] ?? ''; // asigna tipo o vacío
            $usuario['foto'] = !empty($usuario_bd['foto']) ? $usuario_bd['foto'] : 'Recursos/Perfil/fotoperfil.png'; // usa la foto si existe, sino la por defecto
        }

        $stmt->close(); // cierra el statement para liberar recursos
    }
}


$id_estudiante = $_GET['id'] ?? 0; // obtiene el id del estudiante desde la query string o 0 si no existe
if ($id_estudiante == 0) die("⚠ No se seleccionó un estudiante."); // si no se pasó id, termina con mensaje

// Traer datos estudiante (nombre, apellido, correo)
$sql = "SELECT nombre, apellido, correo FROM usuarios WHERE id = ?"; // consulta parametrizada para el estudiante
$stmt = $conn->prepare($sql); // prepara la consulta
$stmt->bind_param("i", $id_estudiante); // enlaza el id del estudiante
$stmt->execute(); // ejecuta la consulta
$result = $stmt->get_result(); // obtiene el resultado
$estudiante = $result->fetch_assoc(); // obtiene los datos del estudiante como arreglo asociativo
?>
<!DOCTYPE html> <!-- declara documento HTML5 -->
<html lang="es"> <!-- establece idioma español -->
<head>
    <meta charset="UTF-8"> <!-- define codificación UTF-8 -->
    <title>Detalles del Estudiante</title> <!-- título de la pestaña -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> <!-- carga Chart.js para gráficos -->
      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- íconos de Bootstrap -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- Font Awesome -->
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- favicon -->
 <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos principal con versionado -->

   <!-- estilos en línea para la página --> <style> 
       /* 🎨 ESTILOS GENERALES */


h1 {
    text-align: center; /* centra el título principal */
    font-size: 2.2rem; /* tamaño de fuente */
    margin-top: 20px; /* margen superior */
    color: #2c3e50; /* color del texto */
    text-shadow: 1px 1px 3px rgba(0,0,0,0.1); /* sombra ligera */
}

h2 {
    color: #34495e; /* color del subtítulo */
    margin-top: 30px; /* margen superior */
    border-left: 5px solid #3498db; /* línea decorativa a la izquierda */
    padding-left: 10px; /* espacio entre la línea y el texto */
    font-size: 1.5rem; /* tamaño de fuente */
}

/* 🌸 CONTENEDOR DE PESTAÑAS */
.tab-container {
    display: flex; /* usa flexbox para las pestañas */
    justify-content: center; /* centra horizontalmente */
    margin: 20px auto; /* márgenes verticales y centrado horizontal */
    gap: 15px; /* espacio entre pestañas */
}

.tab {
    padding: 12px 20px; /* espacio interno */
    cursor: pointer; /* cursor puntero al pasar */
    border-radius: 25px; /* bordes redondeados */
    background: #ecf0f1; /* fondo gris claro */
    color: #2c3e50; /* color del texto */
    font-weight: 600; /* negrita intermedia */
    transition: all 0.3s ease-in-out; /* transición suave */
    box-shadow: 0 3px 6px rgba(0,0,0,0.1); /* sombra sutil */
}

.tab:hover {
    background: #3498db; /* color al pasar el ratón */
    color: white; /* texto blanco al hover */
    transform: translateY(-2px); /* efecto de elevación */
}

.tab.active {
    background: linear-gradient(135deg, #3498db, #2980b9); /* fondo degradado para pestaña activa */
    color: white; /* texto blanco */
    box-shadow: 0 4px 12px rgba(0,0,0,0.2); /* sombra más pronunciada */
}

/* 📊 CONTENIDO */
.content {
    display: none; /* por defecto contenido oculto */
    padding: 25px; /* espacio interior */
    margin: 20px auto; /* márgenes y centrado */
    max-width: 1000px; /* ancho máximo */
    background: white; /* fondo blanco */
    border-radius: 15px; /* bordes redondeados */
    box-shadow: 0 6px 15px rgba(0,0,0,0.1); /* sombra */
    animation: fadeIn 0.5s ease-in-out; /* animación de aparición */
}

.content.active {
    display: block; /* muestra contenido activo */
}

/* ✨ TABLAS */
table {
    width: 100%; /* ancho completo */
    border-collapse: collapse; /* colapsa bordes */
    margin-top: 15px; /* margen superior */
    overflow: hidden; /* oculta desbordes */
    border-radius: 12px; /* bordes redondeados */
    box-shadow: 0 3px 10px rgba(0,0,0,0.1); /* sombra */
}

th {
    background: linear-gradient(135deg, #2980b9, #3498db); /* fondo degradado para encabezados */
    color: white; /* texto blanco */
    padding: 12px; /* padding en celdas del header */
    font-size: 1rem; /* tamaño de fuente */
}

td {
    padding: 10px; /* padding en celdas */
    background: #fdfdfd; /* fondo claro para celdas */
    transition: 0.2s; /* transición para hover */
}

tr:nth-child(even) td {
    background: #f7fbff; /* fondo alterno para filas pares */
}

tr:hover td {
    background: #eaf2fb; /* fondo al pasar el ratón */
    transform: scale(1.01); /* leve escalado al hover */
}

/* 📈 GRÁFICOS */
.chart-container {
    width: 70%; /* ancho relativo para contenedor de gráfico */
    max-width: 500px; /* ancho máximo */
    margin: 30px auto; /* margen y centrado */
    padding: 15px; /* padding interno */
    background: #ffffff; /* fondo blanco */
    border-radius: 20px; /* bordes redondeados */
    box-shadow: 0 4px 14px rgba(0,0,0,0.15); /* sombra */
    transition: transform 0.3s ease-in-out; /* transición en hover */
}

.chart-container:hover {
    transform: scale(1.05); /* escala al pasar el ratón */
}

/* 🌟 ANIMACIÓN */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); } /* estado inicial */
    to { opacity: 1; transform: translateY(0); } /* estado final */
}

/* 📩 INFO DEL ESTUDIANTE */
p {
    text-align: center; /* centra párrafos */
    font-size: 1.1rem; /* tamaño de fuente */
    margin-top: 10px; /* margen superior */
    color: #555; /* color gris */
}

b {
    color: #2c3e50; /* color en negrita para etiquetas */
}

    </style> <!-- fin de estilos -->
</head>
<body>
    
<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> <!-- ícono de lista dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del menú offcanvas -->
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

<div class="container-fluid"> <!-- contenedor fluido Bootstrap -->
  <div class="row flex-nowrap"> <!-- fila sin wrap para sidebar + contenido -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- sidebar visible en md+ -->
      <h4 class="text-center text-white">DOCENTE</h4> <!-- título del sidebar -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a>
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a>
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con padding -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y perfil -->
        <div class="d-flex align-items-center"> <!-- bloque con logo -->
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del sitio -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto del logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- bloque con acciones y perfil -->
          <a href="mensajes.php" class="position-relative text-dark"> <!-- enlace a mensajes -->
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- ícono de mensajes -->
          </a>
         <a href="Configuracion_docente.php"> <!-- enlace a configuración -->
 <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario escapada para evitar XSS -->
         </a>


          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario escapado -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>
       <!--Volver-->
 <div>
  <a href="estadisticas_estudiante.php" class="btn-circle mt-3"> <!-- botón circular para volver a estadísticas -->
    <i class="bi bi-arrow-left"></i> <!-- ícono de flecha izquierda -->
  </a>
  </div>

</a>
    <h1>Detalles de <?php echo $estudiante['nombre']." ".$estudiante['apellido']; ?></h1> <!-- muestra el nombre completo del estudiante -->
    <p><b>Correo:</b> <?php echo $estudiante['correo']; ?></p> <!-- muestra el correo del estudiante -->

    <!-- Pestañas -->
    <div class="tab-container"> <!-- contenedor de pestañas -->
        <div class="tab active" data-target="preguntas">Preguntas</div> <!-- pestaña activa por defecto -->
        <div class="tab" data-target="simulacros">Simulacros</div> <!-- pestaña de simulacros -->
    </div>

   <!-- Preguntas -->
<div id="preguntas" class="content active"> <!-- sección de preguntas visible por defecto -->
    <h2>Preguntas contestadas</h2> <!-- subtítulo -->

    <?php
    // Consultar correctas e incorrectas por competencia
    $sql = "SELECT c.nombre AS competencia,
                   COUNT(p.id_pregunta) AS total_preguntas,
                   SUM(CASE WHEN r.correcta = 1 THEN 1 ELSE 0 END) AS correctas
            FROM preguntas p
            INNER JOIN competencias c ON p.id_competencia = c.id_competencia
            LEFT JOIN respuestas_estudiante r ON r.id_pregunta = p.id_pregunta AND r.id_estudiante = ?
            GROUP BY c.id_competencia"; // consulta que agrupa por competencia y cuenta correctas
    $stmt = $conn->prepare($sql); // prepara la consulta
    $stmt->bind_param("i", $id_estudiante); // enlaza el id del estudiante
    $stmt->execute(); // ejecuta la consulta
    $res = $stmt->get_result(); // obtiene resultados

    $dataComp = []; // inicializa arreglo para datos por competencia
    while ($row = $res->fetch_assoc()) { // recorre cada fila del resultado
        $incorrectas = $row['total_preguntas'] - $row['correctas']; // calcula incorrectas
        $dataComp[] = [ // agrega objeto con los totales por competencia
            "nombre" => $row['competencia'],
            "total" => $row['total_preguntas'],
            "correctas" => $row['correctas'],
            "incorrectas" => $incorrectas
        ];
    }

    // Mostrar tabla de detalle de competencias
    echo "<table><tr><th>Competencia</th><th>Preguntas totales</th><th>Correctas</th><th>Incorrectas</th></tr>";
    foreach ($dataComp as $d) { // itera los datos y construye filas
        echo "<tr>
            <td>{$d['nombre']}</td>
            <td>{$d['total']}</td>
            <td>{$d['correctas']}</td>
            <td>{$d['incorrectas']}</td>
        </tr>";
    }
    echo "</table>"; // cierra la tabla
    ?>
    
    <div class="chart-container"><canvas id="chartIdentificar"></canvas></div> <!-- canvas para competencia Identificar -->
    <div class="chart-container"><canvas id="chartComprender"></canvas></div> <!-- canvas para Comprender -->
    <div class="chart-container"><canvas id="chartReflexionar"></canvas></div> <!-- canvas para Reflexionar -->

    <script>
    const dataComp = <?php echo json_encode($dataComp); ?>; // pasa los datos PHP a JS en formato JSON

    // Función para crear gráfico por competencia
    function crearGrafico(idCanvas, nombre, correctas, incorrectas) {
        new Chart(document.getElementById(idCanvas), {
            type: 'doughnut', // tipo de gráfico
            data: {
                labels: ["Correctas", "Incorrectas"], // etiquetas
                datasets: [{
                    data: [correctas, incorrectas], // datos
                    backgroundColor: ["#27ae60", "#e74c3c"] // colores para segmentos
                }]
            },
            options: {
                plugins: {
                    title: { display: true, text: nombre } // muestra título con el nombre de la competencia
                }
            }
        });
    }

    dataComp.forEach(c => { // recorre cada competencia y crea el gráfico correspondiente
        if (c.nombre === "Identificar") {
            crearGrafico("chartIdentificar", c.nombre, c.correctas, c.incorrectas);
        }
        if (c.nombre === "Comprender") {
            crearGrafico("chartComprender", c.nombre, c.correctas, c.incorrectas);
        }
        if (c.nombre === "Reflexionar") {
            crearGrafico("chartReflexionar", c.nombre, c.correctas, c.incorrectas);
        }
    });
    </script>
</div>


    

    <!-- Simulacros -->
    <div id="simulacros" class="content"> <!-- sección de simulacros, oculta por defecto -->
        <h2>Simulacros realizados</h2> <!-- subtítulo -->
        <?php
        $sql = "SELECT s.nombre AS simulacro, COUNT(r.id) AS total_respuestas,
                       SUM(r.correcta = 1) AS correctas, MAX(r.fecha_respuesta) AS ultima_fecha
                FROM respuestas_simulacro r
                INNER JOIN preguntas_simulacro ps ON r.id_pregunta_simulacro = ps.id
                INNER JOIN simulacros s ON ps.id_simulacro = s.id
                WHERE r.id_estudiante = ?
                GROUP BY s.id"; // consulta que resume rendimiento por simulacro
        $stmt = $conn->prepare($sql); // prepara la consulta
        $stmt->bind_param("i", $id_estudiante); // enlaza id del estudiante
        $stmt->execute(); // ejecuta la consulta
        $res = $stmt->get_result(); // obtiene resultados

        $totalPregSim = 0; $correctasSim = 0; // inicializa contadores acumulados
        echo "<table><tr><th>Simulacro</th><th>Respuestas</th><th>Correctas</th><th>Última vez</th></tr>";
        while ($row = $res->fetch_assoc()) { // recorre cada fila de resultados
            $totalPregSim += $row['total_respuestas']; // suma respuestas totales
            $correctasSim += $row['correctas']; // suma correctas totales
            echo "<tr>
                <td>{$row['simulacro']}</td>
                <td>{$row['total_respuestas']}</td>
                <td>{$row['correctas']}</td>
                <td>{$row['ultima_fecha']}</td>
            </tr>"; // imprime fila con datos del simulacro
        }
        echo "</table>"; // cierra la tabla
        ?>
        <div class="chart-container">
            <canvas id="chartSimulacros"></canvas> <!-- canvas para gráfico de simulacros -->
        </div>
        <script>
        new Chart(document.getElementById("chartSimulacros"), { // crea gráfico de barras
            type: 'bar',
            data: {
                labels: ["Correctas", "Incorrectas"], // ejes
                datasets: [{
                    label: "Rendimiento en simulacros", // etiqueta del dataset
                    data: [<?php echo $correctasSim; ?>, <?php echo $totalPregSim - $correctasSim; ?>], // datos desde PHP
                    backgroundColor: ["#27ae60", "#e74c3c"] // colores
                }]
            }
        });
        </script>
    </div>

 

    <script>
        // Cambio de pestañas (interactividad)
        const tabs = document.querySelectorAll(".tab"); // obtiene todas las pestañas
        const contents = document.querySelectorAll(".content"); // obtiene todos los contenidos
        tabs.forEach(tab => { // por cada pestaña agrega evento click
            tab.addEventListener("click", () => {
                tabs.forEach(t => t.classList.remove("active")); // quita clase activa de todas
                contents.forEach(c => c.classList.remove("active")); // oculta todos los contenidos
                tab.classList.add("active"); // marca la pestaña clicada como activa
                document.getElementById(tab.dataset.target).classList.add("active"); // muestra el contenido asociado
            });
        });
    </script>
</body>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script> <!-- carga JS de Bootstrap  -->
</html>
