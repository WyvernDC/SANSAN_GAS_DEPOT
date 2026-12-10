document.addEventListener('DOMContentLoaded', function () {
  const menu = document.getElementById('menuToggle');
  if (menu) menu.addEventListener('click', () => document.querySelector('.sidebar')?.classList.toggle('show'));
  document.querySelectorAll('.needs-validation').forEach(form => {
    form.addEventListener('submit', function (event) {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      }
      form.classList.add('was-validated');
    });
  });
});
