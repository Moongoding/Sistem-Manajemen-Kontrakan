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
                primary: '#1E40AF', // Warna kustom untuk tema utama
                secondary: '#64748B', // Warna kustom untuk tema sekunder
                danger: '#DC2626', // Warna kustom untuk error
                kris:   '#caf0f8',
                kris2:  '#ade8f4',
                kris3: '#90e0ef'
            }
        },
    },

    plugins: [forms],
};
