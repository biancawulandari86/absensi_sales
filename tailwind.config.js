import colors from 'tailwindcss/colors';
import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // class-based: toggle tema lewat <html class="dark"> (lihat layouts/app.blade.php)
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                // Outfit = satu-satunya font UI (lihat design.md)
                sans: ['Outfit', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary: '#4a90e2',
                // Semantik: satu hue per arti (hijau=sukses, merah=bahaya, kuning=waspada, biru=info)
                emerald: colors.green, rose: colors.red, yellow: colors.amber, orange: colors.amber, indigo: colors.blue, sky: colors.blue,
            },
        },
    },

    plugins: [forms],
};
