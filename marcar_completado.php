<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION['id_usuario'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if (isset($_POST['id_unidad']) && isset($_POST['id_leccion'])) {
    $id_estudiante = $_SESSION['id_usuario'];
    $id_unidad = $_POST['id_unidad'];
    $id_leccion = $_POST['id_leccion'];

    try {
        // 1. MARCAR LA LECCIÓN INDIVIDUAL COMO COMPLETADA
        $stmtL = $pdo->prepare("INSERT IGNORE INTO Progreso_Leccion (id_estudiante, id_leccion, completado) VALUES (?, ?, 1)");
        $stmtL->execute([$id_estudiante, $id_leccion]);

        // 2. VERIFICAR SI YA TERMINÓ TODA LA UNIDAD
        
        // A) Contar cuántas lecciones tiene esta unidad en total
        $stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM Lecciones WHERE id_unidad = ?");
        $stmtTotal->execute([$id_unidad]);
        $totalLecciones = $stmtTotal->fetchColumn();

        // B) Contar cuántas lecciones de esta unidad ha terminado el estudiante
        // Hacemos un JOIN para asegurarnos que las lecciones completadas pertenecen a esta unidad
        $stmtHechas = $pdo->prepare("
            SELECT COUNT(*) 
            FROM Progreso_Leccion pl
            JOIN Lecciones l ON pl.id_leccion = l.id_leccion
            WHERE pl.id_estudiante = ? AND l.id_unidad = ?
        ");
        $stmtHechas->execute([$id_estudiante, $id_unidad]);
        $leccionesCompletadas = $stmtHechas->fetchColumn();

        // 3. SI TIENE TODO HECHO, MARCAR LA UNIDAD
        $unidadCompletada = false;
        if ($leccionesCompletadas >= $totalLecciones) {
            $stmtU = $pdo->prepare("INSERT IGNORE INTO Progreso_Unidad (id_estudiante, id_unidad, completado) VALUES (?, ?, 1)");
            $stmtU->execute([$id_estudiante, $id_unidad]);
            $unidadCompletada = true;
        }

        echo json_encode([
            'success' => true, 
            'progress' => "$leccionesCompletadas / $totalLecciones",
            'unit_completed' => $unidadCompletada
        ]);

    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Faltan datos']);
}
?>