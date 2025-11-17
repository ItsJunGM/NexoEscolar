document.addEventListener('DOMContentLoaded', function() {

    // --- 1. EFECTO DE ESCRITURA (TYPED.JS) - Sin cambios ---
    const options = {
        strings: ["El Apoyo Escolar que Necesitas.", "Aprendizaje al Alcance de un Clic.", "Conéctate con Profesores en Vivo."],
        typeSpeed: 50,
        backSpeed: 25,
        backDelay: 1500,
        startDelay: 500,
        loop: true,
        showCursor: true,
        cursorChar: '|',
    };
    
    if (document.querySelector('#typed-text')) {
        const typed = new Typed('#typed-text', options);
    }

    // --- MEJORA 3 (LÓGICA): ANIMACIÓN ESCALONADA (STAGGERED) ---
    function reveal() {
        const reveals = document.querySelectorAll('.reveal');

        for (let i = 0; i < reveals.length; i++) {
            const windowHeight = window.innerHeight;
            const elementTop = reveals[i].getBoundingClientRect().top;
            const elementVisible = 100;

            if (elementTop < windowHeight - elementVisible) {
                // Añade un delay de transición basado en su posición
                reveals[i].style.transitionDelay = `${i * 0.15}s`;
                reveals[i].classList.add('active');
            } else {
                reveals[i].style.transitionDelay = '0s';
                reveals[i].classList.remove('active');
            }
        }
    }

    window.addEventListener('scroll', reveal);
    reveal();

    // --- 3. BOTÓN "IR ARRIBA" - Sin cambios ---
    const scrollUpBtn = document.querySelector('.scroll-up-btn');
    
    window.addEventListener('scroll', () => {
        if (window.scrollY > 400) {
            scrollUpBtn.classList.add('show');
        } else {
            scrollUpBtn.classList.remove('show');
        }
    });

});