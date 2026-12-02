const js = require('@eslint/js');
const globals = require('globals');
module.exports = [
    {
        ignores: [
            'node_modules/**',
            'vendor/**',
            'build/**',
            'admin/**',
            'js/**',
            'login/**',
            'icons/**'
        ]
    },
    js.configs.recommended,
    {
        files: ['assets/**/*.js'],
        languageOptions: {
            sourceType: 'script',
            globals: {
                ...globals.browser,
                jQuery: 'readonly',
                wp: 'readonly',
                tinymce: 'readonly',
                aquilaSettings: 'readonly',
                aquilaWorkspace: 'readonly',
                aquilaCommands: 'readonly',
                aquilaToolbar: 'readonly',
                aquilaCompat: 'readonly',
                aquilaLogin: 'readonly'
            }
        }
    },
    {
        files: ['tests/**/*.cjs', 'bin/**/*.cjs', '*.cjs'],
        languageOptions: {
            globals: {
                ...globals.node,
                ...globals.browser,
                wp: 'readonly',
                tinymce: 'readonly',
                jQuery: 'readonly',
                aquilaSettings: 'readonly',
                aquilaWorkspace: 'readonly',
                aquilaToolbar: 'readonly'
            }
        }
    },
    {
        rules: {
            'no-unused-vars': ['error', { argsIgnorePattern: '^_', caughtErrors: 'none' }],
            eqeqeq: ['error', 'always'],
            'no-var': 'off'
        }
    }
];
