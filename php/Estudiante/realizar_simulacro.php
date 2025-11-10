<?php
if (session_status() === PHP_SESSION_NONE) { // Comprueba si no hay una sesión activa
    session_start(); // Si no hay sesión, la inicia para poder usar datos del usuario
}
include '../conectar.php'; // Incluye el archivo que conecta con la base de datos
include '../auth.php'; // Incluye el archivo que verifica que el usuario tiene permiso para acceder a esta página

// Mostrar errores por si acaso
ini_set('display_errors', 1); // Configura PHP para mostrar errores en pantalla
ini_set('display_startup_errors', 1); // Configura PHP para mostrar errores que ocurren al iniciar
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

$id_estudiante = $_SESSION['id'] ?? 0; // Toma el id del estudiante desde la sesión o usa 0 si no existe
$id_simulacro = $_GET['id'] ?? 0; // Obtiene el id del simulacro desde la URL o usa 0 si no existe

if (!$id_simulacro || !$id_estudiante) { // Si no hay simulacro o estudiante válido
    echo "Datos inválidos."; // Muestra un mensaje de error
    exit; // Detiene la ejecución del código
}

// Obtener preguntas del simulacro
$sql = "SELECT * FROM preguntas_simulacro WHERE id_simulacro = ?"; // Consulta para obtener las preguntas del simulacro
$stmt = $conn->prepare($sql); // Prepara la consulta
$stmt->bind_param("i", $id_simulacro); // Asocia el id del simulacro a la consulta
$stmt->execute(); // Ejecuta la consulta
$result = $stmt->get_result(); // Obtiene el resultado de la consulta

$preguntas = []; // Inicializa un arreglo vacío para las preguntas
while ($row = $result->fetch_assoc()) { // Recorre cada fila del resultado
    $preguntas[] = $row; // Agrega cada pregunta al arreglo
}

// Obtener info del simulacro (nombre y tiempo)
$info = $conn->query("SELECT * FROM simulacros WHERE id = $id_simulacro")->fetch_assoc(); // Consulta para obtener información del simulacro
$nombre_simulacro = $info['nombre']; // Obtiene el nombre del simulacro
$tiempo_min = (!empty($info['tiempo']) && (int)$info['tiempo'] > 0) ? (int)$info['tiempo'] : 0; // Obtiene el tiempo del simulacro o 0 si no tiene límite
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Realizar Simulacro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- Estilos de Bootstrap -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- Iconos de Font Awesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- Iconos de Bootstrap -->
    <script src="https://unpkg.com/@lottiefiles/lottie-player@latest/dist/lottie-player.js"></script> <!-- Animaciones Lottie -->
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- Icono de la pestaña -->
    <link rel="stylesheet" href="../../css/estilo_principal.css"> <!-- Hoja de estilos personalizada -->
    <style>
        body {
            font-family: 'Segoe UI', sans-serif; /* Fuente principal */
            background: #eef2f7; /* Fondo claro */
            margin: 0;
            padding: 0;
        }
        .simulacro-container {
            max-width: 850px; /* Ancho máximo del contenedor */
            margin: 40px auto; /* Centra el contenedor horizontalmente */
            padding: 30px; /* Espaciado interno */
            border-radius: 20px; /* Bordes redondeados */
            background: #ffffff; /* Fondo blanco */
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1); /* Sombra suave */
        }
        .simulacro-container h2 {
            text-align: center; /* Centra el texto */
            color: #2d3436; /* Color del texto */
            font-size: 28px; /* Tamaño del texto */
            margin-bottom: 20px; /* Espaciado inferior */
        }
        #temporizador {
            text-align: center; /* Centra el texto */
            font-size: 20px; /* Tamaño del texto */
            font-weight: 600; /* Texto en negrita */
            color: #d63031; /* Color rojo */
            margin-bottom: 30px; /* Espaciado inferior */
        }
.pregunta {
    margin-bottom: 30px; /* Añade un espacio inferior entre cada pregunta */
    padding: 20px; /* Espaciado interno dentro del contenedor de la pregunta */
    background: #f9f9fb; /* Fondo claro para diferenciar las preguntas del fondo general */
    border-left: 5px solid #2980b9; /* Añade una línea de color azul a la izquierda para destacar */
    border-radius: 12px; /* Bordes redondeados para un diseño más suave */
    transition: 0.3s; /* Efecto de transición suave al interactuar con el elemento */
}

.pregunta h4 {
    font-size: 18px; /* Tamaño del texto del enunciado de la pregunta */
    color: #2c3e50; /* Color del texto del enunciado (gris oscuro) */
    margin-bottom: 15px; /* Espaciado inferior entre el enunciado y las opciones */
}

