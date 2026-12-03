import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                slate: {
                    150: '#eaeff5',
                    750: '#293548',
                    850: '#162032',
                },
            },
            boxShadow: {
                '2xs': '0 1px 2px 0 rgb(0 0 0 / 0.03)',
                'xs': '0 1px 2px 0 rgb(0 0 0 / 0.05)',
            },
            backdropBlur: {
                'xs': '2px',
            },
        },
    },

    plugins: [forms],
};
