<?php
// --- LECCION.PHP (CON PROGRESO VISUAL EN SIDEBAR) ---
session_start();
require_once 'conexion.php';

// 1. SEGURIDAD: Verificar sesión y parámetros
if (!isset($_SESSION['id_usuario']) || !isset($_GET['id_leccion'])) {
    header("Location: dashboard.php");
    exit;
}

$id_leccion_actual = $_GET['id_leccion'];
$id_usuario = $_SESSION['id_usuario'];

// --- FUNCIÓN DE FORMATO ---
function formatearTexto($texto) {
    $texto = htmlspecialchars($texto);
    $texto = preg_replace('/\*\*(.*?)\*\*/', '<strong style="color:#2c3e50;">$1</strong>', $texto);
    $texto = nl2br($texto);
    return $texto;
}

// 2. OBTENER DATOS DE LA LECCIÓN ACTUAL
$stmt = $pdo->prepare("SELECT * FROM Lecciones WHERE id_leccion = ?");
$stmt->execute([$id_leccion_actual]);
$leccion_actual = $stmt->fetch();

if (!$leccion_actual) { die("Lección no encontrada"); }

$id_unidad = $leccion_actual['id_unidad'];

// 3. OBTENER LISTA DE LECCIONES (Sidebar)
$stmtLista = $pdo->prepare("SELECT id_leccion, titulo, orden FROM Lecciones WHERE id_unidad = ? ORDER BY orden ASC");
$stmtLista->execute([$id_unidad]);
$lista_lecciones = $stmtLista->fetchAll();

