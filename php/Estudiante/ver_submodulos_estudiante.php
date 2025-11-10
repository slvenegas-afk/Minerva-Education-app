<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Inicia la sesión si aún no está activa, para poder usar datos del usuario.
}
include '../conectar.php'; // Incluye el archivo que conecta con la base de datos.
include '../auth.php'; // Incluye el archivo que verifica si el usuario tiene permiso para acceder a esta página.

// Mostrar errores por si acaso
ini_set('display_errors', 1); // Configura PHP para mostrar errores en pantalla.
ini_set('display_startup_errors', 1); // Configura PHP para mostrar errores al iniciar.
error_reporting(E_ALL); // Configura para que se muestren todos los errores posibles.

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // Obtiene el ID del usuario desde la sesión o usa 0 si no existe.
$usuario = [ // Define valores por defecto para el usuario.
    'nombre' => 'Usuario', // Nombre genérico.
    'apellido' => '', // Apellido vacío.
    'tipo_usuario' => '', // Tipo de usuario vacío.
    'foto' => 'Recursos/Perfil/fotoperfil.png' // Foto de perfil por defecto.
];

// Cargar datos del usuario
if ($id_usuario) { // Si hay un ID de usuario válido.
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // Consulta para obtener los datos del usuario.
    $stmt = $conn->prepare($sql); // Prepara la consulta para ejecutarla.
    $stmt->bind_param("i", $id_usuario); // Asocia el ID del usuario a la consulta.
    $stmt->execute(); // Ejecuta la consulta.
    $res = $stmt->get_result(); // Obtiene el resultado de la consulta.
    if ($res->num_rows > 0) { // Si se encontraron datos del usuario.
        $usuario = $res->fetch_assoc(); // Guarda los datos del usuario en la variable.
        if (empty($usuario['foto'])) { // Si no hay foto de perfil.
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // Usa la foto por defecto.
        }
    }
    $stmt->close(); // Cierra la consulta para liberar recursos.
}

if (!isset($_GET['id_modulo']) || !is_numeric($_GET['id_modulo'])) {
    die("No se recibió el ID del módulo."); // Si no se recibe un ID de módulo válido, detiene la ejecución y muestra un mensaje.
}

$id_modulo = (int)$_GET['id_modulo']; // Convierte el ID del módulo recibido en un número entero para mayor seguridad.

// Define las actividades disponibles en el módulo.
$actividades = [
    "diario_reflexion" => [ // Configuración para la actividad "Diario de Reflexión".
        "nombre" => "Diario de Reflexión", // Nombre de la actividad.
        "archivo" => "actividad_diario.php", // Archivo que se abrirá al seleccionar esta actividad.
        "icono" => "📖", // Icono que representa la actividad.
        "titulo_default" => "Reflexión", // Título por defecto para esta actividad.
        "forzar_aparicion" => true // Indica que esta actividad siempre debe aparecer, incluso si no hay datos.
    ],
    "preguntas" => [ // Configuración para la actividad "Actividad ABCD".
        "nombre" => "Actividad ABCD", // Nombre de la actividad.
        "archivo" => "actividad_preguntas.php", // Archivo que se abrirá al seleccionar esta actividad.
        "icono" => "🧠", // Icono que representa la actividad.
        "titulo_default" => "Pregunta", // Título por defecto para esta actividad.
        "campo_fecha" => "fecha_creacion" // Campo que indica la fecha de creación de la actividad.
    ],
    "emparejar" => [ // Configuración para la actividad "Empareja y Aprende".
        "nombre" => "Empareja y Aprende", // Nombre de la actividad.
        "archivo" => "actividad_emparejar.php", // Archivo que se abrirá al seleccionar esta actividad.
        "icono" => "🧩" // Icono que representa la actividad.
    ],
    "tableros_virtuales" => [ // Configuración para la actividad "Tablero Virtual".
        "nombre" => "Tablero Virtual", // Nombre de la actividad.
        "archivo" => "actividad_tablero.php", // Archivo que se abrirá al seleccionar esta actividad.
        "icono" => "🖊️" // Icono que representa la actividad.
    ]
];

