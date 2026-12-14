/**
 * Lengua y Literatura 9no EGB - Módulo de Autenticación
 * Unidad Educativa Fiscomisional San Lorenzo
 * 
 * Maneja login, logout, verificación de sesión y redirección por rol.
 */

const Auth = {
    API_BASE: '/api/auth',

    /**
     * Inicia sesión con email y contraseña.
     */
    async login(email, password) {
        try {
            const res = await fetch(`${this.API_BASE}/login.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ email, password })
            });
            const data = await res.json();
            
            if (data.success) {
                localStorage.setItem('user', JSON.stringify(data.user));
                return { success: true, user: data.user, redirect: data.redirect };
            } else {
                return { success: false, error: data.error || 'Error de autenticación' };
            }
        } catch (err) {
            console.error('Login error:', err);
            return { success: false, error: 'Error de conexión con el servidor.' };
        }
    },

    /**
     * Cierra la sesión actual.
     */
    async logout() {
        try {
            await fetch(`${this.API_BASE}/logout.php`, {
                method: 'POST',
                credentials: 'include'
            });
        } catch (err) {
            console.error('Logout error:', err);
        }
        
        localStorage.removeItem('user');
        window.location.href = '/login.html?motivo=salida';
    },

    /**
     * Verifica si hay sesión activa. Usado en dashboards protegidos.
     */
    async check() {
        try {
            const res = await fetch(`${this.API_BASE}/check.php`, {
                method: 'GET',
                credentials: 'include'
            });
            const data = await res.json();
            
            if (data.success && data.authenticated) {
                localStorage.setItem('user', JSON.stringify(data.user));
                this.lastReason = null;
                return data.user;
            } else {
                localStorage.removeItem('user');
                this.lastReason = data.reason || 'none';
                return null;
            }
        } catch (err) {
            console.error('Auth check error:', err);
            return null;
        }
    },

    /**
     * Lleva al login recordando la página actual para volver a ella después.
     * @param {string} reason - 'expired' | 'revoked' | 'none'
     */
    redirectToLogin(reason) {
        if (this._redirecting) return;
        this._redirecting = true;
        localStorage.removeItem('user');

        const params = new URLSearchParams();
        if (reason === 'expired' || reason === 'revoked') params.set('motivo', reason);
        const here = window.location.pathname + window.location.search;
        if (here.startsWith('/dashboard/')) params.set('next', here);

        const qs = params.toString();
        window.location.href = '/login.html' + (qs ? '?' + qs : '');
    },

    /**
     * Destino tras iniciar sesión: la página pedida en ?next= solo si es un panel
     * del propio rol del usuario; en cualquier otro caso, el panel por defecto.
     */
    resolveRedirect(user, fallback) {
        const next = new URLSearchParams(window.location.search).get('next') || '';
        const base = `/dashboard/${user.rol}/`;
        const safe = next.startsWith(base) && !next.includes('//') && !next.includes('\\') && !next.includes('..');
        return safe ? next : (fallback || base);
    },

    /**
     * Cambia la contraseña del usuario con sesión iniciada.
     */
    async changePassword(currentPassword, newPassword) {
        try {
            const res = await fetch(`${this.API_BASE}/change_password.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ current_password: currentPassword, new_password: newPassword })
            });
            const data = await res.json();
            return data.success
                ? { success: true, message: data.message }
                : { success: false, error: data.error || 'No se pudo cambiar la contraseña.' };
        } catch (err) {
            console.error('Change password error:', err);
            return { success: false, error: 'Error de conexión con el servidor.' };
        }
    },

    /**
     * Obtiene el usuario actual desde localStorage.
     */
    getUser() {
        const raw = localStorage.getItem('user');
        return raw ? JSON.parse(raw) : null;
    },

    /**
     * Protege una página de dashboard. Si no hay sesión, redirige a login.
     * @param {string|string[]} allowedRoles - Roles permitidos
     */
    async guard(allowedRoles) {
        const user = await this.check();
        
        if (!user) {
            this.redirectToLogin(this.lastReason);
            return null;
        }
        
        if (typeof allowedRoles === 'string') allowedRoles = [allowedRoles];
        
        if (!allowedRoles.includes(user.rol)) {
            window.location.href = `/dashboard/${user.rol}/`;
            return null;
        }

        const roleEl = document.getElementById('user-display-role');
        if (roleEl) roleEl.textContent = this.roleLabel(user);

        return user;
    },

    /**
     * Rol legible con su(s) paralelo(s): "Estudiante · 9no A", "Docente · 9no A, 9no B".
     */
    roleLabel(user) {
        const roleNames = { admin: 'Administrador', docente: 'Docente', estudiante: 'Estudiante' };
        let text = roleNames[user.rol] || user.rol;
        if (user.rol === 'estudiante' && user.paralelo) text += ` · ${user.paralelo.nombre}`;
        if (user.rol === 'docente' && Array.isArray(user.paralelos) && user.paralelos.length) {
            text += ` · ${user.paralelos.map(p => p.nombre).join(', ')}`;
        }
        return text;
    },

    /**
     * Renderiza la info del usuario en el header del dashboard.
     */
    renderUserInfo(user) {
        const nameEl = document.getElementById('user-display-name');
        const roleEl = document.getElementById('user-display-role');
        const avatarEl = document.getElementById('user-avatar-letter');
        
        if (nameEl) nameEl.textContent = `${user.nombre} ${user.apellido}`;
        if (roleEl) roleEl.textContent = this.roleLabel(user);
        if (avatarEl) avatarEl.textContent = user.nombre.charAt(0).toUpperCase();
        
        // Botón de logout
        const logoutBtn = document.getElementById('btn-logout');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.logout();
            });
        }
    },

    /**
     * Alias de guard para compatibilidad
     */
    async requireRole(allowedRoles) {
        return await this.guard(allowedRoles);
    }
};

// Exportación global
if (typeof window !== 'undefined') {
    window.Auth = Auth;

    // Si cualquier llamada a la API responde 401 (sesión expirada, cuenta desactivada,
    // contraseña cambiada...), se lleva al usuario al login en vez de dejar el panel a medias.
    const nativeFetch = window.fetch.bind(window);
    window.fetch = async (...args) => {
        const res = await nativeFetch(...args);
        try {
            const url = typeof args[0] === 'string' ? args[0] : (args[0] && args[0].url) || '';
            const isApi = url.includes('/api/');
            const isAuthCall = /\/api\/auth\/(login|check|logout)\.php/.test(url);
            if (res.status === 401 && isApi && !isAuthCall && window.location.pathname.startsWith('/dashboard/')) {
                let reason = 'none';
                try { reason = (await res.clone().json()).reason || 'none'; } catch (e) { /* cuerpo no JSON */ }
                Auth.redirectToLogin(reason === 'none' ? 'expired' : reason);
            }
        } catch (e) { /* nunca romper la petición original */ }
        return res;
    };
}
