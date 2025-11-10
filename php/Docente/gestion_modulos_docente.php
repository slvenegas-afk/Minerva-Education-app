<?php
if (session_status() === PHP_SESSION_NONE) { // comprueba si no hay una sesión iniciada
    session_start(); // inicia la sesión para poder usar datos del usuario
}
include '../conectar.php'; // carga el archivo que crea la conexión con la base de datos
include '../auth.php'; // carga el archivo que verifica si el usuario puede ver esta página
// Mostrar errores por si acaso
ini_set('display_errors', 1); // pide que se muestren los errores en pantalla mientras desarrollas
ini_set('display_startup_errors', 1); // pide que se muestren errores que ocurren al arrancar PHP
error_reporting(E_ALL); // configura para mostrar todo tipo de errores

// Usuario por defecto
$id_usuario = $_SESSION['id'] ?? 0; // toma el id del usuario desde la sesión o pone 0 si no hay
$usuario = [ // prepara un arreglo con datos por defecto del usuario
    'nombre' => 'Usuario', // nombre por defecto para mostrar si no hay uno real
    'apellido' => '', // apellido por defecto vacío
    'tipo_usuario' => '', // tipo de usuario por defecto vacío
    'foto' => 'Recursos/Perfil/fotoperfil.png' // ruta de la foto por defecto si no hay foto del usuario
];

// Cargar datos del usuario
if ($id_usuario) { // si existe un id de usuario en la sesión
    $sql = "SELECT nombre, apellido, tipo_usuario, foto FROM usuarios WHERE id = ?"; // consulta para traer datos del usuario
    $stmt = $conn->prepare($sql); // prepara la consulta para evitar problemas con el texto
    $stmt->bind_param("i", $id_usuario); // pone el id del usuario dentro de la consulta preparada
    $stmt->execute(); // ejecuta la consulta en la base de datos
    $res = $stmt->get_result(); // obtiene el resultado de la consulta
    if ($res->num_rows > 0) { // si la consulta devolvió al menos una fila
        $usuario = $res->fetch_assoc(); // guarda los datos del usuario en la variable $usuario
        if (empty($usuario['foto'])) { // si no hay foto guardada para el usuario
            $usuario['foto'] = 'Recursos/Perfil/fotoperfil.png'; // usa la foto por defecto
        }
    }
    $stmt->close(); // cierra la consulta preparada para liberar recursos
}

// ELIMINAR módulo desde el mismo archivo
if (isset($_GET['eliminar_modulo'])) { // si la URL trae el parámetro para eliminar un módulo
  $id_modulo = (int)$_GET['eliminar_modulo']; // toma ese valor y lo convierte a número entero
  
  // Eliminar módulo y sus preguntas asociadas
  $conn->query("DELETE FROM preguntas WHERE id_modulo = $id_modulo"); // borra preguntas que pertenecen a ese módulo
  $conn->query("DELETE FROM modulos WHERE id = $id_modulo"); // borra el módulo en sí
  header("Location: gestion_modulos_docente.php"); // vuelve a cargar la página para actualizar la lista
  exit; // detiene la ejecución después de redirigir
}

// Paginación
$por_pagina = 5; // cuántos módulos mostrar por página
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1; // qué página pide el usuario, por defecto la 1
$inicio = ($pagina - 1) * $por_pagina; // calcula desde qué registro empezar a mostrar

// Búsqueda
$buscar = $_GET['buscar'] ?? ''; // toma el texto de búsqueda si el usuario lo envió
$condicion_busqueda = $buscar ? "WHERE titulo LIKE '%$buscar%'" : ''; // crea la parte de búsqueda para la consulta

// Consulta total de registros
$total_resultado = $conn->query("SELECT COUNT(*) as total FROM modulos $condicion_busqueda")->fetch_assoc(); // cuenta cuántos módulos hay según la búsqueda
$total_paginas = ceil($total_resultado['total'] / $por_pagina); // calcula cuántas páginas se necesitan

// Consulta de módulos paginados
$sql = "SELECT * FROM modulos $condicion_busqueda ORDER BY fecha_creacion DESC LIMIT $inicio, $por_pagina"; // arma la consulta para traer solo los módulos de la página actual
$resultado = $conn->query($sql); // ejecuta la consulta y guarda el resultado

