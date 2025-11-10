<?php
session_start();             // Inicia la sesión
session_unset();             // Limpia todas las variables de sesión
session_destroy();           // Destruye la sesión actual
header("Location: ../../html/Inicio_Sesión.html"); // Redirige al inicio de sesión
exit;
?>
