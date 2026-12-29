// Sama dengan konfigurasi yang dulu ditulis inline di layouts/panel.blade.php (gabungan panel, home, souvenir)
module.exports = {
  content: [
    require('path').resolve(__dirname, '../../app/**/*.php'),
    require('path').resolve(__dirname, '../../resources/**/*.php'),
    require('path').resolve(__dirname, '../../resources/**/*.js'),
  ],
  theme: {
    extend: {
      fontFamily: { poppins: ['Poppins', 'sans-serif'] },
      colors: {
        navy: { 950: '#0F1B33', 900: '#162749', 800: '#1D3361', 700: '#28447F', 600: '#3A548A' },
        rust: { 500: '#E85D2A', 600: '#D14E1F' },
        canvas: '#EEF1F6',
      },
      boxShadow: {
        card: '0 1px 2px rgba(15, 27, 51, 0.05), 0 10px 26px -14px rgba(15, 27, 51, 0.16)',
      },
      keyframes: {
        fadeInUp: { '0%': { opacity: '0', transform: 'translateY(10px)' }, '100%': { opacity: '1', transform: 'translateY(0)' } },
        fadeIn: { '0%': { opacity: '0' }, '100%': { opacity: '1' } },
      },
      animation: {
        'fade-in-up': 'fadeInUp .45s cubic-bezier(.16,1,.3,1) both',
        'fade-in': 'fadeIn .3s ease-out both',
      },
    },
  },
  plugins: [],
}
