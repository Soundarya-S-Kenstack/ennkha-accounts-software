/** @type {import('tailwindcss').Config} */
export default {
  content: ['./index.html', './src/**/*.{js,jsx,ts,tsx}'],
  theme: {
    extend: {
      colors: {
        primary: {
          DEFAULT: '#0052ff',
          50:  '#eff4ff',
          100: '#dbe8ff',
          200: '#bfd4ff',
          300: '#93b4fe',
          400: '#6089fb',
          500: '#3b61f8',
          600: '#2540ed',
          700: '#1d31d9',
          800: '#1e2caf',
          900: '#1e2c8a',
          950: '#161c55',
        },
        secondary: '#1e293b',
        surface:   '#f8f9ff',
        outline:   '#cbd5e1',
        success:   '#10b981',
        error:     '#ef4444',
        warning:   '#f59e0b',
      },
      fontFamily: {
        sans: ['Outfit', 'system-ui', 'sans-serif'],
      },
      boxShadow: {
        soft:    '0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1)',
        medium:  '0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1)',
        premium: '0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1)',
      },
      borderRadius: {
        '2xl': '16px',
        '3xl': '24px',
      },
    },
  },
  plugins: [],
};
