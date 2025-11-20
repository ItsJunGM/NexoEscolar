<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nexo Escolar: Red de Aprendizaje en Línea</title>
    <link rel="stylesheet" href="index.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body>

    <header class="header">
        <div class="container">
            <a href="#" class="logo">Nexo Escolar</a>
            <nav class="main-nav">
                <ul>
                    <li><a href="#features">Recursos</a></li>
                    <li><a href="#tutors">Tutores</a></li>
                    <li><a href="#">Nosotros</a></li>
                </ul>
            </nav>
            <a href="login.php" class="btn btn-secondary">Iniciar Sesión</a>
        </div>
    </header>

    <main>
        <section class="hero-section">
            <div class="container">
                <div class="hero-content">
                    <h1><span id="typed-text"></span></h1>
                    <p>Accede a miles de recursos educativos, resuelve tus dudas con profesores en vivo y únete a una comunidad de estudiantes como tú.</p>
                    
                    <a href="registro.php" class="btn btn-primary">Regístrate Gratis</a>
                </div>
                <div class="hero-image">
                    <img src="banner.jpeg" alt="Estudiantes aprendiendo en línea con tecnología avanzada">
                </div>
            </div>
        </section>

        <section id="features" class="features-section">
            <div class="container">
                <h2>Todo lo que Necesitas para Triunfar</h2>
                <div class="features-grid">
                    <div class="feature-card reveal">
                        <div class="icon-container">📚</div>
                        <h3>Recursos Interactivos</h3>
                        <p>Material de estudio, guías, videos y ejercicios para todas tus materias. Disponibles 24/7.</p>
                    </div>
                    <div class="feature-card reveal">
                        <div class="icon-container">💬</div>
                        <h3>Tutores en Línea</h3>
                        <p>¿Atascado en un problema? Conéctate al instante con un profesor experto para obtener ayuda personalizada.</p>
                    </div>
                    <div class="feature-card reveal">
                        <div class="icon-container">💡</div>
                        <h3>Aprendizaje Autónomo</h3>
                        <p>Avanza a tu propio ritmo con nuestros módulos diseñados para fomentar tu curiosidad y autogestión.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="tutors" class="testimonials-section">
            <div class="container">
                <h2>Lo que Dicen Nuestros Estudiantes</h2>
                <div class="testimonial-card">
                    <p class="quote">"Nexo Escolar cambió mi forma de estudiar. Antes me frustraba con matemáticas, pero ahora con la ayuda de los tutores en vivo, todo es más claro. ¡Es increíble!"</p>
                    <cite>— Ana Sofía, 2º de Secundaria</cite>
                </div>
            </div>
        </section>
        
        <section class="cta-section">
            <div class="container">
                <h2>¿Listo para Potenciar tu Aprendizaje?</h2>
                <p>Crea tu cuenta gratuita y descubre una nueva forma de estudiar.</p>
                
                <a href="registro.php" class="btn btn-primary">Comienza Ahora</a>
            </div>
        </section>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; 2025 Nexo Escolar. Todos los derechos reservados.</p>
        </div>
    </footer>
    
    <a href="#" class="scroll-up-btn">▲</a>

    <script src="https://cdn.jsdelivr.net/npm/typed.js@2.0.12"></script>
    <script src="scripts.js"></script>
</body>
</html>