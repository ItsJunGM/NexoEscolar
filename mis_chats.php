<?php
session_start();
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] != 'estudiante') {
    header("Location: login.php");
    exit;
}
require_once 'conexion.php';

$id_estudiante = $_SESSION['id_usuario'];

// Obtener conversaciones del estudiante
$stmt = $pdo->prepare("
    SELECT 
        c.id_conversacion,
        u.nombre AS tutor_nombre,
        pt.avatar_icon,
        (SELECT mensaje FROM Mensajes m WHERE m.id_conversacion = c.id_conversacion ORDER BY fecha_envio DESC LIMIT 1) AS ultimo_mensaje,
        (SELECT leido FROM Mensajes m WHERE m.id_conversacion = c.id_conversacion ORDER BY fecha_envio DESC LIMIT 1) AS ultimo_leido,
        (SELECT id_emisor FROM Mensajes m WHERE m.id_conversacion = c.id_conversacion ORDER BY fecha_envio DESC LIMIT 1) AS ultimo_emisor
    FROM Conversaciones c
    JOIN Usuarios u ON c.id_tutor = u.id_usuario
    JOIN Perfil_Tutor pt ON u.id_usuario = pt.id_tutor
    WHERE c.id_estudiante = ?
    ORDER BY c.fecha_inicio DESC
");
$stmt->execute([$id_estudiante]);
$chats = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mis Chats - Nexo Escolar</title>
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .chat-list { max-width: 800px; margin: 40px auto; background: #fff; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); overflow: hidden; }
        .chat-item { display: flex; align-items: center; padding: 20px; border-bottom: 1px solid #f0f0f0; text-decoration: none; color: #333; transition: 0.2s; }
        .chat-item:hover { background: #f9f9f9; }
        .avatar-circle { width: 50px; height: 50px; background: #e9ecef; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #6a11cb; margin-right: 15px; }
        .chat-info h4 { margin: 0 0 5px; }
        .chat-info p { margin: 0; color: #777; font-size: 0.9rem; }
        .unread-dot { width: 10px; height: 10px; background: #e74c3c; border-radius: 50%; margin-left: auto; }
    </style>
</head>
<body>
    <header class="header">
        <div class="container">
            <a href="dashboard.php" class="logo">Nexo Escolar</a>
            <nav class="main-nav"><ul><li><a href="dashboard.php">Volver al Dashboard</a></li></ul></nav>
        </div>
    </header>

    <main>
        <div class="container">
            <h1 style="text-align: center; margin-top: 40px;">Mis Conversaciones</h1>
            <div class="chat-list">
                <?php if (empty($chats)): ?>
                    <p style="text-align:center; padding:20px;">No has iniciado chats con ningún profesor.</p>
                <?php else: ?>
                    <?php foreach($chats as $chat): ?>
                        <a href="chat.php?convo_id=<?php echo $chat['id_conversacion']; ?>" class="chat-item">
                            <div class="avatar-circle"><i class="<?php echo htmlspecialchars($chat['avatar_icon']); ?>"></i></div>
                            <div class="chat-info">
                                <h4>Prof. <?php echo htmlspecialchars($chat['tutor_nombre']); ?></h4>
                                <p><?php echo htmlspecialchars($chat['ultimo_mensaje'] ?? 'Nuevo chat'); ?></p>
                            </div>
                            <?php if ($chat['ultimo_emisor'] != $id_estudiante && $chat['ultimo_leido'] === 0): ?>
                                <div class="unread-dot" title="Mensaje nuevo"></div>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>