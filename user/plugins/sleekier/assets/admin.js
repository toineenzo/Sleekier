// Everything else in the admin theme is CSS on top of the YOURLS markup.

// Mobile menu
const menuButton = document.querySelector('.sk-menu');

menuButton?.addEventListener('click', () => {
	const open = document.body.classList.toggle('sk-menu-open');
	menuButton.setAttribute('aria-expanded', open);
});

// YOURLS still says Twitter: in the share box and on the Tools page
for (const link of document.querySelectorAll('#share_tw, a.bookmarklet')) {
	link.textContent = link.textContent.replace('Twitter', 'X');
	if (link.id === 'share_tw') link.title = 'Share on X';
}

// Light, dark or follow the device. PHP reads the cookie, so the next page starts in the right colours.
for (const radio of document.querySelectorAll('[name="sk-theme"]')) {
	radio.addEventListener('change', () => {
		document.documentElement.style.colorScheme = radio.value === 'auto' ? 'light dark' : radio.value;
		document.cookie = `sleekier_theme=${radio.value}; path=/; max-age=31536000; samesite=lax`;
	});
}

// Filters: YOURLS puts them below the table, as one run of text and fields. Move them above it in groups, and only
// leave the number of rows. On a phone they fold.
const filters = document.querySelector('#filter_form');

if (filters) {
	const form = filters.querySelector('form');
	const buttons = filters.querySelector('#filter_buttons');
	let group;
	form.id ||= 'sk-filter-form';

	// "Search for [ ] in [ ] – Order by [ ] [ ] – Show [ ] rows <br> Show links with [ ] ...": a dash or <br> starts a group
	for (const node of [...buttons.parentNode.childNodes]) {
		if (node === buttons) continue;
		if (node.nodeName === 'BR') {
			node.remove();
			group = null;
			continue;
		}
		const parts = node.nodeType === Node.TEXT_NODE ? node.data.split('–') : [node];
		if (parts.length > 1 || node.nodeType === Node.TEXT_NODE) node.remove();
		parts.forEach((part, i) => {
			if (i) group = null;
			if (typeof part === 'string' && !part.trim()) return;
			if (!group) {
				group = document.createElement('div');
				group.className = 'sk-filter';
				buttons.before(group);
			}
			if (typeof part === 'string') {
				const text = document.createElement('span');
				text.textContent = part.trim();
				part = text;
			}
			group.append(part);
		});
	}

	const rows = filters.querySelector('[name="perpage"]');
	rows.setAttribute('form', form.id);
	rows.addEventListener('change', () => form.requestSubmit());
	rows.parentNode.className = 'sk-rows';
	document.querySelector('#pagination').before(rows.parentNode);

	const active = ['search', 'click_limit', 'date_first'].filter((name) => form.elements[name]?.value).length;
	const box = document.createElement('details');
	box.className = 'sk-filters';
	box.innerHTML = `<summary>Filters${active ? ` (${active} active)` : ''}</summary>`;
	box.append(filters);
	document.querySelector('#main_table').before(box);

	const wide = matchMedia('(min-width: 901px)');
	const fold = () => { box.open = wide.matches; };
	wide.addEventListener('change', fold);
	fold();
}

// Phones show each link as a card without the table head, so the number of clicks needs its name
const clicks = document.querySelector('#main_table_head_clicks');
clicks?.closest('table').style.setProperty('--sk-clicks', JSON.stringify(clicks.textContent.trim() + ': '));
