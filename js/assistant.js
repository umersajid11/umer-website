// Simple site chatbot — plain JavaScript, no framework, no external API.
// Injects a floating bubble (bottom-right, closed by default) that talks to
// backend/assistant.php by POST. Works from any public page at the site root.
//
// v11 security fixes:
// - DOM XSS: the visitor's own message is rendered with textContent only,
//   never innerHTML. Bot answers are rendered through renderBotAnswer(),
//   which keeps ONLY text and <a> links to same-site relative pages —
//   every other tag/attribute is dropped, so no injected markup can run.
// - CSRF: the token is fetched once from backend/assistant.php?action=token
//   and sent with every save_inquiry POST (ask is read-only and needs no
//   token, but sends it when available).
// - Honeypot: the leave-a-message form has a hidden "website" field that
//   real visitors never fill; bots that fill it get a fake success.
(function () {
  if (document.getElementById('site-chatbot')) return;

  var wrap = document.createElement('div');
  wrap.id = 'site-chatbot';
  wrap.innerHTML =
    '<button type="button" class="chatbot-bubble" aria-label="Open chat assistant" aria-expanded="false">💬</button>' +
    '<div class="chatbot-panel" hidden>' +
      '<div class="chatbot-head"><strong>Site Assistant</strong><span>Ask about services, price or contact</span>' +
      '<button type="button" class="chatbot-close" aria-label="Close chat">✕</button></div>' +
      '<div class="chatbot-messages" aria-live="polite"></div>' +
      '<div class="chatbot-quick">' +
        '<button type="button" data-q="What services do you offer?">Services</button>' +
        '<button type="button" data-q="What is the price?">Price</button>' +
        '<button type="button" data-q="How do I contact you?">Contact</button>' +
        '<button type="button" data-q="How do I register in the User Panel?">Register</button>' +
      '</div>' +
      '<form class="chatbot-form">' +
        '<input type="text" name="question" placeholder="Type your question…" autocomplete="off" required>' +
        '<button type="submit">Send</button>' +
      '</form>' +
      '<details class="chatbot-leave"><summary>Leave a message (name + email)</summary>' +
      '<form class="chatbot-leave-form">' +
        '<input type="text" name="name" placeholder="Your name" required>' +
        '<input type="email" name="email" placeholder="Your email" required>' +
        '<textarea name="message" placeholder="Your message" rows="3" required></textarea>' +
        '<input type="text" name="website" value="" style="display:none" tabindex="-1" autocomplete="off" aria-hidden="true">' +
        '<button type="submit">Save as inquiry</button>' +
      '</form></details>' +
    '</div>';
  document.body.appendChild(wrap);

  var bubble = wrap.querySelector('.chatbot-bubble');
  var panel = wrap.querySelector('.chatbot-panel');
  var closeBtn = wrap.querySelector('.chatbot-close');
  var messages = wrap.querySelector('.chatbot-messages');
  var greeted = false;
  var csrfToken = '';

  // One fetch when the widget loads: the CSRF token for save_inquiry.
  fetch('backend/assistant.php?action=token')
    .then(function (r) { return r.json(); })
    .then(function (data) { if (data && data.csrf_token) csrfToken = data.csrf_token; })
    .catch(function () { /* token stays empty; save will fail safely */ });

  // User's own message: text only, never parsed as HTML.
  function addUserMsg(text) {
    var div = document.createElement('div');
    div.className = 'chatbot-msg chatbot-user';
    div.textContent = text;
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
  }

  // Bot answer: keep ONLY text and <a> links to same-site relative
  // pages. Everything else (script, img, event handlers, javascript:
  // links, style, ...) is dropped, keeping only its text.
  function renderBotAnswer(html) {
    var div = document.createElement('div');
    div.className = 'chatbot-msg chatbot-bot';
    var tmp = document.createElement('div');
    tmp.innerHTML = html; // detached element: nothing here can run
    var walk = function (node, parent) {
      for (var i = 0; i < node.childNodes.length; i++) {
        var child = node.childNodes[i];
        if (child.nodeType === 3) {
          parent.appendChild(document.createTextNode(child.nodeValue));
        } else if (child.nodeType === 1 && child.tagName.toLowerCase() === 'a') {
          var href = child.getAttribute('href') || '';
          // Relative same-site links only: no scheme, no //, no javascript:.
          if (/^[a-z0-9_.\-\/?#=&%]+$/i.test(href) && href.indexOf(':') === -1 && href.indexOf('//') !== 0) {
            var a = document.createElement('a');
            a.setAttribute('href', href);
            a.textContent = child.textContent;
            parent.appendChild(a);
          } else {
            parent.appendChild(document.createTextNode(child.textContent));
          }
        } else if (child.nodeType === 1) {
          walk(child, parent); // other tags: keep their text, drop the tag
        }
      }
    };
    walk(tmp, div);
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
  }

  function addBotMsg(html) { renderBotAnswer(html); }

  function openPanel() {
    panel.hidden = false;
    bubble.setAttribute('aria-expanded', 'true');
    if (!greeted) {
      greeted = true;
      addBotMsg('Hello! I can help with services, price, contact and the User Panel. Tap a quick button or type a question.');
    }
  }
  function closePanel() { panel.hidden = true; bubble.setAttribute('aria-expanded', 'false'); }
  bubble.addEventListener('click', function () { panel.hidden ? openPanel() : closePanel(); });
  closeBtn.addEventListener('click', closePanel);

  function ask(question) {
    addUserMsg(question);
    var params = { action: 'ask', question: question };
    if (csrfToken) params.csrf_token = csrfToken;
    var body = new URLSearchParams(params);
    fetch('backend/assistant.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() })
      .then(function (r) { return r.json(); })
      .then(function (data) { addBotMsg(data.answer || 'Sorry, something went wrong. Please try the Contact form.'); })
      .catch(function () { addBotMsg('Sorry, I could not reach the assistant right now. Please use the <a href="index.php#contact">Contact form</a>.'); });
  }

  wrap.querySelectorAll('.chatbot-quick button').forEach(function (btn) {
    btn.addEventListener('click', function () { ask(btn.getAttribute('data-q')); });
  });
  wrap.querySelector('.chatbot-form').addEventListener('submit', function (e) {
    e.preventDefault();
    var input = this.querySelector('input[name="question"]');
    var q = input.value.trim();
    if (!q) return;
    input.value = '';
    ask(q);
  });
  wrap.querySelector('.chatbot-leave-form').addEventListener('submit', function (e) {
    e.preventDefault();
    var form = this;
    var params = {
      action: 'save_inquiry',
      name: form.name.value.trim(),
      email: form.email.value.trim(),
      message: form.message.value.trim(),
      website: form.website.value
    };
    if (csrfToken) params.csrf_token = csrfToken;
    var body = new URLSearchParams(params);
    fetch('backend/assistant.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() })
      .then(function (r) { return r.json(); })
      .then(function (data) { addBotMsg(data.ok ? data.answer : (data.error || 'Could not save. Please use the Contact form.')); if (data.ok) form.reset(); })
      .catch(function () { addBotMsg('Sorry, I could not save that right now. Please use the <a href="index.php#contact">Contact form</a>.'); });
  });
})();
