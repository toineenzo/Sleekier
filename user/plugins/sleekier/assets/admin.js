// Mobile menu. Everything else in the admin theme is CSS on top of the YOURLS markup.
const menuButton = document.querySelector('.sk-menu');

menuButton?.addEventListener('click', () => {
	const open = document.body.classList.toggle('sk-menu-open');
	menuButton.setAttribute('aria-expanded', open);
});
