/** @type {import('tailwindcss').Config} */
export default {
  // Set to 'class' to toggle dark mode manually via JS
  darkMode: 'class', 
  
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
  ],
  theme: {
    extend: {
      // You can define your custom BAS dashboard gradient here later
      backgroundImage: {
        'dashboard-dark': 'linear-gradient(to top right, #1F1F1F 0%, #2F2F2F 50%, #3D3D3D 100%)',
      }
    },
  },
  plugins: [],
}