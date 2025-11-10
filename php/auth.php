<?php
if (session_status() === PHP_SESSION_NONE) { // Comprueba si no hay una sesión activa
    session_start(); // Si no hay sesión, la inicia para poder usar datos del usuario
}

// Si no hay sesión activa, redirigir al formulario de inicio de sesión
if (!isset($_SESSION['id'])) { // Comprueba si no existe un id de usuario en la sesión
    header("Location: ../../html/Inicio_Sesión.html"); // Redirige al formulario de inicio de sesión
    exit(); // Detiene la ejecución del código para asegurarse de que no se siga procesando
}
?>

