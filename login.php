<?php
// --- INICIO DE LÓGICA DE LOGIN ---

// 1. Iniciar la sesión
session_start();

// 2. Si el usuario YA está logueado, redirigir según su rol
if (isset($_SESSION['id_usuario'])) {
    if ($_SESSION['rol'] == 'tutor') {
        header("Location: dashboard_tutor.php");
    } elseif ($_SESSION['rol'] == 'admin') {
        header("Location: admin_tutores.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

// 3. Incluir el archivo de conexión
require_once 'conexion.php';

// 4. Variables para guardar mensajes
$error_message = '';
$success_message = '';

// 5. Comprobar si viene de un registro exitoso
if (isset($_GET['registro'])) {
    if ($_GET['registro'] === 'exitoso_estudiante') {
        $success_message = '¡Registro de estudiante exitoso! Ya puedes iniciar sesión.';
    } elseif ($_GET['registro'] === 'exitoso_tutor') {
        $success_message = '¡Solicitud de tutor enviada! Espera a ser aprobado por un administrador.';
    }
}

// 6. Comprobar si el formulario fue enviado (método POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 7. Validar que los campos no estén vacíos
    if (empty($_POST['correo']) || empty($_POST['password'])) {
        $error_message = 'Por favor, completa ambos campos.';
    } else {

        $correo = $_POST['correo'];
        $password = $_POST['password'];

        try {
            // 8. Preparar la consulta para buscar al usuario
            $stmt = $pdo->prepare("SELECT * FROM Usuarios WHERE correo = ?");
            $stmt->execute([$correo]);
            $usuario = $stmt->fetch();

            // 11. Verificar al usuario y la contraseña
            if ($usuario && password_verify($password, $usuario['password_hash'])) {

                // --- NUEVA SEGURIDAD: FILTRO DE APROBACIÓN PARA TUTORES ---
                $acceso_permitido = true; // Asumimos que sí, salvo que se demuestre lo contrario

                if ($usuario['rol'] === 'tutor') {
                    // Consultamos el estado en la tabla Perfil_Tutor
                    $stmtTutor = $pdo->prepare("SELECT status_aprobacion FROM Perfil_Tutor WHERE id_tutor = ?");
                    $stmtTutor->execute([$usuario['id_usuario']]);
                    $perfil = $stmtTutor->fetch();

                    if ($perfil) {
                        if ($perfil['status_aprobacion'] === 'pendiente') {
                            $error_message = '🔒 Tu cuenta está en revisión. Un administrador debe aprobar tu solicitud antes de que puedas acceder.';
                            $acceso_permitido = false; // ¡Bloqueado!
                        } elseif ($perfil['status_aprobacion'] === 'rechazado') {
                            $error_message = '❌ Tu solicitud de registro como tutor ha sido rechazada.';
                            $acceso_permitido = false; // ¡Bloqueado!
                        }
                    }
                }

                // Solo si pasó el filtro, iniciamos la sesión real
                if ($acceso_permitido) {
                    // 12. Regenerar ID de sesión
                    session_regenerate_id(true);

                    // 13. Guardar datos en sesión
                    $_SESSION['id_usuario'] = $usuario['id_usuario'];
                    $_SESSION['nombre'] = $usuario['nombre'];
                    $_SESSION['rol'] = $usuario['rol'];
                    $_SESSION['avatar_path'] = $usuario['avatar_path'];

                    // 14. Redirección inteligente por rol
                    switch ($usuario['rol']) {
                        case 'admin':
                            header("Location: admin_tutores.php");
                            break;
                        case 'tutor':
                            header("Location: dashboard_tutor.php");
                            break;
                        case 'estudiante':
                        default:
                            header("Location: dashboard.php");
                            break;
                    }
                    exit; 
                }
                // Si no tiene acceso permitido, el código sigue y muestra el $error_message abajo

            } else {
                // Usuario no encontrado o contraseña incorrecta
                $error_message = 'Correo electrónico o contraseña incorrectos.';
            }

        } catch (PDOException $e) {
            $error_message = 'Error al consultar la base de datos: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Nexo Escolar</title>

    <link rel="stylesheet" href="login-style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

    <style>
        .error-message {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
            font-size: 0.9rem;
        }

        .success-message {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            padding: 10px 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
            font-size: 0.9rem;
        }
    </style>
</head>

<body>

    <a href="index.php" class="back-to-home" title="Volver al inicio">
        &larr; </a>

    <div class="login-card">

        <a href="index.php" class="login-logo">Nexo Escolar</a>

        <h2>Bienvenido de Nuevo</h2>

        <form class="login-form" action="login.php" method="POST">

            <?php
            if (!empty($error_message)) {
                echo '<div class="error-message">' . htmlspecialchars($error_message) . '</div>';
            }
            if (!empty($success_message)) {
                echo '<div class="success-message">' . htmlspecialchars($success_message) . '</div>';
            }
            ?>

            <div class="input-group">
                <input type="email" id="correo" name="correo" required>
                <label for="correo">Correo Electrónico</label>
            </div>

            <div class="input-group">
                <input type="password" id="password" name="password" required>
                <label for="password">Contraseña</label>
            </div>

            <div class="options">
                <label>
                    <input type="checkbox" name="remember">
                    Recordarme
                </label>
                <a href="#" class="forgot-password">¿Olvidaste tu contraseña?</a>
            </div>

            <button type="submit" class="btn">Acceder</button>

            <p class="register-link">
                ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
            </p>
        </form>
    </div>

</body>
</html>