/* Small, DOM-preserving adapters for controls owned by supported plugins. */
(function () {
    'use strict';
    var config = window.aquilaCompat || {};

    function imports() {
        document.querySelectorAll('.pmxi-admin-imports').forEach(function (table) {
            if (table.parentElement.classList.contains('aq-import-scroll')) return;
            var wrapper = document.createElement('div');
            wrapper.className = 'aq-import-scroll';
            wrapper.tabIndex = 0;
            wrapper.setAttribute('role', 'region');
            wrapper.setAttribute('aria-label', config.imports || 'Import history');
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        });
    }
    imports();
    if (document.body.className.indexOf('pmxi') !== -1) {
        new MutationObserver(imports).observe(document.body, { childList: true, subtree: true });
    }

    var menu = document.getElementById('menu-to-edit');
    function menuIcons() {
        if (!menu) return;
        menu.querySelectorAll('.menu-item-wpmi_open:not([data-aq-icon-ready])').forEach(
            function (trigger) {
                trigger.dataset.aqIconReady = 'true';
                trigger.tabIndex = 0;
                trigger.setAttribute('role', 'button');
                trigger.setAttribute('aria-label', config.icon || 'Choose menu icon');
                trigger.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        trigger.click();
                    }
                });
            }
        );
    }
    menuIcons();
    if (menu) new MutationObserver(menuIcons).observe(menu, { childList: true, subtree: true });

    function media() {
        var frame = document.querySelector('.media-frame.mode-eml-grid:not([data-aq-eml-ready])');
        if (!frame) return;
        frame.dataset.aqEmlReady = 'true';
        function layout() {
            var browser = frame.querySelector('.attachments-browser');
            var wrap = frame.closest('.wrap');
            if (!browser || !wrap) return;
            // Native EML offsets include notices and filters. Keep room for the gallery/footer.
            wrap.style.setProperty(
                '--aq-eml-height',
                Math.ceil(frame.offsetTop + browser.offsetTop + 580) + 'px'
            );
        }
        layout();
        window.addEventListener('resize', layout);
        new MutationObserver(layout).observe(frame, { childList: true, subtree: true });
    }
    media();
    if (document.body.classList.contains('upload-php')) {
        new MutationObserver(media).observe(document.body, { childList: true, subtree: true });
    }

    function iconModal() {
        document
            .querySelectorAll(
                '.wpmi__modal .media-toolbar.wpmi__modal__sidebar--right:not([data-aq-modal-ready])'
            )
            .forEach(function (toolbar) {
                var modal = toolbar.closest('.wpmi__modal');
                toolbar.dataset.aqModalReady = 'true';
                function size() {
                    modal.style.setProperty(
                        '--aq-icon-filter-height',
                        Math.ceil(toolbar.getBoundingClientRect().height) + 'px'
                    );
                }
                size();
                if (window.ResizeObserver) new ResizeObserver(size).observe(toolbar);
            });
    }
    if (menu)
        new MutationObserver(iconModal).observe(document.body, { childList: true, subtree: true });
})();
