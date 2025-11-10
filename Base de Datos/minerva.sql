-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 19-10-2025 a las 01:24:49
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `minerva`
-- ============================================================
-- TABLA: clases_virtuales
-- Propósito: almacenar la información de las clases en línea 
-- (docente, fecha, hora, enlace y video asociado).
-- ============================================================

CREATE TABLE `clases_virtuales` (
  `id` int(11) NOT NULL,                      -- Identificador único de la clase (clave primaria). Tipo entero (11 dígitos), no nulo.
  `id_usuario` int(11) NOT NULL,              -- ID del docente que crea la clase. Tipo entero, no nulo. Servirá como clave foránea hacia 'usuarios'.
  `titulo` varchar(255) NOT NULL,             -- Título descriptivo de la clase. Texto corto, máximo 255 caracteres, obligatorio.
  `descripcion` text DEFAULT NULL,            -- Descripción detallada del contenido de la clase. Texto largo, puede quedar vacío.
  `fecha` date NOT NULL,                      -- Fecha programada de la clase. Tipo DATE (formato: YYYY-MM-DD), obligatorio.
  `hora` time NOT NULL,                       -- Hora de inicio. Tipo TIME (formato: HH:MM:SS), obligatorio.
  `enlace_reunion` varchar(255) DEFAULT NULL, -- Enlace de acceso a la clase (Meet, Zoom, etc.). Opcional.
  `archivo_video` text DEFAULT NULL           -- Ruta o enlace del archivo de video grabado. Opcional, tipo TEXT.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci; 
-- InnoDB: motor que soporta claves foráneas y transacciones.
-- utf8mb4: permite caracteres especiales y emojis.
-- COLLATE utf8mb4_general_ci: comparación de texto sin distinción de mayúsculas/minúsculas.


-- ============================================================
-- INSERCIÓN DE DATOS EN clases_virtuales
-- Contiene registros iniciales de ejemplo.
-- ============================================================

INSERT INTO `clases_virtuales` 
(`id`, `id_usuario`, `titulo`, `descripcion`, `fecha`, `hora`, `enlace_reunion`, `archivo_video`) VALUES

-- Registro 1: clase asincrónica sobre textos discontinuos (sin enlace en vivo).
(17, 10, '¿Qué son los textos discontinuos?', 
 'En esta clase aprenderás que son los textos discontinuos y como identificarlos.', 
 '0000-00-00', '00:00:00', NULL, 
 '/Minerva Education/Recursos/Clases/68816922565ae_TEXTOS DISCONTINUOS - DEFINICIÓN, CARACTERÍSTICAS , EJEMPLOS Y EJERCICIOS..mp4'),

-- Registro 2: clase sincrónica sobre tipos de argumentos.
(18, 10, 'Clase en vivo: Tipos de argumentos', 
 'En esta clase se profundizará en los tipos de argumentos y realizaremos algunas preguntas tipo ICFES.', 
 '2025-07-24', '15:30:00', 'https://meet.google.com/ido-comp-qen', NULL);


-- ============================================================
-- TABLA: competencias
-- Propósito: registrar las competencias cognitivas evaluadas
-- (identificar, comprender, reflexionar, etc.).
-- ============================================================

CREATE TABLE `competencias` (
  `id_competencia` int(11) NOT NULL, -- Identificador único de la competencia. Entero, no nulo.
  `nombre` varchar(50) NOT NULL      -- Nombre corto o tipo de competencia. Texto de hasta 50 caracteres, obligatorio.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ============================================================
-- INSERCIÓN DE DATOS EN competencias
-- Competencias base para los módulos o actividades.
-- ============================================================

INSERT INTO `competencias` (`id_competencia`, `nombre`) VALUES
(1, 'Identificar'),   -- Reconocer información explícita.
(2, 'Comprender'),    -- Interpretar y analizar información.
(3, 'Reflexionar');   -- Pensar críticamente sobre los contenidos.


-- ============================================================
-- TABLA: diario_reflexion
-- Propósito: almacenar reflexiones escritas por los estudiantes
-- sobre su proceso de aprendizaje dentro de los módulos.
-- ============================================================

CREATE TABLE `diario_reflexion` (
  `id` int(11) NOT NULL,                     -- Identificador único del registro. Tipo entero, no nulo.
  `id_estudiante` int(11) DEFAULT NULL,      -- ID del estudiante (relacionado con la tabla 'usuarios').
  `id_modulo` int(11) DEFAULT NULL,          -- ID del módulo o tema asociado.
  `id_pregunta` int(11) DEFAULT NULL,        -- ID de la pregunta que responde el estudiante.
  `reflexion` text DEFAULT NULL,             -- Texto libre con la reflexión escrita. Campo tipo TEXT, opcional.
  `fecha` datetime DEFAULT current_timestamp() -- Fecha y hora de registro automática al insertar.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- InnoDB: motor de base de datos transaccional con soporte de relaciones.
-- utf8mb4: codificación moderna para compatibilidad con todos los caracteres.


-- ============================================================
-- TABLA: emparejar
-- Propósito: almacena las actividades tipo “emparejamiento” 
-- donde el estudiante debe relacionar conceptos y definiciones.
-- ============================================================

CREATE TABLE `emparejar` (
  `id` int(11) NOT NULL,                          -- Identificador único de la actividad. Entero, no nulo.
  `titulo` varchar(255) NOT NULL,                 -- Título de la actividad (texto corto, hasta 255 caracteres).
  `descripcion` text DEFAULT NULL,                -- Instrucciones o descripción de la actividad. Texto largo, opcional.
  `id_docente` int(11) NOT NULL,                  -- ID del docente creador (referencia a tabla 'usuarios').
  `id_modulo` int(11) NOT NULL,                   -- Módulo al que pertenece la actividad (referencia a 'modulos').
  `id_competencia` int(11) NOT NULL DEFAULT 1,    -- Competencia asociada (por defecto 1 = “Identificar”).
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp() -- Fecha de creación automática.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
-- InnoDB: motor transaccional con soporte de claves foráneas.
-- utf8mb4: codificación completa para caracteres especiales.


-- ============================================================
-- DATOS INICIALES: emparejar
-- Ejemplos de actividades creadas por el docente (id_docente = 10).
-- ============================================================

INSERT INTO `emparejar` (`id`, `titulo`, `descripcion`, `id_docente`, `id_modulo`, `id_competencia`, `fecha_creacion`) VALUES
(10, 'Títulos y contenido de textos discontinuos', 
 'Relacionar el título de un cartel informativo con el contenido que podría aparecer en él. \r\nLee con atención los títulos de los afiches (columna izquierda) y luego empareja cada uno con el contenido que podría aparecer en él (columna derecha). ¡Piensa en lo que normalmente ves en esos carteles!', 
 10, 11, 1, '2025-07-23 22:10:03'),

(11, 'Tipos de Argumentos', 
 'Relaciona el tipo de argumento con el ejemplo correspondiente.', 
 10, 12, 1, '2025-07-23 23:43:15'),

(12, 'Relaciona la situación con la inferencia correcta', 
 'Infiere sobre las intenciones del autor según lo que indica cada título.', 
 10, 13, 1, '2025-07-23 23:53:54'),

(13, 'Relaciona la expresión con el sentido figurado', 
 'Relaciona la expresión con el sentido figurado', 
 10, 14, 1, '2025-07-24 00:21:09');


-- ============================================================
-- TABLA: emparejar_parejas
-- Propósito: define las parejas de elementos que se deben relacionar
-- dentro de cada actividad creada en la tabla “emparejar”.
-- ============================================================

CREATE TABLE `emparejar_parejas` (
  `id` int(11) NOT NULL,             -- Identificador único del par.
  `id_emparejar` int(11) NOT NULL,   -- ID de la actividad a la que pertenece el par (relación con 'emparejar.id').
  `concepto` varchar(255) NOT NULL,  -- Elemento o término que el estudiante debe emparejar.
  `definicion` text NOT NULL         -- Respuesta correcta o texto asociado al concepto.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ============================================================
-- DATOS INICIALES: emparejar_parejas
-- Cada conjunto pertenece a una actividad de emparejamiento.
-- ============================================================

INSERT INTO `emparejar_parejas` (`id`, `id_emparejar`, `concepto`, `definicion`) VALUES
(8, 10, '“Lávate las manos”', 'Lava tus manos con agua y jabón por 20 segundos'),
(9, 10, '“No corras en los pasillos”', 'Podrías lastimarte tú o a otros. Camina con calma'),
(10, 10, '“Cuidado: Piso mojado”', 'Puedes resbalar. Camina con precaución'),
(11, 10, '“Recicla correctamente”', 'Deposita el plástico, papel y vidrio en sus respectivos contenedores'),
(12, 10, '“Evita el desperdicio de agua”', 'No abras grifos innecesariamente. Cierra bien después de usar'),
(13, 10, '“Silencio en la biblioteca”', 'No hables fuerte. Respeta a quienes están leyendo.'),
(14, 11, 'Argumento de autoridad', '“Según la OMS, el sedentarismo es una de las principales causas de muerte.”'),
(15, 11, 'Argumento de causa', '“El aumento de la deforestación genera cambios drásticos en el clima.”'),
(16, 11, 'Argumento de comparación', '“Leer es tan importante como hacer ejercicio para el desarrollo personal.”'),
(17, 11, 'Argumento por ejemplificación', '“Algunos países como Finlandia han mejorado la educación reduciendo tareas.”'),
(18, 12, 'Un afiche dice: “¡Protege el planeta, usa bici!”', 'El autor promueve medios no contaminantes'),
(19, 12, 'Un gráfico muestra más consumo de frutas que dulces', 'La gente prefiere opciones saludables'),
(20, 12, 'Un cartel muestra basura junto al mar', 'Se busca generar conciencia ambiental'),
(21, 12, 'Una encuesta destaca baja lectura en jóvenes', 'Los adolescentes podrían tener bajo rendimiento en comprensión'),
(22, 13, '“Está en las nubes”', 'Está distraído'),
(23, 13, '“Se tragó el cuento”', 'Creyó algo ingenuamente'),
(24, 13, '“Tiene el corazón de piedra”', 'Es una persona insensible'),
(25, 13, '“Le llovieron críticas”', 'Recibió muchas críticas');


-- ============================================================
-- TABLA: evolucion_rendimiento
-- Propósito: registrar el progreso académico de cada estudiante
-- con un puntaje por semana.
-- ============================================================

CREATE TABLE `evolucion_rendimiento` (
  `id` int(11) NOT NULL,                    -- ID del registro. Entero, no nulo.
  `id_estudiante` int(11) NOT NULL,         -- ID del estudiante (relación con 'usuarios').
  `semana` int(11) NOT NULL,                -- Número de la semana evaluada.
  `puntaje` int(11) NOT NULL,               -- Puntuación obtenida.
  `fecha_registro` date DEFAULT curdate()   -- Fecha automática del registro (por defecto, la actual).
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ============================================================
-- DATOS INICIALES: evolucion_rendimiento
-- ============================================================

INSERT INTO `evolucion_rendimiento` (`id`, `id_estudiante`, `semana`, `puntaje`, `fecha_registro`) VALUES
(4, 16, 5, 100, '0000-00-00');


-- ============================================================
-- TABLA: foro_comentarios
-- Propósito: guardar los comentarios escritos por los estudiantes
-- dentro de los foros sociales o académicos.
-- ============================================================

CREATE TABLE `foro_comentarios` (
  `id` int(11) NOT NULL,                  -- Identificador del comentario.
  `id_foro` int(11) DEFAULT NULL,         -- ID del foro al que pertenece el comentario.
  `id_estudiante` int(11) DEFAULT NULL,   -- Usuario que hizo el comentario.
  `comentario` text DEFAULT NULL,         -- Contenido del comentario (texto libre).
  `fecha` datetime DEFAULT NULL           -- Fecha y hora en que se publicó.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ============================================================
-- DATOS INICIALES: foro_comentarios
-- ============================================================

INSERT INTO `foro_comentarios` (`id`, `id_foro`, `id_estudiante`, `comentario`, `fecha`) VALUES
(1, 5, 16, 'hola', '2025-07-24 00:00:00'),
(2, 5, 16, 'hola', '2025-07-24 00:00:00'),
(3, 5, 21, 'holis', '2025-08-18 00:00:00'),
(4, 5, 13, 'prueba', '2025-08-18 00:00:00'),
(5, 6, 11, 'En mi opinión, la tecnología es una gran aliada...', '2025-08-25 00:00:00'),
(6, 6, 13, 'Aunque reconozco que la tecnología ofrece muchas ventajas...', '2025-08-25 00:00:00'),
(7, 6, 14, 'Yo considero que la tecnología es una herramienta poderosa...', '2025-08-25 00:00:00');


-- ============================================================
-- TABLA: foro_social
-- Propósito: almacenar los temas de discusión publicados por docentes.
-- ============================================================

CREATE TABLE `foro_social` (
  `id` int(11) NOT NULL,                        -- Identificador del foro.
  `id_docente` int(11) DEFAULT NULL,             -- ID del docente creador del foro.
  `titulo` varchar(255) DEFAULT NULL,            -- Título o tema del foro.
  `instrucciones` text DEFAULT NULL,             -- Descripción o guía de participación.
  `imagen` varchar(255) DEFAULT NULL,            -- Ruta de imagen asociada (opcional).
  `fecha` timestamp NOT NULL DEFAULT current_timestamp() -- Fecha de creación automática.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ============================================================
-- DATOS INICIALES: foro_social
-- ============================================================

INSERT INTO `foro_social` (`id`, `id_docente`, `titulo`, `instrucciones`, `imagen`, `fecha`) VALUES
(6, 10, 'El impacto de la tecnología en la educación: ¿beneficio o dependencia?', 
 '¿Qué opinas acerca del impacto de la tecnología en la educación? ¿Consideras que es un beneficio o una dependencia?', 
 '', '2025-08-25 01:04:55');


-- ============================================================
-- TABLA: logros_estudiante
-- Propósito: registrar los logros o reconocimientos obtenidos 
-- por cada estudiante en su proceso académico.
-- ============================================================

CREATE TABLE `logros_estudiante` (
  `id` int(11) NOT NULL,                    -- ID del logro.
  `id_estudiante` int(11) NOT NULL,         -- ID del estudiante (referencia a 'usuarios').
  `logro` text NOT NULL,                    -- Descripción del logro alcanzado.
  `fecha_obtenido` date DEFAULT curdate()   -- Fecha en la que se registró el logro (por defecto, actual).
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ============================================================
-- TABLA: mensajes
-- Propósito: gestionar la mensajería interna entre usuarios (docentes y estudiantes).
-- ============================================================

CREATE TABLE `mensajes` (
  `id` int(11) NOT NULL,                       -- Identificador del mensaje.
  `id_emisor` int(11) NOT NULL,                -- Usuario que envía el mensaje.
  `id_receptor` int(11) NOT NULL,              -- Usuario que recibe el mensaje.
  `mensaje` text NOT NULL,                     -- Contenido textual del mensaje.
  `fecha` datetime DEFAULT current_timestamp(),-- Fecha y hora del envío (automática).
  `leido` tinyint(1) DEFAULT 0                 -- Estado del mensaje: 0 = no leído, 1 = leído.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- ============================================================
-- DATOS INICIALES: mensajes
-- ============================================================

INSERT INTO `mensajes` (`id`, `id_emisor`, `id_receptor`, `mensaje`, `fecha`, `leido`) VALUES
(7, 14, 10, 'holaaaaaaaaaaa oppp', '2025-07-23 19:44:49', 1),
(8, 10, 14, 'holaaa', '2025-07-23 19:45:10', 0),
(11, 17, 10, 'holaaaaaa', '2025-07-24 08:00:51', 1),
(12, 11, 18, 'Hiola', '2025-07-24 12:02:22', 1);

-- ===========================
-- TABLA: modulos
-- Contiene los diferentes módulos de aprendizaje del sistema.
-- Cada módulo representa un tema o nivel de contenido educativo.
-- ===========================
CREATE TABLE `modulos` (
  `id` int(11) NOT NULL,                                        -- Identificador único del módulo (clave primaria).
  `titulo` varchar(100) NOT NULL,                               -- Título corto o nombre del módulo.
  `descripcion` text NOT NULL,                                  -- Descripción detallada del contenido o propósito del módulo.
  `nivel` int(11) NOT NULL CHECK (`nivel` between 1 and 4),     -- Nivel de dificultad o progreso (1 a 4, validado con CHECK).
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(), -- Fecha y hora en la que se creó el módulo.
  `id_usuario` int(11) DEFAULT NULL                             -- ID del usuario (docente) que creó o gestiona el módulo.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Inserta los registros base de los módulos existentes.
INSERT INTO `modulos` (`id`, `titulo`, `descripcion`, `nivel`, `fecha_creacion`, `id_usuario`) VALUES
(11, 'Reconocimiento de información literal en textos discontinuos', 'En este módulo aprenderás a reconocer información explícita en diferentes tipos de textos discontinuos.', 1, '2025-07-23 21:57:57', 10),
(12, 'Tipos de Argumentos', 'En este módulo aprenderás a identificar los diferentes tipos de argumentos, usados en textos para convencer o sustentar una idea.', 2, '2025-07-23 23:41:48', 10),
(13, 'Inferencia de información implícita', 'En este módulo desarrollarás tu capacidad para deducir información que no está explícita en el texto.', 3, '2025-07-23 23:51:32', 10),
(14, 'Lenguaje figurado y sentidos implícitos', 'En este módulo reconocerás el uso de metáforas, ironías y otros recursos figurativos en textos discontinuos.', 4, '2025-07-24 00:19:21', 10);

-- --------------------------------------------------------

-- ===========================
-- TABLA: preguntas
-- Contiene las preguntas asociadas a cada módulo, con opciones y retroalimentación.
-- ===========================
CREATE TABLE `preguntas` (
  `id_pregunta` int(11) NOT NULL,                     -- Identificador único de la pregunta.
  `id_modulo` int(11) DEFAULT NULL,                   -- Relación con el módulo al que pertenece la pregunta.
  `enunciado` text DEFAULT NULL,                      -- Texto de la pregunta o enunciado principal.
  `archivo` varchar(255) DEFAULT NULL,                -- Ruta de archivo adjunto (imagen o texto de apoyo).
  `opcion_correcta` text DEFAULT NULL,                -- Opción correcta de la pregunta.
  `opcion_incorrecta` text DEFAULT NULL,              -- Opción claramente incorrecta.
  `opcion_lleva_error` text DEFAULT NULL,             -- Opción que podría confundir (trampa).
  `opcion_error_comun` text DEFAULT NULL,             -- Opción que suele elegirse por error.
  `clave` text DEFAULT NULL,                          -- Pista o explicación para orientar al estudiante.
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(), -- Fecha y hora en la que se creó la pregunta.
  `retroalimentacion` text DEFAULT NULL,              -- Explicación detallada posterior a responder.
  `id_competencia` int(11) DEFAULT NULL               -- Referencia a la competencia evaluada (FK con tabla competencias).
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Inserta las preguntas con sus respectivas opciones, claves y retroalimentación.
INSERT INTO `preguntas` (`id_pregunta`, `id_modulo`, `enunciado`, `archivo`, `opcion_correcta`, `opcion_incorrecta`, `opcion_lleva_error`, `opcion_error_comun`, `clave`, `fecha_creacion`, `retroalimentacion`, `id_competencia`) VALUES
(17, 11, '¿Cuál es una de las causas que dificultan la producción de alimentos según la imagen?', '6881680642b52_Infografía_nivel1.jpg', 'Cambios climáticos como sequías o inundaciones.', 'Disminución del consumo mundial.', 'Aumento de los impuestos agrícolas.', 'Falta de mano de obra en el campo.', 'Revisa siempre qué información está presente literalmente en la imagen.', '2025-07-23 22:53:58', 'Explica por qué la opción correcta se basa en datos explícitos.', 1),
(18, 12, '¿Cuál de los siguientes enunciados utiliza un argumento de autoridad?', '', 'Según la UNESCO, el acceso a internet es clave para el derecho a la educación.', 'La educación virtual ha cambiado la manera de estudiar.', 'El internet puede ayudar si se usa con responsabilidad.', 'Muchos jóvenes opinan que es mejor aprender por internet.', 'Un argumento de autoridad siempre cita una fuente experta o institucional.', '2025-07-23 23:47:20', 'Retroalimentación con justificación de cada opción.', 2),
(19, 13, '¿Qué se puede inferir del siguiente enunciado?', '', 'El acceso a libros digitales ha cambiado los hábitos de lectura.', 'La lectura ha disminuido a nivel mundial.', 'Las bibliotecas ya no son necesarias.', 'Las personas están dejando de leer.', 'Inferir es leer entre líneas, deduciendo lo que se implica, no lo que se dice directamente.', '2025-07-23 23:56:48', 'Justifica la inferencia correcta e identifica errores comunes.', 3),
(20, 14, '¿Qué significa la frase: "Ese político solo vende humo"?', '', 'No cumple sus promesas, solo habla', 'Hace fuegos artificiales', 'Vende cigarrillos.', 'Es un buen orador.', 'Las metáforas tienen significados no literales, que debes interpretar según el contexto.', '2025-07-24 00:26:42', 'Explicación de sentido figurado y error de interpretación literal.', 3);

-- --------------------------------------------------------

-- ===========================
-- TABLA: preguntas_diario
-- Guarda preguntas reflexivas asociadas a los módulos.
-- ===========================
CREATE TABLE `preguntas_diario` (
  `id` int(11) NOT NULL,                   -- ID de la pregunta del diario.
  `id_modulo` int(11) DEFAULT NULL,        -- Relación con el módulo.
  `pregunta` text DEFAULT NULL             -- Texto de la pregunta reflexiva.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Inserta preguntas reflexivas para los módulos.
INSERT INTO `preguntas_diario` (`id`, `id_modulo`, `pregunta`) VALUES
(4, 11, '¿Qué aprendiste sobre los textos discontinuos? Incluye 3 ejemplos de textos discontinuos.'),
(7, 12, '¿Qué tipo de argumento te convence más cuando lees una noticia y por qué?');

-- --------------------------------------------------------

-- ===========================
-- TABLA: preguntas_simulacro
-- Contiene las preguntas de los simulacros de evaluación.
-- ===========================
CREATE TABLE `preguntas_simulacro` (
  `id` int(11) NOT NULL,                    -- ID de la pregunta del simulacro.
  `id_simulacro` int(11) DEFAULT NULL,      -- Referencia al simulacro al que pertenece.
  `enunciado` text DEFAULT NULL,            -- Enunciado o texto base de la pregunta.
  `opcion_correcta` text DEFAULT NULL,      -- Respuesta correcta.
  `opcion_incorrecta` text DEFAULT NULL,    -- Respuesta errónea.
  `opcion_lleva_error` text DEFAULT NULL,   -- Opción que induce al error.
  `opcion_error_comun` text DEFAULT NULL,   -- Opción seleccionada frecuentemente por error.
  `competencias_id` int(11) NOT NULL,       -- Competencia que evalúa (FK con competencias).
  `archivo` text DEFAULT NULL               -- Archivo de apoyo o texto complementario.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Se insertan preguntas con sus respectivas opciones y competencia evaluada.
INSERT INTO `preguntas_simulacro` (`id`, `id_simulacro`, `enunciado`, `opcion_correcta`, `opcion_incorrecta`, `opcion_lleva_error`, `opcion_error_comun`, `competencias_id`, `archivo`) VALUES
(5, 7, 'Ensayo sobre la ceguera...', 'La vida puede ser injusta e impredecible.', 'La muerte llega en cualquier momento.', 'Todos estamos expuestos a enfermedades.', 'Todo en la vida está en manos de la familia.', 1, NULL);

-- --------------------------------------------------------

-- ===========================
-- TABLA: progreso_competencia
-- Registra el porcentaje de avance de cada estudiante por competencia.
-- ===========================
CREATE TABLE `progreso_competencia` (
  `id_estudiante` int(11) NOT NULL,      -- ID del estudiante.
  `competencia` varchar(50) NOT NULL,    -- Nombre o código de la competencia.
  `progreso` int(11) DEFAULT 0           -- Porcentaje completado (0-100).
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Datos de ejemplo del progreso de competencias.
INSERT INTO `progreso_competencia` (`id_estudiante`, `competencia`, `progreso`) VALUES
(11, '1', 100), (11, '2', 0), (11, '3', 50);

-- --------------------------------------------------------

-- ===========================
-- TABLA: progreso_nivel
-- Registra el avance de los estudiantes por nivel general.
-- ===========================
CREATE TABLE `progreso_nivel` (
  `id_estudiante` int(11) NOT NULL,  -- ID del estudiante.
  `nivel` int(11) NOT NULL,          -- Nivel actual (1-4).
  `progreso` int(11) DEFAULT 0       -- Porcentaje completado.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

-- ===========================
-- TABLA: recomendaciones
-- Contiene sugerencias o mensajes personalizados para cada estudiante.
-- ===========================
CREATE TABLE `recomendaciones` (
  `id` int(11) NOT NULL,                       -- ID único de la recomendación.
  `id_estudiante` int(11) NOT NULL,            -- ID del estudiante destinatario.
  `recomendacion` text NOT NULL,               -- Contenido de la recomendación.
  `fecha` date DEFAULT curdate()               -- Fecha de emisión (por defecto, fecha actual).
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

-- ===========================
-- TABLA: respuestas_diario
-- Almacena las respuestas que los estudiantes escriben en el diario de reflexión.
-- ===========================
CREATE TABLE `respuestas_diario` (
  `id` int(11) NOT NULL,                       -- ID de la respuesta.
  `id_pregunta` int(11) NOT NULL,              -- ID de la pregunta respondida.
  `id_estudiante` int(11) NOT NULL,            -- ID del estudiante que responde.
  `respuesta` text NOT NULL,                   -- Texto ingresado por el estudiante.
  `fecha_respuesta` datetime NOT NULL          -- Fecha y hora en que se envió la respuesta.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

-- ===========================
-- TABLA: respuestas_estudiante
-- Guarda las respuestas de los estudiantes en los módulos o simulacros.
-- ===========================
CREATE TABLE `respuestas_estudiante` (
  `id` int(11) NOT NULL,                           -- ID del registro de respuesta.
  `id_estudiante` int(11) NOT NULL,                -- Estudiante que respondió.
  `id_simulacro` int(11) DEFAULT NULL,             -- Simulacro al que pertenece (si aplica).
  `id_pregunta` int(11) NOT NULL,                  -- ID de la pregunta respondida.
  `respuesta` text NOT NULL,                       -- Texto de la respuesta seleccionada.
  `correcta` tinyint(1) NOT NULL,                  -- 1 si es correcta, 0 si no.
  `fecha` datetime DEFAULT current_timestamp(),    -- Fecha y hora de respuesta.
  `id_pregunta_simulacro` int(11) DEFAULT NULL     -- Relación con la tabla preguntas_simulacro.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

-- ===========================
-- TABLA: respuestas_simulacro
-- Almacena las respuestas de los simulacros de los estudiantes.
-- ===========================
CREATE TABLE `respuestas_simulacro` (
  `id` int(11) NOT NULL,                           -- ID de la respuesta.
  `id_estudiante` int(11) NOT NULL,                -- ID del estudiante.
  `id_pregunta_simulacro` int(11) NOT NULL,        -- ID de la pregunta del simulacro.
  `respuesta` text DEFAULT NULL,                   -- Texto de la respuesta seleccionada.
  `correcta` tinyint(1) DEFAULT NULL,              -- Indica si la respuesta es correcta (1/0).
  `fecha_respuesta` timestamp NOT NULL DEFAULT current_timestamp() -- Fecha de registro.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

-- ===========================
-- TABLA: respuestas_tablero
-- Guarda las imágenes o aportes enviados por los estudiantes en el tablero virtual.
-- ===========================
CREATE TABLE `respuestas_tablero` (
  `id` int(11) NOT NULL,                            -- ID único del envío.
  `id_tablero` int(11) NOT NULL,                    -- ID del tablero al que pertenece.
  `id_estudiante` int(11) NOT NULL,                 -- ID del estudiante que participa.
  `archivo_imagen` varchar(255) DEFAULT NULL,       -- Ruta o nombre del archivo subido.
  `fecha_envio` timestamp NOT NULL DEFAULT current_timestamp() -- Fecha y hora del envío.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- =========================================================
-- TABLA: respuestas_tablero
-- Guarda las imágenes o aportes enviados por estudiantes 
-- en las actividades del tablero virtual.
-- =========================================================
INSERT INTO `respuestas_tablero` (`id`, `id_tablero`, `id_estudiante`, `archivo_imagen`, `fecha_envio`) VALUES
(4, 5, 13, '../../Recursos/Módulos/1755549893_images (1).png', '2025-08-19 03:44:53');

-- --------------------------------------------------------

-- =========================================================
-- TABLA: simulacros
-- Contiene los exámenes o pruebas simuladas que agrupan varias preguntas.
-- =========================================================
CREATE TABLE `simulacros` (
  `id` int(11) NOT NULL,                     -- Identificador único del simulacro (clave primaria).
  `nombre` varchar(100) DEFAULT NULL,        -- Nombre descriptivo del simulacro.
  `numero_preguntas` int(11) DEFAULT NULL,   -- Número total de preguntas incluidas.
  `tiempo` int(11) DEFAULT NULL              -- Tiempo asignado (en minutos, si aplica).
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Carga inicial de simulacros.
INSERT INTO `simulacros` (`id`, `nombre`, `numero_preguntas`, `tiempo`) VALUES
(7, 'Simulacro 1', 5, 0);

-- --------------------------------------------------------

-- =========================================================
-- TABLA: tableros_virtuales
-- Representa las actividades creativas o gráficas asignadas a los estudiantes.
-- =========================================================
CREATE TABLE `tableros_virtuales` (
  `id` int(11) NOT NULL,                                    -- ID único del tablero.
  `titulo` varchar(255) NOT NULL,                           -- Título de la actividad.
  `descripcion` text NOT NULL,                              -- Instrucciones o detalles de la tarea.
  `tipo` enum('individual') NOT NULL DEFAULT 'individual',  -- Tipo de participación (por ahora, solo individual).
  `id_competencia` int(11) NOT NULL,                        -- Relación con la competencia que evalúa.
  `id_modulo` int(11) NOT NULL,                             -- Módulo al que pertenece.
  `id_usuario` int(11) NOT NULL,                            -- ID de usuario creador (en algunos casos genérico).
  `id_docente` int(11) NOT NULL,                            -- Docente responsable de la actividad.
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp() -- Fecha y hora de creación.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Carga inicial de tableros creados por el docente.
INSERT INTO `tableros_virtuales` (`id`, `titulo`, `descripcion`, `tipo`, `id_competencia`, `id_modulo`, `id_usuario`, `id_docente`, `fecha_creacion`) VALUES
(5, 'Mapa mental textos discontinuos', 'Haz un mapa mental sobre qué son los textos discontinuos y cómo identificarlos.', 'individual', 2, 11, 0, 10, '2025-07-23 23:17:03'),
(6, 'Dibuja la Intención del Autor', 'Elige una de las siguientes intenciones: persuadir, advertir, criticar o informar. Luego crea una imagen o ilustración que la represente.', 'individual', 1, 14, 0, 10, '2025-07-24 00:30:32');

-- --------------------------------------------------------

-- =========================================================
-- TABLA: tips
-- Guarda consejos o recomendaciones rápidas creadas por los docentes.
-- =========================================================
CREATE TABLE `tips` (
  `id` int(11) NOT NULL,                          -- ID único del tip.
  `id_docente` int(11) DEFAULT NULL,              -- Docente que publica el tip.
  `titulo` varchar(255) DEFAULT NULL,             -- Título corto del consejo.
  `descripcion` text DEFAULT NULL,                -- Explicación o contenido del tip.
  `fecha_creacion` datetime DEFAULT current_timestamp() -- Fecha y hora de publicación.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Datos base de consejos creados por el docente.
INSERT INTO `tips` (`id`, `id_docente`, `titulo`, `descripcion`, `fecha_creacion`) VALUES
(7, 10, 'Lee primero la pregunta', 'Así sabrás qué información debes buscar y ahorrarás tiempo.', '2025-08-24 20:01:53'),
(8, 10, 'Identifica el tipo de texto', '(literario, informativo, gráfico, argumentativo), porque cada uno tiene una forma distinta de abordarse.', '2025-08-24 20:02:09'),
(9, 10, 'Subraya o marca palabras clave', 'Como personajes, fechas, datos, conectores e ideas centrales.', '2025-08-24 20:02:50');

-- --------------------------------------------------------

-- =========================================================
-- TABLA: usuarios
-- Contiene la información de todos los usuarios registrados en el sistema,
-- tanto estudiantes como docentes.
-- =========================================================
CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,                                               -- Identificador único del usuario.
  `nombre` varchar(50) NOT NULL,                                       -- Nombre del usuario.
  `apellido` varchar(50) NOT NULL,                                     -- Apellido del usuario.
  `correo` varchar(100) NOT NULL,                                      -- Correo institucional o personal (único).
  `clave` varchar(255) NOT NULL,                                       -- Contraseña cifrada (hash bcrypt).
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp(),     -- Fecha y hora del registro.
  `foto` varchar(255) DEFAULT NULL,                                    -- Ruta a la foto de perfil.
  `racha_dias` int(11) DEFAULT 0,                                      -- Días consecutivos de actividad (racha).
  `tipo_usuario` enum('estudiante','docente') NOT NULL DEFAULT 'estudiante' -- Rol del usuario en el sistema.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Inserta los registros de docentes y estudiantes registrados.
INSERT INTO `usuarios` (`id`, `nombre`, `apellido`, `correo`, `clave`, `fecha_registro`, `foto`, `racha_dias`, `tipo_usuario`) VALUES
(10, 'Carlos', 'Méndez Rivera', 'carlos.mendez@minerva.edu.co', '...', '2025-07-23 21:35:21', 'Recursos/Perfil/Foto profesor.jpg', 0, 'docente'),
(11, 'Laura', 'Rodríguez Salazar', 'laura.rodriguez@minerva.edu.co', '...', '2025-07-23 21:43:13', 'Recursos/Perfil/Foto estudiante4.jpg', 0, 'estudiante'),
(13, 'Andrés', 'Gómez Herrera', 'andres.gomez@minerva.edu.co', '...', '2025-07-23 21:52:32', 'Recursos/Perfil/Foto estudiante3.jpg', 0, 'estudiante'),
(14, 'Mariana', 'Torres Díaz', 'mariana.torres@minerva.edu.co', '...', '2025-07-23 21:54:38', 'Recursos/Perfil/Foto estudiante2.avif', 0, 'estudiante');

-- --------------------------------------------------------
-- ====================== ÍNDICES =========================
-- Se añaden claves primarias y foráneas para optimizar las consultas
-- y definir relaciones entre tablas.
-- --------------------------------------------------------

-- Índices principales de tablas (PRIMARY KEY) y secundarias (KEY/FK).
ALTER TABLE `clases_virtuales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_usuario` (`id_usuario`);

ALTER TABLE `competencias`
  ADD PRIMARY KEY (`id_competencia`);

ALTER TABLE `diario_reflexion`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_estudiante` (`id_estudiante`),
  ADD KEY `id_modulo` (`id_modulo`),
  ADD KEY `id_pregunta` (`id_pregunta`);

ALTER TABLE `modulos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_modulo_usuario` (`id_usuario`);

ALTER TABLE `preguntas`
  ADD PRIMARY KEY (`id_pregunta`),
  ADD KEY `id_modulo` (`id_modulo`),
  ADD KEY `fk_preguntas_competencias` (`id_competencia`);

ALTER TABLE `preguntas_simulacro`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_simulacro` (`id_simulacro`),
  ADD KEY `competencias_id` (`competencias_id`);

ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `correo` (`correo`); -- Evita que dos usuarios tengan el mismo correo.

-- --------------------------------------------------------
-- ==================== AUTO_INCREMENT ====================
-- Define el comportamiento de autoincremento para las claves primarias,
-- garantizando que cada nuevo registro obtenga un ID único automáticamente.
-- --------------------------------------------------------

ALTER TABLE `clases_virtuales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

ALTER TABLE `competencias`
  MODIFY `id_competencia` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

ALTER TABLE `modulos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;
-- =========================================================
-- AUTO_INCREMENT: define que el campo se incrementa automáticamente
-- con cada nuevo registro insertado (clave primaria autogenerada).
-- =========================================================

-- AUTO_INCREMENT de la tabla `mensajes`
ALTER TABLE `mensajes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13; -- Próximo ID será 13.

-- AUTO_INCREMENT de la tabla `modulos`
ALTER TABLE `modulos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16; -- Genera IDs únicos para cada módulo.

-- AUTO_INCREMENT de la tabla `preguntas`
ALTER TABLE `preguntas`
  MODIFY `id_pregunta` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21; -- Próxima pregunta: ID 21.

-- AUTO_INCREMENT de la tabla `preguntas_diario`
ALTER TABLE `preguntas_diario`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8; -- Autonumeración para preguntas del diario.

-- AUTO_INCREMENT de la tabla `preguntas_simulacro`
ALTER TABLE `preguntas_simulacro`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10; -- Genera ID automático de pregunta de simulacro.

-- AUTO_INCREMENT de la tabla `recomendaciones`
ALTER TABLE `recomendaciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT; -- ID autogenerado para cada recomendación.

-- AUTO_INCREMENT de la tabla `respuestas_diario`
ALTER TABLE `respuestas_diario`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4; -- Próxima respuesta: ID 4.

-- AUTO_INCREMENT de la tabla `respuestas_estudiante`
ALTER TABLE `respuestas_estudiante`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21; -- Controla los IDs de respuestas.

-- AUTO_INCREMENT de la tabla `respuestas_simulacro`
ALTER TABLE `respuestas_simulacro`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40; -- IDs únicos para respuestas de simulacros.

-- AUTO_INCREMENT de la tabla `respuestas_tablero`
ALTER TABLE `respuestas_tablero`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5; -- IDs autogenerados para respuestas en tablero.

-- AUTO_INCREMENT de la tabla `simulacros`
ALTER TABLE `simulacros`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8; -- Cada simulacro nuevo obtiene un ID consecutivo.

-- AUTO_INCREMENT de la tabla `tableros_virtuales`
ALTER TABLE `tableros_virtuales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7; -- IDs automáticos para tableros virtuales.

-- AUTO_INCREMENT de la tabla `tips`
ALTER TABLE `tips`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10; -- IDs únicos para cada tip.

-- AUTO_INCREMENT de la tabla `usuarios`
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30; -- Genera ID para cada nuevo usuario.


-- =========================================================
-- RESTRICCIONES (FOREIGN KEY)
-- Definen las relaciones entre tablas: aseguran integridad
-- referencial (cada valor existe en la tabla relacionada).
-- =========================================================

-- Tabla `clases_virtuales`: relaciona cada clase con un usuario (docente).
ALTER TABLE `clases_virtuales`
  ADD CONSTRAINT `clases_virtuales_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`);

-- Tabla `diario_reflexion`: asocia reflexiones con estudiante, módulo y pregunta.
ALTER TABLE `diario_reflexion`
  ADD CONSTRAINT `diario_reflexion_ibfk_1` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `diario_reflexion_ibfk_2` FOREIGN KEY (`id_modulo`) REFERENCES `modulos` (`id`),
  ADD CONSTRAINT `diario_reflexion_ibfk_3` FOREIGN KEY (`id_pregunta`) REFERENCES `preguntas_diario` (`id`);

-- Tabla `emparejar`: cada ejercicio pertenece a un docente, módulo y competencia.
ALTER TABLE `emparejar`
  ADD CONSTRAINT `emparejar_ibfk_1` FOREIGN KEY (`id_docente`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `emparejar_ibfk_2` FOREIGN KEY (`id_modulo`) REFERENCES `modulos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `emparejar_ibfk_3` FOREIGN KEY (`id_competencia`) REFERENCES `competencias` (`id_competencia`);

-- Tabla `emparejar_parejas`: las parejas están vinculadas al ejercicio padre.
ALTER TABLE `emparejar_parejas`
  ADD CONSTRAINT `emparejar_parejas_ibfk_1` FOREIGN KEY (`id_emparejar`) REFERENCES `emparejar` (`id`) ON DELETE CASCADE;

-- Tabla `evolucion_rendimiento`: cada registro pertenece a un estudiante.
ALTER TABLE `evolucion_rendimiento`
  ADD CONSTRAINT `evolucion_rendimiento_ibfk_1` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id`);

-- Tabla `foro_social`: relaciona foros con el docente creador.
ALTER TABLE `foro_social`
  ADD CONSTRAINT `foro_social_ibfk_1` FOREIGN KEY (`id_docente`) REFERENCES `usuarios` (`id`);

-- Tabla `logros_estudiante`: asocia logros con el estudiante correspondiente.
ALTER TABLE `logros_estudiante`
  ADD CONSTRAINT `logros_estudiante_ibfk_1` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id`);

-- Tabla `mensajes`: vincula emisor y receptor con la tabla de usuarios.
ALTER TABLE `mensajes`
  ADD CONSTRAINT `mensajes_ibfk_1` FOREIGN KEY (`id_emisor`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `mensajes_ibfk_2` FOREIGN KEY (`id_receptor`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

-- Tabla `modulos`: indica qué usuario (docente) creó el módulo.
ALTER TABLE `modulos`
  ADD CONSTRAINT `fk_modulo_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`);

-- Tabla `preguntas`: enlaza cada pregunta con un módulo y competencia.
ALTER TABLE `preguntas`
  ADD CONSTRAINT `fk_preguntas_competencias` FOREIGN KEY (`id_competencia`) REFERENCES `competencias` (`id_competencia`) 
    ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `preguntas_ibfk_1` FOREIGN KEY (`id_modulo`) REFERENCES `modulos` (`id`) ON DELETE CASCADE;

-- Tabla `preguntas_diario`: vincula preguntas reflexivas con su módulo.
ALTER TABLE `preguntas_diario`
  ADD CONSTRAINT `preguntas_diario_ibfk_1` FOREIGN KEY (`id_modulo`) REFERENCES `modulos` (`id`);

-- Tabla `preguntas_simulacro`: asocia preguntas a simulacros y competencias.
ALTER TABLE `preguntas_simulacro`
  ADD CONSTRAINT `preguntas_simulacro_ibfk_1` FOREIGN KEY (`id_simulacro`) REFERENCES `simulacros` (`id`),
  ADD CONSTRAINT `preguntas_simulacro_ibfk_2` FOREIGN KEY (`competencias_id`) REFERENCES `competencias` (`id_competencia`);

-- Tabla `progreso_competencia`: vincula avance con estudiante.
ALTER TABLE `progreso_competencia`
  ADD CONSTRAINT `progreso_competencia_ibfk_1` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id`);

-- Tabla `progreso_nivel`: registra el avance por nivel de cada estudiante.
ALTER TABLE `progreso_nivel`
  ADD CONSTRAINT `progreso_nivel_ibfk_1` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id`);

-- Tabla `recomendaciones`: cada recomendación pertenece a un estudiante.
ALTER TABLE `recomendaciones`
  ADD CONSTRAINT `recomendaciones_ibfk_1` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id`);

-- Tabla `respuestas_diario`: conecta las respuestas con preguntas y estudiantes.
ALTER TABLE `respuestas_diario`
  ADD CONSTRAINT `respuestas_diario_ibfk_1` FOREIGN KEY (`id_pregunta`) REFERENCES `preguntas_diario` (`id`),
  ADD CONSTRAINT `respuestas_diario_ibfk_2` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id`);

-- Tabla `respuestas_estudiante`: relaciona las respuestas con preguntas, simulacros y estudiantes.
ALTER TABLE `respuestas_estudiante`
  ADD CONSTRAINT `fk_pregunta_simulacro` FOREIGN KEY (`id_pregunta_simulacro`) REFERENCES `preguntas_simulacro` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_simulacro_respuesta` FOREIGN KEY (`id_simulacro`) REFERENCES `simulacros` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `respuestas_estudiante_ibfk_1` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id`),
  ADD CONSTRAINT `respuestas_estudiante_ibfk_2` FOREIGN KEY (`id_pregunta`) REFERENCES `preguntas` (`id_pregunta`) ON DELETE CASCADE;

-- Tabla `respuestas_simulacro`: vincula respuestas con estudiante y pregunta de simulacro.
ALTER TABLE `respuestas_simulacro`
  ADD CONSTRAINT `respuestas_simulacro_ibfk_1` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `respuestas_simulacro_ibfk_2` FOREIGN KEY (`id_pregunta_simulacro`) REFERENCES `preguntas_simulacro` (`id`) ON DELETE CASCADE;

-- Tabla `respuestas_tablero`: relaciona entregas con tablero y estudiante.
ALTER TABLE `respuestas_tablero`
  ADD CONSTRAINT `respuestas_tablero_ibfk_1` FOREIGN KEY (`id_tablero`) REFERENCES `tableros_virtuales` (`id`),
  ADD CONSTRAINT `respuestas_tablero_ibfk_2` FOREIGN KEY (`id_estudiante`) REFERENCES `usuarios` (`id`);

-- Tabla `tableros_virtuales`: asocia tableros con competencia, módulo y docente.
ALTER TABLE `tableros_virtuales`
  ADD CONSTRAINT `tableros_virtuales_ibfk_1` FOREIGN KEY (`id_competencia`) REFERENCES `competencias` (`id_competencia`),
  ADD CONSTRAINT `tableros_virtuales_ibfk_2` FOREIGN KEY (`id_modulo`) REFERENCES `modulos` (`id`),
  ADD CONSTRAINT `tableros_virtuales_ibfk_3` FOREIGN KEY (`id_docente`) REFERENCES `usuarios` (`id`);

-- Tabla `tips`: cada tip está asociado a un docente.
ALTER TABLE `tips`
  ADD CONSTRAINT `tips_ibfk_1` FOREIGN KEY (`id_docente`) REFERENCES `usuarios` (`id`);

-- =========================================================
-- FINAL DEL SCRIPT SQL
-- =========================================================
COMMIT; -- Confirma todas las transacciones pendientes (cierra el bloque SQL).

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
