// Booking form steps, trip page calculator and protection against double submission.
import { initFormControls, showError } from './form-controls.js';
import { watchPrice } from './quote.js';

function initBookingForm(form) {
  const steps = [...form.querySelectorAll('.booking-step')];
  const progress = form.querySelector('[data-booking-progress]');
  const back = form.querySelector('[data-booking-back]');
  const next = form.querySelector('[data-booking-next]');
  const submit = form.querySelector('[data-booking-submit]');
  const compact = form.querySelector('[data-price-compact]');
  const compactValue = form.querySelector('[data-price-compact-value]');
  let current = 0;

  initFormControls(form);
  const refreshPrice = watchPrice(form, (price) => {
    compact.hidden = price.totals.length === 0;
    compactValue.textContent = price.totals.join(' + ');
  });

  const fieldsOf = (step) => step.dataset.fields.split(' ');

  function show(index, moveFocus = true) {
    current = index;
    steps.forEach((step, position) => {
      step.hidden = position !== index;
    });
    [...progress.children].forEach((item, position) => {
      item.classList.toggle('is-done', position < index);
      if (position === index) {
        item.setAttribute('aria-current', 'step');
      } else {
        item.removeAttribute('aria-current');
      }
    });
    const isLast = index === steps.length - 1;
    back.hidden = index === 0;
    next.hidden = isLast;
    submit.hidden = !isLast;
    if (moveFocus) {
      const title = steps[index].querySelector('.booking-step__title');
      title.focus({ preventScroll: true });
      title.scrollIntoView({ block: 'start' });
    }
  }

  function focusFirstError(step) {
    const target = step.querySelector('[aria-invalid="true"]');
    const control = target?.matches('fieldset') ? target.querySelector('input') : target;
    control?.focus();
  }

  function hasEmptyRequired(step) {
    let isEmpty = false;
    step.querySelectorAll('[data-required]').forEach((control) => {
      const isMissing = control.validity.valueMissing || (control.value.trim() === '' && control.type !== 'radio');
      if (!isMissing || control.closest('[hidden]:not(.booking-step)')) {
        return;
      }
      const describedBy = control.getAttribute('aria-describedby') ?? control.closest('fieldset').getAttribute('aria-describedby');
      const errorId = describedBy.split(' ').pop();
      showError(form, document.getElementById(errorId).dataset.errorFor, control.dataset.required);
      isEmpty = true;
    });
    return isEmpty;
  }

  /** Checks one step locally, then asks the server about the choices made in it. */
  async function isStepValid(step) {
    if (hasEmptyRequired(step)) {
      focusFirstError(step);
      return false;
    }
    if (step === steps.at(-1)) {
      return true;
    }
    const price = await refreshPrice();
    // Without a connection the server repeats every check on submission.
    const problems = Object.entries(price?.errors ?? {}).filter(([field]) => fieldsOf(step).includes(field));
    problems.forEach(([field, message]) => showError(form, field, message));
    focusFirstError(step);
    return problems.length === 0;
  }

  next.addEventListener('click', async () => {
    next.disabled = true;
    const isValid = await isStepValid(steps[current]);
    next.disabled = false;
    if (isValid) {
      window.history.pushState({ step: current + 1 }, '');
      show(current + 1);
    }
  });
  back.addEventListener('click', () => window.history.back());
  window.addEventListener('popstate', (event) => show(event.state?.step ?? 0));

  form.addEventListener('submit', (event) => {
    if (current < steps.length - 1) {
      event.preventDefault();
      next.click();
    } else if (hasEmptyRequired(steps[current])) {
      event.preventDefault();
      focusFirstError(steps[current]);
    }
  });

  form.noValidate = true;
  progress.hidden = false;
  // After a rejected submission, open the first step that needs attention.
  const failed = steps.findIndex((step) =>
    [...step.querySelectorAll('[data-error-for]')].some((element) => !element.hidden)
  );
  const start = Math.max(0, failed);
  window.history.replaceState({ step: 0 }, '');
  for (let step = 1; step <= start; step += 1) {
    window.history.pushState({ step }, '');
  }
  show(start, failed > -1);
  refreshPrice();
}

function initCalculator(form) {
  initFormControls(form);
  watchPrice(form)();
}

function preventDoubleSubmit(form) {
  form.addEventListener('submit', () => {
    const button = form.querySelector('[type="submit"]');
    button.disabled = true;
  });
  // Pages restored by the back button keep their old state otherwise.
  window.addEventListener('pageshow', () => {
    form.querySelector('[type="submit"]').disabled = false;
  });
}

document.querySelectorAll('[data-booking-form]').forEach(initBookingForm);
document.querySelectorAll('[data-price-calculator]').forEach(initCalculator);
document.querySelectorAll('[data-single-submit]').forEach(preventDoubleSubmit);
