/**
 * Lengua y Literatura 9no EGB - Servicio de Notificaciones Toast
 * Unidad Educativa Fiscomisional San Lorenzo
 */

function showFloatingToast(contentHTML) {
    closeFloatingToast(); // Eliminar toast previo si existe

    const toastDiv = document.createElement('div');
    toastDiv.id = 'floating-feedback-toast';
    toastDiv.className = 'floating-feedback-toast';
    toastDiv.innerHTML = contentHTML;

    document.body.appendChild(toastDiv);
}

function closeFloatingToast() {
    const existing = document.getElementById('floating-feedback-toast');
    if (existing) {
        existing.remove();
    }
}

/**
 * Mensajes breves de confirmación, error o aviso (esquina de la pantalla).
 * Uso: Toast.show('Usuario creado', 'success')  — tipos: success | error | warning | info
 */
const Toast = {
    ICONS: { success: '✅', error: '❌', warning: '⚠️', info: 'ℹ️' },
    DURATION: { success: 4000, info: 4000, warning: 6000, error: 7000 },

    getContainer() {
        let c = document.getElementById('toast-stack');
        if (!c) {
            c = document.createElement('div');
            c.id = 'toast-stack';
            c.className = 'toast-stack';
            c.setAttribute('aria-live', 'polite');
            document.body.appendChild(c);
        }
        return c;
    },

    show(message, type = 'info', duration) {
        if (!this.ICONS[type]) type = 'info';

        const item = document.createElement('div');
        item.className = `toast-item toast-${type}`;
        item.setAttribute('role', type === 'error' ? 'alert' : 'status');

        const icon = document.createElement('span');
        icon.className = 'toast-icon';
        icon.textContent = this.ICONS[type];

        const text = document.createElement('span');
        text.className = 'toast-text';
        text.textContent = String(message ?? '');   // textContent: nunca interpreta HTML

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast-close';
        close.setAttribute('aria-label', 'Cerrar mensaje');
        close.textContent = '✕';

        item.append(icon, text, close);
        this.getContainer().appendChild(item);

        const dismiss = () => {
            if (!item.isConnected) return;
            item.classList.add('toast-leaving');
            setTimeout(() => item.remove(), 250);
        };
        close.addEventListener('click', dismiss);
        setTimeout(dismiss, duration || this.DURATION[type]);
        return item;
    },

    success(msg) { return this.show(msg, 'success'); },
    error(msg)   { return this.show(msg, 'error'); },
    warning(msg) { return this.show(msg, 'warning'); },
    info(msg)    { return this.show(msg, 'info'); }
};

/**
 * Ventana de confirmación propia (reemplaza al confirm() del navegador).
 * Uso:
 *   const ok = await ConfirmDialog.ask({
 *       title: '¿Eliminar usuario?', message: 'No se puede deshacer.',
 *       detail: 'Ana Pérez · ana@correo.ec', confirmText: 'Sí, eliminar', danger: true
 *   });
 */
const ConfirmDialog = {
    ask({ title = '¿Confirmar?', message = '', detail = '', icon = '', confirmText = 'Aceptar',
          cancelText = 'Cancelar', danger = false } = {}) {
        return new Promise((resolve) => {
            const previousFocus = document.activeElement;

            const backdrop = document.createElement('div');
            backdrop.className = 'confirm-backdrop';

            const box = document.createElement('div');
            box.className = 'confirm-box' + (danger ? ' confirm-danger' : '');
            box.setAttribute('role', 'alertdialog');
            box.setAttribute('aria-modal', 'true');
            box.setAttribute('aria-labelledby', 'confirm-title');
            box.setAttribute('aria-describedby', 'confirm-message');

            const iconEl = document.createElement('div');
            iconEl.className = 'confirm-icon';
            iconEl.textContent = icon || (danger ? '🗑️' : '❓');

            const titleEl = document.createElement('h2');
            titleEl.id = 'confirm-title';
            titleEl.textContent = title;

            box.append(iconEl, titleEl);

            if (detail) {
                const detailEl = document.createElement('div');
                detailEl.className = 'confirm-detail';
                detailEl.textContent = detail;
                box.appendChild(detailEl);
            }

            const msgEl = document.createElement('p');
            msgEl.id = 'confirm-message';
            msgEl.textContent = message;

            const actions = document.createElement('div');
            actions.className = 'confirm-actions';

            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'confirm-btn confirm-cancel';
            cancelBtn.textContent = cancelText;

            const okBtn = document.createElement('button');
            okBtn.type = 'button';
            okBtn.className = 'confirm-btn confirm-ok';
            okBtn.textContent = confirmText;

            actions.append(cancelBtn, okBtn);
            box.append(msgEl, actions);
            backdrop.appendChild(box);
            // Si hay un modal de Bootstrap abierto, la ventana va dentro de él:
            // así su "trampa de foco" no le quita el teclado a los botones
            (document.querySelector('.modal.show') || document.body).appendChild(backdrop);

            const finish = (answer) => {
                document.removeEventListener('keydown', onKey, true);
                backdrop.classList.add('confirm-leaving');
                setTimeout(() => backdrop.remove(), 150);
                if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
                resolve(answer);
            };

            const onKey = (e) => {
                if (e.key === 'Escape') {
                    e.preventDefault();
                    e.stopPropagation();
                    finish(false);
                } else if (e.key === 'Tab') {
                    // El foco no sale de la ventana
                    e.preventDefault();
                    (document.activeElement === cancelBtn ? okBtn : cancelBtn).focus();
                }
            };

            document.addEventListener('keydown', onKey, true);
            cancelBtn.addEventListener('click', () => finish(false));
            okBtn.addEventListener('click', () => finish(true));
            backdrop.addEventListener('mousedown', (e) => { if (e.target === backdrop) finish(false); });

            // En acciones destructivas el foco empieza en "Cancelar": un Enter accidental no borra nada
            (danger ? cancelBtn : okBtn).focus();
        });
    }
};

// Exportación global y modular
if (typeof window !== 'undefined') {
    window.Toast = Toast;
    window.ConfirmDialog = ConfirmDialog;
    window.showFloatingToast = showFloatingToast;
    window.closeFloatingToast = closeFloatingToast;
}
