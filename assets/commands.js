/* Extend WordPress's command palette without binding or replacing its keyboard shortcut. */
(function () {
    'use strict';
    function register() {
        if (!window.wp || !wp.data || !Array.isArray(window.aquilaCommands)) return;
        var commands;
        try {
            commands = wp.data.dispatch('core/commands');
        } catch (error) {
            return;
        }
        if (!commands || typeof commands.registerCommand !== 'function') return;
        aquilaCommands.forEach(function (command) {
            commands.registerCommand({
                name: command.name,
                label: command.label,
                callback: function () {
                    if (typeof commands.close === 'function') commands.close();
                    window.location.assign(command.url);
                }
            });
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', register);
    else register();
})();
