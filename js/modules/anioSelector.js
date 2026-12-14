/**
 * Lengua y Literatura 9no EGB - Selector de año lectivo
 * Llena un <select> con los años lectivos (el activo primero) para consultar
 * los años archivados. Se oculta si solo existe un año.
 *
 *   await AnioSelector.mount(document.getElementById('anio-select'), {
 *       initialId: 3,                  // opcional (por defecto, el activo)
 *       onChange: (anio) => {...}      // anio = {id, nombre, estado, ...}
 *   });
 */
const AnioSelector = {
    anios: [],

    async mount(select, { initialId = null, onChange = null } = {}) {
        if (!select) return null;
        try {
            const res = await fetch('/api/anios/list.php', { credentials: 'include' });
            const data = await res.json();
            this.anios = data.success ? (data.anios || []) : [];
        } catch (err) {
            this.anios = [];
        }

        const wrapper = select.closest('[data-anio-wrapper]') || select;
        if (this.anios.length < 2) {
            wrapper.hidden = true;
        } else {
            wrapper.hidden = false;
            select.innerHTML = this.anios.map(a =>
                `<option value="${a.id}">${this.escape(a.nombre)}${a.estado === 'activo' ? ' (en curso)' : ' (archivado)'}</option>`
            ).join('');
        }

        const activo = this.anios.find(a => a.estado === 'activo') || this.anios[0] || null;
        const inicial = this.anios.find(a => a.id === Number(initialId)) || activo;
        if (inicial && this.anios.length >= 2) select.value = inicial.id;

        if (onChange) {
            select.addEventListener('change', () => {
                const a = this.anios.find(x => x.id === Number(select.value));
                if (a) onChange(a);
            });
        }
        return inicial;
    },

    /** Parámetro de consulta para la API ('' si es el año activo). */
    query(anio, prefix = '?') {
        return anio && anio.estado !== 'activo' ? `${prefix}anio_lectivo_id=${anio.id}` : '';
    },

    escape(text) {
        return String(text ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    }
};

window.AnioSelector = AnioSelector;
