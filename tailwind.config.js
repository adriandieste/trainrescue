import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import colors from 'tailwindcss/colors';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            colors: {
                primary: {
                    DEFAULT: '#007bff',
                    dark: '#0056b3',
                },
                accent: '#ff6b35',
                // La escala zinc solo se usa en el modo oscuro (clases dark:*).
                // Los tonos más oscuros se aclaran un poco para que las
                // tarjetas (950), los bloques anidados (900) y los bordes (800)
                // se distingan del fondo negro de la página.
                zinc: {
                    ...colors.zinc,
                    800: '#2e2e34',
                    900: '#1f1f23',
                    950: '#151518',
                },
                neutral: {
                    50: '#f8f9fa',
                    100: '#e9ecef',
                    200: '#dee2e6',
                    300: '#ced4da',
                    700: '#495057',
                    900: '#212529',
                },
            },
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                lg: '0.75rem',
            },
            boxShadow: {
                card: '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)',
            },
        },
    },

    plugins: [forms],
};
