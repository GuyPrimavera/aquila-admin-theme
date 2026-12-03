/* Optional enhancements preserve native elements, handlers, form submissions and permissions. */
(function () {
    'use strict';
    var config = window.aquilaWorkspace;
    if (!config) return;
    function announce(message) {
        var status = document.getElementById('aq-workspace-status');
        if (!status) {
            status = document.createElement('div');
            status.id = 'aq-workspace-status';
            status.className = 'screen-reader-text';
            status.setAttribute('role', 'status');
            document.body.appendChild(status);
        }
        status.textContent = message;
    }
    function initOrdering() {
        document.querySelectorAll('.aq-sort-list').forEach(function (list) {
            var dragged;
            function changed() {
                list.dispatchEvent(new Event('change', { bubbles: true }));
                announce(config.labels.moved);
            }
            list.addEventListener('click', function (event) {
                var button = event.target.closest('.aq-move-up, .aq-move-down');
                if (!button || !list.contains(button)) return;
                var item = button.closest('li');
                if (button.classList.contains('aq-move-up') && item.previousElementSibling)
                    list.insertBefore(item, item.previousElementSibling);
                else if (button.classList.contains('aq-move-down') && item.nextElementSibling)
                    list.insertBefore(item.nextElementSibling, item);
                else return;
                button.focus();
                changed();
            });
            list.addEventListener('dragstart', function (event) {
                dragged = event.target.closest('li');
                if (dragged && event.dataTransfer) {
                    event.dataTransfer.effectAllowed = 'move';
                    event.dataTransfer.setData('text/plain', 'aquila-order');
                }
            });
            list.addEventListener('dragover', function (event) {
                if (dragged && list.contains(dragged)) event.preventDefault();
            });
            list.addEventListener('drop', function (event) {
                var target = event.target.closest('li');
                if (!dragged || !target || target === dragged || !list.contains(target)) return;
                event.preventDefault();
                var rect = target.getBoundingClientRect();
                list.insertBefore(
                    dragged,
                    event.clientY < rect.top + rect.height / 2 ? target : target.nextElementSibling
                );
                dragged = null;
                changed();
            });
            list.addEventListener('dragend', function () {
                dragged = null;
            });
        });
    }
    function initNotices() {
        if (!config.groupNotices || !Array.isArray(config.noticeSelectors)) return;
        var host = document.getElementById('wpbody-content');
        if (!host) return;
        var panel = document.createElement('details');
        panel.className = 'aq-notices-panel';
        var summary = document.createElement('summary');
        panel.appendChild(summary);
        var content = document.createElement('div');
        content.className = 'aq-notices-content';
        panel.appendChild(content);
        var moved = new Map();
        var storageKey = config.storageKey + '-notices';
        try {
            panel.open = localStorage.getItem(storageKey) === 'open';
        } catch (error) {
            /* Storage is optional. */
        }
        panel.addEventListener('toggle', function () {
            try {
                localStorage.setItem(storageKey, panel.open ? 'open' : 'closed');
            } catch (error) {
                /* Private browsing can deny storage. */
            }
        });
        function critical(node) {
            return (
                /wordfence|wf-onboarding|security|update-nag/i.test(node.id) ||
                node.matches(
                    '.notice-error,.notice-warning,.error,.warning,[role="alert"],[data-aquila-critical]'
                ) ||
                !!node.querySelector(
                    '.notice-error,.notice-warning,[role="alert"],[data-aquila-critical]'
                )
            );
        }
        function refresh() {
            moved.forEach(function (marker, node) {
                if (!node.isConnected || critical(node)) {
                    if (node.isConnected) {
                        if (marker.isConnected)
                            marker.parentNode.insertBefore(node, marker.nextSibling);
                        else host.insertBefore(node, panel.parentNode === host ? panel : null);
                    }
                    marker.remove();
                    moved.delete(node);
                } else if (!panel.contains(node)) {
                    // Core may relocate notices after DOM ready; retain the same live node.
                    content.appendChild(node);
                }
            });
            config.noticeSelectors.forEach(function (selector) {
                var nodes;
                try {
                    nodes = host.querySelectorAll(selector);
                } catch (error) {
                    return;
                }
                nodes.forEach(function (node) {
                    if (
                        moved.has(node) ||
                        panel.contains(node) ||
                        node.contains(panel) ||
                        critical(node) ||
                        !node.parentNode
                    )
                        return;
                    var marker = document.createComment('Original notice position');
                    node.parentNode.insertBefore(marker, node);
                    moved.set(node, marker);
                    content.appendChild(node);
                });
            });
            var count = moved.size;
            summary.textContent = config.labels.notices + ' (' + count + ')';
            if (count && !panel.isConnected) {
                var before = host.querySelector(':scope > .aq-dashboard, :scope > .wrap');
                host.insertBefore(panel, before || null);
            }
            panel.hidden = !count;
        }
        var pending = false;
        new MutationObserver(function (records) {
            // Ignore our own counter and layout changes to avoid a mutation feedback loop.
            if (
                pending ||
                records.every(function (record) {
                    return record.target === summary || record.target === panel;
                })
            )
                return;
            pending = true;
            setTimeout(function () {
                pending = false;
                refresh();
            }, 80);
        }).observe(host, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['class', 'role', 'data-aquila-critical']
        });
        refresh();
    }
    function initLists() {
        document.querySelectorAll('.wp-list-table').forEach(function (table) {
            var head = table.querySelector('thead tr');
            if (head && head.children.length >= 10) {
                var frame = document.createElement('div');
                frame.className = 'aq-dense-table';
                var hint = document.createElement('p');
                hint.className = 'aq-table-hint';
                hint.textContent = config.labels.tableHint;
                hint.hidden = true;
                table.parentNode.insertBefore(hint, table);
                table.parentNode.insertBefore(frame, table);
                frame.appendChild(table);
                var medium = window.matchMedia('(min-width:783px) and (max-width:1200px)');
                function tableLayout() {
                    var count = Array.from(head.children).filter(function (cell) {
                        return (
                            !cell.classList.contains('hidden') &&
                            getComputedStyle(cell).display !== 'none'
                        );
                    }).length;
                    var scroll = medium.matches && count >= 10;
                    frame.classList.toggle('aq-table-scroll', scroll);
                    hint.hidden = !scroll;
                    if (scroll) {
                        frame.tabIndex = 0;
                        frame.setAttribute('role', 'region');
                        frame.setAttribute('aria-label', config.labels.scrollTable);
                    } else {
                        frame.removeAttribute('tabindex');
                        frame.removeAttribute('role');
                        frame.removeAttribute('aria-label');
                        frame.scrollLeft = 0;
                    }
                }
                window.addEventListener('resize', tableLayout);
                document.addEventListener('change', function (event) {
                    if (
                        event.target.classList &&
                        event.target.classList.contains('hide-column-tog')
                    )
                        setTimeout(tableLayout, 0);
                });
                tableLayout();
            }
            var status = document.createElement('p');
            status.className = 'aq-selection-status';
            status.setAttribute('role', 'status');
            status.hidden = true;
            table.parentNode.insertBefore(status, table);
            function refresh() {
                var selected = 0;
                table.querySelectorAll('tbody tr').forEach(function (row) {
                    var checkbox = row.querySelector(
                        'th.check-column input[type="checkbox"], td.check-column input[type="checkbox"]'
                    );
                    row.classList.toggle('aq-row-selected', !!checkbox && checkbox.checked);
                    if (checkbox && checkbox.checked) selected++;
                });
                var number;
                try {
                    number = selected.toLocaleString(config.locale);
                } catch (error) {
                    number = String(selected);
                }
                status.textContent = config.labels.selected.replace('%s', number);
                status.hidden = !selected;
            }
            table.addEventListener('change', function () {
                setTimeout(refresh, 0);
            });
            table.addEventListener('click', function () {
                setTimeout(refresh, 0);
            });
            refresh();
        });
    }
    function initForms() {
        var forms = Array.from(
            document.querySelectorAll('form.aq-settings-form, form.aq-track-changes')
        );
        if (config.nativeForms)
            document.querySelectorAll('.wrap > form, form#your-profile').forEach(function (form) {
                if (!forms.includes(form)) forms.push(form);
            });
        var dirtyForms = new Set();
        var submissions = new WeakMap();
        function fingerprint(form) {
            return JSON.stringify(
                Array.from(new FormData(form).entries()).map(function (entry) {
                    return [
                        entry[0],
                        entry[1] instanceof File
                            ? [
                                  entry[1].name,
                                  entry[1].size,
                                  entry[1].name ? entry[1].lastModified : 0
                              ]
                            : entry[1]
                    ];
                })
            );
        }
        forms.forEach(function (form, formIndex) {
            var headings = Array.from(form.querySelectorAll('h2')).filter(function (heading) {
                return heading.textContent.trim();
            });
            if (headings.length > 1) {
                var nav = document.createElement('nav');
                nav.className = 'aq-form-navigation';
                nav.setAttribute('aria-label', config.labels.sections);
                headings.forEach(function (heading, index) {
                    if (!heading.id) heading.id = 'aq-form-section-' + formIndex + '-' + index;
                    var link = document.createElement('a');
                    link.href = '#' + heading.id;
                    link.textContent = heading.textContent;
                    nav.appendChild(link);
                });
                form.parentNode.insertBefore(nav, form);
            }
            if (config.trackForms) {
                var baseline = fingerprint(form);
                var status = document.createElement('span');
                status.className = 'aq-save-status';
                status.setAttribute('role', 'status');
                status.textContent = config.labels.saved;
                var actions = form.querySelector('.submit');
                (actions || form).appendChild(status);
                function refresh() {
                    submissions.delete(form);
                    var dirty = fingerprint(form) !== baseline;
                    if (dirty) dirtyForms.add(form);
                    else dirtyForms.delete(form);
                    status.textContent = dirty ? config.labels.unsaved : config.labels.saved;
                    form.classList.toggle('aq-form-dirty', dirty);
                }
                form.addEventListener('input', refresh);
                form.addEventListener('change', refresh);
                form.addEventListener('submit', function (event) {
                    // Read the final event state at navigation time, after every submit listener.
                    submissions.set(form, event);
                });
            }
            var pending;
            form.addEventListener(
                'invalid',
                function () {
                    clearTimeout(pending);
                    pending = setTimeout(function () {
                        var summary = form.querySelector('.aq-validation-summary');
                        if (summary) summary.remove();
                        summary = document.createElement('div');
                        summary.className = 'notice notice-error aq-validation-summary';
                        summary.setAttribute('role', 'alert');
                        summary.tabIndex = -1;
                        var title = document.createElement('p');
                        title.textContent = config.labels.invalid;
                        summary.appendChild(title);
                        var list = document.createElement('ul');
                        form.querySelectorAll(':invalid').forEach(function (input, index) {
                            if (!input.matches('input,select,textarea')) return;
                            if (!input.id) input.id = 'aq-invalid-' + formIndex + '-' + index;
                            var item = document.createElement('li');
                            var link = document.createElement('a');
                            link.href = '#' + input.id;
                            link.textContent =
                                (input.labels && input.labels[0]
                                    ? input.labels[0].textContent.trim() + ': '
                                    : '') + input.validationMessage;
                            link.addEventListener('click', function (event) {
                                event.preventDefault();
                                input.focus();
                            });
                            item.appendChild(link);
                            list.appendChild(item);
                        });
                        summary.appendChild(list);
                        form.prepend(summary);
                        summary.focus();
                    }, 0);
                },
                true
            );
        });
        window.addEventListener('beforeunload', function (event) {
            var unsaved = Array.from(dirtyForms).some(function (form) {
                var submission = submissions.get(form);
                return !submission || submission.defaultPrevented;
            });
            if (unsaved) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    }
    function ready() {
        initOrdering();
        initNotices();
        initLists();
        initForms();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ready);
    else ready();
})();
