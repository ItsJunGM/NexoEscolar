<?php
// --- INICIO DE LÓGICA DE REGISTRO ---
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

    // --- DATOS COMUNES ---
    $rol = $_POST['rol'];
    $nombre = trim($_POST['nombre']);
    $apellido = empty(trim($_POST['apellido'])) ? null : trim($_POST['apellido']);
    $correo = trim($_POST['correo']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // --- VALIDACIONES COMUNES ---
    if (empty($rol) || empty($nombre) || empty($correo) || empty($password) || empty($confirm_password)) {
        $error_message = 'Por favor, completa todos los campos requeridos.';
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
                
                // --- LÓGICA DE REGISTRO BASADA EN ROL ---
                
                $pdo->beginTransaction(); // Iniciar transacción
                
                // 6. Hashear contraseña
                $hash = password_hash($password, PASSWORD_DEFAULT);
                
                // 7. Insertar el nuevo usuario (Esto es común a ambos)
                $insertUsuarioStmt = $pdo->prepare(
                    "INSERT INTO Usuarios (nombre, apellido, correo, password_hash, rol) 
                     VALUES (?, ?, ?, ?, ?)"
                );
                $insertUsuarioStmt->execute([$nombre, $apellido, $correo, $hash, $rol]);
                
                $id_nuevo_usuario = $pdo->lastInsertId();
                
                // 8. Si es TUTOR, insertar en Perfil_Tutor
                if ($rol === 'tutor') {
                    
                    // 8a. Recoger datos extra de tutor
                    $especialidad = trim($_POST['especialidad']);
                    $escuela = trim($_POST['escuela']);
                    $cedula = trim($_POST['cedula']);
                    
                    // 8b. Validación extra de tutor
                    if (empty($especialidad) || empty($escuela) || empty($cedula)) {
                        // Si falla, revertimos la creación del usuario
                        $pdo->rollBack();
                        $error_message = 'Para ser tutor, debes completar tu especialidad, escuela y cédula.';
                    } else {
                        // 8c. Insertar en Perfil_Tutor
                        $insertPerfilStmt = $pdo->prepare(
                            "INSERT INTO Perfil_Tutor (id_tutor, especialidad, escuela, cedula_profesional, status_aprobacion) 
                             VALUES (?, ?, ?, ?, 'pendiente')"
                        );
                        $insertPerfilStmt->execute([$id_nuevo_usuario, $especialidad, $escuela, $cedula]);
                        
                        $pdo->commit(); // Todo bien, confirmar
                        header("Location: login.php?registro=exitoso_tutor");
                        exit;
                    }
                    
                } else {
                    // Es estudiante, solo confirmamos
                    $pdo->commit();
                    header("Location: login.php?registro=exitoso_estudiante");
                    exit;
                }
            }

        } catch (PDOException $e) {
            // Si algo falló, revertir todo
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_message = 'Error en la base de datos: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale-1.0">
    <title>Registro - Nexo Escolar</title>

    <link rel="stylesheet" href="login-style.css"> 
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        .error-message {
            background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb;
            padding: 10px 15px; border-radius: 5px; margin-bottom: 15px; text-align: center;
        }
        
        /* Estilos para el selector de Rol */
        .role-selector {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }
        .role-selector label {
            flex: 1;
            padding: 12px;
            border: 2px solid #ccc;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .role-selector input[type="radio"] {
            display: none; /* Ocultamos el radio button real */
        }
        .role-selector input[type="radio"]:checked + label {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            box-shadow: 0 4px 10px rgba(37, 117, 252, 0.3);
        }
        
        /* Contenedor de campos de tutor */
        #tutor-fields {
            /* Oculto por defecto */
            display: none;
            /* Animación suave de aparición */
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.5s ease-out;
        }
    </style>
</head>
<body>

    <a href="index.php" class="back-to-home" title="Volver al inicio">
        &larr; </a>

    <div class="login-card">

        <a href="index.php" class="login-logo">Nexo Escolar</a>
        <h2>Crea tu Cuenta</h2>

        <form class="login-form" id="registro-form" action="registro.php" method="POST">

            <?php
            if (!empty($error_message)) {
                echo '<div class="error-message">' . htmlspecialchars($error_message) . '</div>';
            }
            ?>
            
            <div class="input-group" style="margin-bottom: 10px;">
                <label style="position: static; transform: none; font-size: 0.9rem; margin-bottom: 5px; display:block; text-align: left; color: var(--dark-color);">Quiero registrarme como:</label>
            </div>
            <div class="role-selector">
                <input type="radio" id="rol_estudiante" name="rol" value="estudiante" checked>
                <label for="rol_estudiante">Estudiante</label>
                
                <input type="radio" id="rol_tutor" name="rol" value="tutor">
                <label for="rol_tutor">Tutor</label>
            </div>

            <div class="input-group">
                <input type="text" id="nombre" name="nombre" required>
                <label for="nombre">Nombre</label>
            </div>
            
            <div class="input-group">
                <input type="text" id="apellido" name="apellido">
                <label for="apellido">Apellido (Opcional)</label>
            </div>

            <div class="input-group">
                <input type="email" id="correo" name="correo" required>
                <label for="correo">Correo Electrónico</label>
            </div>

            <div id="tutor-fields">
                <div class="input-group">
                    <input type="text" id="especialidad" name="especialidad">
                    <label for="especialidad">Especialidad (ej. Matemáticas)</label>
                </div>
                <div class="input-group">
                    <input type="text" id="escuela" name="escuela">
                    <label for="escuela">Escuela o Institución</label>
                </div>
                <div class="input-group">
                    <input type="text" id="cedula" name="cedula">
                    <label for="cedula">Cédula Profesional (o ID)</label>
                </div>
            </div>

            <div class="input-group">
                <input type="password" id="password" name="password" required>
                <label for="password">Contraseña (mín. 8 caracteres)</label>
            </div>
            
            <div class="input-group">
                <input type="password" id="confirm_password" name="confirm_password" required>
                <label for="confirm_password">Confirmar Contraseña</label>
            </div>

            <button type="submit" class="btn">Registrarse</button>

            <p class="register-link">
                ¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a>
            </p>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const rolEstudiante = document.getElementById('rol_estudiante');
            const rolTutor = document.getElementById('rol_tutor');
            const tutorFieldsDiv = document.getElementById('tutor-fields');
            
            // Campos de tutor
            const especialidad = document.getElementById('especialidad');
            const escuela = document.getElementById('escuela');
            const cedula = document.getElementById('cedula');

            function toggleTutorFields() {
                if (rolTutor.checked) {
                    // Mostrar campos de tutor
                    tutorFieldsDiv.style.display = 'block';
                    tutorFieldsDiv.style.maxHeight = '500px'; // Damos espacio para que crezca
                    // Hacerlos requeridos
                    especialidad.required = true;
                    escuela.required = true;
                    cedula.required = true;
                } else {
                    // Ocultar campos de tutor
                    tutorFieldsDiv.style.maxHeight = '0';
                    // Quitar 'required' para que no bloquee el envío
                    especialidad.required = false;
                    escuela.required = false;
                    cedula.required = false;
                    
                    // Esperar a que la animación termine para ocultarlo
                    setTimeout(() => {
                        if (!rolTutor.checked) {
                            tutorFieldsDiv.style.display = 'none';
                        }
                    }, 500); // 500ms (igual que la transición CSS)
                }
            }

            // Añadir los "listeners" a los botones de radio
            rolEstudiante.addEventListener('change', toggleTutorFields);
            rolTutor.addEventListener('change', toggleTutorFields);
        });
    </script>

</body>
</html>