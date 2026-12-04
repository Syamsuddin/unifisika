import js from '@eslint/js';
import pluginVue from 'eslint-plugin-vue';
import globals from 'globals';

export default [
    { ignores: ['public/**', 'vendor/**', 'node_modules/**', 'storage/**', 'bootstrap/ssr/**'] },
    js.configs.recommended,
    ...pluginVue.configs['flat/recommended'],
    {
        files: ['resources/js/**/*.{js,vue}'],
        languageOptions: { globals: globals.browser },
        rules: {
            // Nama komponen ditetapkan inventaris docs/26 (Badge, Button, Toast, …).
            'vue/multi-word-component-names': 'off',
            'no-console': 'error',
            'no-debugger': 'error',
            // Format ditangani Prettier; aturan tata letak plugin Vue dimatikan agar tak bertabrakan.
            'vue/max-attributes-per-line': 'off',
            'vue/singleline-html-element-content-newline': 'off',
            'vue/multiline-html-element-content-newline': 'off',
            'vue/html-indent': 'off',
            'vue/html-closing-bracket-newline': 'off',
            'vue/html-self-closing': 'off',
        },
    },
];