// --- NUEVO: OBTENER LECCIONES COMPLETADAS POR EL USUARIO ---
// Buscamos en la tabla de progreso cuáles de estas lecciones ya hizo el estudiante
$stmtProgreso = $pdo->prepare("
    SELECT id_leccion 
    FROM Progreso_Leccion 
    WHERE id_estudiante = ? AND id_leccion IN (
        SELECT id_leccion FROM Lecciones WHERE id_unidad = ?
    )
");
$stmtProgreso->execute([$id_usuario, $id_unidad]);
// Guardamos los IDs completados en un array simple (ej: [1, 2, 5])
$lecciones_completadas = $stmtProgreso->fetchAll(PDO::FETCH_COLUMN);


// Calcular siguiente lección
$siguiente_id = null;
foreach ($lista_lecciones as $index => $l) {
    if ($l['id_leccion'] == $id_leccion_actual) {
        if (isset($lista_lecciones[$index + 1])) {
            $siguiente_id = $lista_lecciones[$index + 1]['id_leccion'];
        }
        break;
    }
}

// 4. OBTENER TEORÍA
$stmtTeoria = $pdo->prepare("SELECT * FROM Contenido_Leccion WHERE id_leccion = ? ORDER BY orden ASC");
$stmtTeoria->execute([$id_leccion_actual]);
$teoria = $stmtTeoria->fetchAll();

// 5. OBTENER QUIZ
$stmtPreguntas = $pdo->prepare("SELECT * FROM Preguntas WHERE id_leccion = ?");
$stmtPreguntas->execute([$id_leccion_actual]);
$preguntas_raw = $stmtPreguntas->fetchAll();

$quiz = [];
foreach ($preguntas_raw as $p) {
    $stmtOpciones = $pdo->prepare("SELECT * FROM Opciones WHERE id_pregunta = ?");
    $stmtOpciones->execute([$p['id_pregunta']]);
    $p['opciones'] = $stmtOpciones->fetchAll();
    $quiz[] = $p;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($leccion_actual['titulo']); ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <script>
      window.MathJax = {
        tex: { inlineMath: [['$', '$'], ['\\(', '\\)']] }
      };
    </script>
    <script id="MathJax-script" async src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-chtml.js"></script>

    <style>
        /* ESTILOS GENERALES */
        body { font-family: 'Poppins', sans-serif; margin: 0; background-color: #fdfdfd; color: #333; display: flex; height: 100vh; overflow: hidden; }

        /* SIDEBAR MEJORADO */
        .sidebar { width: 280px; background-color: #f1f1f1; height: 100%; padding: 20px; box-sizing: border-box; border-right: 1px solid #ddd; overflow-y: auto; display: none; flex-shrink: 0; }
        @media(min-width: 900px) { .sidebar { display: block; } }
        
        .back-link { text-decoration: none; color: #04AA6D; font-weight: bold; display: block; margin-bottom: 30px; }
        .menu-title { font-size: 0.9rem; text-transform: uppercase; color: #666; margin-bottom: 10px; }
        .menu-list { list-style: none; padding: 0; margin: 0; }
        .menu-list li { margin-bottom: 5px; }
        
        .menu-list a { 
            display: flex; /* Para alinear icono y texto */
            align-items: center;
            padding: 10px 15px; 
            text-decoration: none; 
            color: #333; 
            border-radius: 5px; 
            transition: 0.2s; 
            font-size: 0.95rem;
        }
        .menu-list a:hover { background-color: #ddd; }
        
        /* Clase para el enlace activo (lección actual) */
        .menu-list a.active { background-color: #04AA6D; color: white; font-weight: 600; }
        
        /* Icono de completado */
        .check-icon { margin-right: 8px; color: #FFD700; font-size: 1.1rem; } /* Dorado */
        .menu-list a.active .check-icon { color: #fff; } /* Blanco si está activo el botón */

        /* CONTENIDO */
        .main-content { flex: 1; overflow-y: auto; padding: 40px 8%; max-width: 1000px; margin: 0 auto; }
        h1 { font-size: 2.2rem; color: #2c3e50; }
        hr { border: 0; border-top: 1px solid #eee; margin: 20px 0; }
        .theory-block { margin-bottom: 25px; font-size: 1.1rem; line-height: 1.8; }
        
        .tip-box { background-color: #ffffcc; border-left: 6px solid #ffeb3b; padding: 15px; border-radius: 4px; margin: 20px 0; font-size: 1.05rem; }
        .example-box { background-color: #E7F3FE; border-left: 6px solid #2196F3; padding: 20px; margin: 20px 0; border-radius: 4px; font-size: 1.05rem; }

        .btn-action-container { margin-top: 60px; padding-bottom: 60px; text-align: center; }
        .btn-start-quiz { background-color: #04AA6D; color: white; padding: 15px 40px; font-size: 1.2rem; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; transition: 0.3s; display: inline-block; }
        .btn-start-quiz:hover { background-color: #059862; }

        /* MODAL QUIZ */
        .quiz-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); display: none; justify-content: center; align-items: center; z-index: 1000; }
        .quiz-overlay.active { display: flex; }
        .quiz-card { background: white; width: 90%; max-width: 600px; padding: 30px; border-radius: 15px; text-align: center; position: relative; }
        .close-quiz { position: absolute; top: 15px; right: 20px; cursor: pointer; font-size: 1.5rem; }
        
        .option-btn { display: block; width: 100%; padding: 15px; margin: 10px 0; border: 2px solid #ddd; background: white; border-radius: 8px; cursor: pointer; text-align: left; font-size: 1rem; }
        .option-btn.correct { background-color: #d4edda; border-color: #28a745; color: #155724; }
        .option-btn.incorrect { background-color: #f8d7da; border-color: #dc3545; color: #721c24; }
        
        .quiz-slide { display: none; animation: fadeIn 0.4s; }
        .quiz-slide.active { display: block; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    </style>
</head>
<body>

    <div class="sidebar">
        <a href="dashboard.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Volver al Dashboard</a>
        <h3 class="menu-title">Temario de la Unidad</h3>
        
        <ul class="menu-list">
            <?php foreach ($lista_lecciones as $l): ?>
                <?php 
                    // Verificar si esta lección está completada
                    $estaCompletada = in_array($l['id_leccion'], $lecciones_completadas);
                    $claseActiva = ($l['id_leccion'] == $id_leccion_actual) ? 'active' : '';
                ?>
                <li>
                    <a href="leccion.php?id_leccion=<?php echo $l['id_leccion']; ?>" class="<?php echo $claseActiva; ?>">
                        
                        <?php if ($estaCompletada): ?>
                            <i class="fa-solid fa-circle-check check-icon"></i>
                        <?php else: ?>
                            <i class="fa-regular fa-circle check-icon" style="color: #ccc;"></i>
                        <?php endif; ?>

                        <?php echo htmlspecialchars($l['titulo']); ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>

    <div class="main-content">
        <span style="color: #888; font-size: 0.9rem;">LECCIÓN ACTUAL</span>
        <h1><?php echo htmlspecialchars($leccion_actual['titulo']); ?></h1>
        <hr>

        <?php foreach ($teoria as $block): ?>
            <?php if ($block['tipo_contenido'] == 'tip'): ?>
                <div class="tip-box">
                    <i class="fa-solid fa-lightbulb" style="margin-right: 8px;"></i>
                    <strong>Recuerda:</strong> <?php echo formatearTexto($block['contenido']); ?>
                </div>
            <?php else: ?>
                <p class="theory-block">
                    <?php 
                        $texto_formateado = formatearTexto($block['contenido']);
                        if (stripos($block['contenido'], 'Ejemplo') !== false) {
                            $texto_final = str_replace('Ejemplo', '<strong>Ejemplo</strong>', $texto_formateado);
                            echo '<div class="example-box">' . $texto_final . '</div>';
                        } else {
                            echo $texto_formateado;
                        }
                    ?>
                </p>
            <?php endif; ?>
        <?php endforeach; ?>

        <div class="btn-action-container">
            <h3>¿Entendido?</h3>
            <p>Responde <?php echo count($quiz); ?> preguntas rápidas para completar esta lección.</p>
            <button onclick="openQuiz()" class="btn-start-quiz">Comenzar Ejercicios</button>
        </div>
    </div>

    <div id="quizOverlay" class="quiz-overlay">
        <div class="quiz-card">
            <span class="close-quiz" onclick="closeQuiz()">&times;</span>
            
            <div id="quiz-container">
                <?php foreach ($quiz as $index => $pregunta): ?>
                    <div class="quiz-slide" id="q-<?php echo $index; ?>">
                        <h3 style="color:#04AA6D;">Pregunta <?php echo $index + 1; ?> / <?php echo count($quiz); ?></h3>
                        <p style="font-size: 1.3rem; margin: 25px 0;"><?php echo formatearTexto($pregunta['enunciado']); ?></p>
                        
                        <div class="options-list">
                            <?php foreach ($pregunta['opciones'] as $opcion): ?>
                                <button class="option-btn" 
                                    onclick="checkAnswer(this, <?php echo $opcion['es_correcta']; ?>, <?php echo $index; ?>)">
                                    <?php echo htmlspecialchars($opcion['texto_opcion']); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <div id="feedback-<?php echo $index; ?>" style="margin-top:15px; font-weight:bold; min-height: 24px;"></div>
                    </div>
                <?php endforeach; ?>

                <div class="quiz-slide" id="q-final">
                    <i class="fa-solid fa-circle-check" style="font-size: 5rem; color: #04AA6D; margin-bottom: 20px;"></i>
                    <h2>¡Lección Superada!</h2>
                    <p>Has dominado el tema de "<?php echo htmlspecialchars($leccion_actual['titulo']); ?>"</p>
                    
                    <div style="margin-top: 30px;">
                        <?php if ($siguiente_id): ?>
                            <a href="leccion.php?id_leccion=<?php echo $siguiente_id; ?>" class="btn-start-quiz">
                                Siguiente Lección <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        <?php else: ?>
                            <a href="dashboard.php" class="btn-start-quiz">
                                Volver al Dashboard <i class="fa-solid fa-home"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
    // Variables PHP a JS
    const totalQ = <?php echo count($quiz); ?>;
    const unitId = <?php echo $id_unidad; ?>; 
    const lessonId = <?php echo $id_leccion_actual; ?>;

    let currentQ = 0;

    function openQuiz() {
        document.getElementById('quizOverlay').classList.add('active');
        showQ(0);
    }

    function closeQuiz() {
        document.getElementById('quizOverlay').classList.remove('active');
        currentQ = 0;
        document.querySelectorAll('.quiz-slide .option-btn').forEach(btn => {
            btn.classList.remove('correct', 'incorrect');
        });
        document.querySelectorAll('[id^="feedback-"]').forEach(fb => fb.innerHTML = '');
    }

    function showQ(index) {
        document.querySelectorAll('.quiz-slide').forEach(el => el.classList.remove('active'));
        
        if (index >= totalQ) {
            // FIN DEL QUIZ
            document.getElementById('q-final').classList.add('active');
            guardarProgreso();
            
            // OPCIONAL: Actualizar visualmente el menú lateral al terminar sin recargar
            // Buscamos el enlace de la lección actual y le cambiamos el icono
            const activeLink = document.querySelector('.menu-list a.active');
            if(activeLink) {
                const icon = activeLink.querySelector('i');
                if(icon) {
                    icon.className = 'fa-solid fa-circle-check check-icon'; // Cambiar a palomita
                }
            }

        } else {
            const currentSlide = document.getElementById('q-' + index);
            currentSlide.classList.add('active');
        }
    }

    function checkAnswer(btn, isCorrect, index) {
        const parent = btn.parentElement;
        if (parent.querySelector('.correct') || parent.querySelector('.incorrect')) return;

        const feedback = document.getElementById('feedback-' + index);

        if (isCorrect) {
            btn.classList.add('correct');
            feedback.innerHTML = '<span style="color:#28a745">¡Correcto! Avanzando...</span>';
            setTimeout(() => {
                currentQ++;
                showQ(currentQ);
            }, 1000);
        } else {
            btn.classList.add('incorrect');
            feedback.innerHTML = '<span style="color:#dc3545">Incorrecto. Inténtalo de nuevo.</span>';
            setTimeout(() => {
                btn.classList.remove('incorrect');
                feedback.innerHTML = '';
            }, 1500);
        }
    }

    function guardarProgreso() {
        const formData = new FormData();
        formData.append('id_unidad', unitId);
        formData.append('id_leccion', lessonId);

        fetch('marcar_completado.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            console.log('Progreso guardado:', data);
        })
        .catch(error => {
            console.error('Error al guardar:', error);
        });
    }
</script>

</body>
</html>