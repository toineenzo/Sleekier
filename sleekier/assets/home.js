const form = document.getElementById('shorten');
const result = document.getElementById('shorturl');

// Google reCAPTCHA v3 has no widget: ask for a token at the moment the form is sent
if (form && form.dataset.recaptcha) {
	form.addEventListener('submit', (event) => {
		event.preventDefault();
		const send = (token) => {
			form.elements['g-recaptcha-response'].value = token;
			form.submit();
		};
		// Blocked or failed to load: send without token, the server then explains what went wrong
		if (!window.grecaptcha) return send('');
		grecaptcha.ready(() => {
			grecaptcha.execute(form.dataset.recaptcha, { action: 'shorten' }).then(send, () => send(''));
		});
	});
}

if (result) {
	const copyButton = document.getElementById('copy');
	const copyText = copyButton.textContent;
	const shareButton = document.getElementById('share');
	const qr = document.getElementById('qr');

	copyButton.addEventListener('click', async () => {
		let copied;
		try {
			await navigator.clipboard.writeText(result.value);
			copied = true;
		} catch {
			// The clipboard API needs https, and some Android browsers refuse it
			result.select();
			copied = document.execCommand('copy');
		}
		copyButton.textContent = copied ? copyButton.dataset.copied : copyButton.dataset.failed;
		setTimeout(() => { copyButton.textContent = copyText; }, 2000);
	});

	if (shareButton && navigator.share) {
		shareButton.hidden = false;
		// Rejects when the visitor closes the share sheet, which is fine
		shareButton.addEventListener('click', () => navigator.share({ url: result.value }).catch(() => {}));
	}

	if (qr) {
		const code = qrcode(0, 'M');
		code.addData(result.value);
		code.make();
		qr.innerHTML = code.createSvgTag({ scalable: true, margin: 4 });
		qr.hidden = false;

		// Full screen: one big button, so a click anywhere closes it. Escape works too.
		const full = document.getElementById('qr-full');
		full.querySelector('button').innerHTML = qr.innerHTML;
		qr.addEventListener('click', () => full.showModal());
	}
}