.opcion {
    display: block; /* Hace que cada opción ocupe toda la línea */
    padding: 10px 15px; /* Espaciado interno dentro de cada opción */
    margin-bottom: 8px; /* Espaciado inferior entre las opciones */
    border: 1px solid #dcdde1; /* Borde gris claro alrededor de cada opción */
    border-radius: 8px; /* Bordes redondeados para un diseño más suave */
    background: #fff; /* Fondo blanco para las opciones */
    cursor: pointer; /* Cambia el cursor a una mano al pasar sobre la opción */
    transition: background 0.2s ease; /* Efecto suave al cambiar el fondo al interactuar */
}

.opcion:hover {
    background: #ecf0f1; /* Cambia el fondo a un gris claro al pasar el cursor */
}

.opcion input {
    margin-right: 10px; /* Espaciado entre el botón de selección y el texto */
    transform: scale(1.2); /* Aumenta ligeramente el tamaño del botón de selección */
}

.btn-enviar {
    display: block; /* Hace que el botón ocupe toda la línea */
    margin: 30px auto 10px; /* Centra el botón y añade espaciado superior e inferior */
    padding: 14px 32px; /* Espaciado interno dentro del botón */
    background: #0984e3; /* Color de fondo azul del botón */
    color: #fff; /* Color del texto en blanco */
    border: none; /* Elimina el borde del botón */
    border-radius: 10px; /* Bordes redondeados para un diseño más suave */
    font-size: 18px; /* Tamaño del texto del botón */
    font-weight: bold; /* Hace el texto del botón más grueso */
    cursor: pointer; /* Cambia el cursor a una mano al pasar sobre el botón */
    transition: background 0.3s; /* Efecto suave al cambiar el fondo al interactuar */
}

.btn-enviar:hover {
    background: #74b9ff; /* Cambia el fondo del botón a un azul más claro al pasar el cursor */
}

@media screen and (max-width: 600px) { /* Estilos para pantallas pequeñas (menores a 600px) */
    .simulacro-container {
        margin: 20px 10px; /* Reduce el margen alrededor del contenedor */
        padding: 20px; /* Reduce el espaciado interno del contenedor */
    }

    .pregunta h4 {
        font-size: 16px; /* Reduce el tamaño del texto del enunciado para pantallas pequeñas */
    }

    .btn-enviar {
        width: 100%; /* Hace que el botón ocupe todo el ancho disponible */
    }
}
</style>

</head>
<body>
    <!-- Botón para mostrar el menú en pantallas pequeñas -->
    <button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
        <i class="bi bi-list"></i> <!-- Icono de lista dentro del botón -->
    </button>
    <!-- Este botón aparece solo en pantallas pequeñas y permite abrir el menú lateral -->

    <!-- Menú offcanvas -->
    <div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
        <!-- Contenedor del menú lateral que se desliza desde la izquierda -->
        <div class="offcanvas-header">
            <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- Título del menú -->
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- Botón para cerrar el menú -->
        </div>
        <div class="offcanvas-body">
            <!-- Enlaces del menú lateral -->
            <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- Enlace a la sección Aprende -->
            <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- Enlace a Simulacros -->
            <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- Enlace a Tips -->
            <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- Enlace al Foro -->
            <a href="clases_estudiante.php"><i class="bi bi-laptop"></i> Clases</a> <!-- Enlace a Clases -->
            <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- Enlace a Progreso -->
            <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- Enlace a Configuración -->
        </div>
    </div>

    <div class="container-fluid">
        <!-- Contenedor principal que ocupa todo el ancho de la pantalla -->
        <div class="row flex-nowrap">
            <!-- Sidebar -->
            <div class="sidebar col-md-3 col-lg-2 d-none d-md-block">
                <!-- Barra lateral visible solo en pantallas medianas y grandes -->
                <h4 class="text-center text-white">ESTUDIANTE</h4> <!-- Título de la barra lateral -->
                <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a> <!-- Enlace a Aprende -->
                <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- Enlace a Simulacros -->
                <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a> <!-- Enlace a Tips -->
                <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a> <!-- Enlace al Foro -->
                <a href="clases_estudiante.php"><i class="bi bi-laptop"></i> Clases</a> <!-- Enlace a Clases -->
                <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a> <!-- Enlace a Progreso -->
                <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- Enlace a Configuración -->
            </div>

            <!-- Contenido principal -->
            <div class="col py-3 px-4">
                <!-- Contenedor para el contenido principal de la página -->
                <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
                    <!-- Cabecera con el logo y los datos del usuario -->
                    <div class="d-flex align-items-center">
                        <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- Logo del proyecto -->
                        <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- Texto del logo -->
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <a href="notificaciones_estudiante.php" class="position-relative text-dark">
                            <i class="bi bi-envelope-fill fs-3"></i> <!-- Icono de notificaciones -->
                        </a>
                        <a href="Configuracion_estudiante.php">
                            <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img">
                            <!-- Muestra la foto del usuario de forma segura -->
                        </a>
                        <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- Muestra el nombre del usuario -->
                        <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- Enlace para cerrar sesión -->
                    </div>
                </header>

                <div class="simulacro-container">
                    <!-- Contenedor principal del simulacro -->
                    <h2>📘 Realizar Simulacro: <?= htmlspecialchars($nombre_simulacro) ?></h2>
                    <!-- Título del simulacro con el nombre dinámico -->
                    <div id="temporizador"></div> <!-- Contenedor para el temporizador -->
