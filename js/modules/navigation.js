/**
 * Lengua y Literatura 9no EGB - Controlador de Navegación
 * Unidad Educativa Fiscomisional San Lorenzo
 */

function initNavigation() {
    highlightActiveNavLink();
    initSmoothScroll();
    initMobileMenu();
}

function highlightActiveNavLink() {
    const currentPath = window.location.pathname.toLowerCase();
    const navLinks = document.querySelectorAll('.nav-links .nav-link');

    navLinks.forEach(link => {
        const href = (link.getAttribute('href') || '').toLowerCase();
        
        // Quitar clase active inicial
        link.classList.remove('active');

        // Comparar según el archivo actual
        if (currentPath.endsWith('modulos.html') && href.includes('modulos.html')) {
            link.classList.add('active');
        } else if (currentPath.endsWith('lecciones.html') && href.includes('lecciones.html')) {
            link.classList.add('active');
        } else if (currentPath.endsWith('taller.html') && href.includes('taller.html')) {
            link.classList.add('active');
        } else if (currentPath.endsWith('figuras.html') && href.includes('figuras.html')) {
            link.classList.add('active');
        } else if (currentPath.endsWith('cuestionario.html') && href.includes('cuestionario.html')) {
            link.classList.add('active');
        } else if ((currentPath.endsWith('index.html') || currentPath.endsWith('/') || !currentPath.includes('.')) && (href === '#' || href.endsWith('index.html') || href === '#inicio')) {
            link.classList.add('active');
        }
    });
}

function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (!targetId || targetId === '#') return;
            const target = document.querySelector(targetId);
            if (target) {
                e.preventDefault();
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
}

function initMobileMenu() {
    const navLinks = document.querySelector('.nav-links');
    const actions  = document.querySelector('.header-actions');
    if (!navLinks) return;

    // Las páginas no traen el botón en el HTML: se crea aquí una sola vez
    let mobileBtn = document.querySelector('.mobile-menu-btn');
    if (!mobileBtn && actions) {
        mobileBtn = document.createElement('button');
        mobileBtn.type = 'button';
        mobileBtn.className = 'mobile-menu-btn';
        mobileBtn.textContent = '☰';
        actions.appendChild(mobileBtn);
    }
    if (!mobileBtn) return;

    if (!navLinks.id) navLinks.id = 'main-nav-links';
    mobileBtn.setAttribute('aria-controls', navLinks.id);

    const setOpen = (open) => {
        navLinks.classList.toggle('nav-open', open);
        mobileBtn.textContent = open ? '✕' : '☰';
        mobileBtn.setAttribute('aria-expanded', String(open));
        mobileBtn.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
    };
    setOpen(false);

    mobileBtn.addEventListener('click', () => setOpen(!navLinks.classList.contains('nav-open')));
    navLinks.addEventListener('click', (e) => { if (e.target.closest('a')) setOpen(false); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
    window.addEventListener('resize', () => { if (window.innerWidth > 768) setOpen(false); });
}

// Exportación global y modular
if (typeof window !== 'undefined') {
    window.initNavigation = initNavigation;
    window.initSmoothScroll = initSmoothScroll;
}
