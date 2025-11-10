<?php
include 'conectar.php'; // Incluye el archivo que conecta con la base de datos

if ($_SERVER["REQUEST_METHOD"] == "POST") { // Comprueba si el formulario fue enviado con el método POST
    $tipo = $_POST['tipo']; // Obtiene el tipo de usuario enviado desde el formulario
    $nombre = $_POST['nombre']; // Obtiene el nombre enviado desde el formulario
    $apellido = $_POST['apellido']; // Obtiene el apellido enviado desde el formulario
    $correo = $_POST['correo']; // Obtiene el correo enviado desde el formulario
    $clave = password_hash($_POST['clave'], PASSWORD_DEFAULT); // Cifra la contraseña para guardarla de forma segura

    // Validar si el correo ya existe
    $verificar = $conn->prepare("SELECT id FROM usuarios WHERE correo = ?"); // Prepara una consulta para buscar si el correo ya está registrado
    $verificar->bind_param("s", $correo); // Asocia el correo ingresado a la consulta
    $verificar->execute(); // Ejecuta la consulta
    $verificar->store_result(); // Almacena el resultado de la consulta

    if ($verificar->num_rows > 0) { // Si el correo ya está registrado
        echo "❌ Ya existe un usuario registrado con ese correo. <a href='../html/Registro.html'>Intenta con otro</a>"; // Muestra un mensaje de error con un enlace para intentar de nuevo
    } else {
        // Insertar nuevo usuario
        $sql = "INSERT INTO usuarios (tipo_usuario, nombre, apellido, correo, clave) VALUES (?, ?, ?, ?, ?)"; // Prepara la consulta para insertar un nuevo usuario
        $stmt = $conn->prepare($sql); // Prepara la consulta en la base de datos
        $stmt->bind_param("sssss", $tipo, $nombre, $apellido, $correo, $clave); // Asocia los datos del formulario a la consulta

        if ($stmt->execute()) { // Si la consulta se ejecuta correctamente
            // Muestra una tarjeta estilizada para confirmar el registro exitoso
            echo "
            <html lang='es'>
            <head>
                <meta charset='UTF-8'> <!-- Define la codificación para que se vean bien los acentos -->
                <title>Registro exitoso</title> <!-- Título de la página -->
                <style>
                    body {
                        font-family: 'Segoe UI', sans-serif; /* Fuente de texto */
                        background: linear-gradient(135deg, #11cba9ff, #2575fc); /* Fondo con degradado */
                        display: flex; /* Centra el contenido */
                        justify-content: center; /* Centra horizontalmente */
                        align-items: center; /* Centra verticalmente */
                        height: 100vh; /* Ocupa toda la altura de la pantalla */
                        margin: 0; /* Quita márgenes */
                    }
                    .card {
                        background: white; /* Fondo blanco para la tarjeta */
                        padding: 40px; /* Espaciado interno */
                        border-radius: 20px; /* Bordes redondeados */
                        text-align: center; /* Centra el texto */
                        box-shadow: 0 10px 20px rgba(0,0,0,0.2); /* Sombra alrededor */
                        animation: fadeIn 1s ease-in-out; /* Efecto de entrada */
                    }
                    .card h1 {
                        color: #4CAF50; /* Color verde para el título */
                        margin-bottom: 20px; /* Espaciado debajo del título */
                        font-size: 28px; /* Tamaño del texto */
                        animation: bounce 1s infinite alternate; /* Efecto de rebote */
                    }
                    .card p {
                        font-size: 18px; /* Tamaño del texto */
                        margin-bottom: 20px; /* Espaciado debajo del párrafo */
                    }
                    .btn {
                        display: inline-block; /* Botón en línea */
                        padding: 12px 25px; /* Espaciado interno */
                        background: #2575fc; /* Fondo azul */
                        color: white; /* Texto blanco */
                        font-size: 16px; /* Tamaño del texto */
                        font-weight: bold; /* Texto en negrita */
                        text-decoration: none; /* Sin subrayado */
                        border-radius: 30px; /* Bordes redondeados */
                        transition: all 0.3s ease; /* Efecto suave al pasar el ratón */
                    }
                    .btn:hover {
                        background: #11cbc2ff; /* Cambia el color al pasar el ratón */
                        transform: scale(1.1); /* Agranda el botón ligeramente */
                        box-shadow: 0 5px 15px rgba(0,0,0,0.3); /* Sombra más grande */
                    }
                    @keyframes fadeIn {
                        from {opacity: 0; transform: translateY(-20px);} /* Comienza invisible y desplazado */
                        to {opacity: 1; transform: translateY(0);} /* Termina visible y en su lugar */
                    }
                    @keyframes bounce {
                        from {transform: translateY(0);} /* Posición inicial */
                        to {transform: translateY(-5px);} /* Rebota hacia arriba */
                    }
                </style>
            </head>
            <body>
                <div class='card'> <!-- Tarjeta de confirmación -->
                    <h1>✅ ¡Registro Exitoso!</h1> <!-- Mensaje de éxito -->
                    <p>Bienvenido <strong>$nombre $apellido</strong> 🎉<br> <!-- Muestra el nombre y apellido del usuario -->
                    Ya puedes iniciar sesión en tu cuenta.</p>
                    <a class='btn' href='../html/Inicio_Sesión.html'>🚀 Inicia sesión aquí</a> <!-- Botón para ir a la página de inicio de sesión -->
                </div>
            </body>
            </html>";
        } else { // Si hubo un error al registrar
            echo "Error al registrar: " . $conn->error; // Muestra el error
        }

        $stmt->close(); // Cierra la consulta de inserción
    }

    $verificar->close(); // Cierra la consulta de verificación
    $conn->close(); // Cierra la conexión con la base de datos
}
?>
