<?php
session_start();

// 1. Guardián de seguridad: Solo estudiantes pueden iniciar chats
if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'estudiante') {
    header("Location: dashboard.php");
    exit;
}

// 2. Validar que tengamos los IDs
if (!isset($_GET['tutor_id'])) {
    die("Error: No se especificó un tutor.");
}

require_once 'conexion.php';

$id_estudiante = $_SESSION['id_usuario'];
$id_tutor = $_GET['tutor_id'];

try {
    // 3. Buscar si ya existe una conversación
    $stmt = $pdo->prepare("
        SELECT id_conversacion FROM Conversaciones 
        WHERE id_estudiante = ? AND id_tutor = ?
    ");
    $stmt->execute([$id_estudiante, $id_tutor]);
    $conversacion = $stmt->fetch();

    $convo_id = null;

    if ($conversacion) {
        // 4a. Si ya existe, usamos ese ID
        $convo_id = $conversacion['id_conversacion'];
    } else {
        // 4b. Si no existe, la creamos
        $insertStmt = $pdo->prepare("
            INSERT INTO Conversaciones (id_estudiante, id_tutor) 
            VALUES (?, ?)
        ");
        $insertStmt->execute([$id_estudiante, $id_tutor]);
        $convo_id = $pdo->lastInsertId();
    }

    // 5. Redirigir a la página de chat con el ID de la conversación
    header("Location: chat.php?convo_id=" . $convo_id);
    exit;

} catch (PDOException $e) {
    die("Error en la base de datos: " . $e->getMessage());
}
?>