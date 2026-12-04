document.documentElement.classList.add('menu-enabled');

const menuButtons = document.querySelectorAll('[data-menu-toggle]');

const closeMenu = (button, menu) => {
  button.setAttribute('aria-expanded', 'false');
  button.setAttribute('aria-label', 'Abrir menu');
  menu.classList.remove('open');
};

menuButtons.forEach((button) => {
  const menuId = button.getAttribute('aria-controls');
  const menu = document.querySelector(`#${menuId}`);

  if (!menu) return;

  button.addEventListener('click', (event) => {
    event.stopPropagation();
    const willOpen = button.getAttribute('aria-expanded') !== 'true';

    button.setAttribute('aria-expanded', String(willOpen));
    button.setAttribute('aria-label', willOpen ? 'Fechar menu' : 'Abrir menu');
    menu.classList.toggle('open', willOpen);
  });

  menu.addEventListener('click', (event) => {
    if (event.target.closest('a')) {
      closeMenu(button, menu);
    }
  });

  document.addEventListener('click', (event) => {
    if (!menu.contains(event.target) && !button.contains(event.target)) {
      closeMenu(button, menu);
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu.classList.contains('open')) {
      closeMenu(button, menu);
      button.focus();
    }
  });
});
