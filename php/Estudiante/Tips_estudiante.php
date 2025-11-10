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

// Consultar todos los tips
$sql = "SELECT * FROM tips ORDER BY fecha_creacion DESC"; // Consulta para obtener todos los tips ordenados por fecha de creación
$resultado = $conn->query($sql); // Ejecuta la consulta y guarda el resultado

// Emojis posibles para adornar los tips
$emojis = ['💡', '📘', '🧠', '🎯', '📝', '📚', '🧭', '📌']; // Lista de emojis que se usarán para decorar los tips
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"> <!-- Define la codificación de caracteres para que se vean bien los acentos -->
    <title>Tips</title> <!-- Título de la página -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- Incluye estilos de Bootstrap -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- Incluye iconos de Font Awesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- Incluye iconos de Bootstrap -->
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- Icono que aparece en la pestaña -->
    <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- Hoja de estilos personalizada -->
    <style>
        .titulo {
            background: linear-gradient(to right, #FCD34D, rgba(212, 162, 11, 1)); /* Fondo con degradado */
            color: #78350F; /* Color del texto */
            padding: 1.5rem; /* Espaciado interno */
            border-radius: 20px; /* Bordes redondeados */
            margin: 2rem 2rem 1.5rem; /* Margen alrededor */
            text-align: center; /* Centra el texto */
            font-weight: 600; /* Texto más grueso */
            box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* Sombra suave */
        }

        .tip-card {
            background-color: #ffffff; /* Fondo blanco para cada tarjeta de tip */
            padding: 1.5rem; /* Espaciado interno */
            margin: 1.5rem auto; /* Margen superior e inferior */
            border-radius: 15px; /* Bordes redondeados */
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1); /* Sombra suave */
            width: 90%; /* Ancho del 90% del contenedor */
            max-width: 800px; /* Ancho máximo */
            transition: transform 0.3s, box-shadow 0.3s; /* Efecto suave al pasar el ratón */
            position: relative; /* Posiciona elementos dentro de la tarjeta */
            overflow: hidden; /* Oculta contenido que se salga de la tarjeta */
        }

        .tip-card:hover {
            transform: scale(1.02); /* Aumenta ligeramente el tamaño al pasar el ratón */
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15); /* Sombra más grande al pasar el ratón */
        }

        .tip-card h3 {
            margin-top: 0; /* Sin margen superior */
            color: #00796b; /* Color del texto del título */
            font-size: 1.5rem; /* Tamaño del texto del título */
        }

        .tip-card p {
            color: #333; /* Color del texto */
            line-height: 1.5; /* Altura de línea para mejor legibilidad */
        }

        .archivo-tip a {
            color: #007BFF; /* Color azul para los enlaces */
            font-weight: bold; /* Texto en negrita */
            text-decoration: none; /* Sin subrayado */
        }

        .archivo-tip a:hover {
            text-decoration: underline; /* Subraya el enlace al pasar el ratón */
        }

        .tip-fecha {
            font-size: 0.9rem; /* Tamaño pequeño para la fecha */
            color: #777; /* Color gris para la fecha */
            margin-top: 1rem; /* Margen superior */
            display: block; /* Muestra la fecha como un bloque */
        }

        .emoji {
            font-size: 2rem; /* Tamaño grande para el emoji */
            position: absolute; /* Posiciona el emoji dentro de la tarjeta */
            top: 15px; /* Posición superior */
            right: 20px; /* Posición derecha */
        }

        .no-tips {
            text-align: center; /* Centra el texto */
            color: #999; /* Color gris */
            font-size: 1.2rem; /* Tamaño del texto */
        }
    </style>
</head>
<body>
    <!-- Botón para mostrar el menú en pantallas pequeñas -->
    <button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
        <i class="bi bi-list"></i> <!-- Icono de lista dentro del botón -->
    </button>

    <!-- Menú offcanvas -->
    <div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- Título del menú -->
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- Botón para cerrar el menú -->
        </div>
        <div class="offcanvas-body">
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
        <div class="row flex-nowrap">
            <!-- Sidebar -->
            <div class="sidebar col-md-3 col-lg-2 d-none d-md-block">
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
                <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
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

                <h2 class="titulo">Tips para el Estudiante</h2> <!-- Título principal de la sección -->

                <?php
                if ($resultado->num_rows > 0) { // Comprueba si hay tips disponibles
                    while ($row = $resultado->fetch_assoc()) { // Recorre cada tip
                        $emoji = $emojis[array_rand($emojis)]; // Selecciona un emoji aleatorio
                        echo "<div class='tip-card'>"; // Contenedor del tip
                        echo "<div class='emoji'>{$emoji}</div>"; // Muestra el emoji
                        echo "<h3>" . htmlspecialchars($row['titulo']) . "</h3>"; // Muestra el título del tip
                        echo "<p>" . nl2br(htmlspecialchars($row['descripcion'])) . "</p>"; // Muestra la descripción del tip

                        if (!empty($row['archivo'])) { // Si hay un archivo adjunto
                            echo "<p class='archivo-tip'>📎 <a href='../Recursos/Tips/" . urlencode($row['archivo']) . "' target='_blank'>Ver archivo adjunto</a></p>";
                            // Muestra un enlace para descargar el archivo adjunto
                        }

                        echo "<span class='tip-fecha'>📅 Publicado el: " . date('d/m/Y', strtotime($row['fecha_creacion'])) . "</span>";
                        // Muestra la fecha de publicación del tip
                        echo "</div>"; // Cierra el contenedor del tip
                    }
                } else {
                    echo "<p class='no-tips'>No hay tips disponibles por el momento.</p>"; // Mensaje si no hay tips
                }
                ?>

                <footer class="text-center mt-5">
                    <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a></p>
                    <!-- Pie de página con enlaces -->
                </footer>
            </div>
        </div>
    </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- Scripts de Bootstrap -->
</html>

