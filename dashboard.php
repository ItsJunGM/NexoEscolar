<?php
// --- PASO 1: EL "GUARDIÁN" DE SEGURIDAD ---

// Iniciar la sesión
session_start();

// Comprobar si el usuario ha iniciado sesión.
// Si no existe la variable de sesión 'id_usuario', redirigir al login.
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit; // Detener la ejecución del script
}

// Si el usuario SÍ ha iniciado sesión, incluimos la conexión
require_once 'conexion.php';

// Guardamos los datos de la sesión en variables para usarlas más fácil
$id_usuario = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'];
$rol_usuario = $_SESSION['rol'];


// --- PASO 2: CONSULTAS A LA BASE DE DATOS ---

try {
    // 1. OBTENER MATERIAS Y PROGRESO
    // Esta consulta es un poco más avanzada. Trae todas las materias
    // y, al mismo tiempo, cuenta cuántas unidades tiene cada una
    // y cuántas ha completado el usuario actual.
    $stmtMaterias = $pdo->prepare("
        SELECT 
            m.*, 
            COUNT(u.id_unidad) AS total_unidades,
            (
                SELECT COUNT(pu.id_progreso) 
                FROM Progreso_Unidad pu
                JOIN Unidades u_inner ON pu.id_unidad = u_inner.id_unidad
                WHERE pu.id_estudiante = ? AND u_inner.id_materia = m.id_materia
            ) AS unidades_completadas
        FROM Materias m
        LEFT JOIN Unidades u ON m.id_materia = u.id_materia
        GROUP BY m.id_materia
    ");
    $stmtMaterias->execute([$id_usuario]);
    $materias = $stmtMaterias->fetchAll();


    $stmtUnidades = $pdo->prepare("
        SELECT 
            u.*, 
            pu.id_progreso,
            -- Subconsulta: Busca la primera lección de esta unidad (orden 1)
            (SELECT id_leccion FROM Lecciones 
             WHERE id_unidad = u.id_unidad 
             ORDER BY orden ASC LIMIT 1) AS id_primera_leccion
        FROM Unidades u
        LEFT JOIN Progreso_Unidad pu ON u.id_unidad = pu.id_unidad AND pu.id_estudiante = ?
        WHERE u.id_materia = 1
        ORDER BY u.numero_unidad
    ");
    $stmtUnidades->execute([$id_usuario]);
    $unidades_math = $stmtUnidades->fetchAll();



    $stmtTutores = $pdo->prepare("
        SELECT 
            u.id_usuario, 
            u.nombre, 
            pt.especialidad, 
            pt.status_online, 
            pt.avatar_icon
        FROM Perfil_Tutor pt
        JOIN Usuarios u ON pt.id_tutor = u.id_usuario
        WHERE u.rol = 'tutor' AND pt.status_aprobacion = 'aprobado'
    ");
    $stmtTutores->execute();
    $tutores = $stmtTutores->fetchAll();

} catch (PDOException $e) {
    // Si algo sale mal con las consultas, mostramos un error
    die("Error al cargar los datos del dashboard: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Dashboard - Nexo Escolar</title>

    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="dashboard.css">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body>

    <header class="header">
        <div class="container">
            <a href="dashboard.php" class="logo">Nexo Escolar</a>
            <nav class="main-nav">
                <ul>
                    <li><a href="#materias" class="active-link">Mis Materias</a></li>
                    <li><a href="#tutores">Tutores</a></li>
                    <li><a href="#">Mi Progreso</a></li>
                </ul>
            </nav>

            <div class="user-profile">
                <span class="user-avatar">
                    <?php if (!empty($_SESSION['avatar_path'])): ?>

                        <img src="<?php echo htmlspecialchars($_SESSION['avatar_path']); ?>?v=<?php echo time(); ?>"
                            alt="Avatar"
                            style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; margin-right: 5px;">

                    <?php else: ?>
                        <i class="fa-solid fa-user-graduate"></i>
                    <?php endif; ?>
                </span>

                <span class="user-name"><?php echo htmlspecialchars($nombre_usuario); ?></span>
                <ul class="user-dropdown">
                    <li><a href="perfil.php"><i class="fa-solid fa-user-circle"></i> Mi Perfil</a></li>
                    <li><a href="#"><i class="fa-solid fa-cog"></i> Configuración</a></li>
                    <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Cerrar Sesión</a></li>
                </ul>
            </div>
        </div>
    </header>

    <main class="dashboard-main">
        <section class="welcome-section">
            <div class="container">
                <h1 class="reveal">¡Hola de nuevo, <?php echo htmlspecialchars($nombre_usuario); ?>!</h1>
                <p class="reveal">Tu viaje de aprendizaje continúa aquí. ¿Qué tema quieres dominar hoy?</p>
            </div>
        </section>

        <section id="materias" class="features-section">
            <div class="container">
                <h2 class="reveal">Mis Materias</h2>
                <div class="features-grid">

                    <?php foreach ($materias as $materia): ?>
                        <?php
                        // Calculamos el progreso
                        $total = $materia['total_unidades'];
                        $completadas = $materia['unidades_completadas'];
                        $porcentaje = ($total > 0) ? ($completadas / $total) * 100 : 0;

                        // Lógica para el botón (deshabilitado si no hay unidades)
                        $btn_class = 'btn btn-primary';
                        $btn_text = 'Ver Unidades';
                        if ($total == 0) {
                            $btn_class .= ' disabled';
                            $btn_text = 'Próximamente';
                        }
                        ?>

                        <div class="feature-card reveal">
                            <div class="icon-container"><i
                                    class="<?php echo htmlspecialchars($materia['icono_fa']); ?>"></i></div>
                            <h3><?php echo htmlspecialchars($materia['nombre']); ?></h3>
                            <p><?php echo htmlspecialchars($materia['descripcion']); ?></p>

                            <div class="progress-container">
                                <div class="progress-bar" style="width: <?php echo $porcentaje; ?>%;"></div>
                            </div>
                            <span class="progress-text">
                                <?php echo $completadas; ?> de <?php echo $total; ?> unidades completadas
                            </span>

                            <?php if ($materia['id_materia'] == 1 && $total > 0): ?>
                                <a href="#math-units-section" id="toggle-math-units" class="<?php echo $btn_class; ?>"
                                    style="margin-top: 20px;">
                                    <?php echo $btn_text; ?>
                                </a>
                            <?php else: ?>
                                <a href="#" class="<?php echo $btn_class; ?>" style="margin-top: 20px;">
                                    <?php echo $btn_text; ?>
                                </a>
                            <?php endif; ?>
                        </div>

                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <section id="math-units-section" class="units-section hidden">
            <div class="container">
                <h2>Unidades de Matemáticas (1er Grado)</h2>
                <p class="subtitle">Selecciona una unidad para comenzar.</p>
                <div class="units-list">

                    <?php foreach ($unidades_math as $unidad): ?>
                        <?php
                        // Verificamos si la unidad está completada
                        $esCompletada = ($unidad['id_progreso'] !== null);
                        $claseCompletada = $esCompletada ? 'unit-completed' : '';
                        $icono = $esCompletada ? '<i class="fa-solid fa-check"></i>' : '';
                        $textoBoton = $esCompletada ? 'Repasar' : 'Comenzar';
                        ?>

                        <div class="unit-card reveal <?php echo $claseCompletada; ?>">
                            <div class="unit-status"><?php echo $icono; ?></div>
                            <div class="unit-content">
                                <span class="unit-number">Unidad <?php echo $unidad['numero_unidad']; ?></span>
                                <h3 class="unit-title"><?php echo htmlspecialchars($unidad['titulo']); ?></h3>
                            </div>
                            <?php
                            // Si existe una lección, ponemos su link. Si no (unidad vacía), ponemos #
                            $linkLeccion = $unidad['id_primera_leccion'] ? 'leccion.php?id_leccion=' . $unidad['id_primera_leccion'] : '#';
                            ?>
                            <a href="<?php echo $linkLeccion; ?>" class="btn-unit-start"><?php echo $textoBoton; ?></a>
                        </div>

                    <?php endforeach; ?>

                </div>
            </div>
        </section>

        <section id="tutores" class="tutors-section">
            <div class="container">
                <h2 class="reveal">Habla con un Experto</h2>
                <p class="subtitle reveal">Nuestros tutores están listos para ayudarte a resolver cualquier duda.</p>

                <div class="tutor-grid">

                    <?php foreach ($tutores as $tutor): ?>
                        <?php
                        $claseStatus = ($tutor['status_online'] == 'online') ? 'online' : 'offline';
                        $textoStatus = ($tutor['status_online'] == 'online') ? 'En Línea' : 'Desconectado';
                        $icon_class = $tutor['avatar_icon'] ?? 'fa-solid fa-user-tie'; // Ícono por defecto
                        $btnClass = ($tutor['status_online'] == 'online') ? 'btn btn-primary' : 'btn btn-secondary disabled';
                        $btnText = ($tutor['status_online'] == 'online') ? 'Iniciar Chat' : 'Ver Horarios';
                        ?>

                        <div class="tutor-card reveal">
                            <span class="tutor-status <?php echo $claseStatus; ?>"><?php echo $textoStatus; ?></span>
                            <div class="tutor-avatar"><i class="<?php echo htmlspecialchars($icon_class); ?>"></i></div>
                            <h3>Prof. <?php echo htmlspecialchars($tutor['nombre']); ?></h3>
                            <p class="tutor-specialty"><?php echo htmlspecialchars($tutor['especialidad']); ?></p>
                            <?php
                            // El enlace solo funciona si el tutor está online
                            $btnHref = ($tutor['status_online'] == 'online')
                                ? 'iniciar_chat.php?tutor_id=' . $tutor['id_usuario']
                                : '#';
                            ?>
                            <a href="<?php echo $btnHref; ?>" class="<?php echo $btnClass; ?>"><?php echo $btnText; ?></a>
                        </div>

                    <?php endforeach; ?>
                </div>
            </div>
        </section>

    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 Nexo Escolar. Todos los derechos reservados.</p>
        </div>
    </footer>

    <a href="#" class="scroll-up-btn"><i class="fa-solid fa-arrow-up"></i></a>

    <script src="dashboard-main.js"></script>
</body>

</html>