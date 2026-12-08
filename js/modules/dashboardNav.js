/**
 * Lengua y Literatura 9no EGB - Menú lateral de los paneles
 * - Móvil: añade el botón ☰ a la barra superior y un fondo oscuro para cerrar el menú
 *   (en escritorio el botón queda oculto por CSS y el menú se muestra siempre).
 * - Añade "Cambiar contraseña" al pie del menú, con su ventana.
 */
(function () {
    function initDashboardNav() {
        const sidebar = document.querySelector('.dashboard-sidebar');
        const topbar  = document.querySelector('.dashboard-topbar');
        if (!sidebar || !topbar || document.querySelector('.sidebar-toggle')) return;

        if (!sidebar.id) sidebar.id = 'dashboard-sidebar';

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'sidebar-toggle';
        toggle.setAttribute('aria-label', 'Abrir menú');
        toggle.setAttribute('aria-controls', sidebar.id);
        toggle.setAttribute('aria-expanded', 'false');
        toggle.textContent = '☰';
        topbar.insertBefore(toggle, topbar.firstChild);

        const overlay = document.createElement('div');
        overlay.className = 'sidebar-overlay';
        document.body.appendChild(overlay);

        function setOpen(open) {
            sidebar.classList.toggle('mobile-open', open);
            overlay.classList.toggle('visible', open);
            document.body.classList.toggle('sidebar-locked', open);
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
        }

        toggle.addEventListener('click', () => setOpen(!sidebar.classList.contains('mobile-open')));
        overlay.addEventListener('click', () => setOpen(false));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
        sidebar.addEventListener('click', (e) => { if (e.target.closest('a')) setOpen(false); });
        window.addEventListener('resize', () => { if (window.innerWidth > 768) setOpen(false); });
    }

    // ── "Cambiar mi contraseña": enlace en el pie del menú + ventana propia ──
    function notify(message, type) {
        if (window.Toast && typeof Toast.show === 'function') Toast.show(message, type);
        else alert(message);   // páginas de inicio del panel: no cargan toast.js
    }

    function buildPasswordDialog() {
        const wrap = document.createElement('div');
        wrap.className = 'pwd-dialog-backdrop';
        wrap.id = 'pwd-dialog';
        wrap.hidden = true;
        wrap.innerHTML = `
            <div class="pwd-dialog" role="dialog" aria-modal="true" aria-labelledby="pwd-dialog-title">
                <h2 id="pwd-dialog-title">🔑 Cambiar mi contraseña</h2>
                <form id="pwd-form" novalidate>
                    <label for="pwd-current">Contraseña actual</label>
                    <input type="password" id="pwd-current" autocomplete="current-password" required>
                    <label for="pwd-new">Nueva contraseña <small>(mínimo 6 caracteres)</small></label>
                    <input type="password" id="pwd-new" autocomplete="new-password" required minlength="6" maxlength="72">
                    <label for="pwd-repeat">Repite la nueva contraseña</label>
                    <input type="password" id="pwd-repeat" autocomplete="new-password" required minlength="6" maxlength="72">
                    <label class="pwd-show"><input type="checkbox" id="pwd-show"> Mostrar contraseñas</label>
                    <div class="pwd-error" id="pwd-error" role="alert"></div>
                    <div class="pwd-actions">
                        <button type="button" class="btn btn-secondary" id="pwd-cancel">Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="pwd-save">Guardar</button>
                    </div>
                </form>
            </div>`;
        document.body.appendChild(wrap);

        const form    = wrap.querySelector('#pwd-form');
        const current = wrap.querySelector('#pwd-current');
        const next    = wrap.querySelector('#pwd-new');
        const repeat  = wrap.querySelector('#pwd-repeat');
        const errBox  = wrap.querySelector('#pwd-error');
        const saveBtn = wrap.querySelector('#pwd-save');

        const close = () => { wrap.hidden = true; form.reset(); errBox.textContent = ''; [current, next, repeat].forEach(i => i.type = 'password'); };
        const fail  = (msg, field) => { errBox.textContent = msg; if (field) field.focus(); };

        wrap.querySelector('#pwd-cancel').addEventListener('click', close);
        wrap.addEventListener('mousedown', (e) => { if (e.target === wrap) close(); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !wrap.hidden) close(); });
        wrap.querySelector('#pwd-show').addEventListener('change', (e) => {
            [current, next, repeat].forEach(i => i.type = e.target.checked ? 'text' : 'password');
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            errBox.textContent = '';
            if (!current.value)                 return fail('Escribe tu contraseña actual.', current);
            if (next.value.length < 6)          return fail('La nueva contraseña debe tener al menos 6 caracteres.', next);
            if (next.value !== repeat.value)    return fail('Las dos contraseñas nuevas no coinciden.', repeat);
            if (next.value === current.value)   return fail('La nueva contraseña debe ser diferente de la actual.', next);

            saveBtn.disabled = true;
            saveBtn.textContent = 'Guardando...';
            const result = await Auth.changePassword(current.value, next.value);
            saveBtn.disabled = false;
            saveBtn.textContent = 'Guardar';

            if (result.success) {
                close();
                notify(result.message || 'Tu contraseña se cambió correctamente.', 'success');
            } else {
                fail(result.error, current);
            }
        });

        return { open() { wrap.hidden = false; current.focus(); } };
    }

    function initPasswordLink() {
        const footer = document.querySelector('.sidebar-footer');
        if (!footer || !window.Auth || document.getElementById('btn-change-password')) return;

        const link = document.createElement('a');
        link.href = '#';
        link.id = 'btn-change-password';
        link.innerHTML = '<span>🔑</span> Cambiar contraseña';
        footer.insertBefore(link, footer.firstChild);

        let dialog = null;
        link.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();               // no cerrar el menú móvil antes de abrir la ventana
            if (!dialog) dialog = buildPasswordDialog();
            const sidebar = document.querySelector('.dashboard-sidebar');
            if (sidebar && sidebar.classList.contains('mobile-open')) {
                const overlay = document.querySelector('.sidebar-overlay');
                if (overlay) overlay.click();
            }
            dialog.open();
        });
    }

    function init() {
        initDashboardNav();
        initPasswordLink();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
