<?php
// --- 1. GUARDIÁN DE SEGURIDAD E INCLUDES ---
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}

require_once 'conexion.php';

// --- 2. VARIABLES DE SESIÓN Y MENSAJES ---
$id_usuario = $_SESSION['id_usuario'];
$nombre_usuario = $_SESSION['nombre'];
$rol_usuario = $_SESSION['rol'] ?? 'estudiante'; // Obtenemos el rol (por defecto estudiante)

// --- 2.1 LÓGICA DE NAVEGACIÓN SEGÚN ROL ---
// Definimos a dónde debe ir el logo según quien sea el usuario
$dashboard_link = 'dashboard.php'; // Por defecto (Estudiante)

if ($rol_usuario === 'tutor') {
    $dashboard_link = 'dashboard_tutor.php';
} elseif ($rol_usuario === 'admin') {
    $dashboard_link = 'admin_tutores.php';
}

// Variables para mostrar mensajes de éxito o error
$profile_message = '';
$profile_message_type = '';
$password_message = '';
$password_message_type = '';
$avatar_message = '';
$avatar_message_type = '';

// --- 3. LÓGICA DE ACTUALIZACIÓN (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- A. LÓGICA PARA ACTUALIZAR PERFIL ---
    if (isset($_POST['action']) && $_POST['action'] == 'update_profile') {
        
        $nombre = trim($_POST['nombre']);
        $apellido = empty(trim($_POST['apellido'])) ? null : trim($_POST['apellido']);

        if (empty($nombre)) {
            $profile_message = 'El nombre no puede estar vacío.';
            $profile_message_type = 'error';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE Usuarios SET nombre = ?, apellido = ? WHERE id_usuario = ?");
                $stmt->execute([$nombre, $apellido, $id_usuario]);
                
                // ¡MUY IMPORTANTE! Actualizar la sesión
                $_SESSION['nombre'] = $nombre;
                $nombre_usuario = $nombre; // Actualiza la variable local también
                
                $profile_message = '¡Perfil actualizado con éxito!';
                $profile_message_type = 'success';

            } catch (PDOException $e) {
                $profile_message = 'Error al actualizar el perfil: ' . $e->getMessage();
                $profile_message_type = 'error';
            }
        }
    }

    // --- B. LÓGICA PARA CAMBIAR CONTRASEÑA ---
    if (isset($_POST['action']) && $_POST['action'] == 'update_password') {
        
        $pass_actual = $_POST['password_actual'];
        $pass_nuevo = $_POST['password_nuevo'];
        $pass_confirmar = $_POST['password_confirmar'];

        // Validaciones
        if (empty($pass_actual) || empty($pass_nuevo) || empty($pass_confirmar)) {
            $password_message = 'Por favor, rellena todos los campos de contraseña.';
            $password_message_type = 'error';
        } elseif ($pass_nuevo !== $pass_confirmar) {
            $password_message = 'Las nuevas contraseñas no coinciden.';
            $password_message_type = 'error';
        } elseif (strlen($pass_nuevo) < 8) {
            $password_message = 'La nueva contraseña debe tener al menos 8 caracteres.';
            $password_message_type = 'error';
        } else {
            // Verificación de la contraseña actual
            try {
                // 1. Obtener el hash actual
                $stmt = $pdo->prepare("SELECT password_hash FROM Usuarios WHERE id_usuario = ?");
                $stmt->execute([$id_usuario]);
                $usuario = $stmt->fetch();

                // 2. Verificar si coincide
                if ($usuario && password_verify($pass_actual, $usuario['password_hash'])) {
                    
                    // 3. Coincide. Hashear y guardar la nueva
                    $nuevo_hash = password_hash($pass_nuevo, PASSWORD_DEFAULT);
                    $updateStmt = $pdo->prepare("UPDATE Usuarios SET password_hash = ? WHERE id_usuario = ?");
                    $updateStmt->execute([$nuevo_hash, $id_usuario]);

                    $password_message = '¡Contraseña actualizada con éxito!';
                    $password_message_type = 'success';

                } else {
                    $password_message = 'La contraseña actual es incorrecta.';
                    $password_message_type = 'error';
                }

            } catch (PDOException $e) {
                $password_message = 'Error al actualizar la contraseña: ' . $e->getMessage();
                $password_message_type = 'error';
            }
        }
    }

    // --- C. LÓGICA PARA SUBIR FOTO DE PERFIL ---
    if (isset($_POST['action']) && $_POST['action'] == 'update_avatar') {
        
        if (isset($_FILES['avatar_image']) && $_FILES['avatar_image']['error'] == UPLOAD_ERR_OK) {
            
            $file = $_FILES['avatar_image'];
            $target_dir = 'uploads/avatars/'; // <- La carpeta que creamos
            
            // Crear carpeta si no existe
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            // Validaciones
            // 1. Tamaño (ej. 2MB máximo)
            if ($file['size'] > 2000000) {
                $avatar_message = 'La imagen es muy pesada (máximo 2MB).';
                $avatar_message_type = 'error';
            
            // 2. Tipo (solo jpeg o png)
            } else {
                $image_info = getimagesize($file['tmp_name']);
                if ($image_info === false) {
                    $avatar_message = 'El archivo subido no es una imagen válida.';
                    $avatar_message_type = 'error';
                } elseif ($image_info[2] !== IMAGETYPE_JPEG && $image_info[2] !== IMAGETYPE_PNG) {
                    $avatar_message = 'Solo se permiten imágenes JPG o PNG.';
                    $avatar_message_type = 'error';
                } else {
                    
                    // 3. Crear nombre de archivo único (usamos el ID de usuario + timestamp para evitar caché)
                    $extension = ($image_info[2] == IMAGETYPE_JPEG) ? 'jpg' : 'png';
                    $new_filename = $id_usuario . '_' . time() . '.' . $extension;
                    $target_file = $target_dir . $new_filename;

                    // 4. Mover el archivo
                    if (move_uploaded_file($file['tmp_name'], $target_file)) {
                        
                        // 5. Actualizar la base de datos
                        $stmt = $pdo->prepare("UPDATE Usuarios SET avatar_path = ? WHERE id_usuario = ?");
                        $stmt->execute([$target_file, $id_usuario]);

                        // 6. Actualizar la sesión
                        $_SESSION['avatar_path'] = $target_file;
                        
                        $avatar_message = '¡Foto de perfil actualizada!';
                        $avatar_message_type = 'success';
                        
                    } else {
                        $avatar_message = 'Hubo un error al mover el archivo.';
                        $avatar_message_type = 'error';
                    }
                }
            }
        } else {
            $avatar_message = 'No se seleccionó ninguna imagen o hubo un error.';
            $avatar_message_type = 'error';
        }
    }

} // Fin del IF POST

