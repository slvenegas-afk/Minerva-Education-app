<?php
if (session_status() === PHP_SESSION_NONE) { // Comprueba si no hay una sesión activa
    session_start(); // Abre la sesión para poder usar datos del usuario entre páginas
}
include '../conectar.php'; // Trae el archivo que conecta con la base de datos
include '../auth.php'; // Verifica que el usuario tenga permiso para ver esta página
$id_modulo = $_GET['id_modulo'] ?? 0; // Lee el id del módulo desde la URL o usa 0 si no viene
// Mostrar errores por si acaso
ini_set('display_errors', 1); // Pide que se muestren errores en pantalla mientras desarrollas
ini_set('display_startup_errors', 1); // Pide que se muestren errores que ocurren al iniciar PHP
error_reporting(E_ALL); // Muestra todos los tipos de error para ayudar a encontrar problemas

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // Toma el id del usuario desde la sesión o pone 0 si no existe
$usuario = [ // Crea un arreglo con valores por defecto para mostrar si faltan datos reales
    'nombre' => 'Usuario', // Nombre que se mostrará si no hay nombre real
    'apellido' => '', // Apellido por defecto vacío
    'tipo_usuario' => '', // Tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // Ruta de la foto por defecto si no existe en la BD
];

// Cargar datos del usuario
if ($id_usuario) { // Si hay un id de usuario en la sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // Consulta para pedir los datos del usuario
    $stmt = $conn->prepare($sql); // Prepara la consulta para evitar problemas con el texto
    $stmt->bind_param("i", $id_usuario); // Inserta el id del usuario en la consulta preparada
    $stmt->execute(); // Ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // Guarda el resultado que devuelve la base
    if ($res->num_rows > 0) { // Si encontró el usuario
        $usuario = $res->fetch_assoc(); // Toma los datos reales del usuario
        if (empty($usuario['foto'])) { // Si la foto está vacía
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // Usa la foto por defecto
        }
    }
    $stmt->close(); // Cierra la consulta preparada para liberar recursos
}
// Verificar si se envió el ID de la actividad emparejar por URL
if (!isset($_GET['id'])) { // Si no llegó el id de la actividad en la URL
    echo "No hay actividad de emparejar disponible."; // Muestra mensaje sencillo
    exit; // Para la ejecución para no seguir sin actividad
}

$id_actividad = (int) $_GET['id']; // Convierte a número entero el id recibido

// Consultar la actividad emparejar específica por su ID
$sql = "SELECT * FROM emparejar WHERE id = $id_actividad"; // Consulta para traer los datos del juego
$result = $conn->query($sql); // Ejecuta la consulta y guarda el resultado

if ($result->num_rows == 0) { // Si no hay filas (actividad no encontrada)
    echo "No hay actividad de emparejar disponible."; // Muestra mensaje
    exit; // Para la ejecución
}

$actividad = $result->fetch_assoc(); // Toma los datos de la actividad encontrada

// Traer las parejas desordenadas asociadas a esa actividad
$sql_parejas = "SELECT concepto, definicion FROM emparejar_parejas WHERE id_emparejar = $id_actividad"; // Consulta para sacar pares
$parejas_result = $conn->query($sql_parejas); // Ejecuta la consulta de parejas

$conceptos = []; // Arreglo vacío para guardar los conceptos
$definiciones = []; // Arreglo vacío para guardar las definiciones

while ($row = $parejas_result->fetch_assoc()) { // Recorre cada fila de parejas devuelta
    $conceptos[] = $row['concepto']; // Añade el concepto al arreglo
    $definiciones[] = $row['definicion']; // Añade la definición al arreglo
}

shuffle($conceptos); // Mezcla los conceptos para mostrarlos en orden aleatorio
shuffle($definiciones); // Mezcla las definiciones para mostrarlas en orden aleatorio
?>

<!DOCTYPE html> <!-- Indica que el documento es HTML5 -->
<html lang="es"> <!-- Define el idioma de la página -->
<head>
    <meta charset="UTF-8"> <!-- Codificación de caracteres para evitar problemas con acentos -->
    <title>Actividad de Emparejar</title> <!-- Texto que aparece en la pestaña del navegador -->
     <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> <!-- Trae estilos rápidos con Bootstrap -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet"> <!-- Iconos Font Awesome -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"> <!-- Iconos de Bootstrap -->
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- Favicon del sitio -->
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- Hoja de estilos del proyecto -->
    <style>
     
       

.actividad {
    background: #ffffff; /* Fondo blanco para la caja de la actividad */
    padding: 30px 40px; /* Espacio dentro de la caja */
    border-radius: 15px; /* Esquinas redondeadas */
    max-width: 900px; /* Ancho máximo de la caja */
    margin: auto; /* Centra la caja en la página */
    box-shadow: 0 15px 25px rgba(0, 0, 0, 0.1); /* Sombra suave alrededor */
    transition: transform 0.3s ease; /* Efecto suave al pasar el ratón */
}

