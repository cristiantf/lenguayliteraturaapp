/**
 * Lengua y Literatura 9no EGB - Años lectivos (Admin)
 * Ver el año activo y los archivados, corregir sus datos e iniciar un año nuevo
 * (que archiva el actual en solo lectura).
 */

const AniosManager = {
    API: '/api/anios',
    anios: [],
    activo: null,
    fechasTocadas: false,

    REGIMENES: { sierra: 'Sierra-Amazonía', costa: 'Costa-Galápagos' },

    async init() {
        this.bindEvents();
        await this.load();
    },

    bindEvents() {
        document.getElementById('btn-nuevo-anio')?.addEventListener('click', () => this.openNuevo());
        document.getElementById('anio-edit-form')?.addEventListener('submit', (e) => this.saveEdit(e));
        document.getElementById('anio-nuevo-form')?.addEventListener('submit', (e) => this.crearAnio(e));
        document.getElementById('btn-add-paralelo')?.addEventListener('click', () => this.addParaleloRow('', '', true));
        document.getElementById('nuevo-nombre')?.addEventListener('input', () => {
            if (!this.fechasTocadas) this.sugerirFechas();
        });
        document.getElementById('nuevo-regimen')?.addEventListener('change', () => {
            if (!this.fechasTocadas) this.sugerirFechas();
        });
        ['nuevo-inicio', 'nuevo-fin'].forEach(id =>
            document.getElementById(id)?.addEventListener('input', () => { this.fechasTocadas = true; }));
        ['opt-docentes', 'opt-actividades', 'opt-desactivar'].forEach(id =>
            document.getElementById(id)?.addEventListener('change', () => this.renderAviso()));

        document.getElementById('nuevo-paralelos')?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-action="remove-row"]');
            if (btn) {
                btn.closest('.nuevo-paralelo-row').remove();
                this.renderAviso();
            }
        });

        document.querySelector('.dashboard-main')?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-action="edit-anio"]');
            if (btn) this.openEdit(Number(btn.dataset.id));
        });
    },

    async load() {
        try {
            const res = await fetch(`${this.API}/list.php`, { credentials: 'include' });
            const data = await res.json();
            if (!data.success) throw new Error(data.error || 'No se pudieron cargar los años lectivos');
            this.anios = data.anios || [];
            this.activo = this.anios.find(a => a.estado === 'activo') || null;
            this.render();
        } catch (err) {
            console.error(err);
            document.getElementById('anio-activo').innerHTML =
                '<div class="paralelo-empty">No se pudieron cargar los años lectivos. Recarga la página.</div>';
            Toast.show(err.message || 'Error de conexión', 'error');
        }
    },

    // ── Render ─────────────────────────────────────────────────────────
    render() {
        const box = document.getElementById('anio-activo');
        const a = this.activo;

        if (!a) {
            box.innerHTML = `
                <div class="paralelo-empty">
                    <div style="font-size:2.5rem;">🗓️</div>
                    <h3>No hay un año lectivo activo</h3>
                    <p>Los docentes no pueden crear actividades hasta que inicies uno.</p>
                    <button class="btn btn-primary" onclick="AniosManager.openNuevo()">➕ Iniciar año lectivo</button>
                </div>`;
        } else {
            const t = a.totales || {};
            const avance = this.avance(a);
            box.innerHTML = `
                <article class="anio-card anio-card-activo">
                    <header class="anio-card-head">
                        <div>
                            <span class="anio-estado anio-estado-activo">● En curso</span>
                            <h2>${this.escape(a.nombre)}</h2>
                            <p>${this.REGIMENES[a.regimen] || a.regimen} · ${this.fecha(a.fecha_inicio)} al ${this.fecha(a.fecha_fin)}</p>
                        </div>
                        <div class="anio-card-tools">
                            <button class="btn btn-sm btn-outline-secondary" data-action="edit-anio" data-id="${a.id}">✏️ Editar datos</button>
                            <a class="btn btn-sm btn-outline-primary" href="paralelos.html">🏫 Paralelos</a>
                        </div>
                    </header>
                    <div class="anio-progress" role="progressbar" aria-label="Avance del año lectivo" aria-valuenow="${avance}" aria-valuemin="0" aria-valuemax="100">
                        <div style="width:${avance}%"></div>
                    </div>
                    <small class="anio-progress-text">${this.textoAvance(a, avance)}</small>
                    ${this.statsHtml(t)}
                    ${(a.paralelos || []).length ? `<div class="paralelo-docentes">${a.paralelos.map(p => `<span class="paralelo-chip">🏫 ${this.escape(p.nombre)}</span>`).join('')}</div>` : ''}
                </article>`;
        }

        const archivados = this.anios.filter(x => x.estado !== 'activo');
        const list = document.getElementById('anios-archivados');
        list.innerHTML = archivados.length
            ? archivados.map(x => `
                <article class="anio-card">
                    <header class="anio-card-head">
                        <div>
                            <span class="anio-estado">📦 Archivado${x.archivado_en ? ' el ' + this.fecha(x.archivado_en) : ''}</span>
                            <h3>${this.escape(x.nombre)}</h3>
                            <p>${this.REGIMENES[x.regimen] || x.regimen} · ${this.fecha(x.fecha_inicio)} al ${this.fecha(x.fecha_fin)}</p>
                        </div>
                        <div class="anio-card-tools">
                            <a class="btn btn-sm btn-outline-primary" href="actividades.html?anio=${x.id}">📋 Ver actividades</a>
                            <button class="btn btn-sm btn-outline-secondary" data-action="edit-anio" data-id="${x.id}" aria-label="Editar ${this.escape(x.nombre)}">✏️</button>
                        </div>
                    </header>
                    ${this.statsHtml(x.totales || {})}
                    ${(x.paralelos || []).length ? `<div class="paralelo-docentes">${x.paralelos.map(p => `<span class="paralelo-chip">${this.escape(p.nombre)}</span>`).join('')}</div>` : ''}
                </article>`).join('')
            : '<div class="assign-empty">Todavía no hay años archivados. Cuando inicies un año nuevo, el actual aparecerá aquí con sus notas y actividades para consulta.</div>';
    },

    statsHtml(t) {
        const items = [
            ['paralelos', 'paralelos'], ['estudiantes', 'estudiantes'], ['docentes', 'docentes'],
            ['actividades', 'actividades'], ['entregas', 'entregas'], ['calificadas', 'calificadas']
        ];
        return `<div class="paralelo-stats anio-stats">${items.map(([k, label]) =>
            `<div><strong>${t[k] ?? 0}</strong><span>${label}</span></div>`).join('')}</div>`;
    },

    avance(a) {
        const ini = new Date(a.fecha_inicio + 'T00:00:00').getTime();
        const fin = new Date(a.fecha_fin + 'T23:59:59').getTime();
        const now = Date.now();
        if (now <= ini) return 0;
        if (now >= fin) return 100;
        return Math.round((now - ini) / (fin - ini) * 100);
    },

    textoAvance(a, avance) {
        const hoy = new Date();
        const ini = new Date(a.fecha_inicio + 'T00:00:00');
        const fin = new Date(a.fecha_fin + 'T23:59:59');
        if (hoy < ini) return `Empieza el ${this.fecha(a.fecha_inicio)}.`;
        if (hoy > fin) return 'El año ya terminó: cuando cierres las notas, inicia el año nuevo para archivarlo.';
        const dias = Math.ceil((fin - hoy) / 86400000);
        return `${avance}% del año transcurrido · faltan ${dias} días.`;
    },

    // ── Editar datos ───────────────────────────────────────────────────
    openEdit(id) {
        const a = this.anios.find(x => x.id === id);
        if (!a) return;
        document.getElementById('edit-id').value = a.id;
        document.getElementById('edit-nombre').value = a.nombre;
        document.getElementById('edit-regimen').value = a.regimen;
        document.getElementById('edit-inicio').value = a.fecha_inicio;
        document.getElementById('edit-fin').value = a.fecha_fin;
        document.getElementById('anioEditLabel').textContent = `Editar ${a.nombre}`;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('anioEditModal')).show();
    },

    async saveEdit(e) {
        e.preventDefault();
        const btn = document.getElementById('btn-save-edit');
        btn.disabled = true;
        try {
            const data = await this.post('save.php', {
                id: Number(document.getElementById('edit-id').value),
                nombre: document.getElementById('edit-nombre').value.trim(),
                regimen: document.getElementById('edit-regimen').value,
                fecha_inicio: document.getElementById('edit-inicio').value,
                fecha_fin: document.getElementById('edit-fin').value
            });
            if (!data.success) return Toast.show(data.error || 'No se pudo guardar.', 'error');
            bootstrap.Modal.getInstance(document.getElementById('anioEditModal'))?.hide();
            Toast.show(data.message, 'success');
            await this.load();
        } finally {
            btn.disabled = false;
        }
    },

    // ── Año nuevo ──────────────────────────────────────────────────────
    openNuevo() {
        const a = this.activo;
        const form = document.getElementById('anio-nuevo-form');
        form.reset();
        this.fechasTocadas = false;

        // Nombre sugerido: el año siguiente al actual ("2026-2027" -> "2027-2028")
        let sugerido = '';
        const m = a && a.nombre.match(/^(\d{4})\s*-\s*(\d{4})$/);
        if (m) sugerido = `${Number(m[1]) + 1}-${Number(m[2]) + 1}`;
        else {
            const y = new Date().getFullYear();
            sugerido = `${y}-${y + 1}`;
        }
        document.getElementById('nuevo-nombre').value = sugerido;
        document.getElementById('nuevo-regimen').value = a ? a.regimen : 'sierra';
        this.sugerirFechas();

        document.getElementById('nuevo-subtitulo').textContent = a
            ? `El año ${a.nombre} se archivará: quedará solo para consulta.`
            : 'Primer año lectivo de la plataforma.';

        const box = document.getElementById('nuevo-paralelos');
        box.innerHTML = '';
        const previos = a && a.paralelos && a.paralelos.length ? a.paralelos : [{ nombre: '9no A', descripcion: '' }];
        previos.forEach(p => this.addParaleloRow(p.nombre, p.descripcion || ''));

        ['opt-docentes', 'opt-actividades', 'opt-desactivar'].forEach(id => {
            document.getElementById(id).closest('.anio-option').hidden = !a;
        });
        this.renderAviso();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('anioNuevoModal')).show();
    },

    sugerirFechas() {
        const nombre = document.getElementById('nuevo-nombre').value;
        const m = nombre.match(/^(\d{4})/);
        const y = m ? Number(m[1]) : new Date().getFullYear();
        const regimen = document.getElementById('nuevo-regimen').value;
        let inicio, fin;
        if (regimen === 'costa') {
            // Primer lunes de mayo hasta fines de febrero del año siguiente
            const d = new Date(y, 4, 1);
            while (d.getDay() !== 1) d.setDate(d.getDate() + 1);
            inicio = this.iso(d);
            fin = this.iso(new Date(y + 1, 2, 0));      // último día de febrero
        } else {
            // Primer día hábil de septiembre hasta el 30 de junio
            const d = new Date(y, 8, 1);
            while (d.getDay() === 0 || d.getDay() === 6) d.setDate(d.getDate() + 1);
            inicio = this.iso(d);
            fin = `${y + 1}-06-30`;
        }
        document.getElementById('nuevo-inicio').value = inicio;
        document.getElementById('nuevo-fin').value = fin;
    },

    addParaleloRow(nombre = '', descripcion = '', focus = false) {
        const box = document.getElementById('nuevo-paralelos');
        const n = box.children.length + 1;
        const row = document.createElement('div');
        row.className = 'nuevo-paralelo-row';
        row.innerHTML = `
            <input type="text" class="form-control anio-input" maxlength="50" placeholder="Nombre (ej. 9no ${String.fromCharCode(64 + Math.min(n, 26))})" aria-label="Nombre del paralelo ${n}" value="${this.escape(nombre)}" data-field="nombre">
            <input type="text" class="form-control anio-input" maxlength="255" placeholder="Descripción (opcional)" aria-label="Descripción del paralelo ${n}" value="${this.escape(descripcion)}" data-field="descripcion">
            <button type="button" class="btn btn-sm btn-outline-danger" data-action="remove-row" aria-label="Quitar paralelo">✕</button>`;
        box.appendChild(row);
        row.querySelector('[data-field="nombre"]').addEventListener('input', () => this.renderAviso());
        if (focus) row.querySelector('input').focus();
        this.renderAviso();
    },

    paralelosDelForm() {
        return [...document.querySelectorAll('#nuevo-paralelos .nuevo-paralelo-row')].map(r => ({
            nombre: r.querySelector('[data-field="nombre"]').value.trim(),
            descripcion: r.querySelector('[data-field="descripcion"]').value.trim()
        })).filter(p => p.nombre);
    },

    renderAviso() {
        const box = document.getElementById('nuevo-aviso');
        const a = this.activo;
        if (!box) return;
        if (!a) { box.innerHTML = ''; return; }
        const t = a.totales || {};
        const nuevos = this.paralelosDelForm().map(p => p.nombre.toLowerCase());
        const sinPareja = (a.paralelos || []).filter(p => !nuevos.includes(p.nombre.toLowerCase())).map(p => p.nombre);
        const items = [
            `<strong>${this.escape(a.nombre)}</strong> se archiva con sus ${t.actividades || 0} actividades, ${t.entregas || 0} entregas y notas: se podrán consultar, pero no modificar.`,
            `Los ${t.estudiantes || 0} estudiantes quedan <strong>sin paralelo</strong>; luego los asignas en <em>Paralelos</em> (y creas las cuentas de los nuevos en <em>Usuarios</em>).`
        ];
        if (document.getElementById('opt-desactivar').checked) {
            items.push(`Sus cuentas se <strong>desactivan</strong>; puedes reactivar a quien repita el año.`);
        }
        if (sinPareja.length && (document.getElementById('opt-docentes').checked || document.getElementById('opt-actividades').checked)) {
            items.push(sinPareja.length === 1
                ? `${this.escape(sinPareja[0])} no tiene un paralelo con el mismo nombre en el año nuevo: sus docentes y actividades no pasarán a ningún paralelo.`
                : `${this.escape(sinPareja.join(', '))} no tienen un paralelo con el mismo nombre en el año nuevo: sus docentes y actividades no pasarán a ningún paralelo.`);
        }
        box.innerHTML = `<strong>Qué va a pasar</strong><ul>${items.map(i => `<li>${i}</li>`).join('')}</ul>`;
    },

    async crearAnio(e) {
        e.preventDefault();
        const payload = {
            nombre: document.getElementById('nuevo-nombre').value.trim(),
            regimen: document.getElementById('nuevo-regimen').value,
            fecha_inicio: document.getElementById('nuevo-inicio').value,
            fecha_fin: document.getElementById('nuevo-fin').value,
            paralelos: this.paralelosDelForm(),
            mantener_docentes: document.getElementById('opt-docentes').checked,
            copiar_actividades: document.getElementById('opt-actividades').checked,
            desactivar_estudiantes: document.getElementById('opt-desactivar').checked
        };
        if (!payload.paralelos.length) {
            Toast.show('Agrega al menos un paralelo para el año nuevo.', 'warning');
            return;
        }

        if (this.activo) {
            const ok = await ConfirmDialog.ask({
                icon: '🗓️',
                title: `¿Archivar ${this.activo.nombre} e iniciar ${payload.nombre}?`,
                detail: `Paralelos nuevos: ${payload.paralelos.map(p => p.nombre).join(', ')}`,
                message: 'El año actual quedará en solo lectura y los estudiantes sin paralelo. Esta acción no se puede deshacer desde el panel.',
                confirmText: 'Sí, iniciar año nuevo'
            });
            if (!ok) return;
        }

        const btn = document.getElementById('btn-crear-anio');
        btn.disabled = true;
        btn.textContent = 'Creando...';
        try {
            const data = await this.post('nuevo.php', payload);
            if (!data.success) return Toast.show(data.error || 'No se pudo crear el año lectivo.', 'error');
            bootstrap.Modal.getInstance(document.getElementById('anioNuevoModal'))?.hide();
            Toast.show(data.message, 'success');
            if (data.resumen && data.resumen.actividades_sin_paralelo) {
                Toast.show(`${data.resumen.actividades_sin_paralelo} actividad(es) copiada(s) no tienen paralelo: el docente debe asignarlo al editarlas.`, 'warning');
            }
            await this.load();
        } catch (err) {
            Toast.show('Error de conexión', 'error');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Iniciar año lectivo';
        }
    },

    // ── Utilidades ─────────────────────────────────────────────────────
    async post(file, body) {
        const res = await fetch(`${this.API}/${file}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify(body)
        });
        return res.json();
    },

    iso(d) {
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    },

    fecha(s) {
        if (!s) return '';
        const d = new Date(String(s).slice(0, 10) + 'T00:00:00');
        return d.toLocaleDateString('es-EC', { day: 'numeric', month: 'short', year: 'numeric' });
    },

    escape(text) {
        if (text === null || text === undefined) return '';
        return String(text).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    }
};

window.AniosManager = AniosManager;
