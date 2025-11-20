<?php
// --- 1. GUARDIÁN DE SEGURIDAD ---
session_start();

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}
if ($_SESSION['rol'] === 'admin') {
    header("Location: admin_tutores.php");
    exit;
}
if ($_SESSION['rol'] !== 'tutor') {
    header("Location: dashboard.php");
    exit;
}

require_once 'conexion.php';

$id_usuario = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'];

try {
    // --- 2. OBTENER ESTADÍSTICAS RÁPIDAS (KPIs) ---
    
    // A. Total de Estudiantes Activos (Con los que tiene chat)
    $stmtEstudiantes = $pdo->prepare("SELECT COUNT(DISTINCT id_estudiante) FROM Conversaciones WHERE id_tutor = ?");
    $stmtEstudiantes->execute([$id_usuario]);
    $total_estudiantes = $stmtEstudiantes->fetchColumn();

    // B. Mensajes Sin Leer Totales
    $stmtUnread = $pdo->prepare("
        SELECT COUNT(*) FROM Mensajes m 
        JOIN Conversaciones c ON m.id_conversacion = c.id_conversacion 
        WHERE c.id_tutor = ? AND m.id_emisor != ? AND m.leido = 0
    ");
    $stmtUnread->execute([$id_usuario, $id_usuario]);
    $total_unread = $stmtUnread->fetchColumn();

    // --- 3. OBTENER CONVERSACIONES (Tu lógica anterior) ---
    $stmtChats = $pdo->prepare("
        SELECT 
            c.id_conversacion,
            u.nombre AS estudiante_nombre,
            u.avatar_path AS estudiante_avatar,
            (SELECT m.mensaje FROM Mensajes m WHERE m.id_conversacion = c.id_conversacion ORDER BY m.fecha_envio DESC LIMIT 1) AS ultimo_mensaje,
            (SELECT m.fecha_envio FROM Mensajes m WHERE m.id_conversacion = c.id_conversacion ORDER BY m.fecha_envio DESC LIMIT 1) AS fecha_ultimo_mensaje,
            (SELECT m.id_emisor FROM Mensajes m WHERE m.id_conversacion = c.id_conversacion ORDER BY m.fecha_envio DESC LIMIT 1) AS ultimo_emisor,
            (SELECT m.leido FROM Mensajes m WHERE m.id_conversacion = c.id_conversacion ORDER BY m.fecha_envio DESC LIMIT 1) AS ultimo_leido
        FROM Conversaciones c
        JOIN Usuarios u ON c.id_estudiante = u.id_usuario
        WHERE c.id_tutor = ?
        ORDER BY fecha_ultimo_mensaje DESC
    ");
    $stmtChats->execute([$id_usuario]);
    $conversaciones = $stmtChats->fetchAll();

    // --- 4. OBTENER ACTIVIDAD RECIENTE DE SUS ALUMNOS ---
    // Muestra qué unidades han completado los alumnos con los que este tutor tiene contacto
    $stmtActivity = $pdo->prepare("
        SELECT 
            u.nombre AS alumno,
            uni.titulo AS unidad,
            mat.nombre AS materia,
            pu.fecha_completado
        FROM Progreso_Unidad pu
        JOIN Usuarios u ON pu.id_estudiante = u.id_usuario
        JOIN Unidades uni ON pu.id_unidad = uni.id_unidad
        JOIN Materias mat ON uni.id_materia = mat.id_materia
        WHERE pu.id_estudiante IN (SELECT id_estudiante FROM Conversaciones WHERE id_tutor = ?)
        ORDER BY pu.fecha_completado DESC
        LIMIT 5
    ");
    $stmtActivity->execute([$id_usuario]);
    $actividades = $stmtActivity->fetchAll();


} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}

function formatRelativeTime($timestamp) {
    if(!$timestamp) return "";
    $date = new DateTime($timestamp); $now = new DateTime(); $diff = $now->diff($date);
    if ($diff->d == 0) return $date->format('h:i A');
    if ($diff->d == 1) return "Ayer";
    return $date->format('d/m');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Tutor - Nexo Escolar</title>
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        /* Estilos de Tarjetas de Estadísticas */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: #fff; padding: 20px; border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            display: flex; align-items: center; transition: transform 0.3s;
        }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon {
            width: 60px; height: 60px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.8rem; margin-right: 15px; color: white;
        }
        .icon-blue { background: linear-gradient(135deg, #6a11cb, #2575fc); }
        .icon-orange { background: linear-gradient(135deg, #ff9966, #ff5e62); }
        .icon-green { background: linear-gradient(135deg, #11998e, #38ef7d); }

        .stat-info h3 { margin: 0; font-size: 2rem; color: #333; }
        .stat-info p { margin: 0; color: #777; font-size: 0.9rem; }

        /* Estilos Chat List (Compacto) */
        .chat-list-container { background: #fff; border-radius: 10px; box-shadow: 0 10px 20px rgba(0, 0, 0, 0.07); overflow: hidden; }
        .chat-list-header { padding: 20px; border-bottom: 1px solid #eee; background: #f8f9fa; display: flex; justify-content: space-between; align-items: center;}
        .chat-list-item { display: flex; align-items: center; padding: 15px 20px; border-bottom: 1px solid #f0f0f0; text-decoration: none; color: inherit; transition: 0.2s; }
        .chat-list-item:hover { background-color: #f9f9f9; }
        .chat-avatar img, .chat-avatar .placeholder { width: 45px; height: 45px; border-radius: 50%; margin-right: 15px; object-fit: cover; }
        .chat-avatar .placeholder { background: #e9ecef; display: flex; align-items: center; justify-content: center; color: #adb5bd; font-size: 1.2rem;}
        .chat-info h4 { margin: 0 0 3px; font-size: 1rem; }
        .chat-info span { font-size: 0.85rem; color: #666; display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 200px; }
        .unread-badge { background: #e74c3c; color: white; font-size: 0.7rem; padding: 2px 8px; border-radius: 10px; margin-left: auto; }

        /* Tabla de Actividad */
        .activity-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        .activity-table th { text-align: left; padding: 15px; background: #f8f9fa; color: #555; font-weight: 600; }
        .activity-table td { padding: 15px; border-bottom: 1px solid #eee; color: #333; }
        .activity-row:last-child td { border-bottom: none; }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr; /* Columna izq pequeña, derecha grande */
            gap: 30px;
        }
        @media(max-width: 768px) { .dashboard-grid { grid-template-columns: 1fr; } }

    </style>
</head>

<body>

    <header class="header">
        <div class="container">
            <a href="dashboard_tutor.php" class="logo">Nexo Escolar (Docente)</a>
            <nav class="main-nav">
                <ul>
                    <li><a href="#" class="active-link">Panel Principal</a></li>
                    <li><a href="perfil.php">Mi Perfil</a></li>
                </ul>
            </nav>
            <div class="user-profile">
                <span class="user-avatar">
                    <?php if (!empty($_SESSION['avatar_path'])): ?>
                        <img src="<?php echo htmlspecialchars($_SESSION['avatar_path']); ?>?v=<?php echo time(); ?>" alt="Avatar" style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; margin-right: 5px;">
                    <?php else: ?> <i class="fa-solid fa-user-tie"></i> <?php endif; ?>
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
                <h1 class="reveal">¡Hola, Prof. <?php echo htmlspecialchars($nombre_usuario); ?>!</h1>
                <p class="reveal">Aquí tienes el resumen de tu actividad docente.</p>
            </div>
        </section>

        <div class="container">
            
            <div class="stats-grid reveal">
                <div class="stat-card">
                    <div class="stat-icon icon-blue"><i class="fa-solid fa-users"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $total_estudiantes; ?></h3>
                        <p>Estudiantes Activos</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-orange"><i class="fa-solid fa-comment-dots"></i></div>
                    <div class="stat-info">
                        <h3><?php echo $total_unread; ?></h3>
                        <p>Mensajes sin Leer</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon icon-green"><i class="fa-solid fa-circle-check"></i></div>
                    <div class="stat-info">
                        <h3>En Línea</h3>
                        <p>Estado Actual</p>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
                
                <div class="chat-section reveal">
                    <div class="chat-list-container">
                        <div class="chat-list-header">
                            <h2>Mensajes Recientes</h2>
                        </div>
                        <?php if (empty($conversaciones)): ?>
                            <div style="padding:30px; text-align:center; color:#999;">Sin mensajes aún.</div>
                        <?php else: ?>
                            <?php foreach ($conversaciones as $chat): ?>
                                <?php 
                                    $es_unread = ($chat['ultimo_emisor'] != $id_usuario && $chat['ultimo_leido'] === 0);
                                    $bg_style = $es_unread ? 'background-color: #f0f7ff;' : '';
                                ?>
                                <a href="chat.php?convo_id=<?php echo $chat['id_conversacion']; ?>" class="chat-list-item" style="<?php echo $bg_style; ?>">
                                    <div class="chat-avatar">
                                        <?php if ($chat['estudiante_avatar']): ?>
                                            <img src="<?php echo htmlspecialchars($chat['estudiante_avatar']); ?>">
                                        <?php else: ?>
                                            <div class="placeholder"><i class="fa-solid fa-user-graduate"></i></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="chat-info">
                                        <h4><?php echo htmlspecialchars($chat['estudiante_nombre']); ?></h4>
                                        <span>
                                            <?php if($chat['ultimo_emisor'] == $id_usuario) echo '<i class="fa-solid fa-reply" style="font-size:0.7rem"></i> '; ?>
                                            <?php echo htmlspecialchars($chat['ultimo_mensaje'] ?? '...'); ?>
                                        </span>
                                    </div>
                                    <?php if ($es_unread): ?> <span class="unread-badge">1</span> <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="activity-section reveal" style="transition-delay: 0.2s;">
                    <div class="chat-list-container">
                        <div class="chat-list-header">
                            <h2>Progreso de tus Alumnos</h2>
                        </div>
                        <?php if (empty($actividades)): ?>
                            <div style="padding:30px; text-align:center; color:#999;">
                                <i class="fa-solid fa-chart-line" style="font-size:2rem; margin-bottom:10px;"></i>
                                <p>Tus alumnos aún no han completado unidades.</p>
                            </div>
                        <?php else: ?>
                            <table class="activity-table">
                                <thead>
                                    <tr>
                                        <th>Alumno</th>
                                        <th>Logro</th>
                                        <th>Fecha</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($actividades as $act): ?>
                                        <tr class="activity-row">
                                            <td><strong><?php echo htmlspecialchars($act['alumno']); ?></strong></td>
                                            <td>
                                                Completó <span style="color:var(--primary-color); font-weight:bold;">
                                                    <?php echo htmlspecialchars($act['unidad']); ?>
                                                </span>
                                                <br><small style="color:#888;"><?php echo htmlspecialchars($act['materia']); ?></small>
                                            </td>
                                            <td><?php echo formatRelativeTime($act['fecha_completado']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

        </div>
    </main>

    <footer class="footer">
        <div class="container"><p>&copy; 2025 Nexo Escolar. Todos los derechos reservados.</p></div>
    </footer>
    <script src="dashboard-main.js"></script>
</body>
</html>