// --- 4. OBTENER DATOS DEL USUARIO (GET) ---
// Se ejecuta siempre (después del POST) para rellenar el formulario
try {
    $stmt = $pdo->prepare("SELECT nombre, apellido, correo, avatar_path FROM Usuarios WHERE id_usuario = ?");
    $stmt->execute([$id_usuario]);
    $usuario = $stmt->fetch();
    // Sincronizar sesión por si acaso (si el avatar se subió en otro lado, etc.)
    if($usuario['avatar_path']) {
        $_SESSION['avatar_path'] = $usuario['avatar_path'];
    }

} catch (PDOException $e) {
    die("Error al cargar los datos del usuario: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Nexo Escolar</title>
    
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="dashboard.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        .profile-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
            margin-top: 20px;
        }
        .profile-card {
            background: var(--white-color);
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.07);
        }
        .profile-card h3 {
            font-size: 1.5rem;
            margin-bottom: 25px;
            border-bottom: 2px solid var(--light-color);
            padding-bottom: 10px;
        }
        
        /* Estilos de input-group tomados de login-style.css */
        .input-group {
            position: relative;
            margin-bottom: 30px;
        }
        .input-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            color: var(--dark-color);
        }
        .input-group label {
            position: absolute; top: 13px; left: 15px;
            color: var(--gray-text); pointer-events: none;
            transition: all 0.3s ease;
            background-color: var(--white-color); padding: 0 5px;
        }
        /* inputs que ya tienen valor (o están en foco) */
        .input-group input:focus + label,
        .input-group input:not(:placeholder-shown) + label {
            top: -10px; left: 10px; font-size: 0.85rem;
            color: var(--primary-color);
        }
        .input-group input:focus {
            outline: none; border-color: var(--primary-color);
        }
        .input-group input:disabled {
            background-color: var(--light-color);
            color: var(--gray-text);
        }

        /* Mensajes de feedback */
        .message {
            padding: 10px 15px; border-radius: 5px; margin-bottom: 15px;
            text-align: center; font-weight: 500;
        }
        .message.success { background-color: #d4edda; color: #155724; }
        .message.error { background-color: #f8d7da; color: #721c24; }
        
        /* --- CSS PARA AVATAR --- */
        .user-avatar-img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover; /* Asegura que la imagen se vea bien */
            margin-right: 5px;
        }
        .current-avatar-preview {
            display: block;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 20px;
            border: 4px solid var(--light-color);
        }
        .input-group input[type="file"] {
            padding: 10px;
            border: 1px dashed #ccc;
            cursor: pointer;
        }
        .input-group input[type="file"]:hover {
            border-color: var(--primary-color);
        }
    </style>
</head>
<body>

    <header class="header">
        <div class="container">
            <a href="<?php echo $dashboard_link; ?>" class="logo">Nexo Escolar</a>
            
            <nav class="main-nav">
                <ul>
                    <?php if ($rol_usuario == 'tutor'): ?>
                        <li><a href="dashboard_tutor.php">Mis Chats</a></li>
                    <?php elseif ($rol_usuario == 'admin'): ?>
                        <li><a href="admin_tutores.php">Gestionar Tutores</a></li>
                    <?php else: ?>
                        <li><a href="dashboard.php#materias">Mis Materias</a></li>
                        <li><a href="dashboard.php#tutores">Tutores</a></li>
                        <li><a href="#">Mi Progreso</a></li>
                    <?php endif; ?>
                </ul>
            </nav>

            <div class="user-profile">
                
                <span class="user-avatar">
                    <?php if (!empty($_SESSION['avatar_path'])): ?>
                        <img src="<?php echo htmlspecialchars($_SESSION['avatar_path']); ?>?v=<?php echo time(); ?>" alt="Avatar" class="user-avatar-img">
                    <?php else: ?>
                        <i class="fa-solid fa-user-graduate"></i>
                    <?php endif; ?>
                </span>
                
                <span class="user-name"><?php echo htmlspecialchars($nombre_usuario); ?></span>
                <ul class="user-dropdown">
                    <li><a href="perfil.php" style="color: var(--primary-color);"><i class="fa-solid fa-user-circle"></i> Mi Perfil</a></li>
                    <li><a href="#"><i class="fa-solid fa-cog"></i> Configuración</a></li>
                    <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Cerrar Sesión</a></li>
                </ul>
            </div>
        </div>
    </header>
    
    <main class="dashboard-main">
        <section class="welcome-section">
            <div class="container">
                <h1 class="reveal">Mi Perfil</h1>
                <p class="reveal">Gestiona tu cuenta de <?php echo ucfirst($rol_usuario); ?>.</p>
            </div>
        </section>

        <section class="features-section">
            <div class="container profile-container">

                <div class="profile-card reveal">
                    <h3>Datos Personales</h3>
                    
                    <form action="perfil.php" method="POST">
                        <input type="hidden" name="action" value="update_profile">

                        <?php if (!empty($profile_message)): ?>
                            <div class="message <?php echo $profile_message_type; ?>">
                                <?php echo htmlspecialchars($profile_message); ?>
                            </div>
                        <?php endif; ?>

                        <div class="input-group">
                            <input type="text" id="nombre" name="nombre" 
                                   value="<?php echo htmlspecialchars($usuario['nombre']); ?>" 
                                   placeholder=" " required>
                            <label for="nombre">Nombre</label>
                        </div>
                        
                        <div class="input-group">
                            <input type="text" id="apellido" name="apellido" 
                                   value="<?php echo htmlspecialchars($usuario['apellido'] ?? ''); ?>" 
                                   placeholder=" ">
                            <label for="apellido">Apellido (Opcional)</label>
                        </div>

                        <div class="input-group">
                            <input type="email" id="correo" name="correo" 
                                   value="<?php echo htmlspecialchars($usuario['correo']); ?>" 
                                   placeholder=" " disabled>
                            <label for="correo">Correo Electrónico (no se puede cambiar)</label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width:100%;">Guardar Cambios</button>
                    </form>
                </div>

                <div class="profile-card reveal">
                    <h3>Cambiar Contraseña</h3>
                    
                    <form action="perfil.php" method="POST">
                        <input type="hidden" name="action" value="update_password">

                        <?php if (!empty($password_message)): ?>
                            <div class="message <?php echo $password_message_type; ?>">
                                <?php echo htmlspecialchars($password_message); ?>
                            </div>
                        <?php endif; ?>

                        <div class="input-group">
                            <input type="password" id="password_actual" name="password_actual" placeholder=" " required>
                            <label for="password_actual">Contraseña Actual</label>
                        </div>

                        <div class="input-group">
                            <input type="password" id="password_nuevo" name="password_nuevo" placeholder=" " required>
                            <label for="password_nuevo">Nueva Contraseña (mín. 8 caracteres)</label>
                        </div>

                        <div class="input-group">
                            <input type="password" id="password_confirmar" name="password_confirmar" placeholder=" " required>
                            <label for="password_confirmar">Confirmar Nueva Contraseña</label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width:100%;">Actualizar Contraseña</button>
                    </form>
                </div>
                
                <div class="profile-card reveal">
                    <h3>Foto de Perfil</h3>
                    
                    <form action="perfil.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="update_avatar">

                        <?php if (!empty($avatar_message)): ?>
                            <div class="message <?php echo $avatar_message_type; ?>">
                                <?php echo htmlspecialchars($avatar_message); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($_SESSION['avatar_path'])): ?>
                            <img src="<?php echo htmlspecialchars($_SESSION['avatar_path']); ?>?v=<?php echo time(); // Cache buster ?>" alt="Avatar Actual" class="current-avatar-preview">
                        <?php else: ?>
                            <div class="current-avatar-preview" style="display: flex; align-items: center; justify-content: center; background: #f8f9fa;">
                                <i class="fa-solid fa-user-graduate" style="font-size: 60px; color: #ccc;"></i>
                            </div>
                        <?php endif; ?>

                        <div class="input-group">
                            <label for="avatar_image" style="position: static; transform: none; font-size: 0.9rem; margin-bottom: 5px; display:block;">Seleccionar nueva foto (JPG o PNG, máx 2MB):</label>
                            <input type="file" id="avatar_image" name="avatar_image" accept="image/png, image/jpeg" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary" style="width:100%;">Subir Foto</button>
                    </form>
                </div>

            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 Nexo Escolar. Todos los derechos reservados.</p>
        </div>
    </footer>
    
    <a href="#" class="scroll-up-btn"><i class="fa-solid fa-arrow-up"></i></a>
    <script src="dashboard-main.js"></script>
</body>
</html>