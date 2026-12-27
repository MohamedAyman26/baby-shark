// Admin panel: phone menu and a question before permanent deletion. Everything works without it.
const menuButton = document.querySelector('[data-admin-menu]');

menuButton?.addEventListener('click', () => {
  const isOpen = document.body.classList.toggle('is-admin-menu-open');
  menuButton.setAttribute('aria-expanded', String(isOpen));
});
document.body.classList.add('has-admin-js');

document.addEventListener('submit', (event) => {
  const question = event.target.dataset.confirm;
  if (question && !window.confirm(question)) {
    event.preventDefault();
  }
});

document.querySelector('[aria-invalid="true"]')?.focus();
