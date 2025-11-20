<?php
// --- 1. SEGURIDAD Y DATOS ---
session_start();
if (!isset($_SESSION['id_usuario'])) { header("Location: login.php"); exit; }

require_once 'conexion.php';
$id_usuario = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'];

try {
    // --- ESTADÍSTICAS (GAMIFICACIÓN ÚTIL) ---
    
    // 1. XP (Lecciones completadas por el alumno)
    $stmtXP = $pdo->prepare("SELECT COUNT(*) FROM Progreso_Leccion WHERE id_estudiante = ?");
    $stmtXP->execute([$id_usuario]);
    $xp_total = $stmtXP->fetchColumn();
    
    // 2. NIVEL (Calculado)
    $nivel_usuario = floor($xp_total / 5) + 1;

    // 3. PROGRESO GLOBAL (Reemplazo de Racha)
    // Contamos cuántas lecciones existen en TOTAL en la escuela
    $stmtTotalGlobal = $pdo->prepare("SELECT COUNT(*) FROM Lecciones");
    $stmtTotalGlobal->execute();
    $total_lecciones_sistema = $stmtTotalGlobal->fetchColumn();

    // Calculamos el porcentaje real
    $progreso_global = 0;
    if ($total_lecciones_sistema > 0) {
        $progreso_global = floor(($xp_total / $total_lecciones_sistema) * 100);
    }

    // --- SIGUIENTE LECCIÓN (SMART BUTTON) ---
    $stmtNext = $pdo->prepare("
        SELECT l.id_leccion, l.titulo, m.nombre as materia
        FROM Lecciones l
        JOIN Unidades u ON l.id_unidad = u.id_unidad
        JOIN Materias m ON u.id_materia = m.id_materia
        WHERE l.id_leccion NOT IN (SELECT id_leccion FROM Progreso_Leccion WHERE id_estudiante = ?)
        ORDER BY m.id_materia ASC, u.numero_unidad ASC, l.orden ASC LIMIT 1
    ");
    $stmtNext->execute([$id_usuario]);
    $siguiente_leccion = $stmtNext->fetch();

    // --- CONSULTAS DE CONTENIDO ---
    
    // Materias
    $stmtMaterias = $pdo->prepare("
        SELECT m.*, COUNT(u.id_unidad) AS total_unidades,
        (SELECT COUNT(pu.id_progreso) FROM Progreso_Unidad pu JOIN Unidades u_inner ON pu.id_unidad = u_inner.id_unidad WHERE pu.id_estudiante = ? AND u_inner.id_materia = m.id_materia) AS unidades_completadas
        FROM Materias m LEFT JOIN Unidades u ON m.id_materia = u.id_materia GROUP BY m.id_materia
    ");
    $stmtMaterias->execute([$id_usuario]);
    $materias = $stmtMaterias->fetchAll();

    // Unidades Matemáticas
    $stmtMath = $pdo->prepare("SELECT u.*, pu.id_progreso, (SELECT id_leccion FROM Lecciones WHERE id_unidad = u.id_unidad ORDER BY orden ASC LIMIT 1) AS id_primera_leccion FROM Unidades u LEFT JOIN Progreso_Unidad pu ON u.id_unidad = pu.id_unidad AND pu.id_estudiante = ? WHERE u.id_materia = 1 ORDER BY u.numero_unidad");
    $stmtMath->execute([$id_usuario]);
    $unidades_math = $stmtMath->fetchAll();

    // Unidades Español
    $stmtEsp = $pdo->prepare("SELECT u.*, pu.id_progreso, (SELECT id_leccion FROM Lecciones WHERE id_unidad = u.id_unidad ORDER BY orden ASC LIMIT 1) AS id_primera_leccion FROM Unidades u LEFT JOIN Progreso_Unidad pu ON u.id_unidad = pu.id_unidad AND pu.id_estudiante = ? WHERE u.id_materia = 2 ORDER BY u.numero_unidad");
    $stmtEsp->execute([$id_usuario]);
    $unidades_esp = $stmtEsp->fetchAll();

    // Tutores
    $stmtTutores = $pdo->prepare("SELECT u.id_usuario, u.nombre, pt.especialidad, pt.status_online, pt.avatar_icon FROM Perfil_Tutor pt JOIN Usuarios u ON pt.id_tutor = u.id_usuario WHERE u.rol = 'tutor' AND pt.status_aprobacion = 'aprobado'");
    $stmtTutores->execute();
    $tutores = $stmtTutores->fetchAll();

} catch (PDOException $e) { die("Error: " . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Nexo Escolar</title>
    
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        /* --- ESTILOS GENERALES --- */
        .reveal { opacity: 0; transform: translateY(30px); transition: all 0.8s ease; }
        .reveal.active { opacity: 1; transform: translateY(0); }

        .dashboard-container { max-width: 1200px; margin: 0 auto; padding: 40px 20px; display: flex; flex-direction: column; gap: 50px; }

        /* --- GAMIFICACIÓN --- */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .stat-card { background: #fff; padding: 20px; border-radius: 15px; box-shadow: 0 8px 20px rgba(0,0,0,0.05); display: flex; align-items: center; transition: transform 0.3s; border-bottom: 4px solid transparent; }
        .stat-card:hover { transform: translateY(-5px); }
        
        /* Colores de Tarjetas */
        .stat-xp { border-color: #ffc107; } 
        .stat-global { border-color: #20bf55; } /* Color verde para progreso */
        .stat-level { border-color: #4facfe; }
        
        .stat-icon { width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-right: 15px; color: #fff; }
        .stat-text h3 { margin: 0; font-size: 1.4rem; color: #333; }
        .stat-text p { margin: 0; color: #777; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 1px; }

        /* --- SMART BUTTON --- */
        .smart-resume-card { background: linear-gradient(135deg, #6a11cb 0%, #2575fc 100%); border-radius: 15px; padding: 30px; color: white; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 10px 20px rgba(37, 117, 252, 0.25); }
        .btn-resume { background: #fff; color: #2575fc; padding: 12px 25px; border-radius: 30px; text-decoration: none; font-weight: bold; transition: 0.3s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-resume:hover { transform: scale(1.05); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }

        /* --- SECCIONES OCULTAS --- */
        .units-section { display: none; background: #f8f9fa; border-radius: 15px; padding: 30px; margin-top: 20px; animation: fadeIn 0.5s ease; }
        .units-section.visible { display: block; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

        @media(max-width: 768px) { .smart-resume-card { flex-direction: column; text-align: center; gap: 20px; } }
    </style>
</head>
<body>

    <header class="header">
        <div class="container">
            <a href="dashboard.php" class="logo">Nexo Escolar</a>
            <nav class="main-nav">
                <ul>
                    <li><a href="#materias" class="active-link">Aprender</a></li>
                    <li><a href="#tutores">Tutores</a></li>
                    <li><a href="mis_chats.php">Mensajes</a></li>
                </ul>
            </nav>
            <div class="user-profile">
                <span class="user-avatar">
                    <?php if (!empty($_SESSION['avatar_path'])): ?>
                        <img src="<?php echo htmlspecialchars($_SESSION['avatar_path']); ?>?v=<?php echo time(); ?>" alt="Avatar" style="width:32px; height:32px; border-radius:50%; object-fit:cover; margin-right:5px;">
                    <?php else: ?> <i class="fa-solid fa-user-graduate"></i> <?php endif; ?>
                </span>
                <span class="user-name"><?php echo htmlspecialchars($nombre_usuario); ?></span>
                <ul class="user-dropdown">
                    <li><a href="perfil.php"><i class="fa-solid fa-user-circle"></i> Mi Perfil</a></li>
                    <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Cerrar Sesión</a></li>
                </ul>
            </div>
        </div>
    </header>

    <main class="dashboard-main">
        
        <section class="welcome-section">
            <div class="container">
                <h1 class="reveal">¡Hola, <?php echo htmlspecialchars($nombre_usuario); ?>!</h1>
                <p class="reveal">Aquí tienes el resumen de tu avance.</p>
            </div>
        </section>

        <div class="dashboard-container">
            
            <div class="stats-grid reveal">
                
                <div class="stat-card stat-global">
                    <div class="stat-icon" style="background: linear-gradient(45deg, #20bf55, #01baef);">
                        <i class="fa-solid fa-chart-pie"></i>
                    </div>
                    <div class="stat-text">
                        <h3><?php echo $progreso_global; ?>%</h3>
                        <p>Avance Total</p>
                    </div>
                </div>

                <div class="stat-card stat-xp">
                    <div class="stat-icon" style="background: linear-gradient(45deg, #ffc107, #ffdb58);">
                        <i class="fa-solid fa-bolt"></i>
                    </div>
                    <div class="stat-text">
                        <h3><?php echo $xp_total; ?></h3>
                        <p>Lecciones Listas</p>
                    </div>
                </div>

                <div class="stat-card stat-level">
                    <div class="stat-icon" style="background: linear-gradient(45deg, #4facfe, #00f2fe);">
                        <i class="fa-solid fa-trophy"></i>
                    </div>
                    <div class="stat-text">
                        <h3>Nvl <?php echo $nivel_usuario; ?></h3>
                        <p>Estudiante</p>
                    </div>
                </div>

            </div>

            <?php if ($siguiente_leccion): ?>
                <div class="smart-resume-card reveal">
                    <div class="smart-resume-info">
                        <h2>Continúa tu progreso</h2>
                        <p><i class="fa-solid fa-book-open"></i> <?php echo htmlspecialchars($siguiente_leccion['materia']); ?>: <strong><?php echo htmlspecialchars($siguiente_leccion['titulo']); ?></strong></p>
                    </div>
                    <a href="leccion.php?id_leccion=<?php echo $siguiente_leccion['id_leccion']; ?>" class="btn-resume">CONTINUAR <i class="fa-solid fa-play"></i></a>
                </div>
            <?php else: ?>
                <div class="smart-resume-card reveal" style="background: linear-gradient(135deg, #11998e, #38ef7d);">
                    <div class="smart-resume-info"><h2>¡Curso Completado!</h2><p>Has terminado todas las lecciones disponibles.</p></div>
                </div>
            <?php endif; ?>

            <section id="materias" class="reveal">
                <h2 style="font-size: 1.8rem; margin-bottom: 20px;">Mis Cursos</h2>
                <div class="features-grid">
                    <?php foreach ($materias as $materia): ?>
                        <?php
                        $total = $materia['total_unidades'];
                        $completadas = $materia['unidades_completadas'];
                        $porcentaje = ($total > 0) ? intval(($completadas / $total) * 100) : 0;
                        
                        $btn_class = 'btn btn-primary toggle-trigger';
                        $btn_text = 'Ver Temario';
                        $target = '';

                        if ($total == 0) {
                            $btn_class = 'btn btn-secondary disabled';
                            $btn_text = 'Próximamente';
                        } elseif ($materia['id_materia'] == 1) { $target = 'math-units-section'; }
                          elseif ($materia['id_materia'] == 2) { $target = 'spanish-units-section'; }
                        ?>

                        <div class="feature-card">
                            <div class="icon-container"><i class="<?php echo htmlspecialchars($materia['icono_fa']); ?>"></i></div>
                            <h3><?php echo htmlspecialchars($materia['nombre']); ?></h3>
                            <p><?php echo htmlspecialchars($materia['descripcion']); ?></p>
                            
                            <div class="progress-container"><div class="progress-bar" style="width: <?php echo $porcentaje; ?>%;"></div></div>
                            <span class="progress-text"><?php echo $porcentaje; ?>% Completado</span>

                            <a href="#" class="<?php echo $btn_class; ?>" data-target="<?php echo $target; ?>" style="margin-top: 15px;">
                                <?php echo $btn_text; ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <div id="math-units-section" class="units-section">
                <h2><i class="fa-solid fa-calculator"></i> Matemáticas I</h2>
                <div class="units-list">
                    <?php foreach ($unidades_math as $unidad): ?>
                        <?php
                        $esCompletada = ($unidad['id_progreso'] !== null);
                        $clase = $esCompletada ? 'unit-completed' : '';
                        $icono = $esCompletada ? '<i class="fa-solid fa-check"></i>' : '<i class="fa-solid fa-lock-open"></i>';
                        $link = $unidad['id_primera_leccion'] ? 'leccion.php?id_leccion=' . $unidad['id_primera_leccion'] : '#';
                        ?>
                        <div class="unit-card <?php echo $clase; ?>">
                            <div class="unit-status"><?php echo $icono; ?></div>
                            <div class="unit-content">
                                <span class="unit-number">UNIDAD <?php echo $unidad['numero_unidad']; ?></span>
                                <h3 class="unit-title"><?php echo htmlspecialchars($unidad['titulo']); ?></h3>
                            </div>
                            <a href="<?php echo $link; ?>" class="btn-unit-start"><?php echo $esCompletada ? 'Repasar' : 'Iniciar'; ?></a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div id="spanish-units-section" class="units-section">
                <h2><i class="fa-solid fa-book"></i> Español I</h2>
                <div class="units-list">
                    <?php foreach ($unidades_esp as $unidad): ?>
                        <?php
                        $esCompletada = ($unidad['id_progreso'] !== null);
                        $clase = $esCompletada ? 'unit-completed' : '';
                        $icono = $esCompletada ? '<i class="fa-solid fa-check"></i>' : '<i class="fa-solid fa-lock-open"></i>';
                        $link = $unidad['id_primera_leccion'] ? 'leccion.php?id_leccion=' . $unidad['id_primera_leccion'] : '#';
                        ?>
                        <div class="unit-card <?php echo $clase; ?>">
                            <div class="unit-status"><?php echo $icono; ?></div>
                            <div class="unit-content">
                                <span class="unit-number">UNIDAD <?php echo $unidad['numero_unidad']; ?></span>
                                <h3 class="unit-title"><?php echo htmlspecialchars($unidad['titulo']); ?></h3>
                            </div>
                            <a href="<?php echo $link; ?>" class="btn-unit-start"><?php echo $esCompletada ? 'Repasar' : 'Iniciar'; ?></a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <section id="tutores" class="reveal">
                <h2 style="font-size: 1.8rem; margin-bottom: 20px;">Tus Mentores</h2>
                <div class="tutor-grid">
                    <?php foreach ($tutores as $tutor): ?>
                        <?php
                        $claseStatus = ($tutor['status_online'] == 'online') ? 'online' : 'offline';
                        $btnClass = ($tutor['status_online'] == 'online') ? 'btn btn-primary' : 'btn btn-secondary disabled';
                        $btnLink = ($tutor['status_online'] == 'online') ? 'iniciar_chat.php?tutor_id=' . $tutor['id_usuario'] : '#';
                        ?>
                        <div class="tutor-card">
                            <span class="tutor-status <?php echo $claseStatus; ?>">● <?php echo ucfirst($tutor['status_online']); ?></span>
                            <div class="tutor-avatar"><i class="<?php echo htmlspecialchars($tutor['avatar_icon'] ?? 'fa-solid fa-user-tie'); ?>"></i></div>
                            <h3>Prof. <?php echo htmlspecialchars($tutor['nombre']); ?></h3>
                            <p class="tutor-specialty"><?php echo htmlspecialchars($tutor['especialidad']); ?></p>
                            <a href="<?php echo $btnLink; ?>" class="<?php echo $btnClass; ?>">Contactar</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

        </div> </main>

    <footer class="footer">
        <div class="container"><p>&copy; 2025 Nexo Escolar. Todos los derechos reservados.</p></div>
    </footer>

    <a href="#" class="scroll-up-btn"><i class="fa-solid fa-arrow-up"></i></a>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        
        // 1. LÓGICA DE ANIMACIÓN 'REVEAL'
        function reveal() {
            const reveals = document.querySelectorAll('.reveal');
            for (let i = 0; i < reveals.length; i++) {
                const windowHeight = window.innerHeight;
                const elementTop = reveals[i].getBoundingClientRect().top;
                const elementVisible = 100;
                if (elementTop < windowHeight - elementVisible) {
                    reveals[i].classList.add('active');
                }
            }
        }
        window.addEventListener('scroll', reveal);
        reveal(); // Ejecutar al inicio

        // 2. LÓGICA DE LOS BOTONES 'VER TEMARIO'
        const triggers = document.querySelectorAll('.toggle-trigger');
        const sections = document.querySelectorAll('.units-section');

        triggers.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('data-target');
                if(!targetId) return;
                
                const targetSection = document.getElementById(targetId);
                if(!targetSection) return;

                const isVisible = targetSection.classList.contains('visible');

                // Cerrar todos primero
                sections.forEach(sec => sec.classList.remove('visible'));
                triggers.forEach(t => { if(!t.classList.contains('disabled')) t.textContent = 'Ver Temario'; });

                // Abrir si no estaba visible
                if (!isVisible) {
                    targetSection.classList.add('visible');
                    this.textContent = 'Ocultar Temario';
                    setTimeout(() => {
                        targetSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }, 300);
                }
            });
        });
    });
    </script>
</body>
</html>