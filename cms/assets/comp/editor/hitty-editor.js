/**
 * Hitty Rich Text Editor
 * Standalone, zero-dependency WYSIWYG editor for Hitty Hotel.
 */

class HittyEditor {
    static instances = {};
    static activeInstance = null;

    constructor(target, options = {}) {
        this.target = typeof target === 'string' ? document.querySelector(target) : target;
        if (!this.target) return;

        this.id = this.target.id || 'hitty_editor_' + Math.random().toString(36).substr(2, 9);
        this.isTextarea = this.target.tagName.toLowerCase() === 'textarea';

        // Check if inside a reply box or topic create box to adapt default height
        const isReply = this.target.closest('.forumPostWriteBoxEditor') !== null;
        const defaultHeight = isReply ? 130 : 260;
        const defaultPlaceholder = isReply ? 'Escribe tu respuesta aquí...' : 'Escribe tu mensaje aquí...';

        this.options = Object.assign({
            placeholder: this.target.getAttribute('placeholder') || defaultPlaceholder,
            height: defaultHeight,
            initialContent: '',
            onImageUpload: null
        }, options);

        // Remove any existing wrapper inside target
        const existing = this.target.querySelector ? this.target.querySelector('.hitty-editor-wrapper') : null;
        if (existing) existing.remove();

        this.init();
        HittyEditor.instances[this.id] = this;
        HittyEditor.activeInstance = this;
    }

    init() {
        // Create wrapper
        this.wrapper = document.createElement('div');
        this.wrapper.className = 'hitty-editor-wrapper';
        this.wrapper.id = 'wrapper_' + this.id;

        // Create Toolbar
        this.toolbar = document.createElement('div');
        this.toolbar.className = 'hitty-editor-toolbar';
        this.renderToolbar();

        // Create Editable Area
        this.editable = document.createElement('div');
        this.editable.className = 'hitty-editor-content';
        this.editable.contentEditable = 'true';
        this.editable.setAttribute('data-placeholder', this.options.placeholder);
        this.editable.style.minHeight = this.options.height + 'px';

        // Set initial content
        let initial = this.options.initialContent || (this.isTextarea ? this.target.value : this.target.innerHTML);
        if (initial && initial.trim() !== '') {
            this.editable.innerHTML = initial;
        } else {
            this.editable.innerHTML = '';
        }

        // Assemble DOM
        this.wrapper.appendChild(this.toolbar);
        this.wrapper.appendChild(this.editable);

        if (this.isTextarea) {
            this.target.style.display = 'none';
            this.target.parentNode.insertBefore(this.wrapper, this.target.nextSibling);
        } else {
            this.target.innerHTML = '';
            this.target.appendChild(this.wrapper);
        }

        // Click wrapper / editable focuses contenteditable & places caret at end
        this.wrapper.addEventListener('click', (e) => {
            if (!e.target.closest('.hitty-editor-toolbar') && !e.target.closest('.hitty-editor-modal-overlay')) {
                this.editable.focus();
                if (e.target === this.wrapper || e.target === this.editable) {
                    this.placeCaretAtEnd();
                }
            }
        });

        this.editable.addEventListener('click', (e) => {
            if (e.target === this.editable && this.editable.innerHTML.trim() === '') {
                this.placeCaretAtEnd();
            }
        });

        // Events
        this.editable.addEventListener('input', () => {
            this.sync();
            this.updateActiveToolbarState();
        });

        this.editable.addEventListener('keyup', () => this.updateActiveToolbarState());
        this.editable.addEventListener('mouseup', () => this.updateActiveToolbarState());
        this.editable.addEventListener('focus', () => {
            HittyEditor.activeInstance = this;
        });

        this.sync();
    }

    placeCaretAtEnd() {
        this.editable.focus();
        if (typeof window.getSelection !== "undefined" && typeof document.createRange !== "undefined") {
            const range = document.createRange();
            range.selectNodeContents(this.editable);
            range.collapse(false);
            const sel = window.getSelection();
            sel.removeAllRanges();
            sel.addRange(range);
        }
    }

    renderToolbar() {
        this.toolbar.innerHTML = `
            <div class="hitty-editor-btn-group">
                <button type="button" class="hitty-editor-btn" data-cmd="undo" title="Deshacer (Ctrl+Z)">
                    <svg viewBox="0 0 24 24"><path d="M12.5 8c-2.65 0-5.05.99-6.9 2.6L2 7v9h9l-3.62-3.62c1.39-1.2 3.16-1.95 5.12-1.95 3.54 0 6.55 2.31 7.6 5.5l2.37-.78C20.91 10.97 17.06 8 12.5 8z"/></svg>
                </button>
                <button type="button" class="hitty-editor-btn" data-cmd="redo" title="Rehacer (Ctrl+Y)">
                    <svg viewBox="0 0 24 24"><path d="M18.4 10.6C16.55 8.99 14.15 8 11.5 8c-4.56 0-8.41 2.97-9.97 7.15l2.37.78C4.95 12.74 7.96 10.43 11.5 10.43c1.96 0 3.73.75 5.12 1.95L13 16h9V7l-3.6 3.6z"/></svg>
                </button>
            </div>

            <div class="hitty-editor-btn-group">
                <select class="hitty-editor-select" data-role="formatBlock" title="Formato de texto">
                    <option value="p">Párrafo</option>
                    <option value="h1">Título 1</option>
                    <option value="h2">Título 2</option>
                    <option value="h3">Título 3</option>
                    <option value="blockquote">Cita</option>
                </select>
            </div>

            <div class="hitty-editor-btn-group">
                <button type="button" class="hitty-editor-btn" data-cmd="bold" title="Negrita (Ctrl+B)">
                    <svg viewBox="0 0 24 24"><path d="M15.6 10.79c.97-.67 1.65-1.77 1.65-2.79 0-2.26-1.75-4-4-4H7v14h7.04c2.09 0 3.71-1.7 3.71-3.79 0-1.52-.86-2.82-2.15-3.42zM10 6.5h3c.83 0 1.5.67 1.5 1.5s-.67 1.5-1.5 1.5h-3v-3zm3.5 9H10v-3h3.5c.83 0 1.5.67 1.5 1.5s-.67 1.5-1.5 1.5z"/></svg>
                </button>
                <button type="button" class="hitty-editor-btn" data-cmd="italic" title="Cursiva (Ctrl+I)">
                    <svg viewBox="0 0 24 24"><path d="M10 4v3h2.21l-3.42 8H6v3h8v-3h-2.21l3.42-8H18V4z"/></svg>
                </button>
                <button type="button" class="hitty-editor-btn" data-cmd="underline" title="Subrayado (Ctrl+U)">
                    <svg viewBox="0 0 24 24"><path d="M12 17c3.31 0 6-2.69 6-6V3h-2.5v8c0 1.93-1.57 3.5-3.5 3.5S8.5 12.93 8.5 11V3H6v8c0 3.31 2.69 6 6 6zm-7 2v2h14v-2H5z"/></svg>
                </button>
                <button type="button" class="hitty-editor-btn" data-cmd="strikeThrough" title="Tachado">
                    <svg viewBox="0 0 24 24"><path d="M10 19h4v-3h-4v3zM5 4v3h5v3h4V7h5V4H5zM3 14h18v-2H3v2z"/></svg>
                </button>
            </div>

            <div class="hitty-editor-btn-group">
                <button type="button" class="hitty-editor-btn" data-cmd="justifyLeft" title="Alinear a la izquierda">
                    <svg viewBox="0 0 24 24"><path d="M15 15H3v2h12v-2zm0-8H3v2h12V7zM3 13h18v-2H3v2zm0 8h18v-2H3v2zM3 3v2h18V3H3z"/></svg>
                </button>
                <button type="button" class="hitty-editor-btn" data-cmd="justifyCenter" title="Centrar">
                    <svg viewBox="0 0 24 24"><path d="M7 15v2h10v-2H7zm-4 6h18v-2H3v2zm0-8h18v-2H3v2zm4-6v2h10V7H7zM3 3v2h18V3H3z"/></svg>
                </button>
                <button type="button" class="hitty-editor-btn" data-cmd="justifyRight" title="Alinear a la derecha">
                    <svg viewBox="0 0 24 24"><path d="M3 21h18v-2H3v2zm6-4h12v-2H9v2zm-6-4h18v-2H3v2zm6-4h12V7H9v2zM3 3v2h18V3H3z"/></svg>
                </button>
            </div>

            <div class="hitty-editor-btn-group">
                <button type="button" class="hitty-editor-btn" data-cmd="insertUnorderedList" title="Lista con viñetas">
                    <svg viewBox="0 0 24 24"><path d="M4 10.5c-.83 0-1.5.67-1.5 1.5s.67 1.5 1.5 1.5 1.5-.67 1.5-1.5-.67-1.5-1.5-1.5zm0-6c-.83 0-1.5.67-1.5 1.5S3.17 7.5 4 7.5 5.5 6.83 5.5 6 4.83 4.5 4 4.5zm0 12c-.83 0-1.5.68-1.5 1.5s.68 1.5 1.5 1.5 1.5-.68 1.5-1.5-.67-1.5-1.5-1.5zM7 19h14v-2H7v2zm0-6h14v-2H7v2zm0-8v2h14V5H7z"/></svg>
                </button>
                <button type="button" class="hitty-editor-btn" data-cmd="insertOrderedList" title="Lista numerada">
                    <svg viewBox="0 0 24 24"><path d="M2 17h2v.5H3v1h1v.5H2v1h3v-4H2v1zm1-9h1V4H2v1h1v3zm-1 3h1.8L2 13.1v.9h3v-1H3.2L5 10.9V10H2v1zm5-6v2h14V5H7zm0 14h14v-2H7v2zm0-6h14v-2H7v2z"/></svg>
                </button>
            </div>

            <div class="hitty-editor-btn-group">
                <button type="button" class="hitty-editor-btn" data-action="link" title="Insertar enlace">
                    <svg viewBox="0 0 24 24"><path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/></svg>
                </button>
                <button type="button" class="hitty-editor-btn" data-action="image" title="Insertar imagen por URL">
                    <svg viewBox="0 0 24 24"><path d="M21 19V5c0-1.1-.9-2-2-2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2zM8.5 13.5l2.5 3.01L14.5 12l4.5 6H5l3.5-4.5z"/></svg>
                </button>
                <button type="button" class="hitty-editor-btn" data-action="upload" title="Subir imagen desde equipo">
                    <svg viewBox="0 0 24 24"><path d="M9 16h6v-6h4l-7-7-7 7h4zm-4 2h14v2H5z"/></svg>
                </button>
            </div>

            <div class="hitty-editor-btn-group">
                <button type="button" class="hitty-editor-btn" data-cmd="removeFormat" title="Limpiar formato">
                    <svg viewBox="0 0 24 24"><path d="M6 5v.18L8.82 8h2.4l-.72 1.68 2.1 2.1L14.21 8H20V5H6zM3.27 5L2 6.27l6.97 6.97L6.5 19h3l1.57-3.66L16.73 21 18 19.73 3.27 5z"/></svg>
                </button>
            </div>
        `;

        // Bind toolbar button events
        this.toolbar.querySelectorAll('button[data-cmd]').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const cmd = btn.getAttribute('data-cmd');
                this.exec(cmd);
            });
        });

        // Format Block (headings, p, quote)
        const formatSelect = this.toolbar.querySelector('select[data-role="formatBlock"]');
        if (formatSelect) {
            formatSelect.addEventListener('change', () => {
                const val = formatSelect.value;
                if (val === 'p') {
                    this.exec('formatBlock', '<p>');
                } else if (val === 'blockquote') {
                    this.exec('formatBlock', '<blockquote>');
                } else {
                    this.exec('formatBlock', '<' + val + '>');
                }
            });
        }

        // Link button
        const linkBtn = this.toolbar.querySelector('button[data-action="link"]');
        if (linkBtn) {
            linkBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.promptLink();
            });
        }

        // Image button (URL)
        const imgBtn = this.toolbar.querySelector('button[data-action="image"]');
        if (imgBtn) {
            imgBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.promptImage();
            });
        }

        // Upload button (File input)
        const uploadBtn = this.toolbar.querySelector('button[data-action="upload"]');
        if (uploadBtn) {
            uploadBtn.addEventListener('click', (e) => {
                e.preventDefault();
                const fileInput = document.querySelector('#file-upload') || document.querySelector('#file-uploadeditorEdit') || (this.target.parentNode && this.target.parentNode.querySelector('input[type="file"]'));
                if (fileInput) {
                    fileInput.click();
                } else {
                    this.promptImage();
                }
            });
        }
    }

    exec(command, value = null) {
        this.editable.focus();
        document.execCommand(command, false, value);
        this.sync();
        this.updateActiveToolbarState();
    }

    updateActiveToolbarState() {
        ['bold', 'italic', 'underline', 'strikeThrough', 'justifyLeft', 'justifyCenter', 'justifyRight', 'insertUnorderedList', 'insertOrderedList'].forEach(cmd => {
            const btn = this.toolbar.querySelector(`button[data-cmd="${cmd}"]`);
            if (btn) {
                if (document.queryCommandState(cmd)) {
                    btn.classList.add('active');
                } else {
                    btn.classList.remove('active');
                }
            }
        });
    }

    promptLink() {
        this.showModal('Insertar Enlace', 'https://ejemplo.com', (url) => {
            if (url && url.trim() !== '') {
                this.editable.focus();
                let selectedText = window.getSelection().toString();
                if (!selectedText) {
                    this.insertContent(`<a href="${url}" target="_blank">${url}</a>`);
                } else {
                    this.exec('createLink', url);
                }
            }
        });
    }

    promptImage() {
        this.showModal('Insertar Imagen por URL', 'https://ejemplo.com/imagen.png', (url) => {
            if (url && url.trim() !== '') {
                this.insertContent(`<img src="${url}" style="max-width: 100%; border-radius: 6px;" alt="Imagen" />`);
            }
        });
    }

    showModal(title, placeholder, onConfirm) {
        const overlay = document.createElement('div');
        overlay.className = 'hitty-editor-modal-overlay';
        overlay.innerHTML = `
            <div class="hitty-editor-modal">
                <div class="hitty-editor-modal-title">${title}</div>
                <input type="text" class="hitty-editor-modal-input" placeholder="${placeholder}" autofocus />
                <div class="hitty-editor-modal-actions">
                    <button type="button" class="hitty-editor-modal-btn hitty-editor-modal-btn-cancel">Cancelar</button>
                    <button type="button" class="hitty-editor-modal-btn hitty-editor-modal-btn-confirm">Aceptar</button>
                </div>
            </div>
        `;

        document.body.appendChild(overlay);
        const input = overlay.querySelector('input');
        input.focus();

        const close = () => {
            overlay.remove();
        };

        overlay.querySelector('.hitty-editor-modal-btn-cancel').addEventListener('click', close);
        overlay.querySelector('.hitty-editor-modal-btn-confirm').addEventListener('click', () => {
            onConfirm(input.value);
            close();
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                onConfirm(input.value);
                close();
            } else if (e.key === 'Escape') {
                close();
            }
        });
    }

    getContent() {
        let html = this.editable.innerHTML;
        // Clean empty tags
        if (html === '<p><br></p>' || html === '<p></p>' || html === '<br>' || html.trim() === '') {
            return '';
        }
        return html;
    }

    setContent(content) {
        this.editable.innerHTML = content || '';
        this.sync();
    }

    insertContent(html) {
        this.editable.focus();
        if (document.queryCommandSupported('insertHTML')) {
            document.execCommand('insertHTML', false, html);
        } else {
            const sel = window.getSelection();
            if (sel.getRangeAt && sel.rangeCount) {
                const range = sel.getRangeAt(0);
                range.deleteContents();
                const el = document.createElement('div');
                el.innerHTML = html;
                const frag = document.createDocumentFragment();
                let node, lastNode;
                while ((node = el.firstChild)) {
                    lastNode = frag.appendChild(node);
                }
                range.insertNode(frag);
                if (lastNode) {
                    range = range.cloneRange();
                    range.setStartAfter(lastNode);
                    range.collapse(true);
                    sel.removeAllRanges();
                    sel.addRange(range);
                }
            }
        }
        this.sync();
    }

    clear() {
        this.setContent('');
    }

    sync() {
        if (this.isTextarea) {
            this.target.value = this.getContent();
        }
    }

    destroy() {
        if (this.wrapper && this.wrapper.parentNode) {
            if (this.isTextarea) {
                this.target.style.display = '';
            }
            this.wrapper.remove();
        }
        delete HittyEditor.instances[this.id];
    }

    static get(id) {
        if (!id) return HittyEditor.activeInstance;
        id = id.replace('#', '');
        let inst = HittyEditor.instances[id] || HittyEditor.instances['wrapper_' + id] || null;
        if (!inst) {
            const el = document.getElementById(id);
            if (el) {
                inst = new HittyEditor(el);
            }
        }
        return inst;
    }

    static remove(id) {
        if (id) {
            const inst = HittyEditor.get(id);
            if (inst) inst.destroy();
        } else {
            Object.values(HittyEditor.instances).forEach(inst => inst.destroy());
        }
    }

    static init(options = {}) {
        const selector = options.selector || '#editor';
        document.querySelectorAll(selector).forEach(el => {
            if (!el.id) el.id = 'editor_' + Math.random().toString(36).substr(2, 6);
            if (HittyEditor.instances[el.id]) {
                HittyEditor.instances[el.id].destroy();
            }
            new HittyEditor(el, options);
        });
    }

    static autoInit() {
        ['#editor', '#editorEdit', 'textarea#editor', 'textarea[name="body"]'].forEach(sel => {
            document.querySelectorAll(sel).forEach(el => {
                if (!el.id) el.id = sel.replace('#', '').replace(/\[.*?\]/, '');
                const hasWrapper = el.querySelector && el.querySelector('.hitty-editor-wrapper');
                if (!hasWrapper) {
                    new HittyEditor(el);
                }
            });
        });
    }
}

// Global TinyMCE Compatibility Shim
window.tinymce = {
    get: function(id) {
        let inst = HittyEditor.get(id);
        return inst || {
            getContent: () => '',
            setContent: () => {},
            insertContent: () => {},
            remove: () => {}
        };
    },
    init: function(opts) {
        HittyEditor.init(opts);
    },
    remove: function(id) {
        HittyEditor.remove(id);
    },
    get activeEditor() {
        return HittyEditor.activeInstance || window.tinymce.get('editor');
    }
};

window.HittyEditor = HittyEditor;

// Auto-run on DOM ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => HittyEditor.autoInit());
} else {
    HittyEditor.autoInit();
}