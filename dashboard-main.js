document.addEventListener('DOMContentLoaded', function() {

    // --- 1. LÓGICA RESTAURADA: ANIMACIÓN ESCALONADA (STAGGERED) ---
    // (Esta es la lógica que faltaba de 'scripts.js')
    function reveal() {
        const reveals = document.querySelectorAll('.reveal');

        for (let i = 0; i < reveals.length; i++) {
            const windowHeight = window.innerHeight;
            const elementTop = reveals[i].getBoundingClientRect().top;
            const elementVisible = 100; // Píxeles visibles para activar

            if (elementTop < windowHeight - elementVisible) {
                // Añade un delay de transición basado en su posición
                // (Usamos un delay más sutil para el dashboard)
                reveals[i].style.transitionDelay = `${i * 0.1}s`; 
                reveals[i].classList.add('active');
            } else {
                // Opcional: Remover para que no se re-anime al subir
                // reveals[i].style.transitionDelay = '0s';
                // reveals[i].classList.remove('active');
            }
        }
    }

    window.addEventListener('scroll', reveal);
    reveal(); // Ejecuta al cargar la página

    // --- 2. LÓGICA RESTAURADA: BOTÓN "IR ARRIBA" ---
    // (Esta es la lógica que faltaba de 'scripts.js')
    const scrollUpBtn = document.querySelector('.scroll-up-btn');
    
    if (scrollUpBtn) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 400) {
                scrollUpBtn.classList.add('show');
            } else {
                scrollUpBtn.classList.remove('show');
            }
        });

        // Añadimos el smooth scroll al botón
        scrollUpBtn.addEventListener('click', function(e) {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }


    // --- 3. LÓGICA MANTENIDA: INTERACCIÓN TOGGLE DE UNIDADES ---
    // (Esta es la lógica de tu 'dashboard.js')
    const toggleBtn = document.getElementById('toggle-math-units');
    const unitsSection = document.getElementById('math-units-section');

    if (toggleBtn && unitsSection) {

        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault(); 

            const isVisible = unitsSection.classList.contains('visible');

            if (isVisible) {
                unitsSection.classList.remove('visible');
                unitsSection.classList.add('hidden');
                toggleBtn.textContent = 'Ver Unidades';
            } else {
                unitsSection.classList.remove('hidden');
                unitsSection.classList.add('visible');
                toggleBtn.textContent = 'Ocultar Unidades';
                
                // Hacemos scroll suave hacia la sección
                // Usamos un timeout para dar tiempo a la animación de altura
                setTimeout(() => {
                    unitsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 300); // 300ms debe ser suficiente
            }
        });
    }

});