<?php if ($tiempo_min > 0): ?> 
    <!-- Si el simulacro tiene un límite de tiempo, se muestra el temporizador -->
    <div id="temporizador"></div> <!-- Contenedor donde se mostrará el temporizador -->
    <script>
        let tiempo = <?= $tiempo_min ?> * 60; // Convierte el tiempo en minutos a segundos
        function iniciarTemporizador() { 
            // Función para iniciar el temporizador
            const timer = document.getElementById("temporizador"); // Obtiene el elemento donde se mostrará el temporizador
            const intervalo = setInterval(() => { 
                // Configura un intervalo que se ejecuta cada segundo
                let minutos = Math.floor(tiempo / 60); // Calcula los minutos restantes
                let segundos = tiempo % 60; // Calcula los segundos restantes
                timer.textContent = `⏳ Tiempo restante: ${minutos}:${segundos < 10 ? '0' + segundos : segundos}`; 
                // Actualiza el texto del temporizador con el tiempo restante
                if (tiempo <= 0) { 
                    // Si el tiempo se agota
                    clearInterval(intervalo); // Detiene el temporizador
                    alert("¡Tiempo agotado! Se enviará automáticamente."); // Muestra una alerta al usuario
                    document.getElementById("formSimulacro").submit(); 
                    // Envía automáticamente el formulario del simulacro
                }
                tiempo--; // Resta un segundo al tiempo
            }, 1000); // Intervalo de 1 segundo
        }
        window.onload = iniciarTemporizador; 
        // Inicia el temporizador cuando se carga la página
    </script>
<?php else: ?>
    <!-- Si el simulacro no tiene límite de tiempo, se muestra este mensaje -->
    <div id="temporizador" style="text-align:center; font-weight:bold; color:green; margin-bottom:20px;">
        ⏳ Este simulacro no tiene límite de tiempo
    </div>
<?php endif; ?>

<form action="guardar_respuestas_simulacro.php" method="post" id="formSimulacro">
    <!-- Formulario que envía las respuestas del simulacro al archivo guardar_respuestas_simulacro.php -->
    <input type="hidden" name="id_simulacro" value="<?= $id_simulacro ?>">
    <!-- Campo oculto que envía el ID del simulacro para identificarlo en el servidor -->

    <?php foreach ($preguntas as $index => $preg): ?>
        <!-- Bucle que recorre todas las preguntas del simulacro -->
        <div class="pregunta">
            <!-- Contenedor para cada pregunta -->
            <h4><?= ($index + 1) ?>. <?= htmlspecialchars($preg['enunciado']) ?></h4>
            <!-- Muestra el número de la pregunta y su enunciado. htmlspecialchars se usa para evitar inyecciones de código -->

            <label class="opcion">
                <!-- Primera opción de respuesta -->
                <input type="radio" name="respuestas[<?= $preg['id'] ?>]" value="<?= htmlspecialchars($preg['opcion_correcta']) ?>" required>
                <!-- Botón de selección para la opción correcta. El atributo "required" obliga al usuario a seleccionar una opción -->
                <?= htmlspecialchars($preg['opcion_correcta']) ?>
                <!-- Muestra el texto de la opción correcta -->
            </label>

            <label class="opcion">
                <!-- Segunda opción de respuesta -->
                <input type="radio" name="respuestas[<?= $preg['id'] ?>]" value="<?= htmlspecialchars($preg['opcion_incorrecta']) ?>">
                <!-- Botón de selección para una opción incorrecta -->
                <?= htmlspecialchars($preg['opcion_incorrecta']) ?>
                <!-- Muestra el texto de la opción incorrecta -->
            </label>

            <label class="opcion">
                <!-- Tercera opción de respuesta -->
                <input type="radio" name="respuestas[<?= $preg['id'] ?>]" value="<?= htmlspecialchars($preg['opcion_lleva_error']) ?>">
                <!-- Botón de selección para una opción con error -->
                <?= htmlspecialchars($preg['opcion_lleva_error']) ?>
                <!-- Muestra el texto de la opción con error -->
            </label>

            <label class="opcion">
                <!-- Cuarta opción de respuesta -->
                <input type="radio" name="respuestas[<?= $preg['id'] ?>]" value="<?= htmlspecialchars($preg['opcion_error_comun']) ?>">
                <!-- Botón de selección para una opción con error común -->
                <?= htmlspecialchars($preg['opcion_error_comun']) ?>
                <!-- Muestra el texto de la opción con error común -->
            </label>
        </div>
        <!-- Fin del contenedor de la pregunta -->
    <?php endforeach; ?>
    <!-- Fin del bucle que recorre las preguntas -->

    <button type="submit" class="btn-enviar">Enviar Respuestas</button>
    <!-- Botón para enviar las respuestas seleccionadas al servidor -->
</form>
    </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>

