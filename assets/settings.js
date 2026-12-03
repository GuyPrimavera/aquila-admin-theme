(function ($) {
    'use strict';
    $(function () {
        var search = document.querySelector('.aq-settings-search');
        if (search) {
            var query = document.getElementById('aq-settings-query');
            var results = document.getElementById('aq-settings-results');
            var status = document.getElementById('aq-search-status');
            var entries = Array.from(results.children);
            var searchTimer;
            search.hidden = false;
            function normalise(value) {
                return value
                    .normalize('NFKD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .toLocaleLowerCase()
                    .trim();
            }
            query.addEventListener('input', function () {
                var terms = normalise(query.value).split(/\s+/).filter(Boolean);
                var count = 0;
                entries.forEach(function (entry) {
                    var label = normalise(entry.textContent);
                    entry.hidden = !terms.every(function (term) {
                        return label.includes(term);
                    });
                    if (!entry.hidden) count++;
                });
                results.hidden = !terms.length || !count;
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    status.classList.toggle('screen-reader-text', count > 0 || !terms.length);
                    status.textContent = !terms.length
                        ? ''
                        : count
                          ? aquilaSettings.searchCount.replace(
                                '%s',
                                new Intl.NumberFormat().format(count)
                            )
                          : aquilaSettings.noResults;
                }, 200);
            });
        }
        function focusField() {
            var id;
            try {
                id = decodeURIComponent(location.hash.slice(1));
            } catch (error) {
                return;
            }
            var input = document.getElementById(id);
            if (
                input &&
                input.matches('input:not([type="hidden"]), select, textarea') &&
                !input.disabled
            ) {
                input.focus();
                input.scrollIntoView({ block: 'center' });
            }
        }
        focusField();
        window.addEventListener('hashchange', focusField);
        var report = document.getElementById('aq-support-report');
        if (report) {
            var initial;
            try {
                initial = JSON.parse(report.value);
            } catch (error) {
                return;
            }
            document.getElementById('aq-report-screen').addEventListener('change', function () {
                var next = Object.assign({}, initial);
                if (this.value) next.screen = this.value;
                report.value = JSON.stringify(next, null, 4);
            });
            var copy = document.querySelector('.aq-copy-report');
            copy.hidden = false;
            copy.addEventListener('click', async function () {
                var status = document.getElementById('aq-copy-status');
                try {
                    if (!navigator.clipboard) throw new Error('Clipboard unavailable');
                    await navigator.clipboard.writeText(report.value);
                    status.textContent = aquilaSettings.copied;
                } catch (error) {
                    report.focus();
                    report.select();
                    status.textContent = aquilaSettings.copyFallback;
                }
            });
        }

        var pageColourToggle = document.getElementById('full_color');
        function updatePageColourControls() {
            if (!pageColourToggle) return;
            document.querySelectorAll('.aq-page-colour-controls').forEach(function (fieldset) {
                fieldset.disabled = !pageColourToggle.checked;
                fieldset.querySelectorAll('.aq-color').forEach(function (input) {
                    input.readOnly = !pageColourToggle.checked;
                    var picker = input.closest('.wp-picker-container');
                    var button = picker && picker.querySelector('.wp-color-result');
                    if (button) button.style.setProperty('--aq-saved-colour', input.value);
                });
            });
        }
        updatePageColourControls();
        if (pageColourToggle)
            pageColourToggle.addEventListener('change', function () {
                updatePageColourControls();
                refreshPreview();
            });
        var previewTimer;
        $('.aq-color').wpColorPicker({
            change: function () {
                clearTimeout(previewTimer);
                previewTimer = setTimeout(refreshPreview, 0);
            },
            clear: function () {
                setTimeout(refreshPreview, 0);
            }
        });
        updatePageColourControls();
        var originalColours = {};
        $('.aq-color').each(function () {
            originalColours[this.id] = this.value;
        });
        function luminance(hex) {
            hex = hex.substring(1);
            if (hex.length === 3)
                hex = hex
                    .split('')
                    .map(function (c) {
                        return c + c;
                    })
                    .join('');
            var values = [0, 2, 4].map(function (i) {
                var c = parseInt(hex.substring(i, i + 2), 16) / 255;
                return c <= 0.04045 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
            });
            return values[0] * 0.2126 + values[1] * 0.7152 + values[2] * 0.0722;
        }
        function refreshPreview() {
            var preview = document.getElementById('aq-colour-preview');
            var results = document.getElementById('aq-contrast-results');
            if (!preview || !results) return;
            var values = {};
            var aliases = {
                link_text: 'link',
                menu_back: 'menu',
                menu_text: 'menu-text',
                menu_hover: 'menu-hover'
            };
            $('.aq-color').each(function () {
                if (!/^#(?:[a-f0-9]{3}|[a-f0-9]{6})$/i.test(this.value)) return;
                var value =
                    pageColourToggle &&
                    !pageColourToggle.checked &&
                    aquilaSettings.nativeSurfaces[this.id]
                        ? aquilaSettings.nativeSurfaces[this.id]
                        : this.value;
                values[this.id] = value;
                var token = this.id.replace(/^aquila_/, '').replace(/_colour$/, '');
                token = aliases[token] || token.replace(/_/g, '-');
                preview.style.setProperty('--aq-' + token, value);
            });
            Object.keys(aquilaSettings.inheritColours || {}).forEach(function (key) {
                if (values[key]) return;
                var fallback = values[aquilaSettings.inheritColours[key]];
                if (!fallback) return;
                values[key] = fallback;
                preview.style.setProperty(
                    '--aq-' +
                        key
                            .replace(/^aquila_/, '')
                            .replace(/_colour$/, '')
                            .replace(/_/g, '-'),
                    fallback
                );
            });
            results.replaceChildren();
            var heading = document.createElement('h3');
            heading.textContent = aquilaSettings.contrast;
            results.appendChild(heading);
            var list = document.createElement('ul');
            list.className = 'aq-contrast-list';
            (aquilaSettings.pairs || []).forEach(function (pair) {
                if (!values[pair.foreground] || !values[pair.background]) return;
                var a = luminance(values[pair.foreground]),
                    b = luminance(values[pair.background]);
                var ratio = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
                var item = document.createElement('li');
                if (ratio < 4.5) item.className = 'aq-low-contrast';
                item.textContent =
                    pair.label +
                    ': ' +
                    ratio.toFixed(2) +
                    ':1 - ' +
                    (ratio < 4.5 ? aquilaSettings.warning : aquilaSettings.passes);
                list.appendChild(item);
            });
            results.appendChild(list);
            updatePresetSelection();
        }
        function applyColours(colours, restoreOriginal) {
            Object.keys(colours).forEach(function (id) {
                var input = document.getElementById(id);
                if (
                    !input ||
                    (!restoreOriginal && input.matches(':disabled')) ||
                    !input.classList.contains('aq-color')
                )
                    return;
                $(input).wpColorPicker('color', colours[id]);
                input.value = colours[id];
                input.dispatchEvent(new Event('change', { bubbles: true }));
            });
            refreshPreview();
        }
        var cards = document.querySelectorAll('.aq-preset-card');
        var presetStatus = document.getElementById('aq-preset-status');
        function normaliseColour(value) {
            value = value.toLowerCase();
            return value.length === 4
                ? '#' +
                      value
                          .slice(1)
                          .split('')
                          .map(function (c) {
                              return c + c;
                          })
                          .join('')
                : value;
        }
        function updatePresetSelection() {
            var selected = '';
            cards.forEach(function (card) {
                var palette = aquilaSettings.presets[card.dataset.preset];
                var matches = Object.keys(palette).every(function (key) {
                    var input = document.getElementById(key);
                    if (!input) return false;
                    var value = input.value;
                    var fallback = (aquilaSettings.inheritColours || {})[key];
                    if (!value && fallback) value = document.getElementById(fallback).value;
                    return normaliseColour(value) === normaliseColour(palette[key]);
                });
                card.setAttribute('aria-pressed', String(matches));
                if (matches) selected = card.querySelector('.aq-preset-name').textContent;
            });
            if (presetStatus)
                presetStatus.textContent = selected
                    ? aquilaSettings.selectedPreset.replace('%s', selected)
                    : aquilaSettings.customPalette;
        }
        $('.aq-preset-grid, #aq-preview-reset').prop('hidden', false);
        $(cards).on('click', function () {
            applyColours(aquilaSettings.presets[this.dataset.preset]);
            updatePresetSelection();
        });
        $('#aq-preview-reset').on('click', function () {
            applyColours(originalColours, true);
            updatePageColourControls();
            updatePresetSelection();
        });
        $('.aq-color').on('input change', updatePresetSelection);
        updatePresetSelection();
        $('.aq-color').on('input change', refreshPreview);
        refreshPreview();
        $('.aq-logo-field').each(function () {
            var field = $(this);
            var input = field.find('input');
            var preview = field.find('img');
            function refresh() {
                var url = input.val();
                preview.prop('hidden', !url);
                if (url) {
                    preview.attr('src', url);
                } else {
                    preview.removeAttr('src');
                }
            }
            function setValue(url) {
                input.val(url);
                input[0].dispatchEvent(new Event('change', { bubbles: true }));
            }
            // Change preview visibility while typing, before a Save click can blur the field.
            input.on('input', function () {
                preview.prop('hidden', !input.val());
            });
            input.on('change', refresh);
            field.find('.aq-upload').on('click', function () {
                var frame = wp.media({
                    title: aquilaSettings.title,
                    button: { text: aquilaSettings.button },
                    library: { type: 'image' },
                    multiple: false
                });
                frame.on('select', function () {
                    var attachment = frame.state().get('selection').first();
                    var url = attachment && attachment.toJSON().url;
                    if (typeof url === 'string' && url) setValue(url);
                });
                frame.open();
            });
            field.find('.aq-clear').on('click', function () {
                setValue('');
            });
        });
    });
})(jQuery);
