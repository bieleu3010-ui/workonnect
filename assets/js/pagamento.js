const paymentForm = document.querySelector('#paymentForm');

if (paymentForm) {
  const methodInputs = [...paymentForm.querySelectorAll('input[name="metodo"]')];
  const pixPanel = paymentForm.querySelector('[data-payment-panel="pix"]');
  const cardPanel = paymentForm.querySelector('[data-payment-panel="card"]');
  const cardName = paymentForm.querySelector('#cardName');
  const cardNumber = paymentForm.querySelector('#cardNumber');
  const cardExpiry = paymentForm.querySelector('#cardExpiry');
  const cardCvv = paymentForm.querySelector('#cardCvv');
  const copyButton = document.querySelector('#copyPixCode');
  const pixCode = document.querySelector('#pixCode');

  const selectedMethod = () =>
    methodInputs.find((input) => input.checked)?.value || 'pix';

  const showMethod = () => {
    const isPix = selectedMethod() === 'pix';
    pixPanel.hidden = !isPix;
    cardPanel.hidden = isPix;
    [cardName, cardNumber, cardExpiry, cardCvv].forEach((input) => {
      input.required = !isPix;
    });
  };

  const setError = (input, message = '') => {
    const error = paymentForm.querySelector(`[data-error-for="${input.id}"]`);
    input.classList.toggle('input-error', Boolean(message));
    error.textContent = message;
  };

  const passesLuhn = (number) => {
    let sum = 0;
    let doubleDigit = false;

    for (let index = number.length - 1; index >= 0; index -= 1) {
      let digit = Number(number[index]);

      if (doubleDigit) {
        digit *= 2;
        if (digit > 9) digit -= 9;
      }

      sum += digit;
      doubleDigit = !doubleDigit;
    }

    return sum > 0 && sum % 10 === 0;
  };

  const validExpiry = (value) => {
    const match = value.match(/^(0[1-9]|1[0-2])\/(\d{2})$/);
    if (!match) return false;

    const month = Number(match[1]);
    const year = 2000 + Number(match[2]);
    const now = new Date();
    const currentMonth = now.getMonth() + 1;
    const currentYear = now.getFullYear();

    return (
      (year > currentYear || (year === currentYear && month >= currentMonth)) &&
      year <= currentYear + 20
    );
  };

  cardNumber.addEventListener('input', () => {
    const digits = cardNumber.value.replace(/\D/g, '').slice(0, 19);
    cardNumber.value = digits.replace(/(.{4})/g, '$1 ').trim();
    setError(cardNumber);
  });

  cardExpiry.addEventListener('input', () => {
    const digits = cardExpiry.value.replace(/\D/g, '').slice(0, 4);
    cardExpiry.value = digits.length > 2
      ? `${digits.slice(0, 2)}/${digits.slice(2)}`
      : digits;
    setError(cardExpiry);
  });

  cardCvv.addEventListener('input', () => {
    cardCvv.value = cardCvv.value.replace(/\D/g, '').slice(0, 4);
    setError(cardCvv);
  });

  cardName.addEventListener('input', () => setError(cardName));
  methodInputs.forEach((input) => input.addEventListener('change', showMethod));

  copyButton?.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(pixCode.value);
      copyButton.textContent = 'Copiado';
      setTimeout(() => {
        copyButton.textContent = 'Copiar';
      }, 1600);
    } catch (error) {
      pixCode.select();
      document.execCommand('copy');
    }
  });

  paymentForm.addEventListener('submit', (event) => {
    if (selectedMethod() === 'pix') return;

    const number = cardNumber.value.replace(/\D/g, '');
    let valid = true;

    if (cardName.value.trim().length < 3) {
      setError(cardName, 'Informe o nome impresso no cartao.');
      valid = false;
    }

    if (number.length < 13 || number.length > 19 || !passesLuhn(number)) {
      setError(cardNumber, 'Numero de cartao invalido.');
      valid = false;
    }

    if (!validExpiry(cardExpiry.value)) {
      setError(cardExpiry, 'Use uma validade futura em MM/AA.');
      valid = false;
    }

    if (!/^\d{3,4}$/.test(cardCvv.value)) {
      setError(cardCvv, 'Informe 3 ou 4 numeros.');
      valid = false;
    }

    if (!valid) {
      event.preventDefault();
      paymentForm.querySelector('.input-error')?.focus();
    }
  });

  showMethod();
}