$tarjetas = [];
// Inicializa un arreglo vacío donde se almacenarán las tarjetas de actividades.

foreach ($actividades as $tabla => $info) {
    // Recorre cada actividad definida en el arreglo $actividades.
    // $tabla es el nombre de la tabla en la base de datos, y $info contiene la configuración de la actividad.

    if ($tabla === "diario_reflexion") {
        // Si la actividad es "Diario de Reflexión".
        $stmt = $conn->prepare("SELECT id, fecha FROM $tabla WHERE id_modulo = ?");
        // Prepara una consulta para obtener los diarios de reflexión asociados al módulo actual.
        $stmt->bind_param("i", $id_modulo);
        // Asocia el ID del módulo a la consulta.
        $stmt->execute();
        // Ejecuta la consulta.
        $resultado = $stmt->get_result();
        // Obtiene los resultados de la consulta.

        if ($resultado->num_rows > 0) {
            // Si hay diarios registrados en la base de datos.
            while ($fila = $resultado->fetch_assoc()) {
                // Recorre cada fila obtenida de la consulta.
                $tarjetas[] = [
                    "nombre" => $info["nombre"], // Nombre de la actividad.
                    "archivo" => $info["archivo"], // Archivo asociado a la actividad.
                    "icono" => $info["icono"], // Icono que representa la actividad.
                    "id" => $fila["id"], // ID del diario.
                    "titulo" => $info["titulo_default"], // Título por defecto de la actividad.
                    "fecha" => $fila["fecha"] // Fecha del diario.
                ];
                // Agrega la información del diario como una tarjeta al arreglo $tarjetas.
            }
        } else {
            // Si no hay diarios registrados.
            $tarjetas[] = [
                "nombre" => $info["nombre"], // Nombre de la actividad.
                "archivo" => $info["archivo"], // Archivo asociado a la actividad.
                "icono" => $info["icono"], // Icono que representa la actividad.
                "id" => 0, // ID por defecto (0 indica que no hay registros).
                "titulo" => $info["titulo_default"], // Título por defecto de la actividad.
                "fecha" => "Siempre disponible" // Mensaje indicando que siempre está disponible.
            ];
            // Agrega una tarjeta por defecto al arreglo $tarjetas.
        }
    } elseif ($tabla === "preguntas") {
        // Si la actividad es "Actividad ABCD".
        $stmt = $conn->prepare("SELECT id_pregunta, fecha_creacion FROM $tabla WHERE id_modulo = ?");
        // Prepara una consulta para obtener las preguntas asociadas al módulo actual.
        $stmt->bind_param("i", $id_modulo);
        // Asocia el ID del módulo a la consulta.
        $stmt->execute();
        // Ejecuta la consulta.
        $resultado = $stmt->get_result();
        // Obtiene los resultados de la consulta.
        $contador = 1;
        // Inicializa un contador para numerar las preguntas.

        while ($fila = $resultado->fetch_assoc()) {
            // Recorre cada fila obtenida de la consulta.
            $tarjetas[] = [
                "nombre" => $info["nombre"], // Nombre de la actividad.
                "archivo" => $info["archivo"], // Archivo asociado a la actividad.
                "icono" => $info["icono"], // Icono que representa la actividad.
                "id" => $fila["id_pregunta"], // ID de la pregunta.
                "titulo" => $info["titulo_default"] . " " . $contador++, // Título de la pregunta con numeración.
                "fecha" => $fila["fecha_creacion"] // Fecha de creación de la pregunta.
            ];
            // Agrega la información de la pregunta como una tarjeta al arreglo $tarjetas.
        }
    } else {
        // Para otras actividades distintas a "Diario de Reflexión" y "Actividad ABCD".
        $stmt = $conn->prepare("SELECT id, titulo, fecha_creacion FROM $tabla WHERE id_modulo = ?");
        // Prepara una consulta para obtener las actividades asociadas al módulo actual.
        $stmt->bind_param("i", $id_modulo);
        // Asocia el ID del módulo a la consulta.
        $stmt->execute();
        // Ejecuta la consulta.
        $resultado = $stmt->get_result();
        // Obtiene los resultados de la consulta.

        while ($fila = $resultado->fetch_assoc()) {
            // Recorre cada fila obtenida de la consulta.
            $tarjetas[] = [
                "nombre" => $info["nombre"], // Nombre de la actividad.
                "archivo" => $info["archivo"], // Archivo asociado a la actividad.
                "icono" => $info["icono"], // Icono que representa la actividad.
                "id" => $fila["id"], // ID de la actividad.
                "titulo" => $fila["titulo"] ?: "(Sin título)", // Título de la actividad o "(Sin título)" si está vacío.
                "fecha" => $fila["fecha_creacion"] // Fecha de creación de la actividad.
            ];
            // Agrega la información de la actividad como una tarjeta al arreglo $tarjetas.
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Actividades del Módulo</title>
     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png">
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2">

    <style>
      .titulo {
    background: linear-gradient(to right, #5563ccff, rgba(33, 90, 236, 1));
    /* Aplica un fondo con un degradado de azul oscuro a un tono más claro. */
    color: white;
    /* Define el color del texto como blanco. */
    padding: 1.5rem;
    /* Agrega un espacio interno de 1.5 rem alrededor del contenido. */
    border-radius: 20px;
    /* Redondea las esquinas del contenedor con un radio de 20px. */
    margin: 2rem 2rem 1.5rem;
    /* Agrega un margen externo: 2 rem arriba y a los lados, 1.5 rem abajo. */
    text-align: center;
    /* Centra el texto horizontalmente. */
    font-weight: 600;
    /* Hace que el texto sea más grueso. */
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    /* Agrega una sombra suave debajo del contenedor. */
}

h1 {
    text-align: center;
    /* Centra el texto horizontalmente. */
    color: #333;
    /* Define el color del texto como gris oscuro. */
    margin-bottom: 40px;
    /* Agrega un margen inferior de 40px. */
}

.contenedor-actividades {
    display: grid;
    /* Usa un diseño de cuadrícula para organizar las actividades. */
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    /* Define columnas flexibles con un ancho mínimo de 260px y máximo de 1fr (fracción del espacio disponible). */
    gap: 20px;
    /* Agrega un espacio de 20px entre las columnas y filas. */
}

.tarjeta {
    background-color: #b7dfffff;
    /* Define un fondo azul claro para las tarjetas. */
    border-radius: 12px;
    /* Redondea las esquinas de las tarjetas con un radio de 12px. */
    padding: 20px;
    /* Agrega un espacio interno de 20px alrededor del contenido. */
    box-shadow: 0 5px 12px rgba(0, 0, 0, 0.1);
    /* Agrega una sombra suave debajo de las tarjetas. */
    transition: transform 0.3s ease, background-color 0.3s ease;
    /* Define una transición suave para los cambios de tamaño y color al interactuar con las tarjetas. */
    text-align: center;
    /* Centra el contenido de las tarjetas horizontalmente. */
}

.tarjeta:hover {
    transform: scale(1.03);
    /* Aumenta ligeramente el tamaño de la tarjeta al pasar el ratón por encima. */
    background-color: #71bdf1ff;
    /* Cambia el fondo a un azul más oscuro al pasar el ratón por encima. */
}

.icono {
    font-size: 48px;
    /* Define un tamaño grande para los iconos (48px). */
    margin-bottom: 15px;
    /* Agrega un margen inferior de 15px debajo del icono. */
}

.titulo-actividad {
    font-size: 20px;
    /* Define un tamaño de fuente de 20px para el título de la actividad. */
    font-weight: 600;
    /* Hace que el texto sea más grueso. */
    color: #222;
    /* Define el color del texto como gris oscuro. */
    margin-bottom: 5px;
    /* Agrega un margen inferior de 5px debajo del título. */
}

.fecha {
    font-size: 14px;
    /* Define un tamaño de fuente pequeño (14px) para las fechas. */
    color: #666;
    /* Define el color del texto como gris claro. */
    margin-bottom: 10px;
    /* Agrega un margen inferior de 10px debajo de la fecha. */
}

.btn {
    display: inline-block;
    /* Hace que el botón sea un elemento en línea con comportamiento de bloque. */
    background-color: #007bff;
    /* Define un fondo azul para el botón. */
    color: white;
    /* Define el color del texto como blanco. */
    padding: 10px 20px;
    /* Agrega un espacio interno de 10px arriba/abajo y 20px a los lados. */
    border-radius: 6px;
    /* Redondea las esquinas del botón con un radio de 6px. */
    text-decoration: none;
    /* Elimina el subrayado del texto del botón. */
    transition: background-color 0.3s;
    /* Define una transición suave para los cambios de color al interactuar con el botón. */
}

.btn:hover {
    background-color: #0056b3;
    /* Cambia el fondo del botón a un azul más oscuro al pasar el ratón por encima. */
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
      

<h1 class="titulo">Actividades del Módulo</h1>
<!-- Muestra un título principal para la sección de actividades del módulo. 
     La clase "titulo" aplica estilos definidos en el archivo CSS, como un fondo con degradado y texto centrado. -->

<div class="contenedor-actividades">
    <!-- Contenedor principal que organiza las actividades en un diseño de cuadrícula. 
         La clase "contenedor-actividades" usa CSS para definir un diseño responsivo con columnas flexibles. -->

    <?php foreach ($tarjetas as $actividad): ?>
        <!-- Recorre el arreglo $tarjetas, que contiene información sobre las actividades del módulo. 
             Por cada actividad, se genera una tarjeta con los datos correspondientes. -->

        <div class="tarjeta">
            <!-- Contenedor individual para cada actividad. 
                 La clase "tarjeta" aplica estilos como fondo, bordes redondeados y efectos al pasar el ratón. -->

            <div class="icono"><?= htmlspecialchars($actividad["icono"]) ?></div>
            <!-- Muestra el icono de la actividad. 
                 htmlspecialchars se usa para evitar problemas de seguridad como inyección de código. -->

            <div class="titulo-actividad"><?= htmlspecialchars($actividad["nombre"]) ?></div>
            <!-- Muestra el nombre de la actividad, como "Diario de Reflexión" o "Actividad ABCD". 
                 htmlspecialchars asegura que el texto se muestre de forma segura. -->

            <div class="fecha">🗂 <?= htmlspecialchars($actividad["titulo"]) ?></div>
            <!-- Muestra el título específico de la actividad, como "Reflexión" o "Pregunta 1". 
                 El icono "🗂" se usa como decoración. -->

            <div class="fecha">📅 <?= htmlspecialchars($actividad["fecha"]) ?></div>
            <!-- Muestra la fecha asociada a la actividad, como la fecha de creación o "Siempre disponible". 
                 El icono "📅" se usa como decoración. -->

            <a class="btn" href="<?= htmlspecialchars($actividad["archivo"]) ?>?id=<?= $actividad["id"] ?>&id_modulo=<?= $id_modulo ?>">Ver actividad</a>
            <!-- Botón que lleva al archivo correspondiente para realizar la actividad. 
                 htmlspecialchars asegura que los valores en la URL sean seguros. 
                 Se pasan como parámetros el ID de la actividad y el ID del módulo. -->
        </div>
        <!-- Fin de la tarjeta individual para una actividad. -->
    <?php endforeach; ?>
    <!-- Fin del bucle que recorre todas las actividades. -->
</div>
<!-- Fin del contenedor principal de actividades. -->

</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</html>
