<?php
// --- 1. GUARDIÁN DE SEGURIDAD (¡MUY IMPORTANTE!) ---
session_start();

if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'admin') {
    header("Location: dashboard.php"); // Lo mandamos al dashboard normal
    exit;
}

require_once 'conexion.php';
$message = '';

// --- 2. PROCESAR ACCIONES (APROBAR/RECHAZAR) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['tutor_id'])) {
    
    $tutor_id = $_POST['tutor_id'];
    
    try {
        if (isset($_POST['aprobar'])) {
            $stmt = $pdo->prepare("UPDATE Perfil_Tutor SET status_aprobacion = 'aprobado' WHERE id_tutor = ?");
            $message = 'Tutor aprobado con éxito.';
        } elseif (isset($_POST['rechazar'])) {
            $stmt = $pdo->prepare("UPDATE Perfil_Tutor SET status_aprobacion = 'rechazado' WHERE id_tutor = ?");
            $message = 'Tutor rechazado.';
        } elseif (isset($_POST['poner_pendiente'])) {
            $stmt = $pdo->prepare("UPDATE Perfil_Tutor SET status_aprobacion = 'pendiente' WHERE id_tutor = ?");
            $message = 'Tutor movido a "pendiente".';
        }
        
        $stmt->execute([$tutor_id]);
        
        // Redirigimos a la misma página para refrescar la lista
        header("Location: admin_tutores.php?message=" . urlencode($message));
        exit;

    } catch (PDOException $e) {
        $message = "Error: " . $e->getMessage();
    }
}

// --- 3. OBTENER LISTAS DE TUTORES ---
function getTutoresPorStatus($pdo, $status) {
    $stmt = $pdo->prepare("
        SELECT 
            u.id_usuario, u.nombre, u.apellido, u.correo,
            pt.especialidad, pt.escuela, pt.cedula_profesional
        FROM Usuarios u
        JOIN Perfil_Tutor pt ON u.id_usuario = pt.id_tutor
        WHERE pt.status_aprobacion = ?
    ");
    $stmt->execute([$status]);
    return $stmt->fetchAll();
}

$tutores_pendientes = getTutoresPorStatus($pdo, 'pendiente');
$tutores_aprobados = getTutoresPorStatus($pdo, 'aprobado');
$tutores_rechazados = getTutoresPorStatus($pdo, 'rechazado');

// Mensaje de éxito/error (si viene de una redirección)
if (isset($_GET['message'])) {
    $message = htmlspecialchars($_GET['message']);
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración - Tutores</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; color: #333; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { text-align: center; color: #6a11cb; }
        h2 { border-bottom: 2px solid #ddd; padding-bottom: 10px; margin-top: 40px; }
        .message { background-color: #d4edda; color: #155724; padding: 10px; border-radius: 5px; text-align: center; margin-bottom: 20px; }
        
        .tutor-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .tutor-card { background: #fff; border: 1px solid #ddd; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); padding: 20px; }
        .tutor-card h3 { margin: 0 0 10px 0; }
        .tutor-card p { margin: 5px 0; font-size: 0.9rem; }
        .tutor-card p strong { color: #555; }
        .tutor-card .actions { margin-top: 15px; display: flex; gap: 10px; }
        
        .btn { padding: 8px 12px; border: none; border-radius: 5px; cursor: pointer; font-weight: 600; }
        .btn-approve { background-color: #28a745; color: white; }
        .btn-reject { background-color: #dc3545; color: white; }
        .btn-pending { background-color: #ffc107; color: #333; }
        .empty-list { color: #777; font-style: italic; }
    </style>
</head>
<body>

    <div class="container">
        <h1>Panel de Administración de Tutores</h1>
        
        <?php if ($message): ?>
            <p class="message"><?php echo $message; ?></p>
        <?php endif; ?>

        <h2>Solicitudes Pendientes (<?php echo count($tutores_pendientes); ?>)</h2>
        <div class="tutor-grid">
            <?php if (empty($tutores_pendientes)): ?>
                <p class="empty-list">No hay solicitudes pendientes.</p>
            <?php endif; ?>
            
            <?php foreach ($tutores_pendientes as $tutor): ?>
                <div class="tutor-card">
                    <h3><?php echo htmlspecialchars($tutor['nombre'] . ' ' . $tutor['apellido']); ?></h3>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($tutor['correo']); ?></p>
                    <p><strong>Especialidad:</strong> <?php echo htmlspecialchars($tutor['especialidad']); ?></p>
                    <p><strong>Escuela:</strong> <?php echo htmlspecialchars($tutor['escuela']); ?></p>
                    <p><strong>Cédula:</strong> <?php echo htmlspecialchars($tutor['cedula_profesional']); ?></p>
                    <div class="actions">
                        <form method="POST" action="admin_tutores.php">
                            <input type="hidden" name="tutor_id" value="<?php echo $tutor['id_usuario']; ?>">
                            <button type="submit" name="aprobar" class="btn btn-approve">Aprobar</button>
                        </form>
                        <form method="POST" action="admin_tutores.php">
                            <input type="hidden" name="tutor_id" value="<?php echo $tutor['id_usuario']; ?>">
                            <button type="submit" name="rechazar" class="btn btn-reject">Rechazar</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <h2>Tutores Aprobados (<?php echo count($tutores_aprobados); ?>)</h2>
        <div class="tutor-grid">
            <?php if (empty($tutores_aprobados)): ?>
                <p class="empty-list">No hay tutores aprobados.</p>
            <?php endif; ?>
            
            <?php foreach ($tutores_aprobados as $tutor): ?>
                <div class="tutor-card">
                    <h3><?php echo htmlspecialchars($tutor['nombre'] . ' ' . $tutor['apellido']); ?></h3>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($tutor['correo']); ?></p>
                    <p><strong>Especialidad:</strong> <?php echo htmlspecialchars($tutor['especialidad']); ?></p>
                    <div class="actions">
                        <form method="POST" action="admin_tutores.php">
                            <input type="hidden" name="tutor_id" value="<?php echo $tutor['id_usuario']; ?>">
                            <button type="submit" name="rechazar" class="btn btn-reject">Rechazar</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <h2>Tutores Rechazados (<?php echo count($tutores_rechazados); ?>)</h2>
        <div class="tutor-grid">
            <?php if (empty($tutores_rechazados)): ?>
                <p class="empty-list">No hay tutores rechazados.</p>
            <?php endif; ?>
            
            <?php foreach ($tutores_rechazados as $tutor): ?>
                <div class="tutor-card">
                    <h3><?php echo htmlspecialchars($tutor['nombre'] . ' ' . $tutor['apellido']); ?></h3>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($tutor['correo']); ?></p>
                    <p><strong>Especialidad:</strong> <?php echo htmlspecialchars($tutor['especialidad']); ?></p>
                    <div class="actions">
                        <form method="POST" action="admin_tutores.php">
                            <input type="hidden" name="tutor_id" value="<?php echo $tutor['id_usuario']; ?>">
                            <button type="submit" name="aprobar" class="btn btn-approve">Aprobar</button>
                        </form>
                        <form method="POST" action="admin_tutores.php">
                            <input type="hidden" name="tutor_id" value="<?php echo $tutor['id_usuario']; ?>">
                            <button type="submit" name="poner_pendiente" class="btn btn-pending">Mover a Pendiente</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </div>
</body>
</html>