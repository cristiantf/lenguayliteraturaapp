/**
 * Lengua y Literatura 9no EGB - Gestión de Paralelos (Admin)
 * Crear, renombrar y eliminar paralelos; asignar estudiantes y docentes.
 */

const ParalelosManager = {
    API: '/api/paralelos',
    paralelos: [],
    users: [],
    sinParalelo: 0,
    assign: null,          // { paraleloId, kind: 'estudiantes' | 'docentes', selected: Set }

    async init() {
        this.bindEvents();
        await this.load();
    },

    bindEvents() {
        document.getElementById('btn-new-paralelo')?.addEventListener('click', () => this.openForm());
        document.getElementById('paralelo-form')?.addEventListener('submit', (e) => this.handleSave(e));
        document.getElementById('assign-search')?.addEventListener('input', () => this.renderAssignList());
        document.getElementById('assign-filter')?.addEventListener('change', () => this.renderAssignList());
        document.getElementById('assign-all')?.addEventListener('click', () => this.toggleVisible(true));
        document.getElementById('assign-none')?.addEventListener('click', () => this.toggleVisible(false));
        document.getElementById('btn-save-assign')?.addEventListener('click', () => this.saveAssign());

        // Delegación: botones de cada tarjeta
        document.getElementById('paralelos-grid')?.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-action]');
            if (!btn) return;
            const id = Number(btn.dataset.id);
            const action = btn.dataset.action;
            if (action === 'edit') this.openForm(id);
            if (action === 'delete') this.confirmDelete(id);
            if (action === 'students') this.openAssign(id, 'estudiantes');
            if (action === 'teachers') this.openAssign(id, 'docentes');
            if (action === 'create') this.openForm();
        });
        document.getElementById('paralelo-alert')?.addEventListener('click', (e) => {
            if (e.target.closest('[data-action="show-unassigned"]') && this.paralelos.length) {
                this.openAssign(this.paralelos[0].id, 'estudiantes', 'none');
            }
        });
    },

    async load() {
        try {
            const [pRes, uRes] = await Promise.all([
                fetch(`${this.API}/list.php`, { credentials: 'include' }),
                fetch('/api/users/list.php', { credentials: 'include' })
            ]);
            const pData = await pRes.json();
            const uData = await uRes.json();
            if (!pData.success) throw new Error(pData.error || 'No se pudieron cargar los paralelos');
            this.paralelos = pData.paralelos || [];
            this.anio = pData.anio_lectivo || null;
            this.sinParalelo = pData.estudiantes_sin_paralelo || 0;
            this.users = uData.success ? (uData.users || []) : [];
            this.render();
        } catch (err) {
            console.error('Error cargando paralelos:', err);
            document.getElementById('paralelos-grid').innerHTML =
                `<div class="paralelo-empty">No se pudieron cargar los paralelos. Recarga la página.</div>`;
            Toast.show(err.message || 'Error de conexión', 'error');
        }
    },

    render() {
        const grid = document.getElementById('paralelos-grid');
        const alertBox = document.getElementById('paralelo-alert');
        const subtitle = document.getElementById('paralelos-subtitle');
        const btnNew = document.getElementById('btn-new-paralelo');

        if (!this.anio) {
            if (btnNew) btnNew.hidden = true;
            alertBox.hidden = true;
            grid.innerHTML = `
                <div class="paralelo-empty">
                    <div style="font-size:2.5rem;">🗓️</div>
                    <h3>No hay un año lectivo activo</h3>
                    <p>Los paralelos pertenecen a un año lectivo. Inicia uno primero.</p>
                    <a class="btn btn-primary" href="anios.html">Ir a Años lectivos</a>
                </div>`;
            return;
        }
        if (btnNew) btnNew.hidden = false;
        if (subtitle) {
            subtitle.innerHTML = `Año lectivo <strong>${this.escape(this.anio.nombre)}</strong> · define qué estudiantes y docentes pertenecen a cada paralelo. <a href="anios.html">Ver años lectivos</a>`;
        }

        if (this.sinParalelo > 0 && this.paralelos.length) {
            alertBox.hidden = false;
            alertBox.innerHTML = `
                <span>⚠️ <strong>${this.sinParalelo} estudiante(s) sin paralelo.</strong>
                No ven ninguna actividad hasta que los asignes.</span>
                <button type="button" class="btn btn-sm btn-warning" data-action="show-unassigned">Asignarlos</button>`;
        } else {
            alertBox.hidden = true;
        }

        if (!this.paralelos.length) {
            grid.innerHTML = `
                <div class="paralelo-empty">
                    <div style="font-size:2.5rem;">🏫</div>
                    <h3>Aún no hay paralelos</h3>
                    <p>Crea el primero (por ejemplo, <strong>9no A</strong>) y luego asígnale estudiantes y docentes.</p>
                    <button class="btn btn-primary" data-action="create">➕ Crear paralelo</button>
                </div>`;
            return;
        }

        grid.innerHTML = this.paralelos.map(p => {
            const docentes = p.docentes.length
                ? p.docentes.map(d => `<span class="paralelo-chip">👩‍🏫 ${this.escape(d.nombre)}</span>`).join('')
                : `<span class="paralelo-chip paralelo-chip-warn">Sin docente asignado</span>`;
            return `
                <article class="paralelo-card">
                    <header class="paralelo-card-head">
                        <div>
                            <h3>${this.escape(p.nombre)}</h3>
                            ${p.descripcion ? `<p>${this.escape(p.descripcion)}</p>` : ''}
                        </div>
                        <div class="paralelo-card-tools">
                            <button class="btn btn-sm btn-outline-secondary" data-action="edit" data-id="${p.id}" title="Renombrar" aria-label="Renombrar ${this.escape(p.nombre)}">✏️</button>
                            <button class="btn btn-sm btn-outline-danger" data-action="delete" data-id="${p.id}" title="Eliminar" aria-label="Eliminar ${this.escape(p.nombre)}">🗑️</button>
                        </div>
                    </header>
                    <div class="paralelo-stats">
                        <div><strong>${p.total_estudiantes}</strong><span>estudiantes</span></div>
                        <div><strong>${p.total_actividades}</strong><span>actividades</span></div>
                        <div><strong>${p.docentes.length}</strong><span>docentes</span></div>
                    </div>
                    <div class="paralelo-docentes">${docentes}</div>
                    <footer class="paralelo-card-actions">
                        <button class="btn btn-primary btn-sm" data-action="students" data-id="${p.id}">👨‍🎓 Estudiantes</button>
                        <button class="btn btn-outline-primary btn-sm" data-action="teachers" data-id="${p.id}">👩‍🏫 Docentes</button>
                    </footer>
                </article>`;
        }).join('');
    },

    // ── Crear / renombrar ──────────────────────────────────────────────
    openForm(id = null) {
        const p = id ? this.paralelos.find(x => x.id === id) : null;
        document.getElementById('paralelo-form').reset();
        document.getElementById('paralelo-id').value = p ? p.id : '';
        document.getElementById('paralelo-nombre').value = p ? p.nombre : '';
        document.getElementById('paralelo-descripcion').value = p ? (p.descripcion || '') : '';
        document.getElementById('paraleloModalLabel').textContent = p ? `Editar ${p.nombre}` : 'Nuevo Paralelo';
        const modalEl = document.getElementById('paraleloModal');
        modalEl.addEventListener('shown.bs.modal', () => document.getElementById('paralelo-nombre').focus(), { once: true });
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    },

    async handleSave(e) {
        e.preventDefault();
        const id = document.getElementById('paralelo-id').value;
        const nombre = document.getElementById('paralelo-nombre').value.trim();
        const descripcion = document.getElementById('paralelo-descripcion').value.trim();
        if (!nombre) {
            Toast.show('Escribe el nombre del paralelo.', 'warning');
            return;
        }
        const btn = document.getElementById('btn-save-paralelo');
        btn.disabled = true;
        try {
            const res = await fetch(`${this.API}/save.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ id: id ? Number(id) : undefined, nombre, descripcion })
            });
            const data = await res.json();
            if (!data.success) {
                Toast.show(data.error || 'No se pudo guardar el paralelo.', 'error');
                return;
            }
            bootstrap.Modal.getInstance(document.getElementById('paraleloModal'))?.hide();
            Toast.show(id ? data.message : `${data.message} Ahora asígnale estudiantes y docentes.`, 'success');
            await this.load();
        } catch (err) {
            Toast.show('Error de conexión', 'error');
        } finally {
            btn.disabled = false;
        }
    },

    // ── Eliminar ───────────────────────────────────────────────────────
    async confirmDelete(id) {
        const p = this.paralelos.find(x => x.id === id);
        if (!p) return;
        const parts = [];
        if (p.total_estudiantes) parts.push(`${p.total_estudiantes} estudiante(s) quedarán sin paralelo y dejarán de ver sus actividades.`);
        if (p.total_actividades) parts.push(`${p.total_actividades} actividad(es) dejarán de estar asignadas a este paralelo.`);
        parts.push('No se borran usuarios, actividades, entregas ni calificaciones.');

        const ok = await ConfirmDialog.ask({
            title: '¿Eliminar este paralelo?',
            detail: p.nombre,
            message: parts.join(' '),
            confirmText: 'Sí, eliminar',
            danger: true
        });
        if (!ok) return;

        try {
            const res = await fetch(`${this.API}/delete.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ id })
            });
            const data = await res.json();
            Toast.show(data.success ? data.message : (data.error || 'No se pudo eliminar.'),
                data.success ? (data.actividades_sin_paralelo ? 'warning' : 'success') : 'error');
            if (data.success) await this.load();
        } catch (err) {
            Toast.show('Error de conexión', 'error');
        }
    },

    // ── Asignar estudiantes / docentes ─────────────────────────────────
    openAssign(paraleloId, kind, initialFilter = 'all') {
        const p = this.paralelos.find(x => x.id === paraleloId);
        if (!p) return;

        const rol = kind === 'estudiantes' ? 'estudiante' : 'docente';
        const members = this.users.filter(u => u.rol === rol && (
            kind === 'estudiantes' ? u.paralelo_id === paraleloId : (u.docente_paralelos || []).includes(paraleloId)
        ));
        this.assign = { paraleloId, kind, rol, selected: new Set(members.map(u => u.id)) };

        document.getElementById('assignModalLabel').textContent =
            kind === 'estudiantes' ? `Estudiantes de ${p.nombre}` : `Docentes de ${p.nombre}`;
        document.getElementById('assign-help').textContent = kind === 'estudiantes'
            ? 'Cada estudiante pertenece a un solo paralelo: si marcas a alguien de otro paralelo, se cambiará a este.'
            : 'Un docente puede estar en varios paralelos; aquí solo cambias su relación con este.';

        const filter = document.getElementById('assign-filter');
        if (kind === 'estudiantes') {
            filter.hidden = false;
            filter.innerHTML = `
                <option value="all">Todos los estudiantes</option>
                <option value="none">Sin paralelo</option>
                <option value="this">De ${this.escape(p.nombre)}</option>
                ${this.paralelos.filter(x => x.id !== paraleloId).map(x => `<option value="${x.id}">De ${this.escape(x.nombre)}</option>`).join('')}`;
            filter.value = initialFilter;
        } else {
            filter.hidden = true;
            filter.innerHTML = '<option value="all">Todos</option>';
        }
        document.getElementById('assign-search').value = '';
        this.renderAssignList();

        const modalEl = document.getElementById('assignModal');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    },

    visibleAssignUsers() {
        const { paraleloId, rol } = this.assign;
        const q = document.getElementById('assign-search').value.trim().toLowerCase();
        const f = document.getElementById('assign-filter').value;
        return this.users
            .filter(u => u.rol === rol)
            .filter(u => !q || `${u.nombre} ${u.apellido} ${u.email}`.toLowerCase().includes(q))
            .filter(u => {
                if (rol !== 'estudiante' || f === 'all') return true;
                if (f === 'none') return !u.paralelo_id;
                if (f === 'this') return u.paralelo_id === paraleloId;
                return u.paralelo_id === Number(f);
            })
            .sort((a, b) => `${a.apellido} ${a.nombre}`.localeCompare(`${b.apellido} ${b.nombre}`, 'es'));
    },

    renderAssignList() {
        const list = document.getElementById('assign-list');
        const { paraleloId, rol, selected } = this.assign;
        const items = this.visibleAssignUsers();

        if (!items.length) {
            list.innerHTML = `<div class="assign-empty">${this.users.some(u => u.rol === rol)
                ? 'Nadie coincide con la búsqueda.'
                : `No hay ${rol === 'estudiante' ? 'estudiantes' : 'docentes'} registrados. Créalos en "Gestionar Usuarios".`}</div>`;
        } else {
            list.innerHTML = items.map(u => {
                let tag = '';
                if (rol === 'estudiante') {
                    if (!u.paralelo_id) tag = '<span class="assign-tag assign-tag-none">Sin paralelo</span>';
                    else if (u.paralelo_id !== paraleloId) tag = `<span class="assign-tag">En ${this.escape(u.paralelo_nombre || '')}</span>`;
                } else {
                    const others = (u.docente_paralelos || []).filter(id => id !== paraleloId)
                        .map(id => this.paralelos.find(p => p.id === id)?.nombre).filter(Boolean);
                    if (others.length) tag = `<span class="assign-tag">También en ${this.escape(others.join(', '))}</span>`;
                }
                return `
                    <label class="assign-item${u.activo ? '' : ' assign-inactive'}">
                        <input type="checkbox" value="${u.id}" ${selected.has(u.id) ? 'checked' : ''}>
                        <span class="assign-name">
                            <strong>${this.escape(u.apellido)} ${this.escape(u.nombre)}</strong>
                            <small>${this.escape(u.email)}${u.activo ? '' : ' · inactivo'}</small>
                        </span>
                        ${tag}
                    </label>`;
            }).join('');
            list.querySelectorAll('input[type="checkbox"]').forEach(cb => {
                cb.addEventListener('change', () => {
                    const id = Number(cb.value);
                    cb.checked ? selected.add(id) : selected.delete(id);
                    this.updateCounter();
                });
            });
        }
        this.updateCounter();
    },

    toggleVisible(check) {
        this.visibleAssignUsers().forEach(u => check ? this.assign.selected.add(u.id) : this.assign.selected.delete(u.id));
        this.renderAssignList();
    },

    updateCounter() {
        const n = this.assign.selected.size;
        const word = this.assign.rol === 'estudiante' ? 'estudiante' : 'docente';
        document.getElementById('assign-counter').textContent = `${n} ${word}${n === 1 ? '' : 's'} seleccionado${n === 1 ? '' : 's'}`;
    },

    async saveAssign() {
        const { paraleloId, kind, rol, selected } = this.assign;
        const p = this.paralelos.find(x => x.id === paraleloId);

        // Avisar si se mueven estudiantes desde otro paralelo
        if (rol === 'estudiante') {
            const moved = this.users.filter(u => selected.has(u.id) && u.paralelo_id && u.paralelo_id !== paraleloId);
            if (moved.length) {
                const ok = await ConfirmDialog.ask({
                    icon: '🔀',
                    title: `¿Cambiar ${moved.length} estudiante(s) de paralelo?`,
                    detail: moved.slice(0, 3).map(u => `${u.nombre} ${u.apellido}`).join(', ') + (moved.length > 3 ? '…' : ''),
                    message: `Dejarán su paralelo actual y pasarán a ${p.nombre}. Sus entregas y notas se conservan.`,
                    confirmText: 'Sí, cambiar'
                });
                if (!ok) return;
            }
        }

        const btn = document.getElementById('btn-save-assign');
        btn.disabled = true;
        btn.textContent = 'Guardando...';
        try {
            const res = await fetch(`${this.API}/assign.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ paralelo_id: paraleloId, [kind]: [...selected] })
            });
            const data = await res.json();
            if (!data.success) {
                Toast.show(data.error || 'No se pudo guardar la asignación.', 'error');
                return;
            }
            bootstrap.Modal.getInstance(document.getElementById('assignModal'))?.hide();
            Toast.show(data.message, 'success');
            await this.load();
        } catch (err) {
            Toast.show('Error de conexión', 'error');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Guardar asignación';
        }
    },

    escape(text) {
        if (text === null || text === undefined) return '';
        return String(text).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    }
};

window.ParalelosManager = ParalelosManager;
