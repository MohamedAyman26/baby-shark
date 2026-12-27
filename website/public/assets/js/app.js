// Baby Shark Travel & Tourism — Core progressive enhancement (menu & accessible dialogs)

const FOCUSABLE_SELECTOR = [
  'a[href]',
  'button:not([disabled])',
  'input:not([disabled]):not([type="hidden"])',
  'select:not([disabled])',
  'textarea:not([disabled])',
  '[tabindex]:not([tabindex="-1"])',
].join(', ');

let activeDialog = null;
let lastTrigger = null;

function getFocusableElements(container) {
  return Array.from(container.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
    (el) => el.offsetParent !== null || el === document.activeElement
  );
}

function handleDialogKeydown(event) {
  if (!activeDialog) {
    return;
  }

  if (event.key === 'Escape') {
    event.preventDefault();
    closeDialog(activeDialog);
    return;
  }

  if (event.key === 'Tab') {
    const focusables = getFocusableElements(activeDialog);
    if (focusables.length === 0) {
      event.preventDefault();
      return;
    }

    const first = focusables[0];
    const last = focusables[focusables.length - 1];

    if (event.shiftKey && document.activeElement === first) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  }
}

export function openDialog(dialog, trigger = null) {
  if (!dialog) {
    return;
  }

  if (activeDialog && activeDialog !== dialog) {
    closeDialog(activeDialog);
  }

  activeDialog = dialog;
  lastTrigger = trigger || document.activeElement;
  dialog.hidden = false;
  document.body.classList.add('is-scroll-locked');

  if (trigger && trigger.hasAttribute('aria-expanded')) {
    trigger.setAttribute('aria-expanded', 'true');
  }

  const focusables = getFocusableElements(dialog);
  if (focusables.length > 0) {
    focusables[0].focus();
  }

  document.addEventListener('keydown', handleDialogKeydown);
}

export function closeDialog(dialog) {
  if (!dialog) {
    return;
  }

  dialog.hidden = true;
  document.body.classList.remove('is-scroll-locked');
  document.removeEventListener('keydown', handleDialogKeydown);

  if (lastTrigger) {
    if (lastTrigger.hasAttribute && lastTrigger.hasAttribute('aria-expanded')) {
      lastTrigger.setAttribute('aria-expanded', 'false');
    }
    if (typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
    }
  }

  if (activeDialog === dialog) {
    activeDialog = null;
  }
  lastTrigger = null;
}

function initMobileMenu() {
  const drawer = document.querySelector('[data-menu-drawer]');
  const openBtn = document.querySelector('[data-menu-open]');
  if (!drawer || !openBtn) {
    return;
  }

  openBtn.addEventListener('click', () => openDialog(drawer, openBtn));

  drawer.querySelectorAll('[data-menu-close]').forEach((el) => {
    el.addEventListener('click', () => closeDialog(drawer));
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initMobileMenu);
} else {
  initMobileMenu();
}
