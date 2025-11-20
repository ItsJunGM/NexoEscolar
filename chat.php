<?php
session_start();
if (!isset($_SESSION['id_usuario']) || !isset($_GET['convo_id'])) { header("Location: login.php"); exit; }
require_once 'conexion.php';

$id_usuario_actual = $_SESSION['id_usuario'];
$rol_actual = $_SESSION['rol'];
$id_conversacion = $_GET['convo_id'];

// Obtener datos iniciales (Header)
try {
    $stmt = $pdo->prepare("SELECT id_estudiante, id_tutor FROM Conversaciones WHERE id_conversacion = ?");
    $stmt->execute([$id_conversacion]);
    $convo = $stmt->fetch();
    if (!$convo || ($id_usuario_actual != $convo['id_estudiante'] && $id_usuario_actual != $convo['id_tutor'])) { die("Acceso denegado."); }

    $id_otro = ($rol_actual == 'estudiante') ? $convo['id_tutor'] : $convo['id_estudiante'];
    $stmtUser = $pdo->prepare("SELECT nombre, avatar_path FROM Usuarios WHERE id_usuario = ?");
    $stmtUser->execute([$id_otro]);
    $otro = $stmtUser->fetch();
    
    // Link para volver
    $back_link = ($rol_actual == 'estudiante') ? 'mis_chats.php' : 'dashboard_tutor.php';

} catch (PDOException $e) { die("Error: " . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat</title>
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        .chat-window { max-width: 800px; margin: 20px auto; background: #fff; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); display: flex; flex-direction: column; height: 80vh; }
        .chat-header { padding: 15px; background: #f8f9fa; border-bottom: 1px solid #ddd; display: flex; align-items: center; gap: 15px; border-radius: 10px 10px 0 0; }
        .chat-messages { flex-grow: 1; padding: 20px; overflow-y: auto; background-color: #e5ddd5; display: flex; flex-direction: column; gap: 10px; }
        
        .message-row { display: flex; align-items: flex-end; gap: 10px; }
        .message-row.sent { flex-direction: row-reverse; }
        
        .message-bubble { max-width: 70%; padding: 8px 12px; border-radius: 15px; font-size: 0.95rem; position: relative; word-wrap: break-word; }
        .message-bubble.received { background: #fff; border-bottom-left-radius: 2px; }
        .message-bubble.sent { background: #dcf8c6; border-bottom-right-radius: 2px; }
        
        .timestamp { font-size: 0.7rem; color: #999; display: block; text-align: right; margin-top: 4px; }
        .double-check { color: #34b7f1; font-size: 0.7rem; margin-left: 3px; } /* Azul WhatsApp */
        .check-gray { color: #999; }

        .chat-input-area { padding: 15px; background: #f0f0f0; display: flex; gap: 10px; border-top: 1px solid #ddd; }
        .chat-input-area input { flex-grow: 1; padding: 12px; border-radius: 25px; border: 1px solid #ccc; outline: none; }
        .chat-input-area button { background: #25d366; color: white; border: none; width: 45px; height: 45px; border-radius: 50%; cursor: pointer; font-size: 1.2rem; display: flex; align-items: center; justify-content: center; transition: 0.2s; }
        .chat-input-area button:hover { background: #128c7e; }
    </style>
</head>
<body>

    <div class="chat-window">
        <div class="chat-header">
            <a href="<?php echo $back_link; ?>" style="color:#555; font-size:1.2rem;"><i class="fa-solid fa-arrow-left"></i></a>
            
            <?php if($otro['avatar_path']): ?>
                <img src="<?php echo htmlspecialchars($otro['avatar_path']); ?>" style="width:40px;height:40px;border-radius:50%;object-fit:cover;">
            <?php else: ?>
                <div style="width:40px;height:40px;border-radius:50%;background:#ccc;display:flex;align-items:center;justify-content:center;color:white;"><i class="fa-solid fa-user"></i></div>
            <?php endif; ?>
            
            <h3 style="margin:0; font-size:1.1rem;"><?php echo htmlspecialchars($otro['nombre']); ?></h3>
        </div>

        <div class="chat-messages" id="chat-box">
            <div style="text-align:center; color:#777; margin-top:20px;" id="loading-msg">Cargando historial...</div>
        </div>

        <form class="chat-input-area" id="chat-form">
            <input type="text" id="msg-input" placeholder="Escribe un mensaje..." autocomplete="off">
            <button type="submit"><i class="fa-solid fa-paper-plane"></i></button>
        </form>
    </div>

<script>
    const chatBox = document.getElementById('chat-box');
    const chatForm = document.getElementById('chat-form');
    const msgInput = document.getElementById('msg-input');
    const ID_CONVERSACION = <?php echo $id_conversacion; ?>;
    const ID_YO = <?php echo $id_usuario_actual; ?>;
    
    let lastMsgId = 0;
    let primerCarga = true;

    // --- 1. ENVIAR MENSAJE (AJAX) ---
    chatForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const texto = msgInput.value.trim();
        if(!texto) return;

        const formData = new FormData();
        formData.append('convo_id', ID_CONVERSACION);
        formData.append('mensaje', texto);

        // Enviar sin recargar
        fetch('enviar_mensaje.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                msgInput.value = ''; // Limpiar input
                // El mensaje aparecerá automáticamente en el próximo "polling" (en menos de 3 seg)
                // Pero para que se sienta instantáneo, lo agregamos manualmente ya:
                appendMessage(data.mensaje);
                lastMsgId = data.mensaje.id_mensaje; // Actualizar ID
                scrollToBottom();
            }
        });
    });

    // --- 2. RECIBIR MENSAJES (POLLING) ---
    function fetchMessages() {
        fetch(`get_mensajes.php?convo_id=${ID_CONVERSACION}&last_id=${lastMsgId}`)
        .then(res => res.json())
        .then(mensajes => {
            if(primerCarga) {
                document.getElementById('loading-msg')?.remove();
                primerCarga = false;
            }

            if(mensajes.length > 0) {
                mensajes.forEach(msg => {
                    // Evitar duplicados si ya lo agregué manualmente al enviar
                    if(msg.id_mensaje > lastMsgId) {
                        appendMessage(msg);
                        lastMsgId = msg.id_mensaje;
                    }
                });
                scrollToBottom();
            }
        })
        .catch(err => console.error(err));
    }

    // --- 3. DIBUJAR MENSAJE EN PANTALLA ---
    function appendMessage(msg) {
        const esMio = (msg.id_emisor == ID_YO);
        const claseRow = esMio ? 'sent' : 'received';
        
        // Icono de doble check (Solo para mis mensajes)
        let checkIcon = '';
        if(esMio) {
            // Si viene de la base de datos y leido=1, azul. Si no, gris.
            const colorCheck = (msg.leido == 1) ? 'double-check' : 'check-gray'; 
            checkIcon = `<i class="fa-solid fa-check-double ${colorCheck}"></i>`;
        }

        // Convertir fecha a hora simple (HH:MM)
        const hora = new Date(msg.fecha_envio).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});

        const html = `
            <div class="message-row ${claseRow}">
                <div class="message-bubble ${claseRow}">
                    ${msg.mensaje}
                    <span class="timestamp">${hora} ${checkIcon}</span>
                </div>
            </div>
        `;
        chatBox.insertAdjacentHTML('beforeend', html);
    }

    function scrollToBottom() {
        chatBox.scrollTop = chatBox.scrollHeight;
    }

    // Iniciar
    fetchMessages(); // Carga inicial
    setInterval(fetchMessages, 2000); // Buscar nuevos cada 2 seg
</script>
</body>
</html>