document.addEventListener('submit', event => { if (event.target.matches('[data-confirm-delete]') && !window.confirm('¿Eliminar este registro?')) event.preventDefault(); });
