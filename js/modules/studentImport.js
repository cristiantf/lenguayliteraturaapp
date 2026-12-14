/**
 * Lengua y Literatura 9no EGB - Importación masiva de estudiantes (Admin)
 * 1) Descarga de la plantilla .xlsx  2) Lectura del archivo en el navegador (SheetJS)
 * 3) Vista previa validada por el servidor  4) Importación y descarga de credenciales.
 */

const StudentImport = {
    API: '/api/users/import.php',
    filas: [],            // filas leídas del archivo
    resultado: null,      // última respuesta del servidor
    credenciales: [],
    credencialesDescargadas: true,
    filtro: 'all',
    paralelos: [],
    anio: null,

    COLUMNAS: ['Nombres *', 'Apellidos *', 'Correo electrónico *', 'Contraseña (opcional)', 'Paralelo (opcional)'],

    init() {
        document.getElementById('btn-import-students')?.addEventListener('click', () => this.open());
        document.getElementById('btn-download-template')?.addEventListener('click', () => this.downloadTemplate());
        document.getElementById('import-file')?.addEventListener('change', (e) => this.readFile(e.target.files[0]));
        document.getElementById('btn-import-confirm')?.addEventListener('click', () => this.importar());
        document.getElementById('btn-import-back')?.addEventListener('click', () => this.showStep('file'));
        document.getElementById('btn-import-credentials')?.addEventListener('click', () => this.downloadCredenciales());

        document.querySelectorAll('#import-step-preview [data-filter]').forEach(btn => {
            btn.addEventListener('click', () => {
                this.filtro = btn.dataset.filter;
                document.querySelectorAll('#import-step-preview [data-filter]').forEach(b => {
                    b.className = `btn btn-sm ${b === btn ? 'btn-primary' : 'btn-outline-secondary'}`;
                });
                this.renderRows();
            });
        });

        // Arrastrar y soltar
        const drop = document.getElementById('import-drop');
        if (drop) {
            ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.add('is-over'); }));
            ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, (e) => { e.preventDefault(); drop.classList.remove('is-over'); }));
            drop.addEventListener('drop', (e) => { if (e.dataTransfer.files[0]) this.readFile(e.dataTransfer.files[0]); });
        }

        // No cerrar sin descargar las contraseñas generadas: no se vuelven a mostrar
        const modal = document.getElementById('importModal');
        modal?.addEventListener('hide.bs.modal', async (e) => {
            if (this.credencialesDescargadas || this._cerrando) return;
            e.preventDefault();
            const ok = await ConfirmDialog.ask({
                icon: '🔑',
                title: '¿Cerrar sin descargar las credenciales?',
                message: 'Las contraseñas generadas no se vuelven a mostrar. Si cierras, tendrás que asignarlas una por una desde "Editar".',
                confirmText: 'Cerrar de todos modos',
                cancelText: 'Volver',
                danger: true
            });
            if (ok) {
                this._cerrando = true;
                bootstrap.Modal.getInstance(modal).hide();
                this._cerrando = false;
                this.credencialesDescargadas = true;
            }
        });
    },

    async open() {
        if (typeof XLSX === 'undefined') {
            Toast.show('No se pudo cargar el lector de Excel. Revisa tu conexión a internet y recarga la página.', 'error');
            return;
        }
        this.reset();
        try {
            const res = await fetch('/api/paralelos/list.php', { credentials: 'include' });
            const data = await res.json();
            this.paralelos = data.success ? (data.paralelos || []) : [];
            this.anio = data.anio_lectivo || null;
        } catch (err) {
            this.paralelos = [];
        }
        const select = document.getElementById('import-paralelo');
        select.innerHTML = '<option value="">— Dejar sin paralelo —</option>' +
            this.paralelos.map(p => `<option value="${p.id}">${this.escape(p.nombre)}</option>`).join('');
        if (this.paralelos.length === 1) select.value = this.paralelos[0].id;
        document.getElementById('import-anio').textContent = this.anio
            ? `Año lectivo ${this.anio.nombre} · paralelos: ${this.paralelos.map(p => p.nombre).join(', ') || 'ninguno todavía'}`
            : 'No hay un año lectivo activo: los estudiantes quedarán sin paralelo.';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('importModal')).show();
    },

    reset() {
        this.filas = [];
        this.resultado = null;
        this.credenciales = [];
        this.credencialesDescargadas = true;
        this.filtro = 'all';
        document.getElementById('import-file').value = '';
        document.getElementById('import-drop-text').textContent = 'Arrastra el archivo aquí o haz clic para elegirlo';
        this.showStep('file');
    },

    showStep(step) {
        const preview = step !== 'file';
        document.getElementById('import-step-file').hidden = preview;
        document.getElementById('import-step-preview').hidden = !preview;
        document.getElementById('btn-import-back').hidden = step !== 'preview';
        document.getElementById('btn-import-confirm').hidden = step !== 'preview';
        document.getElementById('btn-import-credentials').hidden = !(step === 'done' && this.credenciales.length);
        document.getElementById('btn-import-cancel').textContent = step === 'done' ? 'Cerrar' : 'Cancelar';
        if (step === 'file') document.getElementById('import-file').value = '';
    },

    // ── Plantilla ──────────────────────────────────────────────────────
    downloadTemplate() {
        const wb = XLSX.utils.book_new();

        const ws = XLSX.utils.aoa_to_sheet([this.COLUMNAS]);
        ws['!cols'] = [{ wch: 22 }, { wch: 24 }, { wch: 34 }, { wch: 22 }, { wch: 20 }];
        XLSX.utils.book_append_sheet(wb, ws, 'Estudiantes');

        const ejemploParalelo = this.paralelos[0]?.nombre || '9no A';
        const instrucciones = [
            ['Cómo llenar la plantilla'],
            [''],
            ['1. Escribe un estudiante por fila en la hoja "Estudiantes", desde la fila 2. No cambies los títulos de la fila 1.'],
            ['2. Nombres, Apellidos y Correo electrónico son obligatorios. El correo será su usuario para iniciar sesión.'],
            ['3. Contraseña: opcional (mínimo 6 caracteres). Si la dejas vacía, la plataforma genera una y te la entrega en un archivo al terminar.'],
            ['4. Paralelo: opcional. Debe escribirse igual que en la hoja "Paralelos". Si lo dejas vacío, se usa el que elijas al importar.'],
            ['5. Si un correo ya existe como estudiante, puedes elegir asignarle el paralelo del archivo (útil al iniciar un año nuevo).'],
            ['6. Máximo 500 estudiantes por archivo. Antes de guardar verás una vista previa con los errores de cada fila.'],
            [''],
            ['Ejemplo:'],
            this.COLUMNAS,
            ['Ana Lucía', 'Morales Pérez', 'ana.morales@institucion.edu.ec', '', ejemploParalelo],
            ['Carlos', 'Ramírez López', 'carlos.ramirez@institucion.edu.ec', 'Clave2027', ejemploParalelo],
            [''],
            ['Protección de datos: esta lista contiene datos personales de menores de edad. Guárdala en un lugar seguro y elimínala cuando ya no la necesites.']
        ];
        const wsI = XLSX.utils.aoa_to_sheet(instrucciones);
        wsI['!cols'] = [{ wch: 22 }, { wch: 24 }, { wch: 34 }, { wch: 22 }, { wch: 20 }];
        XLSX.utils.book_append_sheet(wb, wsI, 'Instrucciones');

        const wsP = XLSX.utils.aoa_to_sheet([
            [`Paralelos del año lectivo ${this.anio ? this.anio.nombre : ''}`.trim()],
            ...(this.paralelos.length ? this.paralelos.map(p => [p.nombre]) : [['(Aún no hay paralelos: créalos en la sección Paralelos)']])
        ]);
        wsP['!cols'] = [{ wch: 40 }];
        XLSX.utils.book_append_sheet(wb, wsP, 'Paralelos');

        XLSX.writeFile(wb, 'plantilla_estudiantes.xlsx');
    },

    // ── Lectura del archivo ────────────────────────────────────────────
    async readFile(file) {
        if (!file) return;
        if (!/\.(xlsx|xls|csv)$/i.test(file.name)) {
            Toast.show('El archivo debe ser de Excel (.xlsx o .xls) o .csv.', 'warning');
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            Toast.show('El archivo pesa más de 5 MB. Revisa que sea la plantilla correcta.', 'warning');
            return;
        }
        document.getElementById('import-drop-text').textContent = `Leyendo ${file.name}...`;
        try {
            const wb = XLSX.read(await file.arrayBuffer(), { type: 'array' });
            const name = wb.SheetNames.find(n => this.norm(n) === 'estudiantes') || wb.SheetNames[0];
            const rows = XLSX.utils.sheet_to_json(wb.Sheets[name], { header: 1, defval: '', raw: false, blankrows: false });
            this.filas = this.parseRows(rows);
        } catch (err) {
            console.error(err);
            this.filas = [];
            if (err && err.userMessage) Toast.show(err.userMessage, 'error');
            else Toast.show('No se pudo leer el archivo. Usa la plantilla descargada y guárdala como .xlsx.', 'error');
            document.getElementById('import-drop-text').textContent = 'Arrastra el archivo aquí o haz clic para elegirlo';
            return;
        }
        document.getElementById('import-drop-text').textContent = `${file.name} · ${this.filas.length} fila(s)`;
        if (!this.filas.length) {
            Toast.show('El archivo no tiene estudiantes debajo de los títulos.', 'warning');
            return;
        }
        await this.preview();
    },

    /** Encuentra la fila de títulos y convierte cada fila en {fila, nombre, apellido, email, password, paralelo}. */
    parseRows(rows) {
        const campo = (titulo) => {
            const t = this.norm(titulo);
            if (t.startsWith('nombre')) return 'nombre';
            if (t.startsWith('apellido')) return 'apellido';
            if (t.startsWith('correo') || t.startsWith('email') || t.startsWith('mail')) return 'email';
            if (t.startsWith('contrasena') || t.startsWith('clave') || t.startsWith('password')) return 'password';
            if (t.startsWith('paralelo') || t.startsWith('curso')) return 'paralelo';
            return null;
        };

        let headerIdx = -1, mapa = {};
        for (let i = 0; i < Math.min(rows.length, 10); i++) {
            const m = {};
            rows[i].forEach((cell, col) => { const c = campo(cell); if (c && !(c in m)) m[c] = col; });
            if ('email' in m && ('nombre' in m || 'apellido' in m)) { headerIdx = i; mapa = m; break; }
        }
        if (headerIdx < 0) {
            const err = new Error('sin títulos');
            err.userMessage = 'No se encontraron los títulos "Nombres", "Apellidos" y "Correo" en la primera fila. Usa la plantilla descargada.';
            throw err;
        }

        const filas = [];
        for (let i = headerIdx + 1; i < rows.length; i++) {
            const r = rows[i];
            const get = (k) => (k in mapa ? String(r[mapa[k]] ?? '').trim() : '');
            const fila = { fila: i + 1, nombre: get('nombre'), apellido: get('apellido'), email: get('email'),
                           password: get('password'), paralelo: get('paralelo') };
            if (fila.nombre || fila.apellido || fila.email) filas.push(fila);
        }
        return filas;
    },

    // ── Vista previa e importación ─────────────────────────────────────
    payload(dryRun) {
        return {
            estudiantes: this.filas,
            paralelo_id_defecto: Number(document.getElementById('import-paralelo').value) || null,
            actualizar_existentes: document.getElementById('import-actualizar').checked,
            dry_run: dryRun
        };
    },

    async send(dryRun) {
        const res = await fetch(this.API, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify(this.payload(dryRun))
        });
        return res.json();
    },

    async preview() {
        try {
            const data = await this.send(true);
            if (!data.success) return Toast.show(data.error || 'No se pudo validar el archivo.', 'error');
            this.resultado = data;
            this.filtro = data.conteo.error ? 'error' : 'all';
            this.syncFilterButtons();
            this.showStep('preview');
            this.renderSummary(false);
            this.renderRows();
        } catch (err) {
            Toast.show('Error de conexión al validar el archivo.', 'error');
        }
    },

    async importar() {
        const c = this.resultado.conteo;
        const total = c.nuevo + c.existente;
        if (!total) return;
        if (c.error) {
            const ok = await ConfirmDialog.ask({
                icon: '📥',
                title: `¿Importar ${total} y dejar fuera ${c.error} con errores?`,
                message: 'Las filas con errores no se guardan. Puedes corregirlas en el Excel y volver a importar el archivo: los que ya se crearon aparecerán como existentes.',
                confirmText: `Importar ${total}`
            });
            if (!ok) return;
        }

        const btn = document.getElementById('btn-import-confirm');
        btn.disabled = true;
        btn.textContent = `Importando ${total}...`;
        try {
            const data = await this.send(false);
            if (!data.success) {
                Toast.show(data.error || 'No se pudo importar.', 'error');
                return;
            }
            this.resultado = data;
            this.credenciales = data.credenciales || [];
            this.credencialesDescargadas = !this.credenciales.some(c => c.password !== '(la del archivo)');
            this.filtro = 'all';
            this.syncFilterButtons();
            this.showStep('done');
            this.renderSummary(true);
            this.renderRows();
            Toast.show(data.message, 'success');
            if (window.UsersManager) {
                await UsersManager.loadUsers();
            }
        } catch (err) {
            Toast.show('Error de conexión durante la importación.', 'error');
        } finally {
            btn.disabled = false;
        }
    },

    syncFilterButtons() {
        document.querySelectorAll('#import-step-preview [data-filter]').forEach(b => {
            b.className = `btn btn-sm ${b.dataset.filter === this.filtro ? 'btn-primary' : 'btn-outline-secondary'}`;
        });
    },

    renderSummary(done) {
        const c = this.resultado.conteo;
        const total = c.nuevo + c.existente;
        const box = document.getElementById('import-summary');
        const tile = (n, label, cls) => `<div class="import-tile ${cls}"><strong>${n}</strong><span>${label}</span></div>`;
        let nota;
        if (done) {
            const generadas = this.credenciales.filter(x => x.password !== '(la del archivo)').length;
            nota = generadas
                ? `<div class="import-note import-note-warn">🔑 Se generaron <strong>${generadas}</strong> contraseña(s). <strong>Descarga las credenciales ahora</strong>: no se vuelven a mostrar. Entrégalas de forma privada a cada estudiante.</div>`
                : '<div class="import-note">✅ Importación terminada.</div>';
        } else {
            nota = total
                ? `<div class="import-note">Revisa la vista previa. Todavía no se ha guardado nada.${c.error ? ' Las filas con errores no se importarán.' : ''}</div>`
                : '<div class="import-note import-note-warn">No hay filas válidas para importar. Corrige los errores en el Excel y vuelve a subirlo.</div>';
        }
        box.innerHTML = `
            <div class="import-tiles">
                ${tile(c.nuevo, done ? 'creados' : 'nuevos', 'is-new')}
                ${tile(c.existente, done ? 'actualizados' : 'ya existen (se actualizan)', 'is-existing')}
                ${tile(c.omitido, 'omitidos', 'is-skipped')}
                ${tile(c.error, 'con errores', 'is-error')}
            </div>${nota}`;

        const btn = document.getElementById('btn-import-confirm');
        btn.textContent = `Importar ${total} estudiante${total === 1 ? '' : 's'}`;
        btn.disabled = !total;
    },

    renderRows() {
        const etiquetas = {
            nuevo: ['Nuevo', 'is-new'], existente: ['Ya existe', 'is-existing'],
            omitido: ['Omitido', 'is-skipped'], error: ['Error', 'is-error']
        };
        const filas = (this.resultado?.filas || []).filter(f => this.filtro === 'all' || f.estado === this.filtro);
        const tbody = document.getElementById('import-rows');
        if (!filas.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center" style="color:var(--text-muted); padding:1.5rem;">No hay filas en este filtro.</td></tr>';
            return;
        }
        tbody.innerHTML = filas.map(f => {
            const [txt, cls] = etiquetas[f.estado];
            const notas = [...f.errores.map(e => `<div class="import-msg is-error">${this.escape(e)}</div>`),
                           ...f.avisos.map(a => `<div class="import-msg">${this.escape(a)}</div>`)].join('');
            return `
                <tr class="${f.estado === 'error' ? 'import-row-error' : ''}">
                    <td>${f.fila}</td>
                    <td>${this.escape(f.apellido)} ${this.escape(f.nombre)}</td>
                    <td>${this.escape(f.email)}</td>
                    <td>${f.paralelo ? `<span class="paralelo-badge">${this.escape(f.paralelo.nombre)}</span>` : '<span style="color:var(--text-muted);">—</span>'}</td>
                    <td><span class="import-status ${cls}">${txt}</span>${notas}</td>
                </tr>`;
        }).join('');
    },

    downloadCredenciales() {
        const rows = this.credenciales.map(c => ({
            'Nombres': c.nombre, 'Apellidos': c.apellido, 'Correo (usuario)': c.email,
            'Contraseña': c.password, 'Paralelo': c.paralelo
        }));
        const ws = XLSX.utils.json_to_sheet(rows);
        ws['!cols'] = [{ wch: 20 }, { wch: 24 }, { wch: 34 }, { wch: 18 }, { wch: 12 }];
        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Credenciales');
        const fecha = new Date().toISOString().slice(0, 10);
        XLSX.writeFile(wb, `credenciales_estudiantes_${fecha}.xlsx`);
        this.credencialesDescargadas = true;
        Toast.show('Credenciales descargadas. Guárdalas en un lugar seguro.', 'success');
    },

    // ── Utilidades ─────────────────────────────────────────────────────
    norm(s) {
        return String(s ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z]/g, '');
    },

    escape(text) {
        return String(text ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m]));
    }
};

window.StudentImport = StudentImport;
