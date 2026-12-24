import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // Dry Fruit Shop Theme 1 Royal Gold Brown: deep brown sidebar, gold brand, cream.
                navy: {
                    50: '#FBF3E4',
                    100: '#F5E6C8',
                    200: '#EAD09E',
                    300: '#DDBB73',
                    400: '#CFA14E',
                    500: '#B9822E',
                    600: '#96651F',
                    700: '#7A4E16',
                    800: '#57360F',
                    900: '#3B2410',
                    950: '#2A1808',
                },
                brand: {
                    50: '#FBF3E4',
                    100: '#F5E6C8',
                    200: '#EAD09E',
                    300: '#DDBB73',
                    400: '#CFA14E',
                    500: '#C9962E',
                    600: '#A9781F',
                    700: '#8A5A17',
                    800: '#6E4510',
                    900: '#54330B',
                },
                accent: {
                    50: '#FBF3E4',
                    100: '#F7EBCB',
                    200: '#EFD9A0',
                    300: '#E8C877',
                    400: '#DCAE4A',
                    500: '#C9962E',
                    600: '#A9781F',
                    700: '#8A5A17',
                },
            },
        },
    },

    plugins: [forms],
};
