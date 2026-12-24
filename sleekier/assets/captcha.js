// Google reCAPTCHA v3 has no widget: ask for a token at the moment the form is sent
const token = document.querySelector('[name="g-recaptcha-response"]');

token.form.addEventListener('submit', (event) => {
	event.preventDefault();
	const send = (value) => {
		token.value = value;
		// Not token.form.submit(): the button on the login page is called "submit" and hides that function
		HTMLFormElement.prototype.submit.call(token.form);
	};
	// Blocked or failed to load: send without token, the server then explains what went wrong
	if (!window.grecaptcha) return send('');
	grecaptcha.ready(() => {
		grecaptcha.execute(token.dataset.sitekey, { action: token.dataset.action }).then(send, () => send(''));
	});
});
