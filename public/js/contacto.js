document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('contactoForm');
  const success = document.getElementById('alertSuccess');
  const error = document.getElementById('alertError');
  const faqItems = document.querySelectorAll('.faq-item');

  // Límites de longitud por campo
  const LIMITS = { nombre: 100, email: 254, asunto: 100, mensaje: 1000 };
  // Validación de formato de correo (misma idea que el servidor)
  const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  faqItems.forEach((item) => {
    const button = item.querySelector('.faq-question');
    if (!button) return;
    button.addEventListener('click', () => item.classList.toggle('open'));
  });

  if (!form) return;

  const showError = (msg) => {
    if (error) {
      error.textContent = '⚠️ ' + msg;
      error.style.display = 'block';
    }
    if (success) success.style.display = 'none';
  };

  form.addEventListener('submit', (event) => {
    event.preventDefault();

    const getVal = (name) => {
      const field = form.elements.namedItem(name);
      return field ? String(field.value || '').trim() : '';
    };

    const nombre = getVal('nombre');
    const email = getVal('email');
    const asunto = getVal('asunto');
    const mensaje = getVal('mensaje');

    // 1) Campos obligatorios
    if (nombre === '' || email === '' || asunto === '' || mensaje === '') {
      showError('Por favor completa todos los campos requeridos.');
      return;
    }

    // 2) Límites de longitud
    if (nombre.length > LIMITS.nombre) {
      showError('El nombre no puede superar los ' + LIMITS.nombre + ' caracteres.');
      return;
    }
    if (email.length > LIMITS.email) {
      showError('El correo no puede superar los ' + LIMITS.email + ' caracteres.');
      return;
    }
    if (mensaje.length > LIMITS.mensaje) {
      showError('El mensaje no puede superar los ' + LIMITS.mensaje + ' caracteres.');
      return;
    }

    // 3) Formato de correo válido
    if (!EMAIL_RE.test(email)) {
      showError('Ingresa un correo electrónico válido (ej: nombre@correo.com).');
      return;
    }

    // Todo correcto
    if (success) success.style.display = 'block';
    if (error) error.style.display = 'none';
    form.reset();
  });
});
