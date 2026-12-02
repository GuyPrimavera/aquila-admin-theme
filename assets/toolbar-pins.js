/* Progressive toolbar pins shared by admin and authenticated public pages. */
(function () {
    'use strict';
    var config = window.aquilaToolbar;
    if (!config) return;
    function initPins() {
        var more = document.getElementById('wp-admin-bar-aquila-more');
        var root = document.getElementById('wp-admin-bar-root-default');
        if (!more || !root || !Array.isArray(config.pins)) return;
        var pins = config.pins
            .map(function (id) {
                var node = document.getElementById('wp-admin-bar-' + id);
                if (!node || node.parentElement !== more.querySelector('.ab-submenu')) return null;
                var marker = document.createComment('Aquila shortcut position');
                node.parentNode.insertBefore(marker, node);
                return { node: node, marker: marker };
            })
            .filter(Boolean);
        function fit() {
            if (!root.isConnected || !more.isConnected) return;
            // Other toolbar scripts may remove or move actions after initial rendering.
            pins = pins.filter(function (pin) {
                return (
                    pin.marker.isConnected &&
                    pin.node.isConnected &&
                    (pin.node.parentNode === root || pin.node.parentNode === pin.marker.parentNode)
                );
            });
            pins.forEach(function (pin) {
                pin.marker.parentNode.insertBefore(pin.node, pin.marker.nextSibling);
                pin.node.classList.remove('aq-toolbar-pinned');
            });
            more.hidden = false;
            if (innerWidth < 1100) return;
            pins.forEach(function (pin) {
                root.insertBefore(pin.node, more);
                pin.node.classList.add('aq-toolbar-pinned');
                var total = Array.from(root.children).reduce(function (width, item) {
                    return width + item.getBoundingClientRect().width;
                }, 0);
                if (total > root.getBoundingClientRect().width - 8) {
                    pin.marker.parentNode.insertBefore(pin.node, pin.marker.nextSibling);
                    pin.node.classList.remove('aq-toolbar-pinned');
                }
            });
            var submenu = more.querySelector('.ab-submenu');
            more.hidden =
                !!submenu &&
                !Array.from(submenu.children).some(function (node) {
                    return node.tagName === 'LI';
                });
        }
        var pending;
        window.addEventListener('resize', function () {
            cancelAnimationFrame(pending);
            pending = requestAnimationFrame(fit);
        });
        fit();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initPins);
    else initPins();
})();
