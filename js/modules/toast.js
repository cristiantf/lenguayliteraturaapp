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

// Exportación global y modular
if (typeof window !== 'undefined') {
    window.Toast = Toast;
    window.showFloatingToast = showFloatingToast;
    window.closeFloatingToast = closeFloatingToast;
}
