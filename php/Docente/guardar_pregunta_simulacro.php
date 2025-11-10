<?php
if (session_status() === PHP_SESSION_NONE) { // mira si aún no hay una sesión activa
    session_start(); // si no la hay, la inicia para poder usar datos guardados
}
include '../conectar.php'; // trae el archivo que conecta con la base de datos

// Verifica sesión válida
if (!isset($_SESSION['simulacro_id'], $_SESSION['pregunta_actual'], $_SESSION['total_preguntas'])) { // comprueba que estén las variables necesarias en la sesión
    header("Location: crear_simulacro.html"); // si faltan, envía al usuario de vuelta a la página para crear el simulacro
    exit; // detiene el script aquí para no seguir sin datos
}

// Recolectar variables
$simulacro_id = $_SESSION['simulacro_id']; // toma el id del simulacro guardado en la sesión
$enunciado = $_POST['enunciado']; // toma el texto de la pregunta enviado por el formulario
$opcion_correcta = $_POST['opcion_correcta']; // toma la opción correcta enviada
$opcion_incorrecta = $_POST['opcion_incorrecta']; // toma una opción incorrecta enviada
$opcion_lleva_error = $_POST['opcion_lleva_error']; // toma la opción que lleva al error
$opcion_error_comun = $_POST['opcion_error_comun']; // toma la opción con error común
$competencias_id = $_POST['competencias_id']; // toma el id de la competencia seleccionada

// Procesar archivo (si existe)
$archivoRuta = null; // inicia la variable que guardará la ruta del archivo como nula (sin archivo por defecto)
if (!empty($_FILES['archivo']['name'])) { // si se subió un archivo con el formulario
    $carpetaDestino = "../../Recursos/Simulacros/"; // define la carpeta donde se guardarán los archivos
    if (!is_dir($carpetaDestino)) { // si la carpeta no existe aún
        mkdir($carpetaDestino, 0777, true); // crea la carpeta con permisos y crea subcarpetas necesarias
    }

    $nombreArchivo = uniqid() . "_" . basename($_FILES['archivo']['name']); // crea un nombre único para evitar choques entre archivos
    $rutaCompleta = $carpetaDestino . $nombreArchivo; // arma la ruta completa donde se guardará el archivo

    if (move_uploaded_file($_FILES['archivo']['tmp_name'], $rutaCompleta)) { // mueve el archivo temporal a la carpeta destino
        $archivoRuta = $rutaCompleta; // si se movió bien, guarda la ruta en la variable para almacenar en la base
    }
}

