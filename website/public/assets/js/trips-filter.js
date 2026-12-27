// Progressive enhancement for trip listing filters and mobile filter dialog.
import { openDialog, closeDialog } from './app.js';

function syncPriceInputs(form) {
  const currencySelect = form.querySelector('[data-filter-currency]');
  if (!currencySelect) {
    return;
  }

  const hasCurrency = currencySelect.value !== '';
  form.querySelectorAll('[data-price-dependent]').forEach((el) => {
    if (el.tagName === 'OPTION') {
      el.disabled = !hasCurrency;
      if (!hasCurrency && el.selected) {
        const sortSelect = el.closest('select');
        if (sortSelect) {
          sortSelect.value = 'recommended';
        }
      }
    } else {
      el.disabled = !hasCurrency;
      if (!hasCurrency && (el.tagName === 'INPUT' || el.tagName === 'SELECT')) {
        el.value = '';
      }
    }
  });
}

function initFilterForm(form) {
  syncPriceInputs(form);

  const isDesktopSidebar = form.hasAttribute('data-auto-submit');
  let debounceTimer = null;

  form.querySelectorAll('select, input[type="date"]').forEach((control) => {
    control.addEventListener('change', () => {
      syncPriceInputs(form);
      if (isDesktopSidebar) {
        form.requestSubmit();
      }
    });
  });

  if (isDesktopSidebar) {
    form.querySelectorAll('input[type="search"], input[type="number"]').forEach((control) => {
      control.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(() => {
          form.requestSubmit();
        }, 450);
      });
    });
  }
}

function initFilterDialog() {
  const dialog = document.querySelector('[data-filter-dialog]');
  const openBtn = document.querySelector('[data-filter-open]');
  if (!dialog || !openBtn) {
    return;
  }

  openBtn.addEventListener('click', () => openDialog(dialog, openBtn));
  dialog.querySelectorAll('[data-filter-close]').forEach((el) => {
    el.addEventListener('click', () => closeDialog(dialog));
  });
}

function init() {
  document.querySelectorAll('[data-filter-form]').forEach(initFilterForm);
  initFilterDialog();
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', init);
} else {
  init();
}
