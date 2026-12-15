(function($) {
    'use strict';

    var NSOLFormBuilder = {
        fields: [],
        fieldIdCounter: 0,
        $previewArea: null,
        $titleInput: null,
        $saveBtn: null,
        $spinner: null,
        $status: null,
        formId: 0,
        settings: {},
        emailSettings: {},
        editingFieldId: null,

        init: function() {
            var $data = $('#nsol-form-data');
            this.$status = $('#nsol-save-status');
            this.$saveBtn = $('#nsol-save-form');
            this.$spinner = $('#nsol-save-spinner');
            this.bindEvents();
            if (!$data.length) return;

            this.formId = parseInt($data.data('form-id')) || 0;
            this.fields = $data.data('fields') || [];
            this.settings = $data.data('settings') || {};
            this.emailSettings = $data.data('email') || {};

            this.$previewArea = $('#nsol-form-preview-area');
            this.$titleInput = $('#nsol-form-title');
            this.$saveBtn = $('#nsol-save-form');
            this.$spinner = $('#nsol-save-spinner');
            this.$status = $('#nsol-save-status');

            this.initSortable();
            this.initDraggable();
            this.renderFields();
            this.initSettings();
            this.initBuilderUX();
        },

        isDirty: false,

        markDirty: function() {
            if (!$('#nsol-form-data').length) return;
            this.isDirty = true;
            this.$status.stop(true, true).show().removeClass('nsol-success nsol-error').addClass('nsol-unsaved').text('Unsaved changes');
        },

        markClean: function() {
            this.isDirty = false;
            this.$status.removeClass('nsol-unsaved');
        },

        initBuilderUX: function() {
            var self = this;

            // Keyboard activation of a field in the palette (mouse/touch clicks are handled by the drag code).
            $(document).on('click', '.nsol-draggable-field', function(e) {
                if (e.originalEvent && e.originalEvent.detail === 0) {
                    self.appendField($(this).data('field-type'));
                }
            });

            $('#nsol-field-search').on('input', function() {
                var term = $(this).val().toLowerCase();
                $('.nsol-draggable-field').each(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(term) !== -1);
                });
                $('.nsol-field-category').each(function() {
                    var any = $(this).find('.nsol-draggable-field').filter(function() { return this.style.display !== 'none'; }).length;
                    $(this).toggle(any > 0);
                });
            });

            $(document).on('click', '.nsol-move-up, .nsol-move-down', function() {
                var up = $(this).hasClass('nsol-move-up');
                var id = $(this).closest('.nsol-preview-field').data('field-id');
                var idx = self.getFieldIndex(id);
                var target = up ? idx - 1 : idx + 1;
                if (idx < 0 || target < 0 || target >= self.fields.length) return;
                var item = self.fields.splice(idx, 1)[0];
                self.fields.splice(target, 0, item);
                self.renderFields();
                self.markDirty();
                self.$previewArea.find('[data-field-id="' + id + '"] .' + (up ? 'nsol-move-up' : 'nsol-move-down')).trigger('focus');
            });

            // Clicking the body of a field opens its settings.
            this.$previewArea.on('click', '.nsol-field-preview-body', function() {
                $(this).closest('.nsol-preview-field').find('.nsol-edit-field').trigger('click');
            });

            this.$titleInput.on('input', function() { self.markDirty(); });

            $(document).on('keydown', function(e) {
                if ((e.ctrlKey || e.metaKey) && String(e.key).toLowerCase() === 's') {
                    e.preventDefault();
                    if ($('#nsol-field-settings-modal').hasClass('active')) self.saveFieldSettings();
                    if (!self.$saveBtn.prop('disabled')) self.saveForm();
                }
                if (e.key === 'Escape') {
                    $('.nsol-modal-overlay').removeClass('active');
                    self.editingFieldId = null;
                }
            });

            $(window).on('beforeunload', function(e) {
                if (self.isDirty) {
                    e.preventDefault();
                    return '';
                }
            });
        },

        appendField: function(type) {
            var field = this.addField(type);
            if (!field) return;
            this.renderFields();
            this.markDirty();
            var el = this.$previewArea.find('[data-field-id="' + field.id + '"]').addClass('nsol-field-highlight')[0];
            if (el) {
                el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                setTimeout(function() { $(el).removeClass('nsol-field-highlight'); }, 1200);
            }
        },

        // Small non-blocking notification, optionally with an action (e.g. Undo).
        toast: function(message, type, actionLabel, action) {
            $('.nsol-toast').remove();
            var $toast = $('<div class="nsol-toast" role="status"></div>').addClass('nsol-toast-' + (type || 'success'));
            $('<span></span>').text(message).appendTo($toast);
            if (actionLabel) {
                $('<button type="button" class="button-link"></button>').text(actionLabel).on('click', function() {
                    action();
                    $toast.remove();
                }).appendTo($toast);
            }
            $toast.appendTo('body');
            setTimeout(function() { $toast.fadeOut(300, function() { $toast.remove(); }); }, actionLabel ? 8000 : 3500);
        },

        // AJAX wrapper that always tells the user when something fails.
        request: function(data, onSuccess) {
            var self = this;
            data.nonce = nsolFormBuilder.nonce;
            return $.post(nsolFormBuilder.ajaxUrl, data, function(response) {
                if (response && response.success) {
                    onSuccess(response.data);
                } else {
                    self.toast((response && response.data && response.data.message) || nsolFormBuilder.i18n.error, 'error');
                }
            }, 'json').fail(function() {
                self.toast(nsolFormBuilder.i18n.error, 'error');
            });
        },

        download: function(content, filename, mime) {
            var link = document.createElement('a');
            link.href = URL.createObjectURL(new Blob([content], { type: mime }));
            link.download = filename;
            link.click();
            URL.revokeObjectURL(link.href);
        },

        initDraggable: function() {
            var self = this;
            var $body = $('body');
            var $ghost = null;
            var ghostData = null;

            function getPos(e) {
                if (e.originalEvent && e.originalEvent.touches && e.originalEvent.touches[0]) {
                    return { x: e.originalEvent.touches[0].clientX, y: e.originalEvent.touches[0].clientY };
                }
                if (e.originalEvent && e.originalEvent.changedTouches && e.originalEvent.changedTouches[0]) {
                    return { x: e.originalEvent.changedTouches[0].clientX, y: e.originalEvent.changedTouches[0].clientY };
                }
                return { x: e.clientX, y: e.clientY };
            }

            function startDrag(e) {
                if (e.button && e.button !== 0) return;
                var $origin = $(this);
                var type = $origin.data('field-type');
                if (!type) return;

                e.preventDefault();

                var pos = getPos(e);
                var offset = $origin.offset();
                ghostData = {
                    type: type,
                    offsetX: pos.x - offset.left,
                    offsetY: pos.y - offset.top,
                    originW: $origin.outerWidth(),
                    startX: pos.x,
                    startY: pos.y
                };

                $ghost = $origin.clone()
                    .addClass('nsol-drag-ghost')
                    .css({
                        position: 'fixed', zIndex: 100000, pointerEvents: 'none',
                        opacity: 0.85, width: ghostData.originW,
                        left: (pos.x - ghostData.offsetX) + 'px',
                        top: (pos.y - ghostData.offsetY) + 'px',
                        transform: 'scale(1.05)',
                        boxShadow: '0 6px 20px rgba(0,0,0,0.15)'
                    })
                    .appendTo($body);
            }

            function moveDrag(e) {
                if (!$ghost) return;
                var pos = getPos(e);
                $ghost.css({
                    left: (pos.x - ghostData.offsetX) + 'px',
                    top: (pos.y - ghostData.offsetY) + 'px'
                });

                var $preview = self.$previewArea;
                var rect = $preview[0].getBoundingClientRect();
                if (pos.x >= rect.left && pos.x <= rect.right &&
                    pos.y >= rect.top && pos.y <= rect.bottom) {
                    $ghost.addClass('nsol-drag-over');
                    $preview.addClass('nsol-drop-target');
                } else {
                    $ghost.removeClass('nsol-drag-over');
                    $preview.removeClass('nsol-drop-target');
                }
            }

            function endDrag(e) {
                if (!$ghost) return;
                var pos = getPos(e);
                var data = ghostData;
                $ghost.remove();
                $ghost = null;
                ghostData = null;
                self.$previewArea.removeClass('nsol-drop-target');

                if (Math.abs(pos.x - data.startX) < 6 && Math.abs(pos.y - data.startY) < 6) {
                    self.appendField(data.type);
                    return;
                }

                var $preview = self.$previewArea;
                var rect = $preview[0].getBoundingClientRect();
                var isOver = pos.x >= rect.left && pos.x <= rect.right &&
                             pos.y >= rect.top && pos.y <= rect.bottom;

                if (isOver && data && data.type) {
                    var field = self.addField(data.type);
                    if (field) {
                        self.$previewArea.find('.nsol-empty-preview').remove();
                        var $rendered = $(self.renderSingleField(field, self.fields.length - 1));

                        var $items = self.$previewArea.children('.nsol-preview-field');
                        var insertIdx = $items.length;
                        for (var i = 0; i < $items.length; i++) {
                            var itemRect = $items[i].getBoundingClientRect();
                            var midY = itemRect.top + itemRect.height / 2;
                            if (pos.y < midY) {
                                insertIdx = i;
                                break;
                            }
                        }

                        if (insertIdx >= $items.length) {
                            self.$previewArea.append($rendered);
                        } else {
                            self.$previewArea.children().eq(insertIdx).before($rendered);
                        }

                        self.$previewArea.sortable('refresh');
                        self.updateFieldOrder();
                        self.markDirty();
                    }
                }
            }

            $body.on('mousedown', '.nsol-draggable-field', startDrag);
            $body.on('touchstart', '.nsol-draggable-field', startDrag);
            $(document).on('mousemove', moveDrag);
            $(document).on('touchmove', moveDrag);
            $(document).on('mouseup', endDrag);
            $(document).on('touchend', endDrag);
        },

        initSortable: function() {
            var self = this;
            this.$previewArea.sortable({
                items: '> *',
                handle: '.nsol-field-header',
                cancel: '.nsol-field-header-actions, input, textarea, select, button',
                placeholder: 'nsol-preview-field nsol-field-placeholder',
                axis: 'y',
                tolerance: 'pointer',
                update: function() {
                    self.updateFieldOrder();
                    self.markDirty();
                }
            });
        },

        bindEvents: function() {
            var self = this;

            this.$saveBtn.on('click', function(e) {
                e.preventDefault();
                self.saveForm();
            });

            $(document).on('click', '.nsol-edit-field', function() {
                var $field = $(this).closest('.nsol-preview-field');
                var id = $field.data('field-id');
                if (!id) {
                    id = $field.index();
                    if (typeof id === 'number' && self.fields[id]) {
                        id = self.fields[id].id;
                    }
                }
                if (id) {
                    self.openFieldSettings(id, $field);
                }
            });

            $(document).on('click', '.nsol-delete-field', function() {
                var $field = $(this).closest('.nsol-preview-field');
                var id = $field.data('field-id');
                var field = self.getFieldById(id) || self.getFieldByDomRef($field);
                if (field) self.deleteField(field.id);
            });

            $(document).on('click', '.nsol-duplicate-field', function() {
                var $field = $(this).closest('.nsol-preview-field');
                var id = $field.data('field-id');
                var field = self.getFieldById(id);
                if (!field) field = self.getFieldByDomRef($field);
                if (field) self.duplicateField(field.id);
            });

            $('#nsol-modal-save-btn').on('click', function() {
                self.saveFieldSettings();
            });

            $('#nsol-modal-close-btn, .nsol-modal-close').on('click', function() {
                self.closeFieldSettings();
            });

            $('#nsol-toggle-settings').on('click', function() {
                self.initSettings(); // refresh the email-field list with fields added since page load
                $('#nsol-form-settings-modal').addClass('active');
            });

            $('#nsol-form-settings-close, #nsol-form-settings-modal .nsol-modal-close').on('click', function() {
                $('#nsol-form-settings-modal').removeClass('active');
            });

            $('#nsol-form-settings-save').on('click', function() {
                self.saveFormSettings();
            });

            $('.nsol-copy-shortcode').on('click', function() {
                var text = $(this).data('shortcode');
                var done = function() { self.toast('Shortcode copied. Paste it into any page or post.'); };
                var fallback = function() {
                    var $tmp = $('<textarea></textarea>').val(text).appendTo('body').trigger('select');
                    document.execCommand('copy');
                    $tmp.remove();
                    done();
                };
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(text).then(done, fallback);
                } else {
                    fallback();
                }
            });

            $('.nsol-export-form-btn').on('click', function() {
                var formId = $(this).data('form-id') || self.formId;
                if (formId) self.exportForm(formId);
            });

            $('#nsol-export-form-btn').on('click', function() {
                if (self.formId) self.exportForm(self.formId);
            });

            $('#nsol-import-form-btn').on('click', function() {
                $('#nsol-import-form input[type="file"]').click();
            });

            $('#nsol-import-form input[type="file"]').on('change', function() {
                if (this.files.length) self.importForm(this);
            });

            $('.nsol-settings-tab-nav a').on('click', function(e) {
                e.preventDefault();
                var tab = $(this).data('tab');
                $('.nsol-settings-tab-nav a').removeClass('active');
                $(this).addClass('active');
                $('.nsol-settings-panel').removeClass('active');
                $('#nsol-settings-' + tab).addClass('active');
            });

            $(document).on('click', '.nsol-mark-btn', function() {
                var entryId = $(this).data('entry-id');
                var status = $(this).data('status');
                self.markEntry(entryId, status);
            });

            $(document).on('click', '.nsol-delete-entry-btn', function() {
                var entryId = $(this).data('entry-id');
                if (confirm(nsolFormBuilder.i18n.confirmDeleteEntry)) {
                    self.deleteEntry(entryId, $(this).data('redirect'));
                }
            });

            $('#nsol-export-csv').on('click', function() {
                self.exportEntries($(this).data('form-id'), 'csv', $(this).data('status'));
            });

            $('#nsol-export-json').on('click', function() {
                self.exportEntries($(this).data('form-id'), 'json', $(this).data('status'));
            });

            $('#nsol-select-all').on('click', function() {
                $('.nsol-entry-checkbox').prop('checked', this.checked);
            });

            $('#nsol-bulk-apply').on('click', function() {
                var action = $('#nsol-bulk-action').val();
                var ids = [];
                $('.nsol-entry-checkbox:checked').each(function() {
                    ids.push($(this).val());
                });
                if (!action || !ids.length) {
                    self.toast(!action ? 'Choose a bulk action first.' : 'Select at least one entry.', 'error');
                    return;
                }
                self.bulkEntries(ids, action);
            });
        },

        addField: function(type) {
            var defaultField = this.getDefaultField(type);
            if (defaultField) {
                this.fields.push(defaultField);
            }
            return defaultField;
        },

        getDefaultField: function(type) {
            var types = {
                'text': { placeholder: '', default_value: '', maxlength: '' },
                'email': { placeholder: '', default_value: '' },
                'number': { placeholder: '', default_value: '', min: '', max: '', step: '' },
                'phone': { placeholder: '', default_value: '' },
                'url': { placeholder: '', default_value: '' },
                'textarea': { placeholder: '', default_value: '', rows: 4, maxlength: '' },
                'select': { options: ['Option 1', 'Option 2', 'Option 3'], placeholder: '' },
                'radio': { options: ['Option 1', 'Option 2', 'Option 3'], layout: 'vertical' },
                'checkbox': { options: ['Option 1', 'Option 2', 'Option 3'], layout: 'vertical' },
                'multiselect': { options: ['Option 1', 'Option 2', 'Option 3'] },
                'date': { placeholder: '', min_date: '', max_date: '', date_format: 'Y-m-d' },
                'time': { placeholder: '', interval: 30, format_24: false },
                'file': { max_size: 2, allowed_types: 'jpg,jpeg,png,pdf,doc,docx', max_files: 1 },
                'rating': { max_stars: 5, icon: 'star' },
                'heading': { heading_tag: 'h3', content: 'Section Heading' },
                'paragraph': { content: 'This is a descriptive paragraph for your form.' },
                'html': { content: '<div class="nsol-html-content">Your HTML content here.</div>' },
                'divider': { style: 'solid', color: '#dddddd' },
                'hidden': { default_value: '' },
                'captcha': {},
                'page_break': { prev_button: 'Previous', next_button: 'Next' },
                'likert': { rows: ['Row 1', 'Row 2', 'Row 3'], columns: ['Strongly Disagree', 'Disagree', 'Neutral', 'Agree', 'Strongly Agree'] },
                'nps': { scale_from: 0, scale_to: 10, low_label: 'Not Likely', high_label: 'Extremely Likely' },
                'signature': { width: 400, height: 150, background_color: '#ffffff' },
            };

            var labels = {
                'text': 'Single Line Text',
                'email': 'Email',
                'number': 'Number',
                'phone': 'Phone',
                'url': 'URL',
                'textarea': 'Paragraph Text',
                'select': 'Dropdown',
                'radio': 'Radio Buttons',
                'checkbox': 'Checkboxes',
                'multiselect': 'Multi-Select',
                'date': 'Date',
                'time': 'Time',
                'file': 'File Upload',
                'rating': 'Rating',
                'heading': 'Heading',
                'paragraph': 'Paragraph',
                'html': 'HTML Content',
                'divider': 'Divider',
                'hidden': 'Hidden Field',
                'captcha': 'Math CAPTCHA',
                'page_break': 'Page Break',
                'likert': 'Likert Scale',
                'nps': 'NPS Score',
                'signature': 'Signature',
            };

            var icons = {
                'text': 'editor-textcolor', 'email': 'email', 'number': 'editor-ol',
                'phone': 'phone', 'url': 'admin-links', 'textarea': 'editor-paragraph',
                'select': 'menu', 'radio': 'marker', 'checkbox': 'yes',
                'multiselect': 'editor-justify', 'date': 'calendar', 'time': 'clock',
                'file': 'upload', 'rating': 'star-filled', 'heading': 'heading',
                'paragraph': 'editor-paragraph', 'html': 'editor-code', 'divider': 'minus',
                'hidden': 'hidden', 'captcha': 'admin-network', 'page_break': 'admin-page',
                'likert': 'grid-view', 'nps': 'chart-bar', 'signature': 'edit',
            };

            if (!types[type]) return null;

            this.fieldIdCounter++;
            var id = 'field_' + Date.now() + '_' + this.fieldIdCounter;
            var label = labels[type] || type;

            return $.extend({
                id: id,
                type: type,
                label: label,
                required: false,
                css_class: '',
                column_width: 'full',
                icon: icons[type] || 'editor-textcolor',
                condition: {
                    enabled: false,
                    field_id: '',
                    operator: 'is',
                    value: ''
                }
            }, types[type] || {});
        },

        renderFields: function() {
            this.$previewArea.find('.nsol-preview-field').remove();
            if (this.fields.length === 0) {
                this.$previewArea.html('<div class="nsol-empty-preview"><span class="dashicons dashicons-arrow-left-alt"></span><p>Click or drag a field from the left to start your form.</p></div>');
                return;
            }
            $('.nsol-empty-preview').remove();
            for (var i = 0; i < this.fields.length; i++) {
                this.$previewArea.append(this.renderSingleField(this.fields[i], i));
            }
        },

        // Escape every string in a field before it is interpolated into preview markup (prevents stored XSS).
        escapeFieldForPreview: function(value) {
            var self = this;
            if (typeof value === 'string') {
                return self.escHtml(value);
            }
            if (Array.isArray(value)) {
                return value.map(function(v) { return self.escapeFieldForPreview(v); });
            }
            if (value && typeof value === 'object') {
                var out = {};
                Object.keys(value).forEach(function(k) { out[k] = self.escapeFieldForPreview(value[k]); });
                return out;
            }
            return value;
        },

        getFieldPreviewBody: function(field) {
            field = this.escapeFieldForPreview(field);
            if (!/^h[1-6]$/.test(field.heading_tag || 'h3')) {
                field.heading_tag = 'h3';
            }
            var type = field.type;
            var label = field.label || '';
            var required = field.required ? ' <span class="nsol-required">*</span>' : '';

            switch (type) {
                case 'text':
                case 'email':
                case 'phone':
                case 'url':
                    return '<label class="nsol-label">' + label + required + '</label><input type="' + (type === 'email' ? 'email' : type === 'phone' ? 'tel' : type === 'url' ? 'url' : 'text') + '" placeholder="' + (field.placeholder || '') + '" disabled />';
                case 'number':
                    return '<label class="nsol-label">' + label + required + '</label><input type="number" placeholder="' + (field.placeholder || '') + '" disabled />';
                case 'textarea':
                    return '<label class="nsol-label">' + label + required + '</label><textarea rows="' + (field.rows || 4) + '" placeholder="' + (field.placeholder || '') + '" disabled></textarea>';
                case 'select':
                    return '<label class="nsol-label">' + label + required + '</label><div class="nsol-fake-select"><span class="nsol-fake-select-text">' + (field.placeholder || 'Select...') + '</span><span class="nsol-fake-select-arrow"></span></div>';
                case 'radio':
                    var html = '<label class="nsol-label">' + label + required + '</label><div class="nsol-radio-group">';
                    var opts = field.options || ['Option 1', 'Option 2'];
                    for (var r = 0; r < opts.length; r++) {
                        html += '<label><input type="radio" disabled /> ' + opts[r] + '</label>';
                    }
                    return html + '</div>';
                case 'checkbox':
                    html = '<label class="nsol-label">' + label + required + '</label><div class="nsol-checkbox-group">';
                    var copts = field.options || ['Option 1', 'Option 2'];
                    for (var c = 0; c < copts.length; c++) {
                        html += '<label><input type="checkbox" disabled /> ' + copts[c] + '</label>';
                    }
                    return html + '</div>';
                case 'multiselect':
                    return '<label class="nsol-label">' + label + required + '</label><div class="nsol-fake-multiselect"><span class="nsol-fake-mselect-item">Option 1</span><span class="nsol-fake-mselect-item">Option 2</span><span class="nsol-fake-mselect-item">Option 3</span></div>';
                case 'date':
                    return '<label class="nsol-label">' + label + required + '</label><input type="date" value="' + (field.default_value || '') + '" disabled />';
                case 'time':
                    return '<label class="nsol-label">' + label + required + '</label><input type="time" value="' + (field.default_value || '') + '" disabled />';
                case 'file':
                    return '<label class="nsol-label">' + label + required + '</label><input type="file" disabled /><div class="nsol-file-upload-info"><small>Max size: ' + (field.max_size || 2) + ' MB</small></div>';
                case 'rating':
                    html = '<label class="nsol-label">' + label + required + '</label><div class="nsol-stars">';
                    var maxStars = field.max_stars || 5;
                    for (var s = 0; s < maxStars; s++) {
                        html += '<span class="nsol-star" style="color:#f5a623;">&#9733;</span>';
                    }
                    return html + '</div>';
                case 'heading':
                    var tag = field.heading_tag || 'h3';
                    return '<' + tag + ' style="margin:0;">' + (field.content || label) + '</' + tag + '>';
                case 'paragraph':
                    return '<p style="color:#555;">' + (field.content || label) + '</p>';
                case 'html':
                    return '<div style="padding:10px;background:#f9f9f9;border:1px dashed #ddd;border-radius:3px;font-size:12px;color:#999;">HTML Content</div>';
                case 'divider':
                    return '<hr style="border-color:' + (field.color || '#ddd') + ';" />';
                case 'hidden':
                    return '<div style="padding:8px;background:#f5f5f5;border:1px dashed #ddd;border-radius:3px;font-size:12px;color:#999;">Hidden Field: ' + label + '</div>';
                case 'captcha':
                    return '<label class="nsol-label">Math CAPTCHA' + required + '</label><input type="number" placeholder="Answer" disabled style="max-width:120px;" />';
                case 'page_break':
                    return '<div style="padding:20px;text-align:center;background:#f0f6fc;border:2px dashed #2271b1;border-radius:8px;"><span class="dashicons dashicons-admin-page" style="font-size:28px;width:28px;height:28px;color:#2271b1;"></span><br/><strong style="font-size:14px;">' + (field.label || 'Page Break') + '</strong><br/><span style="font-size:11px;color:#666;">New page starts after this divider</span></div>';
                case 'likert':
                    var rows = field.rows || ['Row 1', 'Row 2'];
                    var cols = field.columns || ['Strongly Disagree', 'Disagree', 'Agree', 'Strongly Agree'];
                    html = '<label class="nsol-label">' + label + required + '</label><table style="width:100%;border-collapse:collapse;font-size:11px;border:1px solid #e5e7eb;"><tr><td style="padding:4px;font-weight:600;"></td>';
                    for (var c = 0; c < cols.length; c++) {
                        html += '<td style="padding:4px;text-align:center;font-weight:600;background:#f9fafb;">' + cols[c] + '</td>';
                    }
                    html += '</tr>';
                    for (var r = 0; r < rows.length; r++) {
                        html += '<tr><td style="padding:4px;font-weight:500;border-top:1px solid #f0f0f1;">' + rows[r] + '</td>';
                        for (var c2 = 0; c2 < cols.length; c2++) {
                            html += '<td style="padding:4px;text-align:center;border-top:1px solid #f0f0f1;"><input type="radio" disabled /></td>';
                        }
                        html += '</tr>';
                    }
                    return html + '</table>';
                case 'nps':
                    html = '<label class="nsol-label">' + label + required + '</label><div style="display:flex;gap:4px;align-items:center;">';
                    var from = field.scale_from || 0;
                    var to = field.scale_to || 10;
                    for (var n = from; n <= to; n++) {
                        html += '<span style="width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;background:#f0f0f1;border:1px solid #e5e7eb;border-radius:6px;font-size:12px;font-weight:600;color:#667085;">' + n + '</span>';
                    }
                    return html + '</div><div style="display:flex;justify-content:space-between;font-size:11px;color:#667085;margin-top:4px;"><span>' + (field.low_label || 'Not Likely') + '</span><span>' + (field.high_label || 'Extremely Likely') + '</span></div>';
                case 'signature':
                    return '<label class="nsol-label">' + label + required + '</label><canvas style="width:100%;height:80px;background:' + (field.background_color || '#ffffff') + ';border:1.5px dashed #bbb;border-radius:6px;"></canvas><div style="font-size:11px;color:#999;margin-top:4px;">Sign above</div>';
                default:
                    return '<label class="nsol-label">' + label + required + '</label><input type="text" disabled />';
            }
        },

        renderSingleField: function(field, index) {
            var type = field.type;
            var icon = this.escHtml(field.icon || 'editor-textcolor');
            var label = this.escHtml(field.label || '');
            var widthClass = field.column_width && field.column_width !== 'full' ? ' nsol-field-width-' + this.escHtml(field.column_width) : '';
            var conditionIndicator = field.condition && field.condition.enabled ? '<span class="dashicons dashicons-admin-network" title="Conditional logic active" style="color:#2271b1;font-size:14px;width:14px;height:14px;"></span>' : '';

            return '<div class="nsol-preview-field' + widthClass + '" data-field-id="' + field.id + '" data-field-type="' + type + '">' +
                '<div class="nsol-field-header">' +
                    '<span class="nsol-field-type-icon"><span class="dashicons dashicons-' + icon + '"></span></span>' +
                    '<span class="nsol-field-header-label">' + label + '</span>' +
                    conditionIndicator +
                    '<span class="nsol-field-header-actions">' +
                        '<button type="button" class="nsol-move-up" title="Move up" aria-label="Move up"><span class="dashicons dashicons-arrow-up-alt2"></span></button>' +
                        '<button type="button" class="nsol-move-down" title="Move down" aria-label="Move down"><span class="dashicons dashicons-arrow-down-alt2"></span></button>' +
                        '<button type="button" class="nsol-edit-field" title="Edit" aria-label="Edit"><span class="dashicons dashicons-edit"></span></button>' +
                        '<button type="button" class="nsol-duplicate-field" title="Duplicate" aria-label="Duplicate"><span class="dashicons dashicons-admin-page"></span></button>' +
                        '<button type="button" class="nsol-delete-field" title="Delete" aria-label="Delete"><span class="dashicons dashicons-trash"></span></button>' +
                    '</span>' +
                '</div>' +
                '<div class="nsol-field-preview-body">' + this.getFieldPreviewBody(field) + '</div>' +
            '</div>';
        },

        updateFieldOrder: function() {
            var newFields = [];
            var self = this;
            this.$previewArea.find('.nsol-preview-field').each(function() {
                var id = $(this).data('field-id');
                var field = self.getFieldById(id);
                if (field) newFields.push(field);
            });
            if (newFields.length === this.fields.length) {
                this.fields = newFields;
            }
        },

        getFieldById: function(id) {
            for (var i = 0; i < this.fields.length; i++) {
                if (this.fields[i].id === id) return this.fields[i];
            }
            return null;
        },

        getFieldByDomRef: function($el) {
            var id = $el.data('field-id');
            if (id) {
                var f = this.getFieldById(id);
                if (f) return f;
            }
            var idx = $el.index();
            return this.fields[idx] || null;
        },

        getFieldIndex: function(id) {
            for (var i = 0; i < this.fields.length; i++) {
                if (this.fields[i].id === id) return i;
            }
            return -1;
        },

        openFieldSettings: function(fieldId, $el) {
            var field = this.getFieldById(fieldId);
            if (!field && $el) {
                field = this.getFieldByDomRef($el);
            }
            if (!field) return;
            if (!fieldId || fieldId !== field.id) {
                fieldId = field.id;
            }

            this.editingFieldId = fieldId;
            // Escaped copy used only for building the markup below.
            field = this.escapeFieldForPreview(field);
            var $body = $('#nsol-field-settings-body');
            var html = '';

            var fieldTypes = {
                'text': 'Single Line Text', 'email': 'Email', 'number': 'Number', 'phone': 'Phone',
                'url': 'URL', 'textarea': 'Paragraph Text', 'select': 'Dropdown', 'radio': 'Radio Buttons',
                'checkbox': 'Checkboxes', 'multiselect': 'Multi-Select', 'date': 'Date', 'time': 'Time',
                'file': 'File Upload', 'rating': 'Rating', 'heading': 'Heading', 'paragraph': 'Paragraph',
                'html': 'HTML Content', 'divider': 'Divider', 'hidden': 'Hidden Field', 'captcha': 'Math CAPTCHA',
                'page_break': 'Page Break', 'likert': 'Likert Scale', 'nps': 'NPS Score', 'signature': 'Signature'
            };

            var skipLabel = ['html', 'divider', 'heading', 'paragraph', 'hidden', 'captcha', 'page_break'];

            html += '<table class="form-table">';
            html += '<tr><th>Field Type</th><td><strong>' + (fieldTypes[field.type] || field.type) + '</strong></td></tr>';

            if (skipLabel.indexOf(field.type) === -1) {
                html += '<tr><th><label for="fs-label">Label</label></th><td><input type="text" id="fs-label" class="large-text" value="' + (field.label) + '" /></td></tr>';
                html += '<tr><th><label for="fs-required">Required</label></th><td><input type="checkbox" id="fs-required" value="1" ' + (field.required ? 'checked' : '') + ' /></td></tr>';
            }

            if (field.type === 'heading') {
                html += '<tr><th><label for="fs-content">Heading Text</label></th><td><input type="text" id="fs-content" class="large-text" value="' + (field.content || '') + '" /></td></tr>';
                html += '<tr><th><label for="fs-heading-tag">HTML Tag</label></th><td><select id="fs-heading-tag"><option value="h1"' + (field.heading_tag === 'h1' ? ' selected' : '') + '>H1</option><option value="h2"' + (field.heading_tag === 'h2' ? ' selected' : '') + '>H2</option><option value="h3"' + (field.heading_tag === 'h3' ? ' selected' : '') + '>H3</option><option value="h4"' + (field.heading_tag === 'h4' ? ' selected' : '') + '>H4</option><option value="h5"' + (field.heading_tag === 'h5' ? ' selected' : '') + '>H5</option></select></td></tr>';
            }

            if (field.type === 'paragraph' || field.type === 'html') {
                html += '<tr><th><label for="fs-content">Content</label></th><td><textarea id="fs-content" rows="5" class="large-text">' + (field.content || '') + '</textarea></td></tr>';
            }

            if (['text', 'email', 'phone', 'url', 'number', 'textarea', 'date', 'time'].indexOf(field.type) !== -1) {
                html += '<tr><th><label for="fs-placeholder">Placeholder</label></th><td><input type="text" id="fs-placeholder" class="large-text" value="' + (field.placeholder || '') + '" /></td></tr>';
            }

            if (['text', 'email', 'phone', 'url', 'number', 'hidden'].indexOf(field.type) !== -1) {
                html += '<tr><th><label for="fs-default">Default Value</label></th><td><input type="text" id="fs-default" class="large-text" value="' + (field.default_value || '') + '" /></td></tr>';
            }

            if (field.type === 'textarea') {
                html += '<tr><th><label for="fs-rows">Rows</label></th><td><input type="number" id="fs-rows" value="' + (field.rows || 4) + '" min="1" /></td></tr>';
                html += '<tr><th><label for="fs-maxlength">Max Length</label></th><td><input type="number" id="fs-maxlength" value="' + (field.maxlength || '') + '" min="0" /></td></tr>';
            }

            if (field.type === 'number') {
                html += '<tr><th><label for="fs-min">Minimum</label></th><td><input type="number" id="fs-min" value="' + (field.min || '') + '" /></td></tr>';
                html += '<tr><th><label for="fs-max">Maximum</label></th><td><input type="number" id="fs-max" value="' + (field.max || '') + '" /></td></tr>';
                html += '<tr><th><label for="fs-step">Step</label></th><td><input type="number" id="fs-step" value="' + (field.step || '') + '" step="any" /></td></tr>';
            }

            if (['text', 'email', 'number', 'phone', 'url'].indexOf(field.type) !== -1) {
                html += '<tr><th><label for="fs-maxlength">Max Length</label></th><td><input type="number" id="fs-maxlength" value="' + (field.maxlength || '') + '" min="0" /></td></tr>';
            }

            if (['select', 'radio', 'checkbox', 'multiselect'].indexOf(field.type) !== -1) {
                var opts = field.options || [];
                var optsStr = opts.join('\n');
                html += '<tr><th><label for="fs-options">Options (one per line)</label></th><td><textarea id="fs-options" rows="5" class="large-text">' + (optsStr) + '</textarea></td></tr>';
            }

            if (field.type === 'radio' || field.type === 'checkbox') {
                html += '<tr><th><label for="fs-layout">Layout</label></th><td><select id="fs-layout"><option value="vertical"' + (field.layout === 'vertical' ? ' selected' : '') + '>Vertical</option><option value="horizontal"' + (field.layout === 'horizontal' ? ' selected' : '') + '>Horizontal</option></select></td></tr>';
            }

            if (field.type === 'file') {
                html += '<tr><th><label for="fs-max-size">Max Size (MB)</label></th><td><input type="number" id="fs-max-size" value="' + (field.max_size || 2) + '" min="1" step="0.5" /></td></tr>';
                html += '<tr><th><label for="fs-allowed-types">Allowed Types</label></th><td><input type="text" id="fs-allowed-types" class="large-text" value="' + (field.allowed_types || 'jpg,jpeg,png,pdf,doc,docx') + '" /><p class="description">Comma-separated file extensions</p></td></tr>';
                html += '<tr><th><label for="fs-max-files">Max Files</label></th><td><input type="number" id="fs-max-files" value="' + (field.max_files || 1) + '" min="1" /></td></tr>';
            }

            if (field.type === 'date') {
                html += '<tr><th><label for="fs-min-date">Min Date</label></th><td><input type="date" id="fs-min-date" value="' + (field.min_date || '') + '" /></td></tr>';
                html += '<tr><th><label for="fs-max-date">Max Date</label></th><td><input type="date" id="fs-max-date" value="' + (field.max_date || '') + '" /></td></tr>';
            }

            if (field.type === 'rating') {
                html += '<tr><th><label for="fs-max-stars">Max Stars</label></th><td><input type="number" id="fs-max-stars" value="' + (field.max_stars || 5) + '" min="1" max="10" /></td></tr>';
            }

            if (field.type === 'divider') {
                html += '<tr><th><label for="fs-style">Style</label></th><td><select id="fs-style"><option value="solid"' + (field.style === 'solid' ? ' selected' : '') + '>Solid</option><option value="dashed"' + (field.style === 'dashed' ? ' selected' : '') + '>Dashed</option><option value="dotted"' + (field.style === 'dotted' ? ' selected' : '') + '>Dotted</option></select></td></tr>';
                html += '<tr><th><label for="fs-color">Color</label></th><td><input type="text" id="fs-color" class="nsol-color-picker" value="' + (field.color || '#dddddd') + '" /></td></tr>';
            }

            if (field.type === 'page_break') {
                html += '<tr><th><label for="fs-prev">Previous Button Text</label></th><td><input type="text" id="fs-prev" value="' + (field.prev_button || 'Previous') + '" /></td></tr>';
                html += '<tr><th><label for="fs-next">Next Button Text</label></th><td><input type="text" id="fs-next" value="' + (field.next_button || 'Next') + '" /></td></tr>';
            }

            if (field.type === 'likert') {
                var likertRows = field.rows || ['Row 1', 'Row 2', 'Row 3'];
                var likertCols = field.columns || ['Strongly Disagree', 'Disagree', 'Neutral', 'Agree', 'Strongly Agree'];
                html += '<tr><th><label for="fs-likert-rows">Rows (one per line)</label></th><td><textarea id="fs-likert-rows" rows="4" class="large-text">' + (likertRows.join('\n')) + '</textarea></td></tr>';
                html += '<tr><th><label for="fs-likert-cols">Columns (one per line)</label></th><td><textarea id="fs-likert-cols" rows="4" class="large-text">' + (likertCols.join('\n')) + '</textarea></td></tr>';
            }

            if (field.type === 'nps') {
                html += '<tr><th><label for="fs-nps-from">Scale From</label></th><td><input type="number" id="fs-nps-from" value="' + (field.scale_from || 0) + '" min="0" max="10" /></td></tr>';
                html += '<tr><th><label for="fs-nps-to">Scale To</label></th><td><input type="number" id="fs-nps-to" value="' + (field.scale_to || 10) + '" min="0" max="10" /></td></tr>';
                html += '<tr><th><label for="fs-nps-low">Low Label</label></th><td><input type="text" id="fs-nps-low" class="large-text" value="' + (field.low_label || 'Not Likely') + '" /></td></tr>';
                html += '<tr><th><label for="fs-nps-high">High Label</label></th><td><input type="text" id="fs-nps-high" class="large-text" value="' + (field.high_label || 'Extremely Likely') + '" /></td></tr>';
            }

            if (field.type === 'signature') {
                html += '<tr><th><label for="fs-sig-width">Canvas Width (px)</label></th><td><input type="number" id="fs-sig-width" value="' + (field.width || 400) + '" min="100" step="50" /></td></tr>';
                html += '<tr><th><label for="fs-sig-height">Canvas Height (px)</label></th><td><input type="number" id="fs-sig-height" value="' + (field.height || 150) + '" min="50" step="10" /></td></tr>';
                html += '<tr><th><label for="fs-sig-bg">Background Color</label></th><td><input type="text" id="fs-sig-bg" class="nsol-color-picker" value="' + (field.background_color || '#ffffff') + '" /></td></tr>';
            }

            html += '<tr><th><label for="fs-css-class">CSS Class</label></th><td><input type="text" id="fs-css-class" class="large-text" value="' + (field.css_class || '') + '" /></td></tr>';

            html += '<tr><th><label for="fs-column-width">Column Width</label></th><td><select id="fs-column-width"><option value="full"' + (field.column_width === 'full' ? ' selected' : '') + '>Full Width</option><option value="half"' + (field.column_width === 'half' ? ' selected' : '') + '>1/2 Width</option><option value="third"' + (field.column_width === 'third' ? ' selected' : '') + '>1/3 Width</option><option value="two-thirds"' + (field.column_width === 'two-thirds' ? ' selected' : '') + '>2/3 Width</option></select></td></tr>';

            html += '</table>';

            html += '<h4>Conditional Logic</h4>';
            html += '<table class="form-table">';
            html += '<tr><th><label for="fs-condition-enable">Enable</label></th><td><input type="checkbox" id="fs-condition-enable" value="1" ' + (field.condition && field.condition.enabled ? 'checked' : '') + ' /></td></tr>';
            html += '<tr class="nsol-condition-row"><th>Condition</th><td>';
            html += '<select id="fs-condition-field"><option value="">Select field...</option>';
            for (var i = 0; i < this.fields.length; i++) {
                if (this.fields[i].id !== fieldId) {
                    html += '<option value="' + this.fields[i].id + '" ' + (field.condition && field.condition.field_id === this.fields[i].id ? 'selected' : '') + '>' + this.escHtml(this.fields[i].label) + '</option>';
                }
            }
            html += '</select> ';
            html += '<select id="fs-condition-operator"><option value="is"' + (field.condition && field.condition.operator === 'is' ? ' selected' : '') + '>Is</option><option value="is_not"' + (field.condition && field.condition.operator === 'is_not' ? ' selected' : '') + '>Is Not</option><option value="contains"' + (field.condition && field.condition.operator === 'contains' ? ' selected' : '') + '>Contains</option><option value="empty"' + (field.condition && field.condition.operator === 'empty' ? ' selected' : '') + '>Empty</option><option value="not_empty"' + (field.condition && field.condition.operator === 'not_empty' ? ' selected' : '') + '>Not Empty</option></select> ';
            html += '<input type="text" id="fs-condition-value" placeholder="Value" value="' + (field.condition && field.condition.value || '') + '" />';
            html += '</td></tr>';
            html += '</table>';

            $body.html(html);

            if ($('.nsol-color-picker').length) {
                $('.nsol-color-picker').wpColorPicker();
            }

            $('.nsol-condition-row').toggle(field.condition && field.condition.enabled);
            $('#fs-condition-enable').on('change', function() {
                $('.nsol-condition-row').toggle(this.checked);
            });

            $('#nsol-field-settings-modal').addClass('active');
        },

        saveFieldSettings: function() {
            var field = this.getFieldById(this.editingFieldId);
            if (!field) return;

            var type = field.type;
            var skipLabel = ['html', 'divider', 'heading', 'paragraph', 'hidden', 'captcha', 'page_break'];

            if (skipLabel.indexOf(type) === -1) {
                field.label = $('#fs-label').val() || field.label;
                field.required = $('#fs-required').is(':checked');
            }

            if (['text', 'email', 'phone', 'url', 'number', 'textarea', 'date', 'time'].indexOf(type) !== -1) {
                field.placeholder = $('#fs-placeholder').val() || '';
            }

            if (['text', 'email', 'phone', 'url', 'number', 'hidden'].indexOf(type) !== -1) {
                field.default_value = $('#fs-default').val() || '';
            }

            if (['text', 'email', 'number', 'phone', 'url'].indexOf(type) !== -1) {
                field.maxlength = $('#fs-maxlength').val() || '';
            }

            if (type === 'textarea') {
                field.rows = parseInt($('#fs-rows').val()) || 4;
                field.maxlength = $('#fs-maxlength').val() || '';
            }

            if (type === 'number') {
                field.min = $('#fs-min').val() || '';
                field.max = $('#fs-max').val() || '';
                field.step = $('#fs-step').val() || '';
            }

            if (['select', 'radio', 'checkbox', 'multiselect'].indexOf(type) !== -1) {
                var optsText = $('#fs-options').val();
                field.options = optsText ? optsText.split('\n').map(function(s) { return s.trim(); }).filter(function(s) { return s.length > 0; }) : [];
            }

            if (type === 'radio' || type === 'checkbox') {
                field.layout = $('#fs-layout').val() || 'vertical';
            }

            if (type === 'file') {
                field.max_size = parseFloat($('#fs-max-size').val()) || 2;
                field.allowed_types = $('#fs-allowed-types').val() || 'jpg,jpeg,png,pdf,doc,docx';
                field.max_files = parseInt($('#fs-max-files').val()) || 1;
            }

            if (type === 'date') {
                field.min_date = $('#fs-min-date').val() || '';
                field.max_date = $('#fs-max-date').val() || '';
            }

            if (type === 'rating') {
                field.max_stars = parseInt($('#fs-max-stars').val()) || 5;
            }

            if (type === 'heading') {
                field.content = $('#fs-content').val() || '';
                field.heading_tag = $('#fs-heading-tag').val() || 'h3';
            }

            if (type === 'paragraph' || type === 'html') {
                field.content = $('#fs-content').val() || '';
            }

            if (type === 'divider') {
                field.style = $('#fs-style').val() || 'solid';
                field.color = $('#fs-color').val() || '#dddddd';
            }

            if (type === 'page_break') {
                field.prev_button = $('#fs-prev').val() || 'Previous';
                field.next_button = $('#fs-next').val() || 'Next';
            }

            if (type === 'likert') {
                var rowsText = $('#fs-likert-rows').val();
                field.rows = rowsText ? rowsText.split('\n').map(function(s) { return s.trim(); }).filter(function(s) { return s.length > 0; }) : ['Row 1', 'Row 2'];
                var colsText = $('#fs-likert-cols').val();
                field.columns = colsText ? colsText.split('\n').map(function(s) { return s.trim(); }).filter(function(s) { return s.length > 0; }) : ['Strongly Disagree', 'Disagree', 'Neutral', 'Agree', 'Strongly Agree'];
            }

            if (type === 'nps') {
                field.scale_from = parseInt($('#fs-nps-from').val()) || 0;
                field.scale_to = parseInt($('#fs-nps-to').val()) || 10;
                field.low_label = $('#fs-nps-low').val() || 'Not Likely';
                field.high_label = $('#fs-nps-high').val() || 'Extremely Likely';
            }

            if (type === 'signature') {
                field.width = parseInt($('#fs-sig-width').val()) || 400;
                field.height = parseInt($('#fs-sig-height').val()) || 150;
                field.background_color = $('#fs-sig-bg').val() || '#ffffff';
            }

            field.css_class = $('#fs-css-class').val() || '';
            field.column_width = $('#fs-column-width').val() || 'full';

            field.condition = field.condition || {};
            field.condition.enabled = $('#fs-condition-enable').is(':checked');
            field.condition.field_id = $('#fs-condition-field').val() || '';
            field.condition.operator = $('#fs-condition-operator').val() || 'is';
            field.condition.value = $('#fs-condition-value').val() || '';

            this.closeFieldSettings();
            this.renderFields();
            this.markDirty();
        },

        closeFieldSettings: function() {
            $('#nsol-field-settings-modal').removeClass('active');
            this.editingFieldId = null;
        },

        deleteField: function(id) {
            var self = this;
            var idx = this.getFieldIndex(id);
            if (idx === -1) return;
            var removed = this.fields.splice(idx, 1)[0];
            this.renderFields();
            this.markDirty();
            this.toast('Field removed.', 'success', 'Undo', function() {
                self.fields.splice(idx, 0, removed);
                self.renderFields();
                self.markDirty();
            });
        },

        duplicateField: function(id) {
            var idx = this.getFieldIndex(id);
            if (idx === -1) return;
            var clone = $.extend(true, {}, this.fields[idx]);
            clone.id = 'field_' + Date.now() + '_' + (++this.fieldIdCounter);
            clone.label = clone.label + ' (Copy)';
            this.fields.splice(idx + 1, 0, clone);
            this.renderFields();
            this.markDirty();
        },

        saveForm: function() {
            var self = this;
            var title = this.$titleInput.val().trim() || 'Untitled Form';

            this.$saveBtn.prop('disabled', true);
            this.$spinner.addClass('is-active');
            this.$status.stop(true, true).show().text('Saving...').removeClass('nsol-error nsol-unsaved nsol-success').addClass('nsol-saving');

            var data = {
                action: 'nsol_save_form',
                nonce: nsolFormBuilder.nonce,
                form_id: this.formId,
                form_title: title,
                fields: JSON.stringify(this.fields),
                settings: JSON.stringify(this.settings || {}),
                email_settings: JSON.stringify(this.emailSettings || {})
            };

            $.post(nsolFormBuilder.ajaxUrl, data, function(response) {
                self.$saveBtn.prop('disabled', false);
                self.$spinner.removeClass('is-active');
                self.$status.removeClass('nsol-saving');

                if (response.success) {
                    var shortcode;
                    self.formId = response.data.form_id;
                    shortcode = '[nsol_form id="' + self.formId + '"]';
                    self.markClean();
                    self.$status.text('All changes saved').addClass('nsol-success');
                    self.toast(response.data.message);
                    $('#nsol-form-id-badge').show().text('#' + self.formId);
                    $('.nsol-shortcode-hint').show().find('code').text(shortcode);
                    $('.nsol-shortcode-hint .nsol-copy-shortcode').data('shortcode', shortcode);
                    // Keep a reload on this form instead of creating a second one.
                    if (window.history.replaceState) {
                        window.history.replaceState(null, '', 'admin.php?page=nsol-form-builder&action=edit&form_id=' + self.formId);
                    }
                } else {
                    var message = (response.data && response.data.message) || 'Error saving form.';
                    self.$status.text(message).addClass('nsol-error');
                    self.toast(message, 'error');
                }
            }, 'json').fail(function() {
                self.$saveBtn.prop('disabled', false);
                self.$spinner.removeClass('is-active');
                self.$status.text('Connection error. Please try again.').addClass('nsol-error');
            });
        },

        initSettings: function() {
            $('#nsol-setting-submit-text').val(this.settings.submit_button_text || 'Submit');
            $('#nsol-setting-success-msg').val(this.settings.success_message || '');
            $('#nsol-setting-redirect').val(this.settings.redirect_url || '');
            $('#nsol-setting-layout').val(this.settings.form_layout || 'vertical');
            $('#nsol-setting-class').val(this.settings.form_class || '');
            $('#nsol-setting-honeypot').prop('checked', this.settings.honeypot_enabled !== false);
            $('#nsol-setting-analytics').prop('checked', this.settings.analytics_enabled !== false);
            $('#nsol-setting-recaptcha').prop('checked', !!this.settings.recaptcha_enabled);
            $('#nsol-setting-limit-entries').val(this.settings.limit_entries || 0);
            $('#nsol-setting-schedule-start').val(this.settings.schedule_start || '');
            $('#nsol-setting-schedule-end').val(this.settings.schedule_end || '');
            $('#nsol-setting-require-login').prop('checked', this.settings.require_login || false);

            $('#nsol-setting-admin-email-toggle').prop('checked', this.emailSettings.send_admin_email !== false);
            $('#nsol-setting-admin-email-to').val(this.emailSettings.admin_email_to || '');
            $('#nsol-setting-admin-email-subject').val(this.emailSettings.admin_email_subject || '');
            $('#nsol-setting-user-email-toggle').prop('checked', this.emailSettings.send_user_email || false);
            $('#nsol-setting-user-email-subject').val(this.emailSettings.user_email_subject || '');

            var $userField = $('#nsol-setting-user-email-field');
            $userField.find('option:not(:first)').remove();
            for (var i = 0; i < this.fields.length; i++) {
                if (this.fields[i].type === 'email') {
                    $userField.append('<option value="' + this.fields[i].id + '" ' + (this.emailSettings.user_email_field === this.fields[i].id ? 'selected' : '') + '>' + this.escHtml(this.fields[i].label) + '</option>');
                }
            }
        },

        saveFormSettings: function() {
            this.settings = {
                submit_button_text: $('#nsol-setting-submit-text').val(),
                success_message: $('#nsol-setting-success-msg').val(),
                redirect_url: $('#nsol-setting-redirect').val(),
                form_layout: $('#nsol-setting-layout').val(),
                form_class: $('#nsol-setting-class').val(),
                honeypot_enabled: $('#nsol-setting-honeypot').is(':checked'),
                analytics_enabled: $('#nsol-setting-analytics').is(':checked'),
                limit_entries: parseInt($('#nsol-setting-limit-entries').val()) || 0,
                schedule_start: $('#nsol-setting-schedule-start').val(),
                schedule_end: $('#nsol-setting-schedule-end').val(),
                require_login: $('#nsol-setting-require-login').is(':checked'),
                save_draft_enabled: false,
                recaptcha_enabled: $('#nsol-setting-recaptcha').is(':checked')
            };

            this.emailSettings = {
                send_admin_email: $('#nsol-setting-admin-email-toggle').is(':checked'),
                admin_email_to: $('#nsol-setting-admin-email-to').val(),
                admin_email_subject: $('#nsol-setting-admin-email-subject').val(),
                admin_email_template: 'default',
                send_user_email: $('#nsol-setting-user-email-toggle').is(':checked'),
                user_email_field: $('#nsol-setting-user-email-field').val(),
                user_email_subject: $('#nsol-setting-user-email-subject').val(),
                user_email_template: 'default'
            };

            $('#nsol-form-settings-modal').removeClass('active');
            this.saveForm();
        },

        exportForm: function(formId) {
            var self = this;
            this.request({ action: 'nsol_export_form', form_id: formId }, function(data) {
                self.download(data.export, data.filename, 'application/json');
            });
        },

        importForm: function(input) {
            var self = this;
            var formData = new FormData();
            formData.append('action', 'nsol_import_form');
            formData.append('nonce', nsolFormBuilder.nonce);
            formData.append('import_file', input.files[0]);
            input.value = '';

            $.ajax({
                url: nsolFormBuilder.ajaxUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success && response.data.redirect) {
                        window.location.href = response.data.redirect;
                    } else {
                        self.toast((response.data && response.data.message) || nsolFormBuilder.i18n.error, 'error');
                    }
                },
                error: function() {
                    self.toast(nsolFormBuilder.i18n.error, 'error');
                }
            });
        },

        markEntry: function(entryId, status) {
            this.request({ action: 'nsol_bulk_entries', entry_ids: [entryId], bulk_status: status }, function() {
                location.reload();
            });
        },

        deleteEntry: function(entryId, redirect) {
            this.request({ action: 'nsol_delete_entry', entry_id: entryId }, function() {
                if (redirect) {
                    window.location.href = redirect;
                } else {
                    location.reload();
                }
            });
        },

        exportEntries: function(formId, format, status) {
            var self = this;
            this.request({ action: 'nsol_export_entries_csv', form_id: formId, format: format, status: status || '' }, function(data) {
                var bytes = Uint8Array.from(atob(data.content), function(c) { return c.charCodeAt(0); });
                self.download(bytes, data.filename, format === 'json' ? 'application/json' : 'text/csv;charset=utf-8;');
            });
        },

        bulkEntries: function(ids, action) {
            if (action === 'delete' && !confirm('Delete the selected entries? This cannot be undone.')) return;
            this.request({ action: 'nsol_bulk_entries', entry_ids: ids, bulk_status: action }, function() {
                location.reload();
            });
        },

        escHtml: function(str) {
            if (!str) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
    };

    $(document).ready(function() {
        NSOLFormBuilder.init();
    });

    $(document).on('click', '.nsol-import-template', function() {
        var slug = $(this).data('template');
        var $btn = $(this);
        var originalText = $btn.text();

        $btn.prop('disabled', true).text('Importing...');

        $.post(nsolFormBuilder.ajaxUrl, {
            action: 'nsol_import_template',
            nonce: nsolFormBuilder.nonce,
            template: slug
        }, function(response) {
            if (response.success && response.data.redirect) {
                window.location.href = response.data.redirect;
            } else {
                $btn.prop('disabled', false).text(originalText);
                alert(response.data.message || 'Error importing template.');
            }
        }, 'json').fail(function() {
            $btn.prop('disabled', false).text(originalText);
            alert('Connection error. Please try again.');
        });
    });

})(jQuery);
