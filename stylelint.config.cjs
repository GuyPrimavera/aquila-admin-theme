module.exports = {
    ignoreFiles: ['node_modules/**', 'vendor/**', 'build/**'],
    rules: {
        'color-no-invalid-hex': true,
        'block-no-empty': true,
        'comment-no-empty': true,
        'declaration-block-no-duplicate-properties': [
            true,
            { ignore: ['consecutive-duplicates-with-different-values'] }
        ],
        'declaration-block-no-shorthand-property-overrides': true,
        'property-no-unknown': true,
        'unit-no-unknown': true,
        'selector-pseudo-class-no-unknown': true,
        'selector-pseudo-element-no-unknown': true,
        'function-calc-no-unspaced-operator': true,
        'keyframe-declaration-no-important': true
    }
};
