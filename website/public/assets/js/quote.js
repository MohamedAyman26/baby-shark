// Live price for any form that carries data-quote-url. The server does all the calculation.

const PRICING_FIELD = /^(tier|audience|transfer|zone|date|slot|adults|children_count|promo_code|children\[|extras\[)/;
const DELAY_MS = 250;

function pricingQuery(form) {
  const query = new URLSearchParams();
  for (const [name, value] of new FormData(form)) {
    if (PRICING_FIELD.test(name) && value !== '') {
      query.append(name, String(value));
    }
  }
  return query.toString();
}

function textElement(tag, text, className = '') {
  const element = document.createElement(tag);
  element.textContent = text;
  if (className) {
    element.className = className;
  }
  return element;
}

function priceLine({ label, detail, amount }) {
  const row = document.createElement('li');
  row.className = 'price-lines__row';
  const name = textElement('span', label, 'price-lines__label');
  if (detail) {
    const small = document.createElement('small');
    small.append(textElement('bdi', detail));
    name.append(small);
  }
  row.append(name, textElement('bdi', amount, 'price-lines__amount'));
  return row;
}

function renderSummary(root, price) {
  const isPriced = price.status === 'ok';
  const notes = isPriced ? [] : [...Object.values(price.errors), ...price.notes];
  root.querySelector('[data-price-lines]').replaceChildren(...price.lines.map(priceLine));
  root.querySelector('[data-price-total]').hidden = !isPriced;
  root
    .querySelector('[data-price-total-value]')
    .replaceChildren(...price.totals.map((total) => textElement('bdi', total)));
  root.querySelector('[data-price-notes]').replaceChildren(...notes.map((note) => textElement('li', note)));
  root.querySelector('[data-price-manual]').hidden = price.status !== 'manual';
}

/**
 * Keeps the price summary in step with the form.
 * Returns refresh(), which resolves to the latest price or null when it could not be loaded.
 */
export function watchPrice(form, onPrice = () => {}) {
  const summary = document.querySelector('[data-price-summary]');
  const status = summary.querySelector('[data-price-status]');
  let controller = null;
  let timer = 0;

  function showStatus(text) {
    status.textContent = text;
    status.hidden = text === '';
  }

  async function refresh() {
    window.clearTimeout(timer);
    controller?.abort();
    const request = new AbortController();
    controller = request;
    summary.classList.add('is-loading');
    showStatus(form.dataset.textLoading);
    try {
      const response = await fetch(`${form.dataset.quoteUrl}?${pricingQuery(form)}`, {
        headers: { Accept: 'application/json' },
        signal: request.signal,
      });
      const price = await response.json();
      renderSummary(summary, price);
      showStatus('');
      onPrice(price);
      return price;
    } catch (error) {
      if (error.name !== 'AbortError') {
        showStatus(form.dataset.textOffline);
      }
      return null;
    } finally {
      if (controller === request) {
        summary.classList.remove('is-loading');
      }
    }
  }

  function schedule(event) {
    if (event.target.name && PRICING_FIELD.test(event.target.name)) {
      window.clearTimeout(timer);
      timer = window.setTimeout(refresh, DELAY_MS);
    }
  }

  form.addEventListener('input', schedule);
  form.addEventListener('change', schedule);
  return refresh;
}
