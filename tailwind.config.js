import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Arzware POS — Tailwind bridge to the design tokens.
 * The shipped interface is Bootstrap 5 + the Arzware theme layer
 * (public/arzware/css). New Tailwind-built components must use these names,
 * which resolve to the same CSS variables, so both systems stay in step
 * (including dark mode). Never hardcode brand colours in components.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    darkMode: ['class', '.dark-theme'],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Arzware Numerals"', '"DM Sans"', '"IBM Plex Sans Arabic"', ...defaultTheme.fontFamily.sans],
                display: ['"Arzware Numerals"', 'Sora', '"IBM Plex Sans Arabic"', ...defaultTheme.fontFamily.sans],
                num: ['"Arzware Numerals"', '"IBM Plex Sans Arabic"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                arz: {
                    // brand (constant)
                    ink: 'rgb(var(--arz-ink-rgb) / <alpha-value>)',
                    saffron: 'rgb(var(--arz-saffron-rgb) / <alpha-value>)',
                    violet: '#6d5dfc',
                    'violet-deep': 'rgb(var(--arz-violet-deep-rgb) / <alpha-value>)',
                    coral: '#ff6f5b',
                    // semantic (follow light / dark)
                    bg: 'var(--arz-bg)',
                    surface: 'var(--arz-surface)',
                    'surface-2': 'var(--arz-surface-2)',
                    sunken: 'var(--arz-surface-sunken)',
                    hover: 'var(--arz-surface-hover)',
                    border: 'var(--arz-border)',
                    'border-input': 'var(--arz-border-input)',
                    text: 'rgb(var(--arz-text-rgb) / <alpha-value>)',
                    'text-2': 'var(--arz-text-2)',
                    muted: 'var(--arz-text-muted)',
                    link: 'var(--arz-link)',
                    primary: 'var(--arz-primary)',
                    'on-primary': 'var(--arz-on-primary)',
                    accent: 'var(--arz-accent)',
                    'on-accent': 'var(--arz-on-accent)',
                    success: 'var(--arz-success)',
                    'success-soft': 'var(--arz-success-soft)',
                    warning: 'var(--arz-warning)',
                    'warning-soft': 'var(--arz-warning-soft)',
                    danger: 'var(--arz-danger)',
                    'danger-soft': 'var(--arz-danger-soft)',
                    info: 'var(--arz-info)',
                    'info-soft': 'var(--arz-info-soft)',
                },
            },
            borderRadius: {
                'arz-xs': 'var(--arz-radius-xs)',
                'arz-sm': 'var(--arz-radius-sm)',
                'arz-md': 'var(--arz-radius-md)',
                'arz-lg': 'var(--arz-radius-lg)',
            },
            boxShadow: {
                'arz-1': 'var(--arz-shadow-1)',
                'arz-2': 'var(--arz-shadow-2)',
                'arz-3': 'var(--arz-shadow-3)',
            },
            transitionTimingFunction: {
                arz: 'cubic-bezier(.2, .8, .2, 1)',
            },
        },
    },

    plugins: [forms],
};
