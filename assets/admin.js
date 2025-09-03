/**
 * Post Meta Checker - Admin JavaScript
 * jQuery-based AJAX-first implementation with REST fallback
 */

(function($) {
    'use strict';

    // Global variables
    let currentMeta = {};
    let useRest = true;
    let searchTimeout = null;
    let currentMetaType = 'post';
    let currentObjectId = 1;
    
    // Detect meta type and object ID from data attributes
    const $root = $('#mmv-root');
    if ($root.length) {
        currentMetaType = $root.data('meta-type') || 'post';
        
        if ($root.data('post-id')) {
            currentObjectId = $root.data('post-id');
        } else if ($root.data('user-id')) {
            currentObjectId = $root.data('user-id');
        } else if ($root.data('comment-id')) {
            currentObjectId = $root.data('comment-id');
        } else if ($root.data('term-id')) {
            currentObjectId = $root.data('term-id');
        }
    }

    /**
     * Initialize the plugin
     */
    function init() {
        const $root = $('#mmv-root');
        if (!$root.length) return;
        
        // Detect REST availability
        detectRestAvailability().always(function() {
            setupUI();
            loadAllMeta();
        });
    }

    /**
     * Detect if REST API is available
     */
    function detectRestAvailability() {
        return $.get(MMV.root)
            .fail(function() {
                useRest = false;
                showNotification(MMV.strings.error + ': REST API tidak tersedia, menggunakan AJAX mode', 'info');
            });
    }

    /**
     * Setup the user interface
     */
    function setupUI() {
        const $root = $('#mmv-root');
        
        // Generate meta type options based on current context
        let metaTypeOptions = '';
        
        // Only show the current meta type option to prevent switching context
        switch (currentMetaType) {
            case 'post':
                metaTypeOptions = '<option value="post">Post Meta</option>';
                break;
            case 'user':
                metaTypeOptions = '<option value="user">User Meta</option>';
                break;
            case 'comment':
                metaTypeOptions = '<option value="comment">Comment Meta</option>';
                break;
            case 'term':
                metaTypeOptions = '<option value="term">Term Meta</option>';
                break;
            default:
                metaTypeOptions = '<option value="post">Post Meta</option>';
        }
        
        const html = `
            <div class="mmv-header">
                <h3 id="mmv-title">Post Meta Checker</h3>
            </div>
            <div class="mmv-toolbar">
                <select id="mmv-meta-type" style="display: none;">
                    ${metaTypeOptions}
                </select>
                <input id="mmv-object-id" type="number" placeholder="Object ID" value="${currentObjectId}" min="1" />
                <input id="mmv-search" type="search" placeholder="${MMV.strings.search}" />
                <label>
                    <input type="checkbox" id="mmv-hide-underscored" /> 
                    ${MMV.strings.hideProtected}
                </label>
                <label>
                    <input type="checkbox" id="mmv-only-editable" /> 
                    ${MMV.strings.onlyEditable}
                </label>
            </div>
            <div class="mmv-actions">
                <button class="mmv-btn" id="mmv-export">
                    <span class="dashicons dashicons-download"></span>
                    ${MMV.strings.export}
                </button>
                <button class="mmv-btn secondary" id="mmv-import">
                    <span class="dashicons dashicons-upload"></span>
                    ${MMV.strings.import}
                </button>
                <button class="mmv-btn secondary" id="mmv-refresh">
                    <span class="dashicons dashicons-update"></span>
                    Refresh
                </button>
            </div>
            <table class="mmv-table">
                <thead>
                    <tr>
                        <th>${MMV.strings.metaKey}</th>
                        <th>Single Value</th>
                        <th>Multiple Values</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="mmv-rows">
                    <tr>
                        <td colspan="4" class="mmv-loading">${MMV.strings.loading}</td>
                    </tr>
                </tbody>
            </table>
        `;
        
        $root.html(html);
        
        // Set initial values based on detected meta type
        $('#mmv-meta-type').val(currentMetaType);
        $('#mmv-object-id').val(currentObjectId);
        
        // Update title
        updateTitle();
        
        // Bind events
        bindEvents();
    }

    /**
     * Bind UI events
     */
    function bindEvents() {
        // Object ID changes (meta type is now fixed based on context)
        $('#mmv-object-id').on('change', function() {
            const newId = parseInt($(this).val()) || 0;
            if (newId > 0) {
                currentObjectId = newId;
                loadAllMeta();
            }
        });

        // Search with debounce
        $('#mmv-search').on('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(function() {
                filterTable();
            }, 300);
        });

        // Filter checkboxes
        $('#mmv-hide-underscored, #mmv-only-editable').on('change', filterTable);

        // Action buttons
        $('#mmv-export').on('click', exportMeta);
        $('#mmv-import').on('click', showImportModal);
        $('#mmv-refresh').on('click', loadAllMeta);

        // Meta value changes
        $(document).on('change', '.mmv-input', function() {
            const $input = $(this);
            const key = $input.data('key');
            const type = $input.data('type');
            const value = parseInputValue($input, type);
            
            saveMeta(key, value, $input);
        });

        // Handle input focus for better UX
        $(document).on('focus', '.mmv-input', function() {
            $(this).closest('tr').addClass('editing');
        });

        $(document).on('blur', '.mmv-input', function() {
            $(this).closest('tr').removeClass('editing');
        });

        // Copy buttons
        $(document).on('click', '.mmv-copy-btn', function() {
            const text = $(this).data('copy');
            copyToClipboard(text);
            showNotification('Copied to clipboard!', 'success');
        });


    }

    /**
     * Load all meta data
     */
    function loadAllMeta() {
        const $tbody = $('#mmv-rows');
        $tbody.html(`<tr><td colspan="3" class="mmv-loading">${MMV.strings.loading}</td></tr>`);

        // Determine action and parameter based on meta type
        let action, paramName;
        switch (currentMetaType) {
            case 'user':
                action = 'mmv_get_all_user_meta';
                paramName = 'user_id';
                break;
            case 'comment':
                action = 'mmv_get_all_comment_meta';
                paramName = 'comment_id';
                break;
            case 'term':
                action = 'mmv_get_all_term_meta';
                paramName = 'term_id';
                break;
            default:
                action = 'mmv_get_all_post_meta';
                paramName = 'post_id';
        }

        // Primary: Load via AJAX
        const ajaxData = {
            action: action,
            _ajax_nonce: MMV.ajaxNonce
        };
        ajaxData[paramName] = currentObjectId;

        $.post(MMV.ajax, ajaxData)
        .done(function(response) {
            if (response.success) {
                currentMeta = response.data.meta || {};
                
                // Secondary: Overlay REST editability if available (only for posts)
                if (useRest && currentMetaType === 'post') {
                    loadRestEditability();
                } else {
                    renderTable();
                }
            } else {
                showError('Failed to load meta: ' + (response.data?.message || 'Unknown error'));
            }
        })
        .fail(function() {
            showError('AJAX request failed');
        });
    }

    /**
     * Load REST editability information
     */
    function loadRestEditability() {
        $.ajax({
            url: `${MMV.root}wp/v2/posts/${currentObjectId}?context=edit`,
            beforeSend: function(xhr) {
                xhr.setRequestHeader('X-WP-Nonce', MMV.nonce);
            }
        })
        .done(function(data) {
            // Mark editable meta from REST
            const restMeta = data.meta || {};
            Object.keys(restMeta).forEach(function(key) {
                if (currentMeta.hasOwnProperty(key)) {
                    currentMeta[key]._editable = true;
                }
            });
        })
        .always(function() {
            renderTable();
        });
    }

    /**
     * Update title based on current meta type
     */
    function updateTitle() {
        const titles = {
            'post': 'Post Meta Checker',
            'user': 'User Meta Checker', 
            'comment': 'Comment Meta Checker',
            'term': 'Term Meta Checker'
        };
        
        $('#mmv-title').text(titles[currentMetaType] || 'Meta Checker');
    }

    /**
     * Render the meta table
     */
    function renderTable() {
        const $tbody = $('#mmv-rows');
        
        if (Object.keys(currentMeta).length === 0) {
            $tbody.html('<tr><td colspan="5" class="mmv-empty">No meta found</td></tr>');
            return;
        }

        let html = '';
        
        Object.keys(currentMeta).sort().forEach(function(key) {
            const metaData = currentMeta[key];
            const isProtected = key.startsWith('_');
            const isEditable = !isProtected && (metaData._editable || false);
            
            html += renderMetaRow(key, metaData, isProtected, isEditable);
        });
        
        $tbody.html(html);
        filterTable();
    }

    /**
     * Render a single meta row
     */
    function renderMetaRow(key, metaData, isProtected, isEditable) {
        // Handle both old and new data formats
        let value, singleValue, multipleValues;
        
        if (metaData && typeof metaData === 'object' && metaData.hasOwnProperty('processed_value')) {
            // New detailed format
            value = metaData.processed_value;
            singleValue = metaData.single_value;
            multipleValues = metaData.multiple_values;
        } else {
            // Old format fallback
            value = metaData;
            singleValue = Array.isArray(metaData) && metaData.length > 0 ? metaData[0] : metaData;
            multipleValues = Array.isArray(metaData) ? metaData : [metaData];
        }
        
        const displayValue = formatValue(value);
        const inputType = getInputType(value);
        const statusClass = isProtected ? 'protected' : (isEditable ? 'editable' : 'readonly');
        const statusText = isProtected ? 'Protected' : (isEditable ? 'Editable' : 'Read-only');
        
        const singleDisplay = formatValue(singleValue);
        const multipleDisplay = formatValue(multipleValues);
        
        let inputHtml;
        if (isEditable) {
            if (inputType === 'textarea') {
                inputHtml = `<textarea class="mmv-input mmv-textarea" data-key="${escapeHtml(key)}" data-type="${inputType}">${escapeHtml(displayValue)}</textarea>`;
            } else if (inputType === 'checkbox') {
                const checked = value ? 'checked' : '';
                inputHtml = `<input type="checkbox" class="mmv-input" data-key="${escapeHtml(key)}" data-type="${inputType}" ${checked} />`;
            } else {
                inputHtml = `<input type="${inputType}" class="mmv-input" data-key="${escapeHtml(key)}" data-type="${inputType}" value="${escapeHtml(displayValue)}" />`;
            }
        } else {
            inputHtml = `<input type="text" class="mmv-input readonly" value="${escapeHtml(displayValue)}" readonly />`;
        }
        
        return `
            <tr data-key="${escapeHtml(key)}" class="${isProtected ? 'protected' : ''}">
                <td class="mmv-meta-key ${isProtected ? 'protected' : ''}">
                    ${escapeHtml(key)}
                    <button class="mmv-copy-btn" data-copy="${escapeHtml(key)}" title="Copy key">📋</button>
                </td>
                <td class="mmv-single-value">
                    <code>${escapeHtml(singleDisplay)}</code>
                    <button class="mmv-copy-btn" data-copy="${escapeHtml(singleDisplay)}" title="Copy single value">📋</button>
                </td>
                <td class="mmv-multiple-values">
                    <code>${escapeHtml(multipleDisplay)}</code>
                    <button class="mmv-copy-btn" data-copy="${escapeHtml(multipleDisplay)}" title="Copy multiple values">📋</button>
                </td>
                <td><span class="mmv-status ${statusClass}">${statusText}</span></td>
            </tr>
        `;
    }

    /**
     * Format value for display
     */
    function formatValue(value) {
        if (value === null || value === undefined) {
            return '';
        }
        
        if (typeof value === 'object') {
            return JSON.stringify(value, null, 2);
        }
        
        return String(value);
    }

    /**
     * Determine input type based on value
     */
    function getInputType(value) {
        if (typeof value === 'boolean') {
            return 'checkbox';
        }
        
        if (typeof value === 'number') {
            return 'number';
        }
        
        if (typeof value === 'object' || (typeof value === 'string' && value.length > 100)) {
            return 'textarea';
        }
        
        return 'text';
    }

    /**
     * Parse input value based on type
     */
    function parseInputValue($input, type) {
        const rawValue = $input.val();
        
        switch (type) {
            case 'checkbox':
                return $input.is(':checked');
            case 'number':
                return parseFloat(rawValue) || 0;
            case 'textarea':
                try {
                    return JSON.parse(rawValue);
                } catch (e) {
                    return rawValue;
                }
            default:
                return rawValue;
        }
    }

    /**
     * Save meta value
     */
    function saveMeta(key, value, $input) {
        const $row = $input.closest('tr');
        $row.addClass('saving');
        
        $.post(MMV.ajax, {
            action: 'mmv_update_meta',
            _ajax_nonce: MMV.ajaxNonce,
            object_type: currentMetaType,
            object_id: currentObjectId,
            key: key,
            value: JSON.stringify(value)
        })
        .done(function(response) {
            if (response.success) {
                showNotification(`${MMV.strings.saved}: ${key}`, 'success');
                currentMeta[key] = value;
            } else {
                showNotification(`${MMV.strings.error}: ${response.data?.message || 'Unknown error'}`, 'error');
                // Revert input value
                $input.val(formatValue(currentMeta[key]));
            }
        })
        .fail(function() {
            showNotification(`${MMV.strings.error}: Network error`, 'error');
            $input.val(formatValue(currentMeta[key]));
        })
        .always(function() {
            $row.removeClass('saving');
        });
    }

    /**
     * Copy text to clipboard
     */
    function copyToClipboard(text) {
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text);
        } else {
            // Fallback for older browsers
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            textArea.style.top = '-999999px';
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            document.execCommand('copy');
            textArea.remove();
        }
    }

    /**
     * Filter table based on search and checkboxes
     */
    function filterTable() {
        const searchTerm = $('#mmv-search').val().toLowerCase();
        const hideProtected = $('#mmv-hide-underscored').is(':checked');
        const onlyEditable = $('#mmv-only-editable').is(':checked');
        
        $('#mmv-rows tr').each(function() {
            const $row = $(this);
            const key = $row.data('key');
            
            if (!key) return; // Skip loading/empty rows
            
            const keyText = key.toLowerCase();
            const valueText = $row.find('.mmv-input').val().toLowerCase();
            const isProtected = $row.hasClass('protected');
            const isEditable = $row.find('.mmv-status.editable').length > 0;
            
            let show = true;
            
            // Search filter
            if (searchTerm && !keyText.includes(searchTerm) && !valueText.includes(searchTerm)) {
                show = false;
            }
            
            // Protected filter
            if (hideProtected && isProtected) {
                show = false;
            }
            
            // Editable filter
            if (onlyEditable && !isEditable) {
                show = false;
            }
            
            $row.toggle(show);
            
            // Highlight search terms
            if (show && searchTerm) {
                highlightSearchTerm($row, searchTerm);
            } else {
                removeHighlight($row);
            }
        });
    }

    /**
     * Highlight search terms
     */
    function highlightSearchTerm($row, term) {
        $row.find('.mmv-meta-key').each(function() {
            const $el = $(this);
            const text = $el.text();
            const highlighted = text.replace(new RegExp(`(${escapeRegex(term)})`, 'gi'), '<span class="mmv-highlight">$1</span>');
            $el.html(highlighted);
        });
    }

    /**
     * Remove search highlighting
     */
    function removeHighlight($row) {
        $row.find('.mmv-highlight').each(function() {
            const $el = $(this);
            $el.replaceWith($el.text());
        });
    }

    /**
     * Export meta data
     */
    function exportMeta() {
        $.post(MMV.ajax, {
            action: 'mmv_export_meta',
            _ajax_nonce: MMV.ajaxNonce,
            object_type: currentMetaType,
            object_id: currentObjectId
        })
        .done(function(response) {
            if (response.success) {
                const data = response.data;
                const json = JSON.stringify(data.meta, null, 2);
                const filename = `meta-${data.type}-${data.id}-${new Date().toISOString().slice(0, 10)}.json`;
                
                downloadJson(json, filename);
                showNotification('Meta exported successfully', 'success');
            } else {
                showNotification(`Export failed: ${response.data?.message || 'Unknown error'}`, 'error');
            }
        })
        .fail(function() {
            showNotification('Export failed: Network error', 'error');
        });
    }

    /**
     * Show import modal
     */
    function showImportModal() {
        const modalHtml = `
            <div class="mmv-modal" id="mmv-import-modal">
                <div class="mmv-modal-content">
                    <div class="mmv-modal-header">
                        <h3 class="mmv-modal-title">Import Meta Data</h3>
                        <button class="mmv-modal-close">&times;</button>
                    </div>
                    <div class="mmv-modal-body">
                        <p>Select a JSON file to import meta data:</p>
                        <div class="mmv-file-input">
                            <input type="file" id="mmv-file-input" accept=".json" />
                            <label for="mmv-file-input">Click to select file or drag and drop</label>
                        </div>
                        <div id="mmv-json-preview" class="mmv-json-preview" style="display: none;"></div>
                    </div>
                    <div class="mmv-modal-footer">
                        <button class="mmv-btn secondary" id="mmv-cancel-import">Cancel</button>
                        <button class="mmv-btn" id="mmv-confirm-import" disabled>Import</button>
                    </div>
                </div>
            </div>
        `;
        
        $('body').append(modalHtml);
        
        // Bind modal events
        $('#mmv-import-modal .mmv-modal-close, #mmv-cancel-import').on('click', closeImportModal);
        $('#mmv-file-input').on('change', handleFileSelect);
        $('#mmv-confirm-import').on('click', confirmImport);
        
        // Close on backdrop click
        $('#mmv-import-modal').on('click', function(e) {
            if (e.target === this) {
                closeImportModal();
            }
        });
    }

    /**
     * Handle file selection
     */
    function handleFileSelect(e) {
        const file = e.target.files[0];
        if (!file) return;
        
        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const json = JSON.parse(e.target.result);
                $('#mmv-json-preview').show().text(JSON.stringify(json, null, 2));
                $('#mmv-confirm-import').prop('disabled', false).data('json', json);
            } catch (err) {
                showNotification('Invalid JSON file', 'error');
                $('#mmv-json-preview').hide();
                $('#mmv-confirm-import').prop('disabled', true);
            }
        };
        reader.readAsText(file);
    }

    /**
     * Confirm import
     */
    function confirmImport() {
        const json = $('#mmv-confirm-import').data('json');
        if (!json) return;
        
        $.post(MMV.ajax, {
            action: 'mmv_import_meta',
            _ajax_nonce: MMV.ajaxNonce,
            object_type: currentMetaType,
            object_id: currentObjectId,
            payload: JSON.stringify(json)
        })
        .done(function(response) {
            if (response.success) {
                const updated = response.data.updated || [];
                showNotification(`Import successful: ${updated.length} meta keys updated`, 'success');
                closeImportModal();
                loadAllMeta(); // Reload to show changes
            } else {
                showNotification(`Import failed: ${response.data?.message || 'Unknown error'}`, 'error');
            }
        })
        .fail(function() {
            showNotification('Import failed: Network error', 'error');
        });
    }

    /**
     * Close import modal
     */
    function closeImportModal() {
        $('#mmv-import-modal').remove();
    }

    /**
     * Download JSON data
     */
    function downloadJson(json, filename) {
        const blob = new Blob([json], { type: 'application/json' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    /**
     * Show notification
     */
    function showNotification(message, type) {
        const $notification = $(`<div class="mmv-notification ${type}">${escapeHtml(message)}</div>`);
        $('body').append($notification);
        
        setTimeout(function() {
            $notification.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
    }

    /**
     * Show error message
     */
    function showError(message) {
        $('#mmv-rows').html(`<tr><td colspan="3" class="mmv-empty" style="color: #d63638;">${escapeHtml(message)}</td></tr>`);
    }

    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Escape regex
     */
    function escapeRegex(text) {
        return text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    // Initialize when DOM is ready
    $(document).ready(init);

})(jQuery);