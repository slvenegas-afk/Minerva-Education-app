
<?php
// Si no hay una sesión iniciada, iniciarla para poder usar datos del usuario
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Trae el archivo que establece la conexión con la base de datos
include '../conectar.php';

// Toma el id del usuario desde la sesión; si no existe, usa 0
$id_usuario = $_SESSION['id'] ?? 0;  // ID del usuario que creó el módulo

// Toma el título enviado por el formulario; si no existe, usar cadena vacía
$titulo = $_POST['titulo'] ?? '';
// Toma la descripción enviada por el formulario; si no existe, usar cadena vacía
$descripcion = $_POST['descripcion'] ?? '';
// Toma el nivel enviado por el formulario; si no existe, usar cadena vacía
$nivel = $_POST['nivel'] ?? '';

// Validar que los campos obligatorios no estén vacíos
if (empty($titulo) || empty($descripcion) || empty($nivel)) {
    // Muestra un mensaje en rojo indicando que faltan datos
    echo "<p style='color:red;'>❌ Todos los campos son obligatorios.</p>";
    // Muestra un enlace para volver a la página de gestión de módulos
    echo "<a href='gestion_modulos_docente.php'>🔙 Volver</a>";
    // Detiene la ejecución para no intentar guardar datos incompletos
    exit;
}

// Prepara la instrucción para insertar el nuevo módulo en la base de datos
$sql = "INSERT INTO modulos (titulo, descripcion, nivel, fecha_creacion, id_usuario) VALUES (?, ?, ?, NOW(), ?)";
$stmt = $conn->prepare($sql);

// Une los valores recibidos al lugar correspondiente de la instrucción preparada
$stmt->bind_param("ssii", $titulo, $descripcion, $nivel, $id_usuario);

// Ejecuta la inserción y comprueba si salió bien
if ($stmt->execute()) {
    // Si se guardó, redirige de nuevo a la lista de módulos
    header("Location: gestion_modulos_docente.php");
    exit;
} else {
    // Si hubo un error, lo muestra en pantalla
    echo "Error al guardar el módulo: " . $conn->error;
}

// Cierra la instrucción preparada para liberar recursos
$stmt->close();
// Cierra la conexión con la base de datos
$conn->close();
?>
