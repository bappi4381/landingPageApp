module.exports = {
  content: ['./resources/views/**/*.blade.php', './app/Models/**/*.php', './app/Http/**/*.php'],
  theme: { extend: {
    colors: { brand: { DEFAULT: '#2F6FED', 50: '#EFF5FF', 100: '#DBE8FE', 200: '#BFD6FE', 300: '#93BBFD', 500: '#2F6FED', 600: '#2459CC', 700: '#1D48A6', 800: '#1B3A80' },
              canvas: '#F4F6FA', ink: '#0F1B33', pine: '#13234A' },
    fontFamily: { sans: ['Inter', 'Hind Siliguri', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
    boxShadow: { card: '0 1px 2px rgba(15,27,51,.05), 0 1px 8px rgba(15,27,51,.04)' },
  } },
};
