document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('contactoForm');
  const success = document.getElementById('alertSuccess');
  const error = document.getElementById('alertError');
  const faqItems = document.querySelectorAll('.faq-item');

  const LIMITS = { nombre: 100, email: 254, asunto: 100, mensaje: 1000 };
  const EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  faqItems.forEach((item) => {
    const button = item.querySelector('.faq-question');
    if (!button) return;
    button.addEventListener('click', () => item.classList.toggle('open'));
  });

  if (!form) return;

  const btnSubmit = document.getElementById('btnSubmit');

  const showError = (msg) => {
    if (error) {
      error.textContent = '⚠️ ' + msg;
      error.style.display = 'block';
    }
    if (success) success.style.display = 'none';
  };

  const showSuccess = (msg) => {
    if (success) {
      success.textContent = '✅ ' + msg;
      success.style.display = 'block';
    }
    if (error) error.style.display = 'none';
  };

  form.addEventListener('submit', async (event) => {
    event.preventDefault();

    const getVal = (name) => {
      const field = form.elements.namedItem(name);
      return field ? String(field.value || '').trim() : '';
    };

    const nombre = getVal('nombre');
    const email = getVal('email');
    const asunto = getVal('asunto');
    const mensaje = getVal('mensaje');

    if (nombre === '' || email === '' || asunto === '' || mensaje === '') {
      showError('Por favor completa todos los campos requeridos.');
      return;
    }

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

    if (!EMAIL_RE.test(email)) {
      showError('Ingresa un correo electrónico válido (ej: nombre@correo.com).');
      return;
    }

    if (btnSubmit) btnSubmit.disabled = true;

    try {
      const response = await fetch('index.php?page=Contacto', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ nombre, email, asunto, mensaje }).toString(),
      });

      const data = await response.json();

      if (data.success) {
        showSuccess(data.message || '¡Mensaje enviado correctamente! Te contactaremos pronto.');
        form.reset();
      } else {
        showError(data.message || 'No se pudo enviar el mensaje. Intenta nuevamente.');
      }
    } catch (err) {
      showError('No se pudo enviar el mensaje. Verifica tu conexión e intenta nuevamente.');
    } finally {
      if (btnSubmit) btnSubmit.disabled = false;
    }
  });
});
