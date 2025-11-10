<?php
session_start(); // Inicia la sesión para saber quién está usando la página

include '../conectar.php'; // Trae el archivo que abre la conexión con la base de datos
include '../auth.php'; // Verifica que el usuario tenga permiso para usar esta página

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Comprueba si el formulario se envió con POST
    $id_estudiante = $_SESSION['id'] ?? 0; // Toma el id del estudiante desde la sesión o pone 0 si no existe
    $respuestas = $_POST['respuestas'] ?? []; // Recoge todas las respuestas enviadas o un arreglo vacío si no hay

    if ($id_estudiante == 0) { // Si no hay un estudiante válido en sesión
        die("Sesión no válida. Por favor, vuelve a iniciar sesión."); // Muestra un mensaje y detiene todo
    }

    foreach ($respuestas as $id_pregunta_simulacro => $respuesta) { // Recorre cada respuesta enviada
        $id_pregunta_simulacro = (int)$id_pregunta_simulacro; // Asegura que el id de la pregunta sea un número
        $respuesta = $conn->real_escape_string($respuesta); // Limpia el texto de la respuesta para evitar problemas al guardar

        // Verifica si la respuesta es correcta
        $consulta = $conn->query("SELECT opcion_correcta FROM preguntas_simulacro WHERE id = $id_pregunta_simulacro"); // Pide a la base cuál es la opción correcta de esa pregunta

        $correcta = 0; // Por defecto marca la respuesta como incorrecta
        if ($fila = $consulta->fetch_assoc()) { // Si la base devolvió la fila de la pregunta
            $correcta = ($respuesta === $fila['opcion_correcta']) ? 1 : 0; // Compara la respuesta enviada con la correcta y pone 1 si coincide
        }

        // Inserta la respuesta en la tabla respuestas_simulacro
        $conn->query("INSERT INTO respuestas_simulacro 
            (id_estudiante, id_pregunta_simulacro, respuesta, correcta)
            VALUES ($id_estudiante, $id_pregunta_simulacro, '$respuesta', $correcta)"); // Guarda la respuesta y si fue correcta o no
    }

    // Redirige a la página de simulacros del estudiante
    header("Location:Simulacros_estudiante.php"); // Envía al usuario de vuelta a la lista de simulacros
    exit(); // Para la ejecución para asegurar que no se ejecute nada más después de la redirección
} else {
    echo "❌ Método no permitido."; // Si no se usó POST, muestra que no está permitido
}




