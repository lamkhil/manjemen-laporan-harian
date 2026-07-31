import React from 'react'
import ReactDOM from 'react-dom/client'
import { BrowserRouter } from 'react-router-dom'
import App from './App.jsx'
// Plus Jakarta Sans — huruf sipil Indonesia (di-bundle offline, bukan CDN).
import '@fontsource-variable/plus-jakarta-sans'
import './styles.css'

ReactDOM.createRoot(document.getElementById('root')).render(
  <React.StrictMode>
    <BrowserRouter>
      <App />
    </BrowserRouter>
  </React.StrictMode>,
)

// Sembunyikan splash awal (#boot di index.html) setelah aplikasi siap dirender,
// dengan jeda minimal agar tidak berkedip terlalu cepat.
;(function hideBootSplash() {
  const boot = document.getElementById('boot')
  if (!boot) return
  const remove = () => {
    boot.classList.add('boot-hide')
    setTimeout(() => boot.remove(), 550)
  }
  // Tunggu satu frame (app sudah paint) + jeda minimal 600ms.
  requestAnimationFrame(() => setTimeout(remove, 600))
})()
