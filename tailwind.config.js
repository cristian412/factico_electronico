/** @type {import('tailwindcss').Config} */
module.exports = {
  // app/Helpers y public/assets/js: hay clases que solo aparecen como
  // string literal ahí (ej. scaffold_helper::cuenta_picker() arma su
  // HTML fuera de app/Views, y factico.wireCuentaPickers() en app.js
  // arma el modal a mano) — sin esto, Tailwind las purga del CSS final
  // por no verlas escritas en ningún .php de app/Views.
  content: ['./app/Views/**/*.php', './app/Helpers/**/*.php', './public/assets/js/**/*.js'],
  darkMode: ['class', '[data-theme="dark"]'],
  theme: {
    extend: {
      fontFamily: {
        ui: ['"Public Sans"', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'sans-serif'],
        mono: ['"IBM Plex Mono"', 'ui-monospace', '"SFMono-Regular"', 'Menlo', 'monospace'],
      },
      colors: {
        ink: {
          900: 'var(--ink-900)',
          700: 'var(--ink-700)',
          500: 'var(--ink-500)',
          400: 'var(--ink-400)',
        },
        paper: {
          0: 'var(--paper-0)',
          50: 'var(--paper-50)',
          100: 'var(--paper-100)',
        },
        line: 'var(--line)',
        'line-strong': 'var(--line-strong)',
        accent: {
          DEFAULT: 'var(--accent)',
          soft: 'var(--accent-soft)',
          strong: 'var(--accent-soft-strong)',
          ink: 'var(--brand-ink)',
        },
        ok: { DEFAULT: 'var(--ok-600)', soft: 'var(--ok-soft)' },
        warn: { DEFAULT: 'var(--warn-600)', soft: 'var(--warn-soft)' },
        danger: { DEFAULT: 'var(--danger-600)', soft: 'var(--danger-soft)' },
      },
      borderRadius: {
        s: 'var(--radius-s)',
        m: 'var(--radius-m)',
        l: 'var(--radius-l)',
      },
      boxShadow: {
        1: 'var(--shadow-1)',
        2: 'var(--shadow-2)',
      },
    },
  },
  plugins: [],
};
