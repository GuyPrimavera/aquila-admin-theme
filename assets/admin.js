/* Preserve native menu, help and editor handlers. Enhance only Aquila controls. */
(function () {
    'use strict';
    document.querySelectorAll('.aq-brand img, img.aq-toolbar-logo').forEach(function (logo) {
        function fallback() {
            if (!logo.parentNode) return;
            var brand = logo.closest('.aq-brand-toggle');
            var icon = document.createElement('span');
            icon.className = logo.classList.contains('aq-toolbar-logo')
                ? 'ab-icon'
                : 'dashicons dashicons-wordpress ' +
                  (logo.classList.contains('aq-brand-compact')
                      ? 'aq-brand-compact'
                      : 'aq-brand-full');
            icon.setAttribute('aria-hidden', 'true');
            logo.parentNode.replaceChild(icon, logo);
            if (
                brand &&
                icon.classList.contains('aq-brand-full') &&
                !brand.querySelector('.aq-brand-name')
            ) {
                var name = document.createElement('span');
                name.className = 'aq-brand-name';
                name.textContent = brand.getAttribute('data-brand-name');
                icon.after(name);
            }
        }
        logo.addEventListener('error', fallback, { once: true });
        if (logo.complete && !logo.naturalWidth) fallback();
    });
    var brand = document.querySelector('.aq-brand');
    var brandToggle = document.querySelector('.aq-brand-toggle');
    var brandMenu = document.getElementById('aq-brand-menu');
    if (brand && brandToggle && brandMenu) {
        var source = document.getElementById('wp-admin-bar-aquila-brand-menu-source');
        var submenu = source && source.querySelector('.ab-sub-wrapper');
        if (submenu) {
            brandMenu.replaceChildren(...submenu.childNodes);
            source.remove();
        }
        // These are normal navigation links, rather than a toolbar application menu.
        brandMenu.querySelectorAll('[role], [tabindex]').forEach(function (item) {
            item.removeAttribute('role');
            item.removeAttribute('tabindex');
        });
        brand.classList.add('aq-brand-ready');
        function placeBrandMenu() {
            var rect = brandToggle.getBoundingClientRect();
            var width = Math.min(300, window.innerWidth - 24);
            var rtl = document.documentElement.dir === 'rtl';
            var left = rtl ? rect.right - width : rect.left;
            brandMenu.style.width = width + 'px';
            brandMenu.style.left =
                Math.max(12, Math.min(left, window.innerWidth - width - 12)) + 'px';
            brandMenu.style.top = rect.bottom + 'px';
            brandMenu.style.maxHeight = Math.max(80, window.innerHeight - rect.bottom - 12) + 'px';
        }
        function setBrandMenu(open) {
            if (open) placeBrandMenu();
            brand.classList.toggle('aq-brand-open', open);
            brandToggle.setAttribute('aria-expanded', String(open));
            if (!open && brandMenu.contains(document.activeElement)) brandToggle.focus();
        }
        brand.addEventListener('pointerover', function (event) {
            if (event.pointerType !== 'touch' && !brand.classList.contains('aq-brand-open'))
                setBrandMenu(true);
        });
        brand.addEventListener('pointerleave', function () {
            if (!brand.contains(document.activeElement)) setBrandMenu(false);
        });
        var brandPointer = '';
        brandToggle.addEventListener('pointerdown', function (event) {
            brandPointer = event.pointerType;
        });
        brandToggle.addEventListener('click', function (event) {
            // Pointer hover already opened the menu. A first mouse click keeps it open.
            setBrandMenu(
                event.detail > 0 && brandPointer !== 'touch'
                    ? true
                    : !brand.classList.contains('aq-brand-open')
            );
        });
        brand.addEventListener('focusout', function (event) {
            if (!brand.contains(event.relatedTarget)) setBrandMenu(false);
        });
        brand.addEventListener('keydown', function (event) {
            var links = Array.from(brandMenu.querySelectorAll('a[href]')).filter(function (link) {
                return link.getClientRects().length;
            });
            var index = links.indexOf(document.activeElement);
            if (event.key === 'Escape') {
                setBrandMenu(false);
                brandToggle.focus();
                event.preventDefault();
                event.stopPropagation();
            } else if (['ArrowDown', 'ArrowUp', 'Home', 'End'].includes(event.key)) {
                setBrandMenu(true);
                links = Array.from(brandMenu.querySelectorAll('a[href]'));
                if (!links.length) return;
                if (event.key === 'Home') index = 0;
                else if (event.key === 'End') index = links.length - 1;
                else if (index < 0) index = event.key === 'ArrowDown' ? 0 : links.length - 1;
                else
                    index =
                        (index + (event.key === 'ArrowDown' ? 1 : -1) + links.length) %
                        links.length;
                links[index].focus();
                event.preventDefault();
            }
        });
        document.addEventListener('pointerdown', function (event) {
            if (!brand.contains(event.target)) setBrandMenu(false);
        });
        window.addEventListener('resize', function () {
            setBrandMenu(false);
        });
        window.addEventListener(
            'scroll',
            function (event) {
                if (!brandMenu.contains(event.target)) setBrandMenu(false);
            },
            true
        );
    }
    // Keep counters visible while long compact labels ellipsize. Their full text stays accessible.
    if (document.body.classList.contains('aq-density-compact')) {
        var menuLabels = [];
        document
            .querySelectorAll('#adminmenu .wp-menu-name, #adminmenu .wp-submenu a')
            .forEach(function (item) {
                var label = document.createElement('span');
                label.className = 'aq-menu-label';
                Array.from(item.childNodes).forEach(function (node) {
                    if (
                        node.nodeType === 1 &&
                        node.matches('.menu-counter, .awaiting-mod, .update-plugins')
                    )
                        return;
                    label.appendChild(node);
                });
                item.prepend(label);
                menuLabels.push(label);
            });
        function describeOverflow(label) {
            if (label.scrollWidth > label.clientWidth) label.title = label.textContent.trim();
            else label.removeAttribute('title');
        }
        if (window.ResizeObserver) {
            var menuObserver = new ResizeObserver(function (entries) {
                entries.forEach(function (entry) {
                    describeOverflow(entry.target);
                });
            });
            menuLabels.forEach(function (label) {
                menuObserver.observe(label);
            });
        } else menuLabels.forEach(describeOverflow);
    }
    var toggle = document.getElementById('aq-toolbar-toggle');
    var nativeAdminBar = document.body.classList.contains('admin-bar');
    function setToolbar(open) {
        document.body.classList.toggle('aq-toolbar-open', open);
        document.body.classList.toggle('aq-toolbar-collapsed', !open);
        document.documentElement.classList.toggle('aq-toolbar-hidden', !open);
        if (nativeAdminBar) document.body.classList.toggle('admin-bar', open);
        toggle.setAttribute('aria-expanded', String(open));
        window.dispatchEvent(new Event('resize'));
        window.dispatchEvent(new CustomEvent('aquila-toolbar-toggle', { detail: { open: open } }));
    }
    if (toggle) {
        document.body.classList.add('aq-toolbar-ready');
        setToolbar(false);
        toggle.addEventListener('click', function () {
            setToolbar(toggle.getAttribute('aria-expanded') !== 'true');
        });
    }
    document.addEventListener('keydown', function (event) {
        if (event.defaultPrevented || typeof event.key !== 'string') return;
        var toolbar = document.getElementById('wpadminbar');
        if (
            toggle &&
            event.key === 'Escape' &&
            toolbar &&
            toolbar.contains(document.activeElement)
        ) {
            setToolbar(false);
            toggle.focus();
        }
    });
})();
