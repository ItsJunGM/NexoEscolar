<?php
// --- 1. GUARDIÁN DE SEGURIDAD Y DATOS ---
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit;
}
if (!isset($_GET['convo_id'])) {
    die("Error: No se especificó una conversación.");
}

require_once 'conexion.php';
$id_usuario_actual = $_SESSION['id_usuario'];
$rol_actual = $_SESSION['rol'];
$id_conversacion = $_GET['convo_id'];


// --- 2. LÓGICA DE ENVÍO DE MENSAJE (POST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty(trim($_POST['mensaje']))) {
    $mensaje = trim($_POST['mensaje']);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO Mensajes (id_conversacion, id_emisor, mensaje)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$id_conversacion, $id_usuario_actual, $mensaje]);

        header("Location: chat.php?convo_id=" . $id_conversacion);
        exit;
    } catch (PDOException $e) {
        $error_envio = "Error al enviar el mensaje: " . $e->getMessage();
    }
}


// --- 3. LÓGICA DE CARGA DE PÁGINA (GET) ---

// (Función de tiempo relativo - sin cambios)
function formatRelativeTime($timestamp) {
    $date = new DateTime($timestamp); $now = new DateTime(); $diff = $now->diff($date);
    $seconds = $diff->s + ($diff->i * 60) + ($diff->h * 3600) + ($diff->d * 86400);
    if ($seconds < 60) { return "hace " . $seconds . "s"; }
    elseif ($seconds < 3600) { return "hace " . $diff->i . "m"; }
    elseif ($seconds < 86400) { return "hace " . $diff->h . "h"; }
    elseif ($diff->d == 1) { return "ayer a las " . $date->format('h:i A'); }
    else { return $date->format('d/m/y, h:i A'); }
}

