<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si todavía no hay una sesión abierta
    session_start(); // abre la sesión para poder usar datos guardados del usuario
}
include '../conectar.php'; // incluye el archivo que conecta con la base de datos
include '../auth.php'; // incluye el archivo que verifica que el usuario puede ver esta página

$id_tablero = $_GET['id_tablero'] ?? 0; // toma el id del tablero desde la URL o usa 0 si no viene

if (!$id_tablero) { // si no hay un id válido
    echo "ID de tablero no válido."; // muestra un mensaje sencillo
    exit; // para la ejecución para que no siga sin id
}

// Obtener respuestas asociadas al tablero
$sql = "
    SELECT rt.respuesta, rt.fecha_respuesta, u.nombre AS estudiante
    FROM respuestas_tablero rt
    JOIN usuarios u ON rt.id_estudiante = u.id
    WHERE rt.id_tablero = ?
    ORDER BY rt.fecha_respuesta DESC
"; // prepara la consulta que pedirá las respuestas y el nombre del estudiante, ordenadas de más recientes a más antiguas

$stmt = $conn->prepare($sql); // prepara la consulta para usar el id de forma segura
$stmt->bind_param("i", $id_tablero); // pone el id del tablero dentro de la consulta preparada
$stmt->execute(); // ejecuta la consulta en la base de datos
$resultado = $stmt->get_result(); // guarda los resultados que devolvió la base
?>

<!DOCTYPE html> <!-- indica que el documento es HTML5 -->
<html lang="es">
<head>
    <meta charset="UTF-8"> <!-- define la codificación de texto como UTF-8 -->
    <title>Respuestas al Tablero</title> <!-- título que se ve en la pestaña del navegador -->
    <style>
        body {
            font-family: Arial, sans-serif; /* tipo de letra para la página */
            background: #f5f5f5; /* color de fondo suave */
            padding: 20px; /* espacio alrededor del contenido */
        }
        table {
            width: 100%; /* tabla ocupa todo el ancho disponible */
            border-collapse: collapse; /* quita los espacios entre celdas */
            background: white; /* fondo blanco para la tabla */
            box-shadow: 0 0 10px rgba(0,0,0,0.1); /* sombra suave alrededor */
        }
        th, td {
            padding: 10px; /* espacio dentro de cada celda */
            text-align: left; /* alinea el texto a la izquierda */
            border-bottom: 1px solid #ddd; /* línea fina bajo cada fila */
        }
        th {
            background: #007bff; /* fondo azul para las cabeceras */
            color: white; /* texto blanco en las cabeceras */
        }
        h2 {
            color: #333; /* color del título */
        }
        .volver {
            display: inline-block; /* se comporta como un botón en línea */
            margin-top: 15px; /* separación arriba */
            text-decoration: none; /* quita subrayado del enlace */
            background: #28a745; /* fondo verde para el botón */
            color: white; /* texto blanco */
            padding: 8px 12px; /* espacio dentro del botón */
            border-radius: 5px; /* esquinas redondeadas */
        }
    </style>
</head>
<body>
    <h2>📄 Respuestas de estudiantes al tablero</h2> <!-- título visible en la página -->

    <?php if ($resultado->num_rows > 0): ?> <!-- si hay al menos una respuesta -->
        <table> <!-- empieza la tabla para mostrar las respuestas -->
            <tr>
                <th>Estudiante</th> <!-- columna para el nombre del estudiante -->
                <th>Respuesta</th> <!-- columna para el texto de la respuesta -->
                <th>Fecha de Respuesta</th> <!-- columna para la fecha -->
            </tr>
            <?php while ($fila = $resultado->fetch_assoc()): ?> <!-- recorre cada fila del resultado -->
                <tr>
                    <td><?= htmlspecialchars($fila['estudiante']) ?></td> <!-- muestra el nombre del estudiante protegido contra caracteres raros -->
                    <td><?= htmlspecialchars($fila['respuesta']) ?></td> <!-- muestra la respuesta protegida -->
                    <td><?= $fila['fecha_respuesta'] ?></td> <!-- muestra la fecha tal cual vino -->
                </tr>
            <?php endwhile; ?> <!-- fin del bucle que muestra filas -->
        </table>
    <?php else: ?> <!-- si no hay respuestas -->
        <p>No hay respuestas registradas para este tablero.</p> <!-- mensaje informativo -->
    <?php endif; ?> <!-- fin de la condición sobre si hay resultados -->

    <a href="tablero_virtual_docente.php" class="volver">← Volver al historial</a> <!-- enlace para volver a la lista de tableros -->
</body>
</html>