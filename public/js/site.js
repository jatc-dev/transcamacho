document.querySelectorAll('.site-mobile-menu nav a').forEach((link) => {
  link.addEventListener('click', () => {
    link.closest('details')?.removeAttribute('open');
  });
});
