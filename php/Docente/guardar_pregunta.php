<?php
session_start(); // inicia la sesión para poder usar datos guardados entre páginas
include '../conectar.php'; // trae la conexión a la base de datos (para poder guardar la pregunta)

$id_modulo = $_GET['id_modulo'] ?? 0; // toma el id del módulo desde la URL o deja 0 si no viene

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // verifica que la página recibió datos vía formulario
    // Recolectar los datos del formulario
    $id_modulo = isset($_POST['id_modulo']) ? intval($_POST['id_modulo']) : 0; // toma el id del módulo enviado por el formulario y lo asegura como número
    $enunciado = $_POST['enunciado'] ?? ''; // toma el texto de la pregunta o cadena vacía si falta
    $opciones = $_POST['opciones'] ?? []; // toma el arreglo de opciones enviado o un arreglo vacío

    $correcta = $opciones['correcta'] ?? ''; // opción marcada como correcta
    $incorrecta = $opciones['incorrecta'] ?? ''; // opción incorrecta
    $lleva_error = $opciones['lleva_error'] ?? ''; // opción que "lleva al error"
    $error_comun = $opciones['error_comun'] ?? ''; // opción con error común
    $clave = $_POST['clave'] ?? ''; // ayuda o clave de la pregunta
    $retro = $_POST['retroalimentacion'] ?? ''; // texto de retroalimentación
    $id_competencia = isset($_POST['id_competencia']) ? intval($_POST['id_competencia']) : null; // id de la competencia seleccionada

    // Validar que id_competencia no esté vacío
    if (!$id_competencia) { // si no se eligió competencia
        die("❌ Debes seleccionar una competencia válida."); // mostrar aviso y parar
    }

    // Manejo del archivo (si se subió)
    $archivo_nombre = ''; // variable para guardar el nombre del archivo si existe
    if (isset($_FILES['archivo_pregunta']) && $_FILES['archivo_pregunta']['error'] === UPLOAD_ERR_OK) { // si llegó un archivo sin errores
        $archivo_tmp = $_FILES['archivo_pregunta']['tmp_name']; // ruta temporal del archivo subido
        $archivo_original = $_FILES['archivo_pregunta']['name']; // nombre original del archivo
        $ext = pathinfo($archivo_original, PATHINFO_EXTENSION); // obtiene la extensión del archivo (no usada después pero la calcula)
        $archivo_nombre = uniqid() . '_' . $archivo_original; // crea un nombre único para evitar choques entre archivos
        $ruta_destino = "../../Recursos/Módulos/" . $archivo_nombre; // carpeta final donde se guardará el archivo

        if (!move_uploaded_file($archivo_tmp, $ruta_destino)) { // intenta mover el archivo desde la carpeta temporal
            die("❌ Error al subir el archivo."); // si falla, muestra un error y para la ejecución
        }
    }

    // Preparar la consulta
    $sql = "INSERT INTO preguntas 
            (id_modulo, enunciado, archivo, opcion_correcta, opcion_incorrecta, opcion_lleva_error, opcion_error_comun, clave, retroalimentacion, id_competencia, fecha_creacion)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"; // instrucción para guardar la pregunta en la base

    $stmt = $conn->prepare($sql); // prepara la consulta para ejecutarla con los datos
    $stmt->bind_param(
        'issssssssi', // tipos de datos esperados: entero, cadena,... entero
        $id_modulo, // id del módulo
        $enunciado, // texto de la pregunta
        $archivo_nombre, // nombre del archivo subido (o cadena vacía)
        $correcta, // opción correcta
        $incorrecta, // opción incorrecta
        $lleva_error, // opción que lleva al error
        $error_comun, // opción con error común
        $clave, // ayuda o clave
        $retro, // retroalimentación
        $id_competencia // id de la competencia
    );

    if ($stmt->execute()) { // ejecuta la consulta y si todo sale bien
        echo "<script>
            alert('✅ Pregunta guardada exitosamente');
            window.location.href = 'gestion_preguntas_modulos.php?id_modulo=$id_modulo'; 
        </script>"; // avisa al usuario y lo redirige a la lista de preguntas del módulo
    } else {
        echo "❌ Error al guardar: " . $stmt->error; // muestra el error si falló la inserción
    }

    $stmt->close(); // cierra la consulta preparada para liberar recursos
    $conn->close(); // cierra la conexión a la base de datos
} else {
    echo "⛔ Acceso no permitido."; // si no se accedió por POST, muestra mensaje de acceso no válido
}
?>