.actividad:hover {
    transform: scale(1.01); /* Eleva ligeramente la caja al pasar el ratón */
}

h2 {
    color: #2b77e6; /* Color del título */
    text-align: center; /* Centra el título */
    margin-bottom: 30px; /* Espacio debajo del título */
    font-size: 28px; /* Tamaño de la letra del título */
    border-bottom: 2px solid #ccc; /* Línea debajo del título */
    padding-bottom: 10px; /* Espacio debajo del título dentro de la línea */
}

.parejas {
    display: flex; /* Organiza las columnas en fila */
    justify-content: space-between; /* Deja espacio entre columnas */
    gap: 50px; /* Separación entre columnas */
    margin-top: 25px; /* Margen arriba */
}

.columna {
    flex: 1; /* Cada columna ocupa espacio proporcional */
}

.item {
    background: #e8f0fe; /* Fondo de cada caja de concepto */
    border: 1px solid #b8c5dc; /* Borde suave */
    padding: 12px 15px; /* Espacio dentro de la caja */
    margin-bottom: 12px; /* Separación entre cajas */
    border-radius: 10px; /* Esquinas redondeadas */
    transition: background 0.3s ease; /* Efecto suave al pasar el ratón */
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05); /* Sombra leve */
}

.item:hover {
    background: #d0e4ff; /* Cambia el fondo al pasar el ratón */
}

select {
    width: 100%; /* Selector ocupa todo el ancho disponible */
    padding: 10px; /* Espacio dentro del selector */
    margin-top: 6px; /* Margen arriba */
    border-radius: 8px; /* Esquinas redondeadas */
    border: 1px solid #ccc; /* Borde del selector */
    background-color: #f9f9f9; /* Fondo del selector */
    font-size: 15px; /* Tamaño de la letra dentro del selector */
}

