<?php
// --- INICIO DE LÓGICA DE REGISTRO DE TUTOR ---
session_start();

// 1. Si el usuario YA está logueado, redirigir al dashboard
if (isset($_SESSION['id_usuario'])) {
    header("Location: dashboard.php");
    exit;
}

require_once 'conexion.php';

$error_message = '';
$success_message = '';

// 2. Comprobar si el formulario fue enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 3. Recoger datos
    $nombre = trim($_POST['nombre']);
    $apellido = empty(trim($_POST['apellido'])) ? null : trim($_POST['apellido']);
    $correo = trim($_POST['correo']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $especialidad = trim($_POST['especialidad']); // <-- CAMPO NUEVO

    // 4. --- Validaciones ---
    if (empty($nombre) || empty($correo) || empty($password) || empty($confirm_password) || empty($especialidad)) {
        $error_message = 'Por favor, completa todos los campos.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'El formato del correo electrónico no es válido.';
    } elseif (strlen($password) < 8) {
        $error_message = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($password !== $confirm_password) {
        $error_message = 'Las contraseñas no coinciden.';
    } else {
        
        // Si las validaciones básicas pasan, comprobamos la BD
        try {
            // 5. Comprobar si el correo ya existe
            $stmt = $pdo->prepare("SELECT id_usuario FROM Usuarios WHERE correo = ?");
            $stmt->execute([$correo]);
            
            if ($stmt->fetch()) {
                $error_message = 'Este correo electrónico ya está registrado.';
            } else {
                
                // 6. ¡Todo bien! Usaremos una TRANSACCIÓN
                // Esto asegura que si falla el paso 2, el paso 1 se revierte.
                
                $pdo->beginTransaction(); // <-- Iniciar transacción

                // 7. Hashear contraseña
                $hash = password_hash($password, PASSWORD_DEFAULT);
                
                // 8. Insertar el nuevo usuario (Paso 1)
                $insertUsuarioStmt = $pdo->prepare(
                    "INSERT INTO Usuarios (nombre, apellido, correo, password_hash, rol) 
                     VALUES (?, ?, ?, ?, 'tutor')" // <-- ROL ES 'TUTOR'
                );
                
                $insertUsuarioStmt->execute([$nombre, $apellido, $correo, $hash]);
                
                // 9. Obtener el ID del usuario que acabamos de crear
                $id_nuevo_tutor = $pdo->lastInsertId();

                // 10. Insertar en la tabla de perfil (Paso 2)
                $insertPerfilStmt = $pdo->prepare(
                    "INSERT INTO Perfil_Tutor (id_tutor, especialidad, status_online) 
                     VALUES (?, ?, 'offline')"
                );
                $insertPerfilStmt->execute([$id_nuevo_tutor, $especialidad]);

                // 11. Si todo salió bien, confirmar los cambios
                $pdo->commit(); // <-- Confirmar transacción

                // 12. Éxito: Redirigir al login
                header("Location: login.php?registro=exitoso_tutor");
                exit;
            }

        } catch (PDOException $e) {
            // 13. Si algo falló, revertir todo
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_message = 'Error en la base de datos: ' . $e->getMessage();
        }
    }
}

// --- FIN DE LÓGICA DE REGISTRO ---
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Tutor - Nexo Escolar</title>

    <link rel="stylesheet" href="login-style.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        .error-message {
            background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;
            padding: 10px 15px; border-radius: 5px; margin-bottom: 15px; text-align: center;
        }
    </style>
</head>
<body>

    <a href="index.php" class="back-to-home" title="Volver al inicio">
        &larr; </a>

    <div class="login-card">

        <a href="index.php" class="login-logo">Nexo Escolar</a>

        <h2>Registro de Tutor</h2>

        <form class="login-form" action="registro_tutor.php" method="POST">

            <?php
            if (!empty($error_message)) {
                echo '<div class="error-message">' . htmlspecialchars($error_message) . '</div>';
            }
            ?>

            <div class="input-group">
                <input type="text" id="nombre" name="nombre" required>
                <label for="nombre">Nombre</label>
            </div>
            
            <div class="input-group">
                <input type="text" id="apellido" name="apellido">
                <label for="apellido">Apellido (Opcional)</label>
            </div>

            <div class="input-group">
                <input type="text" id="especialidad" name="especialidad" required>
                <label for="especialidad">Especialidad (ej. Matemáticas y Física)</label>
            </div>

            <div class="input-group">
                <input type="email" id="correo" name="correo" required>
                <label for="correo">Correo Electrónico Laboral</label>
            </div>

            <div class="input-group">
                <input type="password" id="password" name="password" required>
                <label for="password">Contraseña (mín. 8 caracteres)</label>
            </div>
            
            <div class="input-group">
                <input type="password" id="confirm_password" name="confirm_password" required>
                <label for="confirm_password">Confirmar Contraseña</label>
            </div>

            <button type="submit" class="btn">Crear Cuenta de Tutor</button>

            <p class="register-link">
                ¿Eres un estudiante? <a href="registro.php">Regístrate aquí</a>
            </p>
        </form>
    </div>

</body>
</html>