?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8"> <!-- indica que la página usa UTF-8 para los textos -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- hace que la página se ajuste en móviles -->
  <title>Gestión de Módulos</title> <!-- texto que aparece en la pestaña del navegador -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"> <!-- carga estilos de Bootstrap para diseño -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> <!-- carga iconos Font Awesome -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css"> <!-- carga iconos de Bootstrap -->
    <link rel="icon" href="../../Recursos/ME-logo2.png" type="image/png"> <!-- icono que aparece en la pestaña -->
 <link rel="stylesheet" href="../../css/estilo_principal.css?v=2"> <!-- hoja de estilos propia del proyecto -->
  <style>
    :root { /* define colores reutilizables para el diseño */
      --orange: #f39c12;
      --green: #2ecc71;
      --red: #e74c3c;
      --purple: #9b59b6;
      --gray: #f0f0f0;
    }

  .module-card h2 {
  padding-right: 80px; /* deja espacio a la derecha para que no se tape */
  position: relative;
  z-index: 1;
}
.badge-nivel {
  z-index: 2;
}



    
   .titulo {
      background: linear-gradient(to right, #3498db,rgb(11, 41, 212)); /* fondo con degradado para el título */
      color: white; /* color del texto dentro del título */
      padding: 1.5rem; /* espacio dentro del bloque del título */
      border-radius: 20px; /* esquinas redondeadas del bloque */
      margin: 2rem 2rem 1.5rem; /* márgenes alrededor del título */
      text-align: center; /* centra el texto del título */
      font-weight: 600; /* hace el texto más grueso */
      box-shadow: 0 8px 20px rgba(0,0,0,0.1); /* sombra suave alrededor */
    }
    

    .navbar {
      background-color: #f8f9fa; /* fondo claro para la barra de búsqueda */
      border-radius: 10px; /* esquinas redondeadas */
      box-shadow: 0 4px 10px rgba(0,0,0,0.05); /* sombra leve */
    }
/* Estilos de niveles en formulario */
.formulario-borde {
  border: 3px solid #ccc; /* borde gris grueso para el formulario */
  transition: border-color 0.4s ease; /* transición suave al cambiar el color del borde */
  border-radius: 12px; /* esquinas redondeadas */
  padding: 2rem; /* espacio interno del formulario */
}

/* Colores según nivel */
.borde-nivel-1 { border-color: #e74c3c !important; } /* rojo para nivel 1 */
.borde-nivel-2 { border-color: #f39c12 !important; } /* naranja para nivel 2 */
.borde-nivel-3 { border-color: #f1c40f !important; } /* amarillo para nivel 3 */
.borde-nivel-4 { border-color: #27ae60 !important; } /* verde para nivel 4 */


    #formularioModulo {
      background-color: #fefefe; /* fondo blanco para el formulario */
      border: 1px solid #ddd; /* borde claro */
      border-radius: 12px; /* esquinas redondeadas */
      padding: 2rem; /* espacio interno */
      margin-top: 1rem; /* espacio arriba */
      box-shadow: 0 4px 10px rgba(0,0,0,0.05); /* sombra leve */
      display: none; /* oculto por defecto hasta que se pida mostrar */
      transition: all 0.4s ease; /* transición suave al mostrar/ocultar */
    }

    .module-list {
      display: grid; /* usa rejilla para ordenar las tarjetas */
      grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); /* columnas adaptables según el ancho */
      gap: 1.5rem; /* espacio entre tarjetas */
      margin-top: 2rem; /* espacio arriba de la lista */
    }

    .module-card {
      position: relative; /* para poder colocar elementos encima */
      background-color: var(--gray); /* color de fondo de cada tarjeta */
      padding: 1.5rem; /* espacio interno de la tarjeta */
      border-radius: 15px; /* esquinas redondeadas */
      box-shadow: 0 6px 16px rgba(0,0,0,0.07); /* sombra suave */
      transition: transform 0.2s ease; /* anima cuando se pasa el ratón */
    }

    .module-card:hover {
      transform: translateY(-6px); /* levanta la tarjeta al pasar el ratón */
    }

    .module-card h2 {
      font-size: 1.2rem; /* tamaño del título dentro de la tarjeta */
      margin-bottom: 1rem; /* espacio abajo del título */
      color: #333; /* color del texto */
    }

    .badge-nivel {
      position: absolute; /* coloca la etiqueta encima de la tarjeta */
      top: 15px; /* distancia desde arriba */
      right: 15px; /* distancia desde la derecha */
      padding: 6px 12px; /* espacio interno de la etiqueta */
      border-radius: 50px; /* forma redondeada */
      color: white; /* color del texto dentro de la etiqueta */
      font-size: 0.8rem; /* tamaño del texto en la etiqueta */
    }

.nivel-1 { background-color: #e74c3c; } /* rojo para nivel 1 */
.nivel-2 { background-color: #f39c12; } /* naranja para nivel 2 */
.nivel-3 { background-color: #f1c40f; color: black; } /* amarillo para nivel 3 y texto negro */
.nivel-4 { background-color: #27ae60; } /* verde para nivel 4 */

    .contenido-modulo {
      margin-top: 1rem; /* espacio arriba del contenido del módulo */
      background-color: white; /* fondo blanco para la parte que muestra detalles */
      padding: 1rem; /* espacio interno */
      border-radius: 8px; /* esquinas redondeadas */
      display: none; /* por defecto está oculto hasta que el usuario lo quiera ver */
      font-size: 0.95rem; /* tamaño del texto dentro del contenido */
    }

   .btn-icono-ver {
  background-color: #34495e; /* color del botón ver */
  color: white; /* texto en blanco */
}
.btn-icono-ver:hover {
  background-color: #2c3e50; /* color al pasar el ratón */
}

.btn-icono-editar {
  background-color: #16a085; /* color del botón editar */
  color: white; /* texto en blanco */
}
.btn-icono-editar:hover {
  background-color: #138d75; /* color al pasar el ratón */
}

.btn-icono-eliminar {
  background-color: #555; /* color del botón eliminar */
  color: white; /* texto en blanco */
}
.btn-icono-eliminar:hover {
  background-color: #333; /* color al pasar el ratón */
}


    .paginacion {
      margin-top: 2rem; /* espacio arriba de la paginación */
      display: flex; /* usar flex para ordenar los enlaces de página */
      justify-content: center; /* centrar los enlaces */
      gap: 0.5rem; /* espacio entre botones de página */
    }

    .paginacion a {
      padding: 8px 12px; /* espacio dentro de cada enlace de página */
      background-color: var(--orange); /* color de fondo para los botones */
      color: white; /* texto blanco */
      border-radius: 6px; /* esquinas redondeadas */
      text-decoration: none; /* quitar subrayado */
    }

    .paginacion a.activa {
      background-color: #e67e22; /* color distinto para la página activa */
    }
    /* Botones de acción con animación */
.btn-icono-ver,
.btn-icono-editar,
.btn-icono-eliminar {
  color: white; /* texto blanco en los botones */
  border: none; /* sin borde visible */
  border-radius: 8px; /* esquinas redondeadas */
  padding: 8px 14px; /* espacio interno */
  font-weight: 500; /* peso de la letra */
  text-decoration: none; /* quitar subrayado */
  transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.3s ease; /* animación suave */
  display: inline-block; /* comportarse como botón en línea */
}

.btn-icono-ver {
  background-color: #34495e; /* color base para ver */
}
.btn-icono-editar {
  background-color: #16a085; /* color base para editar */
}
.btn-icono-eliminar {
  background-color: #555; /* color base para eliminar */
}

.btn-icono-ver:hover,
.btn-icono-editar:hover,
.btn-icono-eliminar:hover {
  transform: scale(1.05); /* agranda un poco el botón al pasar el ratón */
  box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15); /* sombra al pasar el ratón */
}

/* Colores al hacer hover */
.btn-icono-ver:hover {
  background-color: #2c3e50; /* color al pasar el ratón */
}
.btn-icono-editar:hover {
  background-color: #138d75; /* color al pasar el ratón */
}
.btn-icono-eliminar:hover {
  background-color: #333; /* color al pasar el ratón */
}
@media (max-width: 768px) { /* reglas para pantallas pequeñas */
      .module-list {
        grid-template-columns: 1fr; /* una columna en móviles */
      }
    }

  </style>
</head>

<body>

<!-- Botón para mostrar el menú en pantallas pequeñas -->
<button class="btn btn-outline-secondary d-md-none m-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSidebar"> <!-- botón visible solo en móvil para abrir el menú lateral -->
  <i class="bi bi-list"></i>  <!-- icono de lista dentro del botón -->
</button>

<!-- Menú offcanvas -->
<div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="offcanvasSidebar"> <!-- panel lateral que aparece en móviles -->
  <div class="offcanvas-header">
    <h5 class="offcanvas-title text-white">DOCENTE</h5> <!-- título del panel -->
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button> <!-- botón para cerrar el panel -->
  </div>
  <div class="offcanvas-body">
  <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace al inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace a módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace a simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace a tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace a foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace a clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace a estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace a configuración -->
  </div>
</div>

<div class="container-fluid"> <!-- contenedor que ocupa todo el ancho -->
  <div class="row flex-nowrap"> <!-- fila que evita que las columnas salten de línea -->
    <!-- Sidebar -->
    <div class="sidebar col-md-3 col-lg-2 d-none d-md-block "> <!-- barra lateral visible en pantallas grandes -->
      <h4 class="text-center text-white">DOCENTE</h4> <!-- etiqueta DOCENTE en la barra -->
       <a href="Inicio_docente.php"><i class="fas fa-home"></i> Inicio</a> <!-- enlace Inicio -->
      <a href="gestion_modulos_docente.php"><i class="fas fa-book"></i> Módulos</a> <!-- enlace Módulos -->
      <a href="gestion_simulacros_docente.php"><i class="bi bi-journal-text"></i> Simulacros</a> <!-- enlace Simulacros -->
      <a href="gestion_tips_docente.php"><i class="fas fa-lightbulb"></i> Tips</a> <!-- enlace Tips -->
      <a href="gestion_foro_docente.php"><i class="bi bi-chat-fill"></i>Foro social</a> <!-- enlace Foro social -->
      <a href="gestion_clases_docente.php"><i class="bi bi-laptop"></i>Clases</a> <!-- enlace Clases -->
      <a href="estadisticas_estudiante.php"><i class="fas fa-chart-line"></i> Estadísticas</a> <!-- enlace Estadísticas -->
      <a href="Configuracion_docente.php"><i class="bi bi-gear-fill"></i> Configuración</a> <!-- enlace Configuración -->
    </div>

    <!-- Contenido -->
    <div class="col py-3 px-4"> <!-- columna principal con espacio interno -->
      <header class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3"> <!-- cabecera con logo y información del usuario -->
        <div class="d-flex align-items-center">
          <img src="../../Recursos/ME-logo2.png" alt="Logo" class="logo me-3"> <!-- logo del proyecto -->
          <div class="logo-text mb-0">MINERVA EDUCATION</div> <!-- texto al lado del logo -->
        </div>
        <div class="d-flex align-items-center gap-3"> <!-- área con iconos y foto del usuario -->
          <a href="mensajes.php" class="position-relative text-dark">
           <i class="bi bi-envelope-fill  fs-3"></i> <!-- icono de mensajes -->
          </a>
          <a href="Configuracion_docente.php"> <!-- enlace a la configuración del perfil -->
         <img src="../../<?php echo htmlspecialchars($usuario['foto']); ?>" alt="Foto de perfil" class="perfil-img"> <!-- muestra la foto del usuario cuidando caracteres especiales -->
  </a>
          <span><?php echo htmlspecialchars($usuario['nombre']); ?></span> <!-- muestra el nombre del usuario con protección de caracteres -->
          <a href="logout.php" class="text-dark fs-4"><i class="bi bi-box-arrow-right"></i></a> <!-- enlace para cerrar sesión -->
        </div>
      </header>



    <div>
      <h1 class="titulo">Gestión de Módulos</h1> <!-- encabezado principal de la página -->

      <!-- Barra búsqueda -->
      <nav class="navbar mb-4 p-3"> <!-- bloque que contiene la búsqueda -->
        <form class="d-flex w-100" role="search" method="GET" action=""> <!-- formulario que envía la búsqueda por GET -->
          <input class="form-control me-2" type="search" name="buscar" placeholder="Buscar módulo por título..." aria-label="Buscar" value="<?php echo htmlspecialchars($buscar); ?>"> <!-- campo de texto para buscar -->
          <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button> <!-- botón para enviar la búsqueda -->
        </form>
      </nav>

      <div class="text-end mb-4"> <!-- zona a la derecha para el botón de crear módulo -->
        <button class="btn btn-success" onclick="toggleFormulario(this)"> <i class="fas fa-plus-circle"></i> Crear nuevo módulo</button> <!-- botón que muestra/oculta el formulario -->
      </div>

      <!-- Formulario agregar -->
      <form id="formularioModulo" class="formulario-borde mb-5" style="display: none;" action="guardar_modulo.php" method="post" enctype="multipart/form-data" onsubmit="return validarFormulario()"> <!-- formulario para crear módulo -->
  <div class="mb-3">
    <label for="titulo" class="form-label">Título del módulo</label> <!-- etiqueta para el campo título -->
    <input type="text" class="form-control" id="titulo" name="titulo" required> <!-- campo para escribir el título -->
  </div>
  <div class="mb-3">
    <label for="nivel" class="form-label">Nivel</label> <!-- etiqueta para seleccionar el nivel -->
    <select class="form-select select-nivel" id="nivel" name="nivel" required onchange="cambiarColorBordeFormulario()"> <!-- lista desplegable para escoger nivel -->
      <option value="">Selecciona el nivel</option> <!-- opción por defecto vacía -->
      <option value="1">🔴Nivel 1</option> <!-- opción nivel 1 -->
      <option value="2"> 🟠Nivel 2</option> <!-- opción nivel 2 -->
      <option value="3">🟡Nivel 3</option> <!-- opción nivel 3 -->
      <option value="4">🟢Nivel 4</option> <!-- opción nivel 4 -->
    </select>
  </div>
  <div class="mb-3">
    <label for="descripcion" class="form-label">Descripción</label> <!-- etiqueta para la descripción -->
    <textarea class="form-control" id="descripcion" name="descripcion" rows="3" required></textarea> <!-- área para escribir la descripción -->
  </div>
  <button type="submit" class="btn btn-primary">Guardar módulo</button> <!-- botón para enviar el formulario -->
</form>

      <!-- Módulos -->
      <div class="module-list"> <!-- contenedor que mostrará las tarjetas de los módulos -->
        <?php if ($resultado->num_rows === 0): ?> <!-- si la consulta no devolvió módulos -->
          <p class="text-center text-muted w-100">🚫 No se encontraron módulos con ese título.</p> <!-- mensaje para el usuario -->
        <?php endif; ?>

        <?php while ($modulo = $resultado->fetch_assoc()): ?> <!-- recorre cada módulo obtenido de la base -->
          <div class="module-card"> <!-- tarjeta que representa un módulo -->
            <span class="badge-nivel nivel-<?php echo $modulo['nivel']; ?>">Nivel <?php echo $modulo['nivel']; ?></span> <!-- etiqueta que muestra el nivel -->
            <h2><?php echo htmlspecialchars($modulo['titulo']); ?></h2> <!-- título del módulo protegido contra caracteres peligrosos -->

            <div class="contenido-modulo"> <!-- bloque que muestra el contenido detallado del módulo, oculto por defecto -->
              <p><strong>Descripción:</strong> <?php echo htmlspecialchars($modulo['descripcion']); ?></p> <!-- muestra la descripción -->
             
              <hr> <!-- separador visual -->
              <?php
                $id_modulo = $modulo['id']; // guarda el id del módulo actual
                $pregs = $conn->query("SELECT * FROM preguntas WHERE id_modulo = $id_modulo"); // saca las preguntas que pertenecen a ese módulo
                if ($pregs->num_rows > 0): // si hay preguntas relacionadas
              ?>
              <h6>Preguntas asociadas:</h6> <!-- subtítulo para la lista de preguntas -->
              <?php while ($p = $pregs->fetch_assoc()): ?> <!-- recorre cada pregunta -->
                <div class="mb-2"> <!-- bloque para mostrar una pregunta -->
                  <strong>Enunciado:</strong> <?php echo htmlspecialchars($p['enunciado']); ?><br> <!-- muestra el enunciado protegido -->
                  ✔️ <?php echo $p['opcion_correcta']; ?> | <!-- muestra opción correcta -->
                  ❌ <?php echo $p['opcion_incorrecta']; ?> | <!-- muestra opción incorrecta -->
                  ⚠️ <?php echo $p['opcion_lleva_error']; ?> | <!-- muestra opción que lleva al error -->
                  🔁 <?php echo $p['opcion_error_comun']; ?><br> <!-- muestra opción de error común -->
                  <strong>Clave:</strong> <?php echo $p['clave']; ?> | <!-- muestra la clave de la pregunta -->
                  <strong>Competencia:</strong> <?php echo $p['competencia']; ?> <!-- muestra la competencia asociada -->
                </div>
              <?php endwhile; endif; ?> <!-- cierra el bucle de preguntas y la condición -->
            </div>
            <div class="mt-3 d-flex flex-wrap gap-2"> <!-- zona con botones de acción para cada módulo -->
             <a href="ver_contenido_modulos.php?id_modulo=<?= $modulo['id'] ?>" class="btn btn-icono-editar"> 📄Ver contenido</a> <!-- enlace para ver el contenido del módulo -->
<a href="gestion_modulos_docente.php?eliminar_modulo=<?php echo $modulo['id']; ?>" class="btn btn-icono-eliminar" onclick="return confirm('¿Estás seguro de eliminar este módulo?')">🗑 Eliminar</a> <!-- enlace que pide eliminar y pide confirmación -->
<a href="contenido_modulos.php?id_modulo=<?php echo $modulo['id']; ?>" class="btn btn-icono-ver">📄Agregar contenido</a> <!-- enlace para añadir contenido al módulo -->

            </div>
          </div>
        <?php endwhile; ?> <!-- fin del bucle que recorre los módulos -->
      </div>

      <!-- Paginación -->
      <div class="paginacion"> <!-- bloque con los enlaces a las diferentes páginas -->
        <?php for ($i = 1; $i <= $total_paginas; $i++): ?> <!-- recorre desde la página 1 hasta la última -->
          <a class="<?php echo $i == $pagina ? 'activa' : ''; ?>" href="?pagina=<?php echo $i; ?>&buscar=<?php echo urlencode($buscar); ?>"><?php echo $i; ?></a> <!-- enlace a cada página, marca la actual -->
        <?php endfor; ?>
      </div>
    </div>
 <footer class="text-center mt-5"> <!-- pie de página con enlaces -->
        <p><a href="../../../Código Atenea/Index.html">Código Atenea</a>&copy; | <a href="../../../Código Atenea/Contacto.html">Contacto</a>
      </footer>
  </main>

  <script>
  function toggleFormulario(btn) { // función que muestra u oculta el formulario para crear módulo
    const form = document.getElementById("formularioModulo"); // busca el formulario por su id
    form.style.display = (form.style.display === "none" || form.style.display === "") ? "block" : "none"; // alterna entre mostrar y ocultar
    btn.textContent = form.style.display === "block" ? "✖️ Ocultar formulario" : "➕ Agregar módulo"; // cambia el texto del botón según el estado
  }

  function cambiarColorBordeFormulario() { // función que ajusta el borde del formulario según el nivel elegido
    const nivel = document.getElementById("nivel").value; // obtiene el valor seleccionado en el desplegable
    const form = document.getElementById("formularioModulo"); // toma el formulario

    // Elimina todas las clases anteriores
    form.classList.remove("borde-nivel-1", "borde-nivel-2", "borde-nivel-3", "borde-nivel-4"); // borra clases de color previas

    // Aplica clase según nivel
    if (nivel === "1") form.classList.add("borde-nivel-1"); // aplica borde rojo si eligieron nivel 1
    else if (nivel === "2") form.classList.add("borde-nivel-2"); // aplica borde naranja para nivel 2
    else if (nivel === "3") form.classList.add("borde-nivel-3"); // aplica borde amarillo para nivel 3
    else if (nivel === "4") form.classList.add("borde-nivel-4"); // aplica borde verde para nivel 4
  }

 

  function toggleContenido(btn) { // función para mostrar u ocultar el contenido dentro de cada tarjeta
    const contenido = btn.nextElementSibling; // toma el siguiente elemento después del botón (el contenido)
    contenido.style.display = contenido.style.display === "block" ? "none" : "block"; // alterna entre oculto y visible
  }
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- carga scripts de Bootstrap -->
</body>
</html>


