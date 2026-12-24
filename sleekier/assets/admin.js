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
	if (link.id === 'share_tw') link.title = sleekierTexts.share;
}

// Room for an icon next to these buttons: an <input> can't have one itself
for (const button of document.querySelectorAll('#add-button, #submit-sort, #submit-clear-filter')) {
	const wrap = document.createElement('span');
	wrap.className = 'sk-button';
	button.replaceWith(wrap);
	wrap.append(button);
}

// Light, dark or follow the device. PHP reads the cookie, so the next page starts in the right colours.
for (const radio of document.querySelectorAll('[name="sk-theme"]')) {
	radio.addEventListener('change', () => {
		document.documentElement.style.colorScheme = radio.value === 'auto' ? 'light dark' : radio.value;
		document.cookie = `sleekier_theme=${radio.value}; path=/; max-age=31536000; samesite=lax`;
	});
}

// Show the name of a font in that font on the settings page
for (const input of document.querySelectorAll('.sk-font input')) {
	const show = () => {
		const name = input.value.trim();
		if (name && !['Open Sans', 'Montserrat'].includes(name)) {
			const link = document.createElement('link');
			link.rel = 'stylesheet';
			link.href = `https://fonts.googleapis.com/css?family=${encodeURIComponent(name)}&display=swap`;
			document.head.append(link);
		}
		input.style.fontFamily = `"${name || input.dataset.default}", system-ui, sans-serif`;
	};
	input.addEventListener('change', show);
	show();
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
	const summary = document.createElement('summary');
	summary.textContent = active ? sleekierTexts.filtered.replace('%s', active) : sleekierTexts.filters;
	box.append(summary, filters);
	document.querySelector('#main_table').before(box);

	const wide = matchMedia('(min-width: 901px)');
	const fold = () => { box.open = wide.matches; };
	wide.addEventListener('change', fold);
	fold();
}

// Phones show each link as a card without the table head, so the number of clicks needs its name
const clicks = document.querySelector('#main_table_head_clicks');
clicks?.closest('table').style.setProperty('--sk-clicks', JSON.stringify(clicks.textContent.trim() + ': '));

// Plugins page: search and filter the list. The filter icon of YOURLS does part of this, so it stays in the page but hides.
const plugins = [...document.querySelectorAll('body.plugins #main_table tr.plugin')];

if (plugins.length) {
	const bar = document.createElement('div');
	bar.className = 'sk-plugins';
	const search = document.createElement('input');
	search.type = 'search';
	search.placeholder = search.ariaLabel = sleekierTexts.search;
	const choice = document.createElement('fieldset');
	const nothing = document.createElement('p');
	nothing.setAttribute('role', 'status');

	let show = 'all';
	const update = () => {
		const words = search.value.toLowerCase().split(/\s+/);
		for (const row of plugins) {
			const text = row.textContent.toLowerCase();
			row.hidden = (show !== 'all' && !row.classList.contains(show)) || !words.every((word) => text.includes(word));
		}
		nothing.textContent = plugins.every((row) => row.hidden) ? sleekierTexts.nothing : '';
	};

	for (const value of ['all', 'active', 'inactive']) {
		const label = document.createElement('label');
		const radio = document.createElement('input');
		radio.type = 'radio';
		radio.name = 'sk-show';
		radio.checked = value === show;
		radio.addEventListener('change', () => { show = value; update(); });
		const text = document.createElement('span');
		const count = value === 'all' ? plugins.length : plugins.filter((row) => row.classList.contains(value)).length;
		text.textContent = `${sleekierTexts[value]} (${count})`;
		label.append(radio, text);
		choice.append(label);
	}

	search.addEventListener('input', update);
	bar.append(search, choice);
	const table = document.querySelector('#main_table');
	table.before(bar);
	table.after(nothing);
	document.querySelector('#toggle_plugins')?.style.setProperty('display', 'none');

	// Only there for someone who may delete plugins, see delete-plugin.php
	const dialog = document.querySelector('#sk-delete');
	for (const row of dialog ? plugins.filter((plugin) => plugin.classList.contains('inactive')) : []) {
		const folder = new URL(row.querySelector('.plugin_actions a').href).searchParams.get('plugin');
		const name = row.querySelector('.plugin_name').textContent;
		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'sk-trash';
		button.title = dialog.querySelector('.sk-danger').textContent;
		button.ariaLabel = `${button.title}: ${name}`;
		button.addEventListener('click', () => {
			dialog.querySelector('[name="sk-delete"]').value = folder;
			dialog.querySelector('strong').textContent = name;
			dialog.querySelector('code').textContent = `user/plugins/${folder}`;
			dialog.showModal();
		});
		row.querySelector('.plugin_actions').append(button);
	}
}

// Tools page: a card per chapter, with the bookmarklets themselves above the long explanation
const tools = document.querySelector('body.tools main');

if (tools) {
	for (const title of tools.querySelectorAll(':scope > h2')) {
		const card = document.createElement('section');
		card.className = 'sk-card';
		title.before(card);
		card.append(title);
		while (card.nextSibling && card.nextSibling.nodeName !== 'H2') card.append(card.nextSibling);
	}

	const table = tools.querySelector('.sk-card > table');
	const list = tools.querySelector('.sk-card:first-child > h3 + ul');
	if (table && list) {
		const box = document.createElement('details');
		const summary = document.createElement('summary');
		const title = list.previousElementSibling;
		summary.textContent = title.textContent;
		box.append(summary);
		while (title.nextSibling && title.nextSibling.nodeName !== 'H3') box.append(title.nextSibling);
		title.remove();
		table.after(box);
	}

	// The clipboard only works on https and localhost
	const token = navigator.clipboard && tools.querySelector('p > strong > code');
	if (token) {
		const button = document.createElement('button');
		button.type = 'button';
		button.className = 'button sk-copy';
		button.ariaLive = 'polite';
		button.textContent = sleekierTexts.copy;
		button.addEventListener('click', async () => {
			await navigator.clipboard.writeText(token.textContent);
			button.textContent = sleekierTexts.copied;
			setTimeout(() => { button.textContent = sleekierTexts.copy; }, 2000);
		});
		token.parentNode.after(' ', button);
	}
}
