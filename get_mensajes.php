<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION['id_usuario']) || !isset($_GET['convo_id']) || !isset($_GET['last_id'])) {
    http_response_code(400);
    exit;
}

$id_usuario_actual = $_SESSION['id_usuario'];
$id_conversacion = $_GET['convo_id'];
$last_message_id = (int)$_GET['last_id'];

try {
    // 1. Seguridad rápida
    $stmtCheck = $pdo->prepare("SELECT 1 FROM Conversaciones WHERE id_conversacion = ? AND (id_estudiante = ? OR id_tutor = ?)");
    $stmtCheck->execute([$id_conversacion, $id_usuario_actual, $id_usuario_actual]);
    if ($stmtCheck->rowCount() == 0) { http_response_code(403); exit; }

    // 2. MARCAR COMO LEÍDO (La magia del doble check)
    // "Si yo estoy pidiendo los mensajes, significa que los estoy viendo.
    // Así que marca como leídos todos los mensajes que NO envié yo."
    $stmtUpdate = $pdo->prepare("UPDATE Mensajes SET leido = 1 WHERE id_conversacion = ? AND id_emisor != ? AND leido = 0");
    $stmtUpdate->execute([$id_conversacion, $id_usuario_actual]);

    // 3. Traer mensajes nuevos
    $stmt = $pdo->prepare("
        SELECT 
            m.id_mensaje, m.id_emisor, m.mensaje, m.fecha_envio, m.leido,
            u.avatar_path 
        FROM Mensajes m
        JOIN Usuarios u ON m.id_emisor = u.id_usuario
        WHERE m.id_conversacion = ? AND m.id_mensaje > ?
        ORDER BY m.fecha_envio ASC
    ");
    $stmt->execute([$id_conversacion, $last_message_id]);
    $mensajes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: application/json');
    echo json_encode($mensajes);

} catch (PDOException $e) {
    http_response_code(500);
}
?>