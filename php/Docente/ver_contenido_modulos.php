<?php
// Si no hay una sesión abierta, la abre para usar datos guardados entre páginas
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Trae el archivo que tiene la conexión a la base de datos
include '../conectar.php';
// Trae el archivo que verifica si el usuario puede ver esta página
include '../auth.php';
// Toma el id del módulo desde la URL, o 0 si no viene
$id_modulo = $_GET['id_modulo'] ?? 0;

// Pide que se muestren los errores en pantalla (útil mientras se desarrolla)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Obtiene el id del usuario desde la sesión, o 0 si no está
$id_usuario = $_SESSION['id'] ?? 0;

// Datos por defecto para mostrar si faltan los reales
$usuario = [
    'nombre' => 'Usuario',
    'apellido' => '',
    'tipo_usuario' => '',
    'foto' => 'Recursos/Perfil/fotoperfil.png' // Ruta por defecto
];

// Si hay un usuario identificado, pide sus datos a la base
if ($id_usuario) {
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?";
    $stmt = $conn->prepare($sql); // Prepara la consulta para pasar el id de forma segura
    if ($stmt) {
        $stmt->bind_param("i", $id_usuario); // Inserta el id de usuario en la consulta
        $stmt->execute(); // Ejecuta la consulta
        $res = $stmt->get_result(); // Guarda lo que devuelve la base

        if ($res && $res->num_rows > 0) {
            $usuario_bd = $res->fetch_assoc(); // Coge los datos del usuario

            // Usa los datos reales si existen, si no mantiene los valores por defecto
            $usuario['nombre'] = $usuario_bd['nombre'] ?? 'Usuario';
            $usuario['apellido'] = $usuario_bd['apellido'] ?? '';
            $usuario['tipo_usuario'] = $usuario_bd['tipo_usuario'] ?? '';
            $usuario['foto'] = !empty($usuario_bd['foto']) ? $usuario_bd['foto'] : 'Recursos/Perfil/fotoperfil.png';
        }

        $stmt->close(); // Cierra la consulta preparada
    }
}

// Eliminar contenido: si se recibe un POST trata de borrar el elemento correspondiente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $_POST['tipo'] ?? ''; // Tipo de contenido a borrar (pregunta, diario, tablero, emparejar)
    $id = intval($_POST['id']); // Id del elemento a borrar, convertido a número entero

    if ($tipo && $id) { // Si hay tipo e id válidos
        try {
            switch ($tipo) { // Según el tipo, ejecuta la eliminación correspondiente
                case 'pregunta':
                    $conn->query("DELETE FROM preguntas WHERE id_pregunta = $id");
                    break;
                case 'diario':
                    $conn->query("DELETE FROM diario_reflexion WHERE id = $id");
                    break;
                case 'tablero':
                    $conn->query("DELETE FROM tableros_virtuales WHERE id = $id");
                    break;
                case 'emparejar':
                    // Para emparejar, borra primero las parejas y luego el juego
                    $conn->query("DELETE FROM emparejar_parejas WHERE id_emparejar = $id");
                    $conn->query("DELETE FROM emparejar WHERE id = $id");
                    break;
            }
        } catch (mysqli_sql_exception $e) {
            // Si la eliminación falla (por ejemplo por datos relacionados), guarda un mensaje en sesión
            $_SESSION['error_eliminacion'] = "⚠️ No se puede eliminar esta actividad porque tiene elementos asociados (como respuestas de los estudiantes).";
        }

        // Vuelve a cargar la misma página para que se refresque el listado
        header("Location: ".$_SERVER['PHP_SELF']."?id_modulo=$id_modulo");
        exit;
    }
}


