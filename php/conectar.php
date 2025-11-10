<?php
$host = "localhost"; // Define el servidor donde está alojada la base de datos (en este caso, en la misma máquina)
$usuario = "root"; // Nombre de usuario para acceder a la base de datos (por defecto, "root" en XAMPP)
$contrasena = ""; // Contraseña para el usuario de la base de datos (por defecto, está vacía en XAMPP)
$base_datos = "minerva2"; // Nombre de la base de datos a la que se quiere conectar

// Crear conexión
$conn = new mysqli($host, $usuario, $contrasena, $base_datos); // Crea una conexión con la base de datos usando los datos definidos arriba

// Verificar conexión
if ($conn->connect_error) { // Comprueba si hubo un error al intentar conectar
    die("Conexión fallida: " . $conn->connect_error); // Si hay un error, detiene el programa y muestra el mensaje de error
}
?>
