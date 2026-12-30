const form = document.getElementById('regForm');
const result = document.getElementById('result');
const submitButton = form.querySelector('button[type="submit"]');

function clearErrors() {
  form.querySelectorAll('.invalid').forEach(el => el.classList.remove('invalid'));
  form.querySelectorAll('.field small, .consent small').forEach(el => el.textContent = '');
  document.getElementById('formError').textContent = '';
}

function showErrors(errors) {
  Object.entries(errors).forEach(([field, message]) => {
    const control = form.elements[field];
    if (!control) return;
    const wrapper = control.closest('.field, .consent');
    wrapper?.classList.add('invalid');
    const small = wrapper?.querySelector('small');
    if (small) small.textContent = message;
  });
  form.querySelector('.invalid input, .invalid select, .invalid textarea')?.focus();
}

function validate() {
  const errors = {};
  form.querySelectorAll('input, select, textarea').forEach(control => {
    const empty = control.type === 'checkbox' ? !control.checked : !control.value.trim();
    if (empty) errors[control.name] = control.type === 'checkbox' ? 'Please confirm before continuing.' : 'This field is required.';
  });
  const email = form.elements.email.value.trim();
  const phone = form.elements.phone.value.trim();
  if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) errors.email = 'Enter a valid email address.';
  if (phone && !/^\+?\d{10,14}$/.test(phone)) errors.phone = 'Enter 10 to 14 digits, with no spaces.';
  return errors;
}

form.addEventListener('submit', async event => {
  event.preventDefault();
  clearErrors();
  const errors = validate();
  if (Object.keys(errors).length) return showErrors(errors);

  submitButton.disabled = true;
  submitButton.firstChild.textContent = 'Submitting... ';
  try {
    const response = await fetch('submit.php', {
      method: 'POST',
      headers: { 'Accept': 'application/json' },
      body: new URLSearchParams(new FormData(form))
    });
    const data = await response.json();
    if (!response.ok) {
      if (data.errors) showErrors(data.errors);
      else document.getElementById('formError').textContent = data.message || 'Registration could not be submitted.';
      return;
    }

    document.getElementById('ref').textContent = data.reference;
    document.getElementById('time').textContent = data.submittedAt;
    const details = document.getElementById('details');
    details.replaceChildren();
    Object.entries(data.data).forEach(([label, value]) => {
      const row = document.createElement('tr');
      const heading = document.createElement('th');
      const detail = document.createElement('td');
      heading.scope = 'row';
      heading.textContent = label;
      detail.textContent = value;
      row.append(heading, detail);
      details.append(row);
    });
    form.hidden = true;
    result.hidden = false;
    result.focus();
  } catch (_) {
    document.getElementById('formError').textContent = 'The application was not sent. Check your connection and try again.';
  } finally {
    submitButton.disabled = false;
    submitButton.firstChild.textContent = 'Submit registration ';
  }
});

document.getElementById('print').addEventListener('click', () => window.print());
document.getElementById('again').addEventListener('click', () => {
  form.reset();
  result.hidden = true;
  form.hidden = false;
  form.elements.name.focus();
});
