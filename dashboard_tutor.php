<?php
// --- 1. GUARDIÁN DE SEGURIDAD (TUTOR O ADMIN) ---
session_start();

// Solo tutores y admins pueden ver esta página
if (!isset($_SESSION['rol']) || ($_SESSION['rol'] != 'tutor' && $_SESSION['rol'] != 'admin')) {
    header("Location: dashboard.php"); // Los estudiantes van a su dashboard
    exit;
}

require_once 'conexion.php';

// Variables de sesión
$id_usuario = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'];
$rol_usuario = $_SESSION['rol'];

// --- 2. OBTENER CONVERSACIONES DEL TUTOR ---
try {
    // Esta consulta busca todas las conversaciones asignadas a ESTE tutor
    // y trae el nombre del estudiante y el último mensaje.
    $stmt = $pdo->prepare("
        SELECT 
            c.id_conversacion,
            u.nombre AS estudiante_nombre,
            u.avatar_path AS estudiante_avatar,
            (
                SELECT m.mensaje 
                FROM Mensajes m 
                WHERE m.id_conversacion = c.id_conversacion 
                ORDER BY m.fecha_envio DESC LIMIT 1
            ) AS ultimo_mensaje,
            (
                SELECT m.fecha_envio 
                FROM Mensajes m 
                WHERE m.id_conversacion = c.id_conversacion 
                ORDER BY m.fecha_envio DESC LIMIT 1
            ) AS fecha_ultimo_mensaje
        FROM Conversaciones c
        JOIN Usuarios u ON c.id_estudiante = u.id_usuario
        WHERE c.id_tutor = ?
        ORDER BY fecha_ultimo_mensaje DESC
    ");

    $stmt->execute([$id_usuario]);
    $conversaciones = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Error al cargar las conversaciones: " . $e->getMessage());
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
        /* Estilos para la lista de chats */
        .chat-list-container {
            max-width: 900px;
            margin: 20px auto;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.07);
            padding: 30px;
        }

        .chat-list-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: background-color 0.2s ease;
            cursor: pointer;
        }

        .chat-list-item:hover {
            background-color: #f8f9fa;
        }

        .chat-list-item:last-child {
            border-bottom: none;
        }

        .chat-avatar img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
        }

        .chat-avatar .placeholder {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background-color: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--primary-color);
            margin-right: 15px;
        }

        .chat-info {
            flex-grow: 1;
        }

        .chat-info h4 {
            margin: 0 0 5px 0;
            font-size: 1.1rem;
        }

        .chat-info .ultimo-mensaje {
            font-size: 0.9rem;
            color: #666;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 400px;
            /* Evita que el texto se desborde */
        }
    </style>
</head>

<body>

    <header class="header">
        <div class="container">
            <a href="dashboard_tutor.php" class="logo">Nexo Escolar (Tutor)</a>
            <nav class="main-nav">
                <ul>
                    <li><a href="#" class="active-link">Mis Chats</a></li>
                    <li><a href="#">Mi Perfil</a></li>
                </ul>
            </nav>
            <div class="user-profile">
                <span class="user-avatar">
                    <?php if (!empty($_SESSION['avatar_path'])): ?>
                        <img src="<?php echo htmlspecialchars($_SESSION['avatar_path']); ?>?v=<?php echo time(); ?>"
                            alt="Avatar"
                            style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover; margin-right: 5px;">
                    <?php else: ?>
                        <i class="fa-solid fa-user-tie"></i> <?php endif; ?>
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
                <h1 class="reveal">Panel de Tutor</h1>
                <p class="reveal">Aquí puedes ver todas tus conversaciones pendientes con estudiantes.</p>
            </div>
        </section>

        <div class="chat-list-container reveal">
            <h2>Mis Conversaciones (<?php echo count($conversaciones); ?>)</h2>

            <?php if (empty($conversaciones)): ?>
                <p style="text-align: center; color: #777; padding: 20px 0;">No tienes conversaciones activas.</p>
            <?php endif; ?>

            <?php foreach ($conversaciones as $chat): ?>
                <a href="chat.php?convo_id=<?php echo $chat['id_conversacion']; ?>"
                    style="text-decoration: none; color: inherit;">
                    <div class="chat-list-item">
                        <div class="chat-avatar">
                            <?php if (!empty($chat['estudiante_avatar'])): ?>
                                <img src="<?php echo htmlspecialchars($chat['estudiante_avatar']); ?>" alt="Avatar">
                            <?php else: ?>
                                <div class="placeholder"><i class="fa-solid fa-user-graduate"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="chat-info">
                            <h4><?php echo htmlspecialchars($chat['estudiante_nombre']); ?></h4>
                            <p class="ultimo-mensaje">
                                <?php echo htmlspecialchars($chat['ultimo_mensaje'] ?? 'Conversación iniciada...'); ?>
                            </p>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>

        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 Nexo Escolar. Todos los derechos reservados.</p>
        </div>
    </footer>
    <script src="dashboard-main.js"></script>
</body>

</html>