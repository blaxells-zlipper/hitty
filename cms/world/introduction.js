const config = window.HittyWorldMapConfig;
let dialog;
let request;

function appendElement(parent, tag, text, className) {
    const node = document.createElement(tag);
    if (text) node.textContent = text;
    if (className) node.className = className;
    parent.append(node);
    return node;
}

function render(data) {
    const content = dialog.querySelector('.intro-track-content');
    content.replaceChildren();
    const overview = appendElement(content, 'aside', null, 'intro-track-overview');
    appendElement(overview, 'strong', `${data.points} puntos de logros`);
    appendElement(overview, 'span', `${data.complete} de ${data.total} niveles completados`);
    const total = appendElement(overview, 'progress');
    total.max = Math.max(1, data.total);
    total.value = data.complete;
    total.setAttribute('aria-label', 'Progreso de la introducción');
    const tasks = appendElement(content, 'div', null, 'intro-track-tasks');
    for (const task of data.tasks) {
        const article = appendElement(tasks, 'article');
        const head = appendElement(article, 'header');
        if (task.icon !== 'catalog') {
            const art = appendElement(head, 'img');
            art.alt = '';
            art.src = `${config.nitroOrigin}/assets/images/hitty-godot/icons/icon-${task.icon}.png`;
        }
        appendElement(head, 'h3', task.title);
        appendElement(article, 'p', task.description);
        const levels = appendElement(article, 'ul');
        for (const level of task.levels) {
            const row = appendElement(levels, 'li');
            appendElement(row, 'span', `Nivel ${level.level}`);
            const progress = appendElement(row, 'progress');
            progress.max = level.required;
            progress.value = Math.min(task.progress, level.required);
            progress.setAttribute('aria-label', `${task.title}, nivel ${level.level}`);
            appendElement(row, 'small', level.done ? 'Completado' : `${progress.value} / ${progress.max}`);
            appendElement(row, 'strong', `+${level.points} pts`);
        }
    }
}

async function open() {
    if (!dialog) {
        dialog = document.createElement('dialog');
        dialog.className = 'intro-track';
        dialog.setAttribute('aria-labelledby', 'intro-track-title');
        dialog.innerHTML = '<header><h2 id="intro-track-title">Introducción a Hitty</h2><button type="button" aria-label="Cerrar introducción">×</button></header><div class="intro-track-content" aria-live="polite"></div>';
        dialog.querySelector('button').onclick = () => dialog.close();
        dialog.addEventListener('close', () => request?.abort());
        document.body.append(dialog);
    }
    if (dialog.open) return;
    const content = dialog.querySelector('.intro-track-content');
    content.textContent = 'Cargando tus logros…';
    dialog.showModal();
    const current = new AbortController();
    request = current;
    try {
        const response = await fetch('/world-introduction-api.php', {cache: 'no-store', signal: current.signal});
        if (!response.ok) throw new Error('Tu progreso no está disponible. Vuelve a abrir la introducción para reintentar.');
        const data = await response.json();
        if (request === current && dialog.open) render(data);
    } catch (error) {
        if (!current.signal.aborted && request === current) content.textContent = error.message;
    }
}

addEventListener('message', event => {
    const frame = document.querySelector('iframe');
    if (!frame || event.source !== frame.contentWindow || event.origin !== config?.nitroOrigin || event.data?.type !== 'hitty:introduction') return;
    open();
});
