<?php
session_start(); // Inicia la sesión para poder guardar y usar datos del usuario entre páginas
include 'conectar.php'; // Incluye el archivo que conecta con la base de datos

if ($_SERVER["REQUEST_METHOD"] == "POST") { // Comprueba si el formulario fue enviado con el método POST
    // Sanitizar entradas
    $correo = trim($_POST['correo']); // Toma el correo enviado desde el formulario y elimina espacios al inicio y al final
    $clave = $_POST['clave']; // Toma la contraseña enviada desde el formulario

    // Consulta al usuario por correo
    $sql = "SELECT * FROM usuarios WHERE correo = ?"; // Prepara una consulta para buscar al usuario por su correo
    $stmt = $conn->prepare($sql); // Prepara la consulta en la base de datos
    $stmt->bind_param("s", $correo); // Asocia el correo ingresado a la consulta
    $stmt->execute(); // Ejecuta la consulta
    $resultado = $stmt->get_result(); // Obtiene el resultado de la consulta

    // Validación de usuario existente
    if ($resultado->num_rows === 1) { // Comprueba si encontró exactamente un usuario con ese correo
        $usuario = $resultado->fetch_assoc(); // Obtiene los datos del usuario encontrado

        // Verificar contraseña
        if (password_verify($clave, $usuario['clave'])) { // Comprueba si la contraseña ingresada coincide con la guardada
            // Guardar datos en sesión
            $_SESSION['id'] = $usuario['id']; // Guarda el id del usuario en la sesión
            $_SESSION['nombre'] = $usuario['nombre']; // Guarda el nombre del usuario en la sesión
            $_SESSION['tipo_usuario'] = $usuario['tipo_usuario']; // Guarda el tipo de usuario ('estudiante' o 'docente') en la sesión

            // Redireccionar según el tipo de usuario
            if ($usuario['tipo_usuario'] === 'estudiante') { // Si el usuario es un estudiante
                header("Location: Estudiante/Inicio_estudiante.php"); // Redirige a la página de inicio del estudiante
                exit(); // Detiene la ejecución del código después de redirigir
            } elseif ($usuario['tipo_usuario'] === 'docente') { // Si el usuario es un docente
                header("Location: Docente/Inicio_docente.php"); // Redirige a la página de inicio del docente
                exit(); // Detiene la ejecución del código después de redirigir
            } else { // Si el tipo de usuario no es reconocido
                echo "❌ Tipo de usuario no reconocido."; // Muestra un mensaje de error
            }
        } else { // Si la contraseña no coincide
            echo "❌ Contraseña incorrecta."; // Muestra un mensaje de error
        }
    } else { // Si no encontró un usuario con ese correo
        echo "❌ El usuario no existe."; // Muestra un mensaje de error
    }

    // Cierre de recursos
    $stmt->close(); // Cierra la consulta preparada
    $conn->close(); // Cierra la conexión con la base de datos
}
?>


