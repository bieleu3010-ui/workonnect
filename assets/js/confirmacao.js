const confirmation = document.createElement('dialog');
confirmation.className = 'confirmation-dialog';
confirmation.setAttribute('aria-labelledby', 'confirmationTitle');
confirmation.setAttribute('aria-describedby', 'confirmationMessage');
confirmation.innerHTML = `
  <form method="dialog">
    <h2 id="confirmationTitle"></h2>
    <p id="confirmationMessage"></p>
    <div class="confirmation-actions">
      <button value="cancelar" autofocus>Cancelar</button>
      <button value="confirmar" class="primary-action"></button>
    </div>
  </form>
`;
document.body.append(confirmation);

let pending = null;
let confirmedForm = null;

document.addEventListener('submit', (event) => {
  const { target: form, submitter } = event;
  if (form === confirmedForm || !submitter?.dataset.confirmAction) return;

  const { confirmAction, confirmMessage } = submitter.dataset;
  if (typeof confirmation.showModal !== 'function') {
    if (!window.confirm(confirmMessage)) event.preventDefault();
    return;
  }

  event.preventDefault();
  pending = { form, submitter };
  confirmation.returnValue = '';
  confirmation.querySelector('h2').textContent = confirmAction + '?';
  confirmation.querySelector('p').textContent = confirmMessage;
  const accept = confirmation.querySelector('[value="confirmar"]');
  accept.textContent = confirmAction;
  accept.classList.toggle('confirmation-danger', submitter.classList.contains('danger-button'));
  confirmation.showModal();
});

confirmation.addEventListener('close', () => {
  const action = pending;
  pending = null;
  if (!action || confirmation.returnValue !== 'confirmar') return;
  confirmedForm = action.form;
  try {
    action.form.requestSubmit(action.submitter);
  } finally {
    confirmedForm = null;
  }
});
