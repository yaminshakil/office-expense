import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', '"Hind Siliguri"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Ruvanta Holdings navy (logo #04103f)
                brand: {
                    50: '#eef1f9',
                    100: '#d9dff1',
                    200: '#b4c0e3',
                    300: '#8697cc',
                    400: '#566aae',
                    500: '#334896',
                    600: '#223681',
                    700: '#19296b',
                    800: '#111e55',
                    900: '#0a1647',
                    950: '#04103f',
                },
                // Ruvanta Holdings gold (logo #fbcc42)
                gold: {
                    50: '#fffaeb',
                    100: '#fef1c7',
                    200: '#fde38b',
                    300: '#fcd65a',
                    400: '#fbcc42',
                    500: '#eab01c',
                    600: '#c98a12',
                    700: '#a06512',
                },
            },
        },
    },

    plugins: [forms],
};