// Función que obtiene el nombre de una competencia por su id
function obtenerCompetencia($conn, $id_competencia) {
    if (!$id_competencia || !is_numeric($id_competencia)) return "-"; // Si no tiene id válido, devuelve guion
    $stmt = $conn->prepare("SELECT nombre FROM competencias WHERE id_competencia = ?");
    $stmt->bind_param("i", $id_competencia); // Pone el id en la consulta
    $stmt->execute(); // Ejecuta la consulta
    $stmt->bind_result($nombre); // Vincula el resultado a la variable $nombre
    return $stmt->fetch() ? $nombre : "Desconocido"; // Devuelve el nombre si lo encuentra, si no "Desconocido"
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"> <!-- Define la codificación de caracteres -->
    <title>Actividades del Módulo</title> <!-- Título que se ve en la pestaña del navegador -->
    <!-- Iconos y estilos externos -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png">
  <link rel="stylesheet" href="../../css/estilo_principal.css?v=2">
    <style>
        * {
            box-sizing: border-box; /* Hace que el tamaño incluya el relleno y borde */
        }
 .titulo {
      background: linear-gradient(to right, #d47528ff,rgba(237, 73, 23, 1)); /* Fondo con degradado */
      color: white;
      padding: 1.5rem;
      border-radius: 20px;
      margin: 2rem 2rem 1.5rem;
      text-align: center;
      font-weight: 600;
      box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }
  

        nav {
            background-color: #002c6e;
            color: white;
            padding: 15px 30px;
            font-size: 20px;
            font-weight: bold;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 20px;
        }

        h1 {
            color: #222;
            margin-bottom: 30px;
            text-align: center;
        }

        .actividad {
            background: #fff;
            padding: 20px;
            margin-bottom: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.06);
        }

        .actividad h3 {
            color: #002c6e;
            margin-top: 0;
        }

        .actividad p, .actividad ul {
            margin: 8px 0;
            line-height: 1.5;
        }

        ul {
            padding-left: 20px;
        }

        .acciones {
            margin-top: 15px;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            font-weight: bold;
            cursor: pointer;
            margin-right: 10px;
            text-decoration: none;
        }

        .btn-ver {
            background-color: #007bff;
            color: white;
        }

        .btn-eliminar {
            background-color: #dc3545;
            color: white;
        }

        .btn:hover {
            opacity: 0.9;
        }

        form {
            display: inline;
        }

        a {
            color: #007bff;
        }
          .barra-busqueda {
        display: flex;
        justify-content: center;
        margin: 20px;
    }

    .barra-busqueda form {
        display: flex;
        background: #fff;
        border-radius: 30px;
        border: 1px solid #ccc;
        padding: 5px 15px;
        align-items: center;
        max-width: 400px;
        width: 100%;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    }

    .barra-busqueda input[type="text"] {
        border: none;
        outline: none;
        padding: 10px;
        width: 100%;
        font-size: 16px;
    }

    .barra-busqueda button {
        background: none;
        border: none;
        cursor: pointer;
        color: #333;
        font-size: 18px;
    }

    .barra-busqueda button:hover {
        color: #007bff;
    }
    </style>
</head>
<body>
<!-- Botón para abrir el menú en móvil -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar">
  <i class="bi bi-list"></i> 
</button>

<!-- Menú lateral para móvil -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a>
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="estadisticas.html"><i class="fas fa-chart-line"></i> Estadísticas</a>
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a>
  </div>
</div>

<div class="container-fluid">
  <div class="row flex-nowrap">
    <!-- Barra lateral para pantalla grande -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block ">
      <h4 class="text-center text-white">DOCENTE</h4>
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a>
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a>
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a>
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a>
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a>
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a>
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a>
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a>
    </div>

    <!-- Contenido principal -->
    <div class="col py-3 px-4">
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3">
          <div class="logo-text mb-0">MINERVA EDUCATION</div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i>
         
          </a>
        <a href="Configuracion_docente.php">
  <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img">
</a>

          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span>
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a>
        </div>
      </header>
<div class="titulo"><h2>
    Gestión de Actividades del Módulo
    </h2>
</div>

<div class="container">
<!-- Barra de búsqueda moderna -->
<style>
  .global-search {
    margin: 20px auto;
    width: 60%;
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .global-search input {
    width: 100%;
    padding: 12px 16px;
    border-radius: 10px;
    border: 2px solid #ccc;
    font-size: 16px;
  }

  .global-search .icon {
    font-size: 20px;
    color: #666;
  }
</style>

<!-- Barra de búsqueda visible -->
<div class="container my-4">
  <form class="d-flex justify-content-center" role="search">
    <input class="form-control me-2 w-50" type="search" placeholder="Buscar actividades..." aria-label="Buscar" id="busquedaGlobal">
    <button class="btn btn-outline-light bg-primary" type="submit"><i class="fas fa-search"></i></button>
  </form>
</div>

    <?php
    // PIDE Y MUESTRA LAS PREGUNTAS DEL MÓDULO
    $stmt = $conn->prepare("SELECT * FROM preguntas WHERE id_modulo = ?");
    $stmt->bind_param("i", $id_modulo); // Pone el id del módulo en la consulta
    $stmt->execute(); // Ejecuta la consulta
    $resultado = $stmt->get_result(); // Guarda el resultado
    while ($row = $resultado->fetch_assoc()) { // Recorre cada pregunta encontrada
        ?>
        <div class="actividad">
            <h3>Pregunta</h3>
            <p><strong>Competencia:</strong> <?= obtenerCompetencia($conn, $row['id_competencia']) ?></p> <!-- Muestra la competencia usando la función -->
            <p><strong>Enunciado:</strong> <?= $row['enunciado'] ?></p> <!-- Muestra el texto de la pregunta -->
            <?php if ($row['archivo']): ?> <!-- Si la pregunta tiene archivo adjunto -->
                <p><strong>Archivo:</strong> <a href="../../Recursos/Preguntas/<?= $row['archivo'] ?>" target="_blank">Ver archivo</a></p>
            <?php endif; ?>
            <p><strong>Correcta:</strong> <?= $row['opcion_correcta'] ?></p>
            <p><strong>Lleva al error:</strong> <?= $row['opcion_lleva_error'] ?></p>
            <p><strong>Incorrecta:</strong> <?= $row['opcion_incorrecta'] ?></p>
            <p><strong>Error común:</strong> <?= $row['opcion_error_comun'] ?></p>
            <p><strong>Clave:</strong> <?= $row['clave'] ?></p>
            <p><strong>Fecha:</strong> <?= $row['fecha_creacion'] ?></p>
            <p><strong>Retroalimentación:</strong> <?= $row['retroalimentacion'] ?></p>
            <div class="acciones">
                <form method="POST"> <!-- Formulario para eliminar la pregunta -->
                    <input type="hidden" name="tipo" value="pregunta">
                    <input type="hidden" name="id" value="<?= $row['id_pregunta'] ?>">
                    <button type="submit" class="btn btn-eliminar" onclick="return confirm('¿Estás seguro que deseas eliminar esta pregunta?')">Eliminar</button>
                </form>
            </div>
        </div>
        <?php
    }

    // PIDE Y MUESTRA LOS DIARIOS DE REFLEXIÓN DEL MÓDULO
    $stmt = $conn->prepare("SELECT * FROM diario_reflexion WHERE id_modulo = ?");
    $stmt->bind_param("i", $id_modulo);
    $stmt->execute();
    $resultado = $stmt->get_result();
    while ($row = $resultado->fetch_assoc()) {
        ?>
        <div class="actividad">
            <h3>Diario de Reflexión</h3>
            <p><strong>Pregunta:</strong> <?= $row['pregunta'] ?></p>
            <p><strong>Fecha:</strong> <?= $row['fecha_creacion'] ?></p>
            <div class="acciones">
                <form method="POST"> <!-- Formulario para eliminar el diario -->
                    <input type="hidden" name="tipo" value="diario">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <button type="submit" class="btn btn-eliminar" onclick="return confirm('¿Eliminar este diario?')">Eliminar</button>
                </form>
            </div>
        </div>
        <?php
    }

    // PIDE Y MUESTRA LOS TABLEROS VIRTUALES DEL MÓDULO
    $stmt = $conn->prepare("SELECT * FROM tableros_virtuales WHERE id_modulo = ?");
    $stmt->bind_param("i", $id_modulo);
    $stmt->execute();
    $resultado = $stmt->get_result();
    while ($row = $resultado->fetch_assoc()) {
        ?>
        <div class="actividad">
            <h3>Tablero Virtual</h3>
            <p><strong>Título:</strong> <?= $row['titulo'] ?></p>
            <p><strong>Descripción:</strong> <?= $row['descripcion'] ?></p>
            <p><strong>Competencia:</strong> <?= obtenerCompetencia($conn, $row['id_competencia']) ?></p>
            <p><strong>Fecha:</strong> <?= $row['fecha_creacion'] ?></p>
            <div class="acciones">
                <form method="POST"> <!-- Formulario para eliminar el tablero -->
                    <input type="hidden" name="tipo" value="tablero">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <button type="submit" class="btn btn-eliminar" onclick="return confirm('¿Eliminar este tablero?')">Eliminar</button>
                </form>
            </div>
        </div>
        <?php
    }

    // PIDE Y MUESTRA LOS JUEGOS DE EMPAREJAR DEL MÓDULO
    $stmt = $conn->prepare("SELECT * FROM emparejar WHERE id_modulo = ?");
    $stmt->bind_param("i", $id_modulo);
    $stmt->execute();
    $resultado = $stmt->get_result();
    while ($row = $resultado->fetch_assoc()) {
        ?>
        <div class="actividad">
            <h3>Emparejar</h3>
            <p><strong>Título:</strong> <?= $row['titulo'] ?></p>
            <p><strong>Descripción:</strong> <?= $row['descripcion'] ?></p>
            <ul><strong>Parejas:</strong>
                <?php
                // Pide las parejas relacionadas con este juego y las muestra como lista
                $stmt2 = $conn->prepare("SELECT * FROM emparejar_parejas WHERE id_emparejar = ?");
                $stmt2->bind_param("i", $row['id']);
                $stmt2->execute();
                $parejas = $stmt2->get_result();
                while ($p = $parejas->fetch_assoc()) {
                    echo "<li>{$p['concepto']} - {$p['definicion']}</li>";
                }
                ?>
            </ul>
            <div class="acciones">
                <form method="POST"> <!-- Formulario para eliminar el juego de emparejar -->
                    <input type="hidden" name="tipo" value="emparejar">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <button type="submit" class="btn btn-eliminar" onclick="return confirm('¿Eliminar este juego de emparejar?')">Eliminar</button>
                </form>
            </div>
        </div>
        <?php
    }
    ?>
</div>

</body>
<script>
  // Añade el filtro de búsqueda global: oculta elementos que no coincidan con lo escrito
  document.getElementById("busquedaGlobal").addEventListener("input", function () {
    let filtro = this.value.toLowerCase();
    let elementos = document.querySelectorAll(".item-filtrable");

    elementos.forEach(function (el) {
      let texto = el.textContent.toLowerCase();
      el.style.display = texto.includes(filtro) ? "block" : "none";
    });
  });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</html>






