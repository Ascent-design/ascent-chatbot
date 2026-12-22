(() => {
  'use strict';

  const root = document.getElementById('ascent-chatbot-widget');
  const config = window.ascentChatbotPublicConfig;
  if (!root || !config) return;

  const launcher = root.querySelector('[data-ascent-launcher]');
  const panel = root.querySelector('#ascent-chatbot-panel');
  const close = root.querySelector('[data-ascent-close]');
  const messages = root.querySelector('[data-ascent-messages]');
  const options = root.querySelector('[data-ascent-options]');
  const form = root.querySelector('[data-ascent-form]');
  const input = root.querySelector('[data-ascent-input]');
  const send = root.querySelector('[data-ascent-send]');
  const reset = root.querySelector('[data-ascent-reset]');
  const welcome = root.querySelector('[data-ascent-welcome]').textContent.trim();
  let categoryId = 0;
  let busy = false;

  function scrollToLatest() {
    messages.scrollTop = messages.scrollHeight;
  }

  function bubble(text, kind = 'assistant') {
    if (!text) return;
    const item = document.createElement('div');
    item.className = `ascent-chatbot__message ascent-chatbot__message--${kind}`;
    item.textContent = text;
    messages.appendChild(item);
    scrollToLatest();
  }

  function showProducts(products) {
    if (!Array.isArray(products) || !products.length) return;
    const list = document.createElement('div');
    list.className = 'ascent-chatbot__products';
    products.forEach((product) => {
      const item = document.createElement('div');
      item.className = 'ascent-chatbot__product-item';
      const card = document.createElement('a');
      card.className = 'ascent-chatbot__product';
      card.href = product.url;
      card.target = '_blank';
      card.rel = 'noopener noreferrer';
      if (product.image_url) {
        const image = document.createElement('img');
        image.src = product.image_url;
        image.alt = '';
        image.loading = 'lazy';
        card.appendChild(image);
      }
      const details = document.createElement('span');
      const name = document.createElement('strong');
      name.textContent = product.name;
      const price = document.createElement('small');
      price.textContent = product.price_text || config.labels.priceMissing;
      details.append(name, price);
      if (!product.in_stock) {
        const stock = document.createElement('small');
        stock.textContent = config.labels.outOfStock;
        details.appendChild(stock);
      }
      card.appendChild(details);
      item.appendChild(card);
      if (config.whatsapp && product.url) {
        const consult = document.createElement('a');
        consult.className = 'ascent-chatbot__product-whatsapp';
        const detail = `${config.whatsapp.productInterest} ${product.name}\n${product.url}`;
        const message = [config.whatsapp.message, detail].filter(Boolean).join('\n\n');
        consult.href = `https://wa.me/${config.whatsapp.number}?text=${encodeURIComponent(message)}`;
        consult.target = '_blank';
        consult.rel = 'noopener noreferrer';
        consult.textContent = config.whatsapp.productLabel;
        item.appendChild(consult);
      }
      list.appendChild(item);
    });
    messages.appendChild(list);
    scrollToLatest();
  }

  function showMenu(menu) {
    options.replaceChildren();
    if (!menu) return;
    if (menu.prompt) bubble(menu.prompt);
    (menu.options || []).forEach((option) => {
      if (option.url) {
        const link = document.createElement('a');
        link.href = option.url;
        link.textContent = option.label;
        options.appendChild(link);
        return;
      }
      const button = document.createElement('button');
      button.type = 'button';
      button.textContent = option.label;
      button.addEventListener('click', () => {
        if (busy) return;
        bubble(option.label, 'user');
        options.replaceChildren();
        request({ menu_id: menu.id, option_id: option.id });
      });
      options.appendChild(button);
    });
  }

  function setBusy(value) {
    busy = value;
    input.disabled = value;
    send.disabled = value;
    reset.disabled = value;
    options.querySelectorAll('button').forEach((button) => { button.disabled = value; });
  }

  function showTyping() {
    const indicator = document.createElement('div');
    indicator.className = 'ascent-chatbot__message ascent-chatbot__message--typing';
    indicator.setAttribute('role', 'status');
    const label = document.createElement('span');
    label.className = 'ascent-chatbot__sr-only';
    label.textContent = config.labels.typing;
    indicator.appendChild(label);
    const dots = document.createElement('span');
    dots.className = 'ascent-chatbot__typing-dots';
    dots.setAttribute('aria-hidden', 'true');
    for (let index = 0; index < 3; index += 1) {
      dots.appendChild(document.createElement('span'));
    }
    indicator.appendChild(dots);
    messages.appendChild(indicator);
    scrollToLatest();
    return indicator;
  }

  async function request(payload) {
    setBusy(true);
    const indicator = showTyping();
    const started = performance.now();
    let result = null;
    try {
      const response = await fetch(config.endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(payload),
      });
      if (response.status === 429) {
        result = { response: config.labels.rateLimit, products: [], menu: null, category_id: categoryId };
      } else if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      } else {
        result = await response.json();
      }
      const remaining = 550 - (performance.now() - started);
      if (remaining > 0) await new Promise((resolve) => setTimeout(resolve, remaining));
    } catch (_) {
      result = null;
    } finally {
      indicator.remove();
      setBusy(false);
    }
    if (result) {
      categoryId = Number.isInteger(result.category_id) && result.category_id > 0 ? result.category_id : 0;
      bubble(result.response);
      showProducts(result.products);
      showMenu(result.menu);
    } else {
      bubble(config.labels.error);
    }
    if (!panel.hidden) input.focus();
  }

  function openPanel() {
    panel.hidden = false;
    launcher.setAttribute('aria-expanded', 'true');
    input.focus();
  }

  function closePanel() {
    panel.hidden = true;
    launcher.setAttribute('aria-expanded', 'false');
    launcher.focus();
  }

  function restart() {
    categoryId = 0;
    messages.replaceChildren();
    options.replaceChildren();
    input.value = '';
    bubble(welcome);
    showMenu(config.initialMenu);
    input.focus();
  }

  launcher.addEventListener('click', () => panel.hidden ? openPanel() : closePanel());
  close.addEventListener('click', closePanel);
  reset.addEventListener('click', restart);
  root.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !panel.hidden) closePanel();
  });
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    const message = input.value.trim();
    if (!message || busy) return;
    input.value = '';
    bubble(message, 'user');
    options.replaceChildren();
    request({ message, category_id: categoryId });
  });

  restart();
})();
