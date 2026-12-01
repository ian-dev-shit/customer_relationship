/** @type {import('tailwindcss').Config} */
module.exports = {
  darkMode: 'class',
  content: [
    './*.php',
    './src/**/*.php',
    './assets/js/**/*.js',
  ],
  theme: {
    extend: {
      colors: {
        /* Mirrors assets/css/tokens.css. CSS custom properties remain the
           runtime source of truth; these values exist so utilities such as
           bg-brand-blue or from-brand-darkblue compile. */
        brand: {
          900: '#0B1530',
          800: '#122048',
          700: '#16295C',
          600: '#1B2F6B',
          500: '#26407F',
          400: '#3B5A9E',
          DEFAULT: '#1B2F6B',
          blue: '#1F4FC7',
          darkblue: '#1A43A9',
          navy: '#0B1530',
          navycard: '#122048',
          sidebar: '#0B1530',
          lightbg: '#F4F6FA',
        },
        accent: {
          50: '#EAF1FE',
          300: '#9CC0FF',
          500: '#2557D6',
          600: '#1F4FC7',
          700: '#1A43A9',
          DEFAULT: '#1F4FC7',
        },
      },
      fontFamily: {
        sans: ['Inter', 'sans-serif'],
      },
    },
  },
  plugins: [],
};
