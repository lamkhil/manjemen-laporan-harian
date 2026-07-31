import tailwindcssAnimate from 'tailwindcss-animate'

/** @type {import('tailwindcss').Config} */
export default {
  darkMode: ['class'],
  content: ['./resources/views/app.blade.php', './resources/js/**/*.{js,jsx}'],
  theme: {
    container: {
      center: true,
      padding: '2rem',
      screens: { '2xl': '1400px' },
    },
    extend: {
      colors: {
        // Skala brand — HUT RI ke-81: merah bendera (#CE1126 di 600).
        // Menggerakkan component layer lama di styles.css (.btn-primary, .input
        // focus ring, .pill) sehingga seluruh app ikut merah tanpa disentuh.
        brand: {
          50: '#fef2f2',
          100: '#fde3e4',
          500: '#e8283c',
          600: '#ce1126',
          700: '#ab0f20',
          800: '#8a0f1d',
          900: '#74131f',
        },
        // Emas Garuda — aksen HUT RI (garis, bintang/motif, badge, highlight).
        // Dipakai untuk dekorasi kecil, BUKAN isian besar (kontras emas di putih
        // buruk). Teks di atas emas selalu pakai gold-900/foreground gelap.
        gold: {
          50: '#fdf8ec',
          100: '#f9edcb',
          200: '#f2db97',
          300: '#ecc766',
          400: '#e6b43e',
          500: '#e0a526',
          600: '#c9891a',
          700: '#a66c15',
          800: '#855516',
          900: '#6f4717',
        },
        // Token semantik shadcn (digerakkan CSS variable di styles.css).
        border: 'hsl(var(--border))',
        input: 'hsl(var(--input))',
        ring: 'hsl(var(--ring))',
        background: 'hsl(var(--background))',
        foreground: 'hsl(var(--foreground))',
        primary: {
          DEFAULT: 'hsl(var(--primary))',
          foreground: 'hsl(var(--primary-foreground))',
        },
        secondary: {
          DEFAULT: 'hsl(var(--secondary))',
          foreground: 'hsl(var(--secondary-foreground))',
        },
        destructive: {
          DEFAULT: 'hsl(var(--destructive))',
          foreground: 'hsl(var(--destructive-foreground))',
        },
        muted: {
          DEFAULT: 'hsl(var(--muted))',
          foreground: 'hsl(var(--muted-foreground))',
        },
        accent: {
          DEFAULT: 'hsl(var(--accent))',
          foreground: 'hsl(var(--accent-foreground))',
        },
        popover: {
          DEFAULT: 'hsl(var(--popover))',
          foreground: 'hsl(var(--popover-foreground))',
        },
        card: {
          DEFAULT: 'hsl(var(--card))',
          foreground: 'hsl(var(--card-foreground))',
        },
      },
      borderRadius: {
        lg: 'var(--radius)',
        md: 'calc(var(--radius) - 2px)',
        sm: 'calc(var(--radius) - 4px)',
      },
      keyframes: {
        // shadcn (accordion, dsb).
        'accordion-down': {
          from: { height: '0' },
          to: { height: 'var(--radix-accordion-content-height)' },
        },
        'accordion-up': {
          from: { height: 'var(--radix-accordion-content-height)' },
          to: { height: '0' },
        },
        // Animasi lama yang sudah dipakai di JSX — dipertahankan.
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
        'accordion-down': 'accordion-down 0.2s ease-out',
        'accordion-up': 'accordion-up 0.2s ease-out',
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
  plugins: [tailwindcssAnimate],
}