// Insertar en base de datos
$stmt = $conn->prepare("INSERT INTO preguntas_simulacro 
    (id_simulacro, enunciado, opcion_correcta, opcion_incorrecta, opcion_lleva_error, opcion_error_comun, archivo, competencias_id) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"); // prepara la consulta para guardar la pregunta y sus datos
$stmt->bind_param("issssssi", 
    $simulacro_id, 
    $enunciado, 
    $opcion_correcta, 
    $opcion_incorrecta, 
    $opcion_lleva_error, 
    $opcion_error_comun, 
    $archivoRuta, 
    $competencias_id
); // liga los valores recogidos a la consulta preparada
$stmt->execute(); // ejecuta la consulta y guarda la nueva pregunta en la base

// Siguiente pregunta
$_SESSION['pregunta_actual']++; // aumenta en 1 el contador de preguntas actuales en la sesión

if ($_SESSION['pregunta_actual'] <= $_SESSION['total_preguntas']) { // si aún faltan preguntas por agregar
    header("Location: agregar_preguntas_simulacro.php"); // vuelve a la página para agregar la siguiente pregunta
} else {
    session_unset(); // si ya no quedan preguntas, borra las variables de la sesión
    session_destroy(); // cierra la sesión por completo
    header("Location: gestion_simulacros_docente.php"); // lleva al usuario a la lista de simulacros
}
exit; // termina la ejecución del script
// filepath: c:\xampp\htdocs\Minerva Education\php\Docente\guardar_pregunta_simulacro.php

if (session_status() === PHP_SESSION_NONE) { // mira si aún no hay una sesión activa
    session_start(); // si no la hay, la inicia para poder usar datos guardados
}
include '../conectar.php'; // trae el archivo que conecta con la base de datos

// Verifica sesión válida
if (!isset($_SESSION['simulacro_id'], $_SESSION['pregunta_actual'], $_SESSION['total_preguntas'])) { // comprueba que estén las variables necesarias en la sesión
    header("Location: crear_simulacro.html"); // si faltan, envía al usuario de vuelta a la página para crear el simulacro
    exit; // detiene el script aquí para no seguir sin datos
}

// Recolectar variables
$simulacro_id = $_SESSION['simulacro_id']; // toma el id del simulacro guardado en la sesión
$enunciado = $_POST['enunciado']; // toma el texto de la pregunta enviado por el formulario
$opcion_correcta = $_POST['opcion_correcta']; // toma la opción correcta enviada
$opcion_incorrecta = $_POST['opcion_incorrecta']; // toma una opción incorrecta enviada
$opcion_lleva_error = $_POST['opcion_lleva_error']; // toma la opción que lleva al error
$opcion_error_comun = $_POST['opcion_error_comun']; // toma la opción con error común
$competencias_id = $_POST['competencias_id']; // toma el id de la competencia seleccionada

// Procesar archivo (si existe)
$archivoRuta = null; // inicia la variable que guardará la ruta del archivo como nula (sin archivo por defecto)
if (!empty($_FILES['archivo']['name'])) { // si se subió un archivo con el formulario
    $carpetaDestino = "../../Recursos/Simulacros/"; // define la carpeta donde se guardarán los archivos
    if (!is_dir($carpetaDestino)) { // si la carpeta no existe aún
        mkdir($carpetaDestino, 0777, true); // crea la carpeta con permisos y crea subcarpetas necesarias
    }

    $nombreArchivo = uniqid() . "_" . basename($_FILES['archivo']['name']); // crea un nombre único para evitar choques entre archivos
    $rutaCompleta = $carpetaDestino . $nombreArchivo; // arma la ruta completa donde se guardará el archivo

    if (move_uploaded_file($_FILES['archivo']['tmp_name'], $rutaCompleta)) { // mueve el archivo temporal a la carpeta destino
        $archivoRuta = $rutaCompleta; // si se movió bien, guarda la ruta en la variable para almacenar en la base
    }
}

// Insertar en base de datos
$stmt = $conn->prepare("INSERT INTO preguntas_simulacro 
    (id_simulacro, enunciado, opcion_correcta, opcion_incorrecta, opcion_lleva_error, opcion_error_comun, archivo, competencias_id) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"); // prepara la consulta para guardar la pregunta y sus datos
$stmt->bind_param("issssssi", 
    $simulacro_id, 
    $enunciado, 
    $opcion_correcta, 
    $opcion_incorrecta, 
    $opcion_lleva_error, 
    $opcion_error_comun, 
    $archivoRuta, 
    $competencias_id
); // liga los valores recogidos a la consulta preparada
$stmt->execute(); // ejecuta la consulta y guarda la nueva pregunta en la base

// Siguiente pregunta
$_SESSION['pregunta_actual']++; // aumenta en 1 el contador de preguntas actuales en la sesión

if ($_SESSION['pregunta_actual'] <= $_SESSION['total_preguntas']) { // si aún faltan preguntas por agregar
    header("Location: agregar_preguntas_simulacro.php"); // vuelve a la página para agregar la siguiente pregunta
} else {
    session_unset(); // si ya no quedan preguntas, borra las variables de la sesión
    session_destroy(); // cierra la sesión por completo
    header("Location: gestion_simulacros_docente.php"); // lleva al usuario a la lista de simulacros
}
exit; // termina la ejecución del script
?>