const TemplateEditor = (function () {
    let editorInstance = null;
    let config = {};
    let previewScale = 0.72;

    function init(setupConfig) {
        const isPlainConfig = setupConfig && typeof setupConfig === 'object' && !(typeof Event !== 'undefined' && setupConfig instanceof Event);
        config = isPlainConfig ? setupConfig : (window.TemplateEditorConfig || {});

        if (typeof $ !== 'undefined') {
            $('body').addClass('sidebar-collapse');
        }

        // Terapkan ukuran kertas & bingkai segera sebelum TinyMCE selesai load
        updatePaperSize();
        initDefaultFrame();
        bindEvents();
        initTinyMCE();

        if (config.autoOpenPresetModal && typeof $ !== 'undefined') {
            $('#presetModal').modal('show');
        }
    }

    function initTinyMCE() {
        if (typeof tinymce === 'undefined') {
            const warningEl = document.getElementById('tinymce-load-warning');
            if (warningEl) warningEl.classList.remove('d-none');
            return;
        }

        tinymce.init({
            selector: '#editor-canvas',
            inline: true,
            fixed_toolbar_container: '#toolbar-container',
            toolbar_persist: true,

            plugins: 'advlist autolink lists link charmap preview searchreplace visualblocks code fullscreen table help wordcount directionality nonbreaking paste',

            toolbar: [
                'undo redo | fontfamily fontsize | bold italic underline strikethrough | forecolor backcolor | removeformat',
                'alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table | charmap code',
                'tableprops tablecellprops | addcolbefore addcolafter deleterow deletecol | tableinsertrowbefore tableinsertrowafter'
            ],

            table_column_resizing: 'resizetable',
            table_resize_bars: true,
            table_default_attributes: { border: '0', style: 'width:100%; border-collapse:collapse;' },
            table_default_styles: { 'width': '100%', 'border-collapse': 'collapse' },
            font_family_formats: 'Times New Roman=times new roman,times,serif; Arial=arial,helvetica,sans-serif; Courier New=courier new,courier,monospace; Tahoma=tahoma,arial,helvetica,sans-serif;',
            font_size_formats: '8pt 9pt 10pt 10.5pt 11pt 12pt 13pt 14pt 16pt 18pt 20pt 24pt',
            menubar: false,

            content_style: "body { font-family: 'Times New Roman', serif; font-size: 10.5pt; line-height: 1.16; } p { margin: 0 0 6px 0; } p:last-child { margin-bottom: 0; } .var-badge { display: inline-block; padding: 1px 4px; font-weight: bold; color: #004085; background: #cce5ff; border: 1px solid #b8daff; border-radius: 3px; font-family: monospace; }",

            paste_as_text: false,
            paste_data_images: false,
            paste_webkit_styles: 'none',
            paste_merge_formats: true,

            convert_urls: false,
            relative_urls: false,
            remove_script_host: false,

            extended_valid_elements: 'img[src|alt|style|width|height|contenteditable|data-logo|data-mce-src]',

            setup: function (editor) {
                editorInstance = editor;
                editor.on('init', function () {
                    if (editor.mode && typeof editor.mode.isReadOnly === 'function' && editor.mode.isReadOnly()) {
                        editor.mode.set('design');
                    }
                    const currentData = editor.getContent();
                    editor.setContent(processVariablesForView(currentData));
                    updatePaperSize();
                });
            }
        });
    }

    function bindEvents() {
        const togglePanelBtn = document.getElementById('toggle-var-panel');
        if (togglePanelBtn) {
            togglePanelBtn.addEventListener('click', toggleVariablePanel);
        }

        const sizeSelector = document.getElementById('paper-size-selector');
        const orientationSelector = document.getElementById('paper-orientation');
        if (sizeSelector) sizeSelector.addEventListener('change', updatePaperSize);
        if (orientationSelector) orientationSelector.addEventListener('change', updatePaperSize);

        const borderCheckbox = document.getElementById('use-border-checkbox');
        if (borderCheckbox) {
            syncBorderState(borderCheckbox.checked);
            borderCheckbox.addEventListener('change', function () {
                syncBorderState(this.checked);
            });
        }

        const watermarkCheckbox = document.getElementById('use-watermark-checkbox');
        if (watermarkCheckbox) {
            syncWatermarkState(watermarkCheckbox.checked);
            watermarkCheckbox.addEventListener('change', function () {
                syncWatermarkState(this.checked);
            });
        }

        document.querySelectorAll('.btn-change-frame').forEach(btn => {
            btn.addEventListener('click', function () {
                changeFrame(this.dataset.frameType);
            });
        });

        const searchInput = document.getElementById('search-var');
        if (searchInput) {
            searchInput.addEventListener('input', e => {
                const term = e.target.value.toLowerCase();
                document.querySelectorAll('.var-btn').forEach(btn => {
                    btn.style.display = btn.innerText.toLowerCase().includes(term) ? 'inline-block' : 'none';
                });
            });
        }

        document.querySelectorAll('.var-btn').forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                const varData = this.dataset.insertVar;
                if (varData === 'GARIS_KOP') {
                    insertGarisKop();
                } else if (varData) {
                    insertVar(varData);
                }
            });
        });

        const btnSubmit = document.getElementById('btn-submit-template');
        if (btnSubmit) {
            btnSubmit.addEventListener('click', submitTemplate);
        }

        const btnPreview = document.getElementById('btn-live-preview');
        if (btnPreview) {
            btnPreview.addEventListener('click', openLivePreview);
        }

        const docxInput = document.getElementById('template_word');
        if (docxInput) {
            docxInput.addEventListener('change', function () {
                const badge = document.getElementById('docx-selected-name');
                if (this.files && this.files.length > 0 && badge) {
                    badge.textContent = 'Terpilih: ' + this.files[0].name;
                    badge.classList.remove('d-none');
                    // File manual mengambil alih preset_word_id agar tidak bentrok
                    const presetWordInput = document.getElementById('preset-word-id-input');
                    const presetDocxNote = document.getElementById('preset-docx-applied-note');
                    if (presetWordInput) presetWordInput.value = '';
                    if (presetDocxNote) presetDocxNote.classList.add('d-none');
                }
            });
        }
    }

    function syncBorderState(isChecked) {
        const overlay = document.getElementById('frame-overlay');
        const frameGroup = document.getElementById('frame-selector-group');
        const borderInput = document.getElementById('use-border-input');
        const canvas = document.getElementById('editor-canvas');

        if (overlay) overlay.style.display = isChecked ? 'block' : 'none';
        if (frameGroup) frameGroup.style.display = isChecked ? 'flex' : 'none';
        if (borderInput) borderInput.value = isChecked ? '1' : '0';
        if (canvas) canvas.classList.toggle('has-border', !!isChecked);
    }

    function syncWatermarkState(isChecked) {
        const overlay = document.getElementById('watermark-overlay');
        const watermarkInput = document.getElementById('use-watermark-input');
        const allowedByDinas = config.watermarkEnabled !== false;

        if (overlay) overlay.style.display = (isChecked && allowedByDinas) ? 'block' : 'none';
        if (watermarkInput) watermarkInput.value = isChecked ? '1' : '0';
    }

    function openPresetModal() {
        if (typeof $ === 'undefined') {
            alert('jQuery belum termuat, tidak bisa membuka modal.');
            return;
        }
        $('#presetModal').modal('show');
    }

    function toggleVariablePanel() {
        $('#variable-content').slideToggle('fast', function () {
            const icon = $('#icon-toggle-var');
            if ($(this).is(':visible')) {
                icon.removeClass('fa-chevron-up').addClass('fa-chevron-down');
            } else {
                icon.removeClass('fa-chevron-down').addClass('fa-chevron-up');
            }
        });
    }

    function updatePaperSize() {
        const sizeSelector = document.getElementById('paper-size-selector');
        const orientationSelector = document.getElementById('paper-orientation');
        if (!sizeSelector || !orientationSelector) return;

        const size = sizeSelector.value.toLowerCase();
        const orient = orientationSelector.value.toLowerCase();
        const canvas = document.getElementById('editor-canvas');
        const wmImg = document.querySelector('#watermark-overlay img');

        if (canvas) {
            canvas.classList.remove('paper-a4-portrait', 'paper-a4-landscape', 'paper-f4-portrait', 'paper-f4-landscape');
            canvas.classList.add(`paper-${size}-${orient}`);
        }

        if (wmImg) {
            wmImg.style.width = orient === 'landscape' ? '115mm' : '140mm';
        }

        const sizeInput = document.getElementById('paper-size-input');
        const orientInput = document.getElementById('orientation-input');
        if (sizeInput) sizeInput.value = size.toUpperCase();
        if (orientInput) orientInput.value = orient;
    }

    function changeFrame(type) {
        const normalizedType = type === 'pkbm' ? 'lkp' : (type || 'default');
        const overlay = document.getElementById('frame-overlay');
        const borderTypeInput = document.getElementById('border-type-input');
        const framePaths = (config && config.framePaths) || (window.TemplateEditorConfig && window.TemplateEditorConfig.framePaths) || {};
        const frameUrl = framePaths[normalizedType] || framePaths['default'] || '';

        if (borderTypeInput) {
            borderTypeInput.value = normalizedType;
        }

        if (overlay) {
            if (frameUrl) {
                overlay.style.backgroundImage = `url('${frameUrl}')`;
                overlay.style.border = 'none';
            } else {
                overlay.style.backgroundImage = 'none';
                overlay.style.border = '12px double #d4af37';
            }
        }

        ['default', 'paud', 'lkp'].forEach(t => {
            const btn = document.getElementById(`btn-frame-${t}`);
            if (btn) {
                if (t === normalizedType) {
                    if (t === 'default') btn.className = 'btn btn-secondary font-weight-bold active btn-change-frame';
                    if (t === 'paud') btn.className = 'btn btn-primary font-weight-bold active btn-change-frame';
                    if (t === 'lkp') btn.className = 'btn btn-info font-weight-bold active btn-change-frame';
                } else {
                    if (t === 'default') btn.className = 'btn btn-outline-secondary font-weight-bold btn-change-frame';
                    if (t === 'paud') btn.className = 'btn btn-outline-primary font-weight-bold btn-change-frame';
                    if (t === 'lkp') btn.className = 'btn btn-outline-info font-weight-bold btn-change-frame';
                }
            }
        });
    }

    function initDefaultFrame() {
        const savedType = config.savedBorderType;
        if (savedType) {
            changeFrame(savedType);
        } else {
            const namaIzin = config.namaIzin || '';
            if (namaIzin.includes('paud') || namaIzin.includes('tk')) {
                changeFrame('paud');
            } else if (namaIzin.includes('lkp') || namaIzin.includes('pkbm')) {
                changeFrame('lkp');
            } else {
                changeFrame('default');
            }
        }
    }

    function applyPreset(key) {
        if (!config || !config.presets) {
            config = window.TemplateEditorConfig || {};
        }

        const preset = config.presets ? config.presets[key] : null;
        if (!preset) {
            alert('Data preset tidak ditemukan untuk key: ' + key);
            return;
        }

        if (confirm(`Apakah Anda yakin ingin mengganti desain saat ini dengan preset "${preset.name}"? Semua teks manual yang belum disimpan akan terganti.`)) {
            try {
                const renderedPresetHtml = processVariablesForView(preset.html);
                if (editorInstance) {
                    editorInstance.setContent(renderedPresetHtml);
                } else {
                    const canvasEl = document.getElementById('editor-canvas');
                    if (canvasEl) {
                        canvasEl.innerHTML = renderedPresetHtml;
                    }
                }

                const sizeSelector = document.getElementById('paper-size-selector');
                const orientationSelector = document.getElementById('paper-orientation');

                if (sizeSelector) sizeSelector.value = (preset.paper_size || 'F4').toLowerCase();
                if (orientationSelector) orientationSelector.value = (preset.orientation || 'portrait').toLowerCase();
                updatePaperSize();

                const borderCb = document.getElementById('use-border-checkbox');
                if (borderCb) borderCb.checked = !!preset.use_border;
                syncBorderState(!!preset.use_border);

                if (preset.border_type) {
                    changeFrame(preset.border_type);
                }

                const presetWordInput = document.getElementById('preset-word-id-input');
                const presetDocxNote = document.getElementById('preset-docx-applied-note');
                const presetDocxText = document.getElementById('preset-docx-applied-text');
                if (preset.is_custom && preset.has_docx && preset.id) {
                    if (presetWordInput) presetWordInput.value = preset.id;
                    if (presetDocxNote && presetDocxText) {
                        presetDocxText.textContent = 'File .docx asli dari preset "' + preset.name + '" akan ikut diterapkan saat klik Simpan.';
                        presetDocxNote.classList.remove('d-none');
                    }
                } else {
                    if (presetWordInput) presetWordInput.value = '';
                    if (presetDocxNote) presetDocxNote.classList.add('d-none');
                }

                // Cek placeholder wajib agar admin tahu jika file asli Word belum memuat token [NOMOR_SURAT] dkk.
                const placeholderHint = document.getElementById('preset-placeholder-hint');
                const placeholderHintText = document.getElementById('preset-placeholder-hint-text');
                if (placeholderHint && placeholderHintText) {
                    const rawPresetHtml = preset.html || '';
                    const missing = ['[NOMOR_SURAT]', '[TANGGAL_TERBIT]', '[PIMPINAN_NAMA]'].filter(tok => !rawPresetHtml.includes(tok));
                    if (missing.length > 0) {
                        placeholderHintText.textContent = 'Info: Preset ini belum memuat variabel wajib ' + missing.join(', ') + '. Sisipkan lewat Panel Data Otomatis di bawah sebelum klik Simpan.';
                        placeholderHint.classList.remove('d-none');
                    } else {
                        placeholderHint.classList.add('d-none');
                    }
                }

                if (typeof $ !== 'undefined') {
                    $('#presetModal').modal('hide');
                }
            } catch (e) {
                alert('Terjadi kesalahan saat mengaplikasikan preset: ' + e.message);
            }
        }
    }

    function insertVar(val) {
        if (!editorInstance) {
            alert('Editor belum siap.');
            return;
        }
        editorInstance.execCommand('mceInsertContent', false, `<span class="var-badge" contenteditable="false">${val}</span>&nbsp;`);
    }

    function insertGarisKop() {
        if (!editorInstance) {
            alert('Editor belum siap.');
            return;
        }
        const htmlLined = '<hr style="border: none; border-top: 3px solid black; border-bottom: 1px solid black; height: 4px; background: transparent; margin: 4px 0 8px 0;">';
        editorInstance.execCommand('mceInsertContent', false, htmlLined);
    }

    function processVariablesForView(html) {
        if (!html) return '';
        if (config.logoUrl) {
            html = html.replace(/\[LOGO_DINAS\]/g, `<img src="${config.logoUrl}" data-logo="1" style="width:70px; height:auto; display:inline-block;" contenteditable="false">`);
        }
        return html.replace(/\[([A-Z0-9_:]+)\]/g, function (match, p1) {
            if (p1 === 'LOGO_DINAS') return match;
            return `<span class="var-badge" contenteditable="false">[${p1}]</span>`;
        });
    }

    function revertVariablesForSave(html) {
        if (!html) return '';

        try {
            const container = document.createElement('div');
            container.innerHTML = html;

            container.querySelectorAll('.var-badge').forEach(badge => {
                const tokenMatch = (badge.textContent || '').match(/\[[A-Z0-9_:]+\]/);
                if (tokenMatch) {
                    badge.replaceWith(document.createTextNode(tokenMatch[0]));
                }
            });

            container.querySelectorAll('img').forEach(img => {
                const isLogoAttr = img.getAttribute('data-logo') === '1';
                const src = img.getAttribute('src') || '';
                if (isLogoAttr || (config.logoUrl && src === config.logoUrl)) {
                    img.replaceWith(document.createTextNode('[LOGO_DINAS]'));
                }
            });

            return container.innerHTML;
        } catch (e) {
            if (config.logoUrl) {
                html = html.replace(/<img[^>]*data-logo=["']?1["']?[^>]*>/gi, '[LOGO_DINAS]');
                const escapedUrl = config.logoUrl.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                const regex = new RegExp(`<img[^>]*src=["']${escapedUrl}["'][^>]*>`, 'gi');
                html = html.replace(regex, '[LOGO_DINAS]');
            }
            html = html.replace(/<span[^>]*class="[^"]*var-badge[^"]*"[^>]*>\[([A-Z0-9_:]+)\]<\/span>/g, '[$1]');
            return html;
        }
    }

    function getCurrentTemplateHtml() {
        const raw = editorInstance
            ? editorInstance.getContent()
            : (document.getElementById('editor-canvas')?.innerHTML || '');
        return revertVariablesForSave(raw);
    }

    function submitTemplate() {
        const input = document.getElementById('template-input');
        const form = document.getElementById('template-form');
        if (!input || !form) return;

        if (!editorInstance) {
            if (!confirm('Editor visual tidak termuat sempurna. Tetap simpan konten saat ini?')) {
                return;
            }
        }

        input.value = getCurrentTemplateHtml();
        form.submit();
    }

    function openLivePreview() {
        if (!config.previewUrl) return;

        const iframe = document.getElementById('live-preview-iframe');
        const label = document.getElementById('live-preview-meta');
        if (!iframe) return;

        const paperSize = document.getElementById('paper-size-input')?.value || 'F4';
        const orientation = document.getElementById('orientation-input')?.value || 'portrait';
        const useBorder = document.getElementById('use-border-input')?.value || '0';
        const borderType = document.getElementById('border-type-input')?.value || 'default';
        const useWatermark = document.getElementById('use-watermark-input')?.value || '0';

        // Sesuaikan dimensi fisik iframe agar identik 1:1 dengan RenderHtmlAction
        const dims = {
            'A4': { w: '210mm', h: '297mm' },
            'F4': { w: '215mm', h: '330mm' },
            'A3': { w: '297mm', h: '420mm' },
            'LETTER': { w: '215.9mm', h: '279.4mm' }
        }[paperSize.toUpperCase()] || { w: '215mm', h: '330mm' };

        iframe.style.width = orientation === 'landscape' ? dims.h : dims.w;
        iframe.style.height = orientation === 'landscape' ? dims.w : dims.h;
        applyPreviewZoom(orientation === 'landscape' ? 0.65 : 0.72);

        if (label) {
            label.textContent = `${paperSize.toUpperCase()} · ${orientation === 'landscape' ? 'Landscape' : 'Portrait'}` + (useBorder === '1' ? ' · Berbingkai' : '');
        }

        iframe.srcdoc = '<div style="display:flex;align-items:center;justify-content:center;height:100vh;font-family:sans-serif;color:#555;">Merender pratinjau cetak F4...</div>';
        $('#livePreviewModal').modal('show');

        fetch(config.previewUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': config.csrfToken
            },
            body: JSON.stringify({
                template_html: getCurrentTemplateHtml(),
                paper_size: paperSize,
                orientation: orientation,
                use_border: useBorder,
                border_type: borderType,
                use_watermark: useWatermark
            })
        })
            .then(r => r.json())
            .then(data => {
                if (data.success && data.html) {
                    iframe.srcdoc = data.html;
                } else {
                    iframe.srcdoc = '<p style="color:red;text-align:center;margin-top:30px;font-family:sans-serif;">Gagal merender preview.</p>';
                }
            })
            .catch(err => {
                iframe.srcdoc = `<p style="color:red;text-align:center;margin-top:30px;font-family:sans-serif;">Error: ${err.message}</p>`;
            });
    }

    function applyPreviewZoom(scale) {
        previewScale = Math.min(Math.max(scale, 0.4), 1.2);
        const iframe = document.getElementById('live-preview-iframe');
        const zoomText = document.getElementById('preview-zoom-text');
        if (iframe) iframe.style.transform = `scale(${previewScale})`;
        if (zoomText) zoomText.textContent = `${Math.round(previewScale * 100)}%`;
    }

    function zoomLivePreview(delta) {
        applyPreviewZoom(previewScale + delta);
    }

    function toggleUploadPresetPanel() {
        const panel = document.getElementById('upload-preset-panel');
        if (!panel) return;
        panel.classList.toggle('d-none');

        if (!panel.classList.contains('d-none')) {
            const curPaper = (document.getElementById('paper-size-input')?.value || 'F4').toUpperCase();
            const curOrient = (document.getElementById('orientation-input')?.value || 'portrait').toLowerCase();
            const curBorder = document.getElementById('use-border-input')?.value === '1';
            const curBorderType = document.getElementById('border-type-input')?.value || 'default';

            const pPaper = document.getElementById('preset-paper-size');
            const pOrient = document.getElementById('preset-orientation');
            const pBorder = document.getElementById('preset-use-border');
            const pBorderType = document.getElementById('preset-border-type');

            if (pPaper) pPaper.value = curPaper;
            if (pOrient) pOrient.value = curOrient;
            if (pBorder) pBorder.checked = curBorder;
            if (pBorderType) pBorderType.value = curBorderType === 'pkbm' ? 'lkp' : curBorderType;
        }
    }

    function onPresetSourceChange() {
        const source = document.getElementById('preset-source-type')?.value || 'upload';
        const wrapper = document.getElementById('preset-file-wrapper');
        const fileInput = document.getElementById('preset-file-input');
        if (wrapper) {
            wrapper.style.display = source === 'upload' ? 'block' : 'none';
        }
        if (fileInput) {
            if (source === 'upload') {
                fileInput.setAttribute('required', 'required');
            } else {
                fileInput.removeAttribute('required');
            }
        }
    }

    function preparePresetForm() {
        const source = document.getElementById('preset-source-type')?.value || 'upload';
        const canvasInput = document.getElementById('preset-canvas-html');
        if (canvasInput && source === 'canvas') {
            canvasInput.value = getCurrentTemplateHtml();
        }
        const submitBtn = document.getElementById('btn-submit-preset');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...';
        }
        return true;
    }

    return {
        init: init,
        changeFrame: changeFrame,
        openPresetModal: openPresetModal,
        applyPreset: applyPreset,
        toggleUploadPresetPanel: toggleUploadPresetPanel,
        onPresetSourceChange: onPresetSourceChange,
        preparePresetForm: preparePresetForm,
        openLivePreview: openLivePreview,
        zoomLivePreview: zoomLivePreview
    };
})();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {
        TemplateEditor.init();
    });
} else {
    TemplateEditor.init();
}
