// Shared behaviour for trip forms: steppers, child ages, pickup area and inline errors.

export function showError(form, field, message) {
  const element = form.querySelector(`[data-error-for="${CSS.escape(field)}"]`);
  if (!element) {
    return;
  }
  element.textContent = message;
  element.hidden = message === '';
  form.querySelectorAll(`[aria-describedby~="${CSS.escape(element.id)}"]`).forEach((control) => {
    if (message === '') {
      control.removeAttribute('aria-invalid');
    } else {
      control.setAttribute('aria-invalid', 'true');
    }
  });
}

function initSteppers(form) {
  form.querySelectorAll('[data-stepper]').forEach((stepper) => {
    const input = stepper.querySelector('input');
    const buttons = [...stepper.querySelectorAll('[data-step]')];
    const min = Number(input.min);
    const max = Number(input.max);

    const sync = () => {
      const value = Number(input.value);
      buttons.forEach((button) => {
        button.disabled = button.dataset.step === '1' ? value >= max : value <= min;
      });
    };
    buttons.forEach((button) => {
      button.hidden = false;
      button.addEventListener('click', () => {
        const next = Math.min(max, Math.max(min, Number(input.value) + Number(button.dataset.step)));
        input.value = String(next);
        input.dispatchEvent(new Event('input', { bubbles: true }));
      });
    });
    input.addEventListener('input', sync);
    sync();
  });
}

function initChildren(form) {
  const count = form.querySelector('[name="children_count"]');
  const rows = form.querySelector('[data-child-rows]');
  const template = form.querySelector('[data-child-template]');
  if (!count || !rows || !template) {
    return;
  }

  const sync = () => {
    const wanted = Math.min(Number(count.max), Math.max(0, Number.parseInt(count.value, 10) || 0));
    while (rows.children.length > wanted) {
      rows.lastElementChild.remove();
    }
    while (rows.children.length < wanted) {
      const index = rows.children.length;
      const html = template.innerHTML.replaceAll('__i__', index).replaceAll('__n__', index + 1);
      rows.insertAdjacentHTML('beforeend', html);
    }
  };
  count.addEventListener('input', sync);
  sync();
}

function initZone(form) {
  const field = form.querySelector('[data-zone-field]');
  if (!field) {
    return;
  }
  const sync = () => {
    field.hidden = new FormData(form).get('transfer') !== 'with';
  };
  form.addEventListener('change', sync);
  sync();
}

function clearErrorOnEdit(form) {
  const clear = ({ target }) => {
    const ids = (target.getAttribute('aria-describedby') ?? target.closest('fieldset')?.getAttribute('aria-describedby') ?? '').split(' ');
    ids.forEach((id) => {
      const field = document.getElementById(id)?.dataset.errorFor;
      if (field) {
        showError(form, field, '');
      }
    });
  };
  form.addEventListener('input', clear);
  form.addEventListener('change', clear);
}

export function initFormControls(form) {
  initSteppers(form);
  initChildren(form);
  initZone(form);
  clearErrorOnEdit(form);
}
