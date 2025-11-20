<?php
session_start();
require_once 'conexion.php';

// Validar sesión y datos
if (!isset($_SESSION['id_usuario']) || !isset($_POST['convo_id']) || empty(trim($_POST['mensaje']))) {
    echo json_encode(['success' => false, 'error' => 'Datos inválidos']);
    exit;
}

$id_usuario = $_SESSION['id_usuario'];
$id_conversacion = $_POST['convo_id'];
$mensaje_original = trim($_POST['mensaje']);

// --- FUNCIÓN DE FILTRADO DE GROSERÍAS ---
function filtrarGroserias($texto) {
    // Lista de palabras prohibidas (puedes agregar más aquí)
    // Nota: Están en minúsculas, pero el filtro detecta mayúsculas/minúsculas igual.
    $palabras_prohibidas = [
        'puto', 'puta', 'pendejo', 'pendeja', 'cabron', 'cabrona', 
        'verga', 'v3rga', 'mierda', 'm1erda', 'estupido', 'estupida', 
        'idiota', 'imbecil', 'tarado', 'zorrra', 'maldito', 'maldita', 
        'pinche', 'chinga', 'chingada', 'joder', 'coño', 'culero', 
        'culo', 'nmms', 'alv', 'wey', 'guey' // Agrega las que consideres necesarias
    ];

    // Reemplazo: str_ireplace es insensible a mayúsculas/minúsculas
    // Reemplaza la grosería por 4 asteriscos
    return str_ireplace($palabras_prohibidas, '****', $texto);
}

// Aplicamos el filtro antes de guardar
$mensaje_filtrado = filtrarGroserias($mensaje_original);


try {
    // 1. Insertar mensaje YA FILTRADO
    $stmt = $pdo->prepare("INSERT INTO Mensajes (id_conversacion, id_emisor, mensaje) VALUES (?, ?, ?)");
    $stmt->execute([$id_conversacion, $id_usuario, $mensaje_filtrado]);
    
    $nuevo_id = $pdo->lastInsertId();

    // 2. Obtener la foto del usuario para devolverla al chat
    $avatar_path = $_SESSION['avatar_path'] ?? null;

    // 3. Devolver respuesta JSON con el mensaje limpio
    echo json_encode([
        'success' => true,
        'mensaje' => [
            'id_mensaje' => $nuevo_id,
            'id_emisor' => $id_usuario,
            'mensaje' => htmlspecialchars($mensaje_filtrado), // Enviamos el censurado al front
            'fecha_envio' => date('Y-m-d H:i:s'),
            'avatar_path' => $avatar_path
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>