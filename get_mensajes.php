<?php
session_start();
require_once 'conexion.php';

// 1. Validar que todo exista
if (!isset($_SESSION['id_usuario']) || !isset($_GET['convo_id']) || !isset($_GET['last_id'])) {
    http_response_code(400); // Bad Request
    echo json_encode(['error' => 'Faltan parámetros']);
    exit;
}

$id_usuario_actual = $_SESSION['id_usuario'];
$id_conversacion = $_GET['convo_id'];
$last_message_id = (int)$_GET['last_id']; // El ID del último mensaje que tiene el cliente

try {
    // 2. Seguridad: (Rápida) Validar que el usuario pertenece a este chat
    // (Una versión más robusta está en chat.php, esto es un chequeo rápido)
    $stmtCheck = $pdo->prepare("SELECT 1 FROM Conversaciones WHERE id_conversacion = ? AND (id_estudiante = ? OR id_tutor = ?)");
    $stmtCheck->execute([$id_conversacion, $id_usuario_actual, $id_usuario_actual]);
    if ($stmtCheck->rowCount() == 0) {
        http_response_code(403); // Forbidden
        echo json_encode(['error' => 'Acceso denegado']);
        exit;
    }

    // 3. La consulta MÁGICA:
    // Traer todos los mensajes de esta conversación
    // QUE SEAN MÁS NUEVOS (ID >) que el último que tiene el cliente
    $stmt = $pdo->prepare("
        SELECT 
            m.id_mensaje, m.id_emisor, m.mensaje, m.fecha_envio,
            u.avatar_path 
        FROM Mensajes m
        JOIN Usuarios u ON m.id_emisor = u.id_usuario
        WHERE m.id_conversacion = ? AND m.id_mensaje > ?
        ORDER BY m.fecha_envio ASC
    ");
    $stmt->execute([$id_conversacion, $last_message_id]);
    $mensajes = $stmt->fetchAll();

    // 4. Enviar los nuevos mensajes como JSON
    header('Content-Type: application/json');
    echo json_encode($mensajes);

} catch (PDOException $e) {
    http_response_code(500); // Internal Server Error
    echo json_encode(['error' => $e->getMessage()]);
}
?>