/** @type {import('tailwindcss').Config} */
export default {
  content: ['./resources/views/app.blade.php', './resources/js/**/*.{js,jsx}'],
  theme: {
    extend: {
      colors: {
        brand: {
          50: '#eff6ff',
          100: '#dbeafe',
          500: '#3b82f6',
          600: '#2563eb',
          700: '#1d4ed8',
          800: '#1e40af',
          900: '#1e3a8a',
        },
      },
      keyframes: {
        fadeInUp: { '0%': { opacity: '0', transform: 'translateY(10px)' }, '100%': { opacity: '1', transform: 'translateY(0)' } },
        scaleIn: { '0%': { opacity: '0', transform: 'scale(.96)' }, '100%': { opacity: '1', transform: 'scale(1)' } },
        slideInRight: { '0%': { opacity: '0', transform: 'translateX(20px)' }, '100%': { opacity: '1', transform: 'translateX(0)' } },
        overlayIn: { '0%': { opacity: '0' }, '100%': { opacity: '1' } },
        pop: { '0%': { opacity: '0', transform: 'scale(.6)' }, '60%': { transform: 'scale(1.06)' }, '100%': { opacity: '1', transform: 'scale(1)' } },
        floaty: { '0%,100%': { transform: 'translateY(0)' }, '50%': { transform: 'translateY(-7px)' } },
        loadbar: { '0%': { width: '0%' }, '70%': { width: '85%' }, '100%': { width: '100%' } },
        ringPulse: { '0%': { opacity: '.6', transform: 'scale(.9)' }, '70%': { opacity: '0', transform: 'scale(1.5)' }, '100%': { opacity: '0', transform: 'scale(1.5)' } },
      },
      animation: {
        'fade-in-up': 'fadeInUp .28s cubic-bezier(.22,1,.36,1)',
        'scale-in': 'scaleIn .15s ease-out',
        'slide-in-right': 'slideInRight .3s cubic-bezier(.22,1,.36,1)',
        'overlay-in': 'overlayIn .2s ease-out',
        'pop': 'pop .6s cubic-bezier(.22,1,.36,1) both',
        'floaty': 'floaty 3s ease-in-out infinite',
        'loadbar': 'loadbar 2.2s ease-in-out forwards',
        'ring-pulse': 'ringPulse 1.8s ease-out infinite',
      },
    },
  },
  plugins: [],
}