try {
    // 3.1. Seguridad (Sin cambios)
    $stmt = $pdo->prepare("SELECT id_estudiante, id_tutor FROM Conversaciones WHERE id_conversacion = ?");
    $stmt->execute([$id_conversacion]);
    $convo = $stmt->fetch();
    if (!$convo) { die("Error: Conversación no encontrada."); }
    if ($id_usuario_actual != $convo['id_estudiante'] && $id_usuario_actual != $convo['id_tutor']) {
        die("Acceso denegado.");
    }
    
    // 3.2. Obtener datos de la OTRA persona (¡ACTUALIZADO!)
    $id_otra_persona = ($rol_actual == 'estudiante') ? $convo['id_tutor'] : $convo['id_estudiante'];
    $stmtUser = $pdo->prepare("SELECT nombre, avatar_path FROM Usuarios WHERE id_usuario = ?");
    $stmtUser->execute([$id_otra_persona]);
    $info_otro = $stmtUser->fetch();
    $nombre_otra_persona = $info_otro['nombre'];
    $avatar_otro = $info_otro['avatar_path']; // <-- NUEVO

    // 3.3. Cargar todos los mensajes del chat (¡ACTUALIZADO!)
    $stmtMsg = $pdo->prepare("
        SELECT 
            m.id_mensaje, m.id_emisor, m.mensaje, m.fecha_envio,
            u.avatar_path -- <-- NUEVO: Traemos el avatar del emisor
        FROM Mensajes m
        JOIN Usuarios u ON m.id_emisor = u.id_usuario -- <-- NUEVO: Unimos con Usuarios
        WHERE m.id_conversacion = ? 
        ORDER BY m.fecha_envio ASC
    ");
    $stmtMsg->execute([$id_conversacion]);
    $mensajes = $stmtMsg->fetchAll();
    
    // 3.4. Guardar el ID del último mensaje (Sin cambios)
    $last_message_id = 0;
    if (count($mensajes) > 0) {
        $last_message_id = end($mensajes)['id_mensaje'];
    }

} catch (PDOException $e) {
    die("Error al cargar el chat: " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat con <?php echo htmlspecialchars($nombre_otra_persona); ?></title>
    
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="dashboard.css">
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        .chat-window {
            max-width: 800px; margin: 20px auto; background: #fff;
            border-radius: 10px; box-shadow: 0 10px 20px rgba(0,0,0,0.07);
            display: flex; flex-direction: column; height: 75vh;
        }
        
        /* --- NUEVO: Estilos de Avatar --- */
        .chat-avatar-img {
            width: 40px; height: 40px; border-radius: 50%;
            object-fit: cover;
        }
        .chat-avatar-placeholder {
            width: 40px; height: 40px; border-radius: 50%;
            background-color: #e9ecef; display: flex;
            align-items: center; justify-content: center;
            font-size: 1.2rem; color: var(--primary-color);
        }
        
        /* --- CABECERA ACTUALIZADA --- */
        .chat-header {
            padding: 15px 20px; border-bottom: 1px solid #eee;
            background: var(--light-color);
            border-top-left-radius: 10px; border-top-right-radius: 10px;
            display: flex; align-items: center; gap: 15px;
        }
        .chat-header-info {
            flex-grow: 1;
        }
        .chat-header-info h2 { margin: 0; font-size: 1.25rem; }
        .chat-header a {
            text-decoration: none; color: var(--gray-text); font-size: 1.2rem;
            padding: 5px;
        }
        
        .chat-messages {
            flex-grow: 1; padding: 20px; overflow-y: auto;
            display: flex; flex-direction: column; gap: 15px; /* Añadimos gap */
        }
        
        /* --- BURBUJAS DE MENSAJE ACTUALIZADAS --- */
        .message-row {
            display: flex;
            align-items: flex-end; /* Alinea avatar con la base de la burbuja */
            gap: 10px;
        }
        .message-bubble {
            max-width: 70%; padding: 10px 15px; border-radius: 18px;
            line-height: 1.4;
        }

        /* Mensajes Recibidos (Izquierda) */
        .message-row.received {
            align-self: flex-start;
        }
        .message-bubble.received {
            background-color: #e9ecef; color: #333;
            border-bottom-left-radius: 4px;
        }
        
        /* Mensajes Enviados (Derecha) */
        .message-row.sent {
            align-self: flex-end;
            flex-direction: row-reverse; /* Invierte el orden (burbuja, avatar) */
        }
        .message-bubble.sent {
            background-color: var(--primary-color); color: white;
            border-bottom-right-radius: 4px;
        }
        
        .timestamp {
            font-size: 0.75rem; color: #999;
            margin-top: 2px; display: block;
        }
        .message-bubble.sent .timestamp {
            color: #f1f1f1; opacity: 0.8; text-align: right;
        }

        /* --- Formulario de Input (Sin cambios) --- */
        .chat-input-form {
            display: flex; padding: 15px; border-top: 1px solid #eee;
        }
        .chat-input-form input {
            flex-grow: 1; border: 1px solid #ccc; border-radius: 50px;
            padding: 10px 20px; font-family: 'Poppins', sans-serif;
        }
        .chat-input-form button {
            border: none; background-color: var(--primary-color);
            color: white; border-radius: 50%; width: 45px; height: 45px;
            margin-left: 10px; font-size: 1.2rem; cursor: pointer;
        }
    </style>
</head>
<body>
    
    <main class="dashboard-main" style="padding-top: 20px;">
        <div class="chat-window">
            
            <div class="chat-header">
                <a href="<?php echo ($rol_actual == 'estudiante') ? 'dashboard.php' : 'dashboard_tutor.php'; ?>" 
                   title="Volver a mi panel">
                   <i class="fa-solid fa-arrow-left"></i>
                </a>
                
                <?php if (!empty($avatar_otro)): ?>
                    <img src="<?php echo htmlspecialchars($avatar_otro); ?>" alt="Avatar" class="chat-avatar-img">
                <?php else: ?>
                    <div class="chat-avatar-placeholder">
                        <i class="fa-solid <?php echo ($rol_actual == 'estudiante') ? 'fa-user-tie' : 'fa-user-graduate'; ?>"></i>
                    </div>
                <?php endif; ?>
                
                <div class="chat-header-info">
                    <h2><?php echo htmlspecialchars($nombre_otra_persona); ?></h2>
                </div>
            </div>

            <div class="chat-messages" id="chat-messages">
                
                <?php foreach ($mensajes as $msg): ?>
                    <?php
                        $bubble_class = ($msg['id_emisor'] == $id_usuario_actual) ? 'sent' : 'received';
                        $avatar_path = $msg['avatar_path'];
                        $avatar_icon = ($bubble_class == 'sent') 
                            ? (($_SESSION['rol'] == 'tutor') ? 'fa-user-tie' : 'fa-user-graduate')
                            : (($_SESSION['rol'] == 'tutor') ? 'fa-user-graduate' : 'fa-user-tie');
                    ?>
                    
                    <div class="message-row <?php echo $bubble_class; ?>" data-message-id="<?php echo $msg['id_mensaje']; ?>">
                        <div class="chat-avatar">
                            <?php if (!empty($avatar_path)): ?>
                                <img src="<?php echo htmlspecialchars($avatar_path); ?>" alt="Avatar" class="chat-avatar-img" style="width:30px; height:30px;">
                            <?php else: ?>
                                <div class="chat-avatar-placeholder" style="width:30px; height:30px; font-size: 0.9rem;">
                                    <i class="fa-solid <?php echo $avatar_icon; ?>"></i>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="message-bubble <?php echo $bubble_class; ?>">
                            <?php echo htmlspecialchars($msg['mensaje']); ?>
                            <span class="timestamp">
                                <?php echo formatRelativeTime($msg['fecha_envio']); ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <form class="chat-input-form" method="POST" action="chat.php?convo_id=<?php echo $id_conversacion; ?>">
                <input type="text" id="mensaje-input" name="mensaje" placeholder="Escribe tu mensaje..." autocomplete="off" required>
                <button type="submit"><i class="fa-solid fa-paper-plane"></i></button>
            </form>

        </div>
    </main>
    
    <script>
        // --- 1. VARIABLES GLOBALES ---
        const chatMessages = document.getElementById('chat-messages');
        const ID_CONVERSACION = <?php echo $id_conversacion; ?>;
        const ID_USUARIO_ACTUAL = <?php echo $id_usuario_actual; ?>;
        const ROL_ACTUAL = '<?php echo $rol_actual; ?>';
        let ultimoIdMensaje = <?php echo $last_message_id; ?>;

        
        // --- 2. FUNCIÓN PARA HACER SCROLL ---
        function scrollToBottom() {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }
        
        // --- 3. FUNCIÓN PARA CREAR UNA BURBUJA DE MENSAJE ---
        function crearBurbujaMensaje(msg) {
            
            const bubbleClass = (msg.id_emisor == ID_USUARIO_ACTUAL) ? 'sent' : 'received';
            
            // --- Crear Fila (Contenedor) ---
            const row = document.createElement('div');
            row.classList.add('message-row', bubbleClass);
            row.dataset.messageId = msg.id_mensaje;

            // --- Crear Avatar ---
            const avatarDiv = document.createElement('div');
            avatarDiv.classList.add('chat-avatar');
            
            if (msg.avatar_path) {
                const avatarImg = document.createElement('img');
                avatarImg.src = msg.avatar_path;
                avatarImg.alt = 'Avatar';
                avatarImg.classList.add('chat-avatar-img');
                avatarImg.style.width = '30px';
                avatarImg.style.height = '30px';
                avatarDiv.appendChild(avatarImg);
            } else {
                // (Define el ícono placeholder basado en el ROL del emisor)
                let iconClass = 'fa-user-graduate'; // Estudiante por defecto
                if (bubbleClass == 'sent' && ROL_ACTUAL == 'tutor') iconClass = 'fa-user-tie';
                if (bubbleClass == 'received' && ROL_ACTUAL == 'estudiante') iconClass = 'fa-user-tie';
                
                avatarDiv.innerHTML = `<div class="chat-avatar-placeholder" style="width:30px; height:30px; font-size: 0.9rem;">
                                           <i class="fa-solid ${iconClass}"></i>
                                       </div>`;
            }
            
            // --- Crear Burbuja ---
            const bubble = document.createElement('div');
            bubble.classList.add('message-bubble', bubbleClass);
            
            const textNode = document.createTextNode(msg.mensaje);
            
            const timestamp = document.createElement('span');
            timestamp.classList.add('timestamp');
            timestamp.textContent = 'justo ahora';
            
            bubble.appendChild(textNode);
            bubble.appendChild(timestamp);
            
            // --- Ensamblar Fila ---
            row.appendChild(avatarDiv);
            row.appendChild(bubble);
            
            return row;
        }

        // --- 4. FUNCIÓN PRINCIPAL (AJAX) ---
        async function fetchNuevosMensajes() {
            try {
                const url = `get_mensajes.php?convo_id=${ID_CONVERSACION}&last_id=${ultimoIdMensaje}`;
                const response = await fetch(url);
                if (!response.ok) { return; }

                const nuevosMensajes = await response.json();

                if (nuevosMensajes.length > 0) {
                    nuevosMensajes.forEach(msg => {
                        const fila = crearBurbujaMensaje(msg);
                        chatMessages.appendChild(fila);
                        ultimoIdMensaje = msg.id_mensaje;
                    });
                    scrollToBottom();
                }

            } catch (error) {
                console.error('Error de red:', error);
            }
        }

        // --- 5. INICIALIZACIÓN ---
        document.addEventListener('DOMContentLoaded', function() {
            scrollToBottom();
            document.getElementById('mensaje-input').focus();
            setInterval(fetchNuevosMensajes, 3000); // 3000ms = 3 segundos
        });
    </script>
    
</body>
</html>