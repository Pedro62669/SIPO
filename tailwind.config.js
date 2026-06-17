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
                brand: {
                    primary: {
                        light: '#FF7A33',
                        DEFAULT: '#E65100',
                        dark: '#B23F00',
                    },
                    secondary: {
                        light: '#F4B733',
                        DEFAULT: '#E19E00',
                        dark: '#B07C00',
                    },
                    accent: {
                        light: '#B6F04D',
                        DEFAULT: '#93E101',
                        dark: '#6FAA01',
                    },
                    success: {
                        light: '#4CAF50',
                        DEFAULT: '#2E7D32',
                        dark: '#1F5F23',
                    },
                    warning: {
                        light: '#F1DC55',
                        DEFAULT: '#E0CC00',
                        dark: '#B3A300',
                    },
                    sand: {
                        light: '#F3DEBF',
                        DEFAULT: '#E1AA60',
                        dark: '#B5874A',
                    },
                },
            },
        },
    },

    plugins: [forms],
};
