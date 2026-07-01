(function () {
    'use strict';

    const cfg = window.ADMIN_PROJECTS || {};
    const list = document.getElementById('project-list');
    const status = document.getElementById('reorder-status');
    if (!list) return;

    let dragging = null;

    // Devuelve la fila después de la cual se debería soltar, según la posición
    // vertical del cursor (patrón estándar de reordenamiento tipo Sortable).
    function rowAfter(y) {
        const rows = [...list.querySelectorAll('.project-row:not(.dragging)')];
        return rows.find(row => {
            const box = row.getBoundingClientRect();
            return y < box.top + box.height / 2;
        }) || null;
    }

    list.addEventListener('dragstart', (e) => {
        const row = e.target.closest('.project-row');
        if (!row) return;
        dragging = row;
        row.classList.add('dragging');
        e.dataTransfer.effectAllowed = 'move';
    });

    list.addEventListener('dragover', (e) => {
        if (!dragging) return;
        e.preventDefault();
        const after = rowAfter(e.clientY);
        if (after == null) {
            list.appendChild(dragging);
        } else if (after !== dragging) {
            list.insertBefore(dragging, after);
        }
    });

    list.addEventListener('dragend', () => {
        if (!dragging) return;
        dragging.classList.remove('dragging');
        dragging = null;
        persistOrder();
    });

    function persistOrder() {
        const ids = [...list.querySelectorAll('.project-row')].map(r => r.dataset.id);
        const formData = new FormData();
        formData.append('csrf_token', cfg.csrfToken);
        ids.forEach(id => formData.append('order[]', id));

        if (status) status.textContent = 'Guardando orden...';
        fetch('reorder_projects.php', { method: 'POST', body: formData })
            .then(r => r.json())
            .then(res => {
                if (status) status.textContent = res.ok ? '✓ Orden guardado' : ('Error: ' + (res.error || 'no se pudo guardar'));
            })
            .catch(() => { if (status) status.textContent = 'Error de red al guardar el orden.'; });
    }
})();
