<?php
/**
 * Support chatbot (Emon / Thomas, Dec 21): the same ClientServe AI chatbot as the app, on every page, and every
 * "Contact us" opens it with an empty message box. Visitors are guests: setAuth is never called and no user or session
 * data goes to the chatbot. If the widget does not show (e.g. the domain is not on ClientServe's allowlist yet), an
 * email to support opens instead.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_footer', 'rls_chatbot', 20 );
function rls_chatbot() {
	if ( is_admin() || wp_doing_ajax() ) {
		return;
	}
	?>
<style id="rls-chatbot-fix">
/* Kasra (Dec 21): the assistant's photo always fills the round chat button, centred, on every screen size (on phones
   the widget made the button 56px but the photo 44px, stuck in the top-left corner) */
html.cs-view-corner .cs-launcher.cs-launcher { align-items: center !important; justify-content: center !important; padding: 0 !important; }
html.cs-view-corner .cs-launcher .cs-launcher-face.cs-launcher-face { width: 100% !important; height: 100% !important; margin: 0 !important; }
html.cs-view-corner .cs-launcher .cs-launcher-face.cs-launcher-face img { width: 100% !important; height: 100% !important; max-width: none !important; object-fit: cover !important; border-radius: 50% !important; }
/* Emon (Dec 21): the photo stays while the chat is open, as on the app's bank notes page (the widget swaps it for a
   dark circle with an arrow). Doubled class = beats the widget's own rules. */
html.cs-view-corner.cs-chat-open.cs-chat-open .cs-launcher { background: transparent !important; }
html.cs-view-corner.cs-chat-open.cs-chat-open .cs-launcher .cs-launcher-face,
html.cs-view-corner.cs-chat-open.cs-chat-open .cs-launcher .cs-launcher-face img { display: block !important; }
html.cs-view-corner.cs-chat-open.cs-chat-open .cs-launcher .cs-launcher-min { display: none !important; }
/* Kasra (Dec 21): no green online dot on the chat button */
html .cs-launcher .cs-launcher-status.cs-launcher-status { display: none !important; }
</style>
<script id="rls-chatbot">
(function () {
	window.ClientServe = window.ClientServe || {
		q: [],
		setAuth: function (o) { this.q.push(["setAuth", o]) },
		clearAuth: function () { this.q.push(["clearAuth"]) },
		open: function (o) { this.q.push(["open", o]) },
		close: function () { this.q.push(["close"]) }
	};
	// load the widget once per page, never twice (a theme or another plugin may add it already)
	if (!document.querySelector('script[src*="clientserve.ai/chatbot-embed.js"]')) {
		var s = document.createElement("script");
		s.src = "https://clientserve.ai/chatbot-embed.js";
		s.async = true;
		s.setAttribute("data-business-id", "cmuq8qt10002vouqtojo8dc57");
		s.setAttribute("data-api-base", "https://api.clientserve.ai/api");
		s.setAttribute("data-primary-color", "#eab308");
		s.setAttribute("data-gradient-to", "#a16207");
		s.setAttribute("data-surface-color", "#141004");
		s.setAttribute("data-position", "bottom-right");
		document.body.appendChild(s);
	}
	var MAIL = "mailto:support@remitland.com";
	window.rlOpenContactUs = function (source) {
		var cs = window.ClientServe;
		var panelReady = !!document.querySelector(".cs-panel");
		if (!cs || (!panelReady && !cs.q)) { window.location.href = MAIL; return; }
		cs.open({ extras: { intent: "contact-us", source: source || "landing" } });
		// open() keeps any text already in the box: clear it
		setTimeout(function () {
			var input = document.querySelector(".cs-panel [data-input]");
			if (input) { input.value = ""; input.dispatchEvent(new Event("input", { bubbles: true })); }
		}, 0);
		// the widget never showed up (e.g. domain not on the allowlist): email instead
		setTimeout(function () {
			if (!document.querySelector(".cs-panel")) { window.location.href = MAIL; }
		}, 2500);
	};
})();
</script>
	<?php
}