.btn {
    margin-top: 25px; /* Margen arriba para el botón */
    padding: 12px 28px; /* Espacio dentro del botón */
    background: linear-gradient(to right, #2b77e6, #4c9efc); /* Degradado de color */
    color: white; /* Color del texto del botón */
    font-size: 16px; /* Tamaño de letra del botón */
    border: none; /* Sin borde visible */
    border-radius: 8px; /* Esquinas redondeadas */
    cursor: pointer; /* Cursor de mano para indicar clicable */
    display: block; /* Muestra el botón como bloque para centrarlo */
    margin-left: auto; /* Centra horizontalmente */
    margin-right: auto; /* Centra horizontalmente */
    transition: background 0.3s ease; /* Efecto suave al cambiar color */
}

.btn:hover {
    background: linear-gradient(to right, #2267c6, #3889e0); /* Cambio de color al pasar el ratón */
}

.resultado {
    font-weight: bold; /* Texto en negrita para el resultado */
    margin-top: 30px; /* Margen arriba */
    text-align: center; /* Centra el texto */
    font-size: 18px; /* Tamaño de letra del resultado */
    color: #333; /* Color del texto del resultado */
}
 .botones {
            text-align: center; /* Centra los botones de navegación */
            margin-top: 20px; /* Espacio arriba */
        }
        .botones a, .botones button {
            background-color: #007bff; /* Fondo azul para los botones */
            color: white; /* Texto blanco */
            padding: 10px 25px; /* Espacio dentro del botón */
            text-decoration: none; /* Quita subrayado de enlaces */
            border: none; /* Sin borde visible */
            border-radius: 5px; /* Esquinas redondeadas */
            margin: 5px; /* Margen alrededor */
        }
        .botones a:hover, .botones button:hover {
            background-color: #0056b3; /* Color más oscuro al pasar el ratón */
        }

    </style>
</head>
<body>
    <!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- Panel lateral que se abre en móviles -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">ESTUDIANTE</h5> <!-- Título del menú móvil -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- Botón para cerrar el menú -->
  </div>
  <div class="offcanvas-body"> <!-- Enlaces rápidos dentro del menú -->
    <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
    <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
    <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
    <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
    <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
    <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
    <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
  </div>
</div>

<div class="container-fluid"> <!-- Contenedor principal de la página -->
  <div class="row flex-nowrap"> <!-- Fila que contiene la barra lateral y el contenido -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- Barra lateral fija en pantallas grandes -->
      <h4 class="text-center text-white">ESTUDIANTE</h4> <!-- Etiqueta que identifica el menú -->
      <a href="Inicio_estudiante.php"><i class="bi bi-mortarboard-fill"></i> Aprende</a>
      <a href="Simulacros_estudiante.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="Tips_estudiante.php"><i class="bi bi-lightbulb-fill"></i> Tips</a>
      <a href="Foro_estudiante.php"><i class="bi bi-chat-fill"></i> Foro</a>
      <a href="clases_estudiante.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="Progreso_estudiante.php"><i class="bi bi-bar-chart-line-fill"></i> Progreso</a>
      <a href="Configuracion_estudiante.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- Columna principal con espacio interno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- Cabecera con logo y perfil -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- Logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- Texto junto al logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- Zona de iconos y foto del usuario -->
          <a href="notificaciones_estudiante.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- Icono de notificaciones -->
          </a>
          <a href="Configuracion_estudiante.php"> <!-- Enlace a configuración -->
          <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- Muestra la foto del usuario con seguridad -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- Muestra el nombre del usuario protegido -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- Enlace para cerrar sesión -->
        </div>
      </header>

    <div class="actividad"> <!-- Caja principal de la actividad -->
        <h2><?php echo htmlspecialchars($actividad['titulo']); ?></h2> <!-- Muestra el título de la actividad protegido -->
        <p><?php echo htmlspecialchars($actividad['descripcion']); ?></p> <!-- Muestra la descripción protegida -->

        <form method="post"> <!-- Formulario que envía las respuestas para verificar -->
            <div class="parejas"> <!-- Contenedor con dos columnas: conceptos y definiciones -->
                <div class="columna"> <!-- Columna de conceptos -->
                    <h3>Conceptos</h3>
                    <?php foreach ($conceptos as $index => $concepto): ?> <!-- Recorre cada concepto mezclado -->
                        <div class="item"> <!-- Caja que muestra el concepto -->
                            <?php echo htmlspecialchars($concepto); ?> <!-- Muestra el texto del concepto con seguridad -->
                            <input type="hidden" name="conceptos[]" value="<?php echo htmlspecialchars($concepto); ?>"> <!-- Guarda el concepto en un campo oculto para enviar -->
                        </div>
                    <?php endforeach; ?> <!-- Fin del bucle de conceptos -->
                </div>

                <div class="columna"> <!-- Columna de definiciones -->
                    <h3>Definiciones</h3>
                    <?php foreach ($conceptos as $index => $concepto): ?> <!-- Repite tantas selecciones como conceptos hay -->
                        <select name="definiciones[]"> <!-- Selector donde elegir la definición para cada concepto -->
                            <option value="">Selecciona una definición</option> <!-- Opción por defecto -->
                            <?php foreach ($definiciones as $def): ?> <!-- Recorre todas las definiciones mezcladas -->
                                <option value="<?php echo htmlspecialchars($def); ?>"><?php echo htmlspecialchars($def); ?></option> <!-- Opción con la definición segura -->
                            <?php endforeach; ?> <!-- Fin del bucle de definiciones -->
                        </select>
                    <?php endforeach; ?> <!-- Fin del bucle que crea los select -->
                </div>
            </div>

            <button class="btn" type="submit" name="verificar">Verificar</button> <!-- Botón para enviar y comprobar las parejas -->
        </form>

        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['conceptos'], $_POST['definiciones'])) { // Si se envió el formulario con conceptos y definiciones
            $correctas = 0; // Inicializa contador de respuestas correctas
            $total = count($_POST['conceptos']); // Calcula cuántas parejas se intentaron

            for ($i = 0; $i < $total; $i++) { // Recorre cada pareja enviada
                $c = $conn->real_escape_string($_POST['conceptos'][$i]); // Toma el concepto y lo limpia para usar en la consulta
                $d = $conn->real_escape_string($_POST['definiciones'][$i]); // Toma la definición y la limpia

                $verificar_sql = "SELECT * FROM emparejar_parejas WHERE id_emparejar = $id_actividad AND concepto = '$c' AND definicion = '$d'"; // Consulta que busca coincidencia exacta
                $verificar_result = $conn->query($verificar_sql); // Ejecuta la consulta de verificación

                if ($verificar_result->num_rows > 0) { // Si encontró la pareja en la base
                    $correctas++; // Suma una respuesta correcta
                }
            }

            if ($correctas == $total) { // Si todas las parejas son correctas
                echo "<p class='resultado' style='color:green;'>¡Correcto! Todas las parejas son válidas.</p>"; // Mensaje de éxito
            } else { // Si alguna está mal
                echo "<p class='resultado' style='color:red;'>Algunas parejas están incorrectas. Intenta de nuevo.</p>"; // Mensaje de fallo
            }
        }
        ?>
        <div class="botones"> <!-- Bloque con botones de navegación -->
            <a href="ver_submodulos_estudiante.php?id_modulo=<?= $id_modulo ?>">Volver a actividades</a> <!-- Enlace para volver a la lista de actividades del módulo -->
        </div>
    </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- Scripts de Bootstrap necesarios para componentes -->
</html>




