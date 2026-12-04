const loginBox = document.querySelector(".login-box");
const panels = document.querySelectorAll(".auth-panel");
const switchButtons = document.querySelectorAll("[data-switch-panel]");
const authForms = document.querySelectorAll("[data-auth-form]");

function validateField(input) {
  const formGroup = input.closest(".form-group");
  const errorElement = formGroup.querySelector(".error-message");

  if (input.value.trim() === "") {
    errorElement.textContent = "Campo obrigatorio";
    input.classList.add("input-error");
    return false;
  }

  if (input.type === "email" && !input.validity.valid) {
    errorElement.textContent = "Digite um e-mail valido";
    input.classList.add("input-error");
    return false;
  }

  if (input.validity.tooShort) {
    errorElement.textContent = "Use pelo menos 6 caracteres";
    input.classList.add("input-error");
    return false;
  }

  errorElement.textContent = "";
  input.classList.remove("input-error");
  return true;
}

function setFormFeedback(form, message) {
  const feedback = form.querySelector(".form-feedback");
  feedback.textContent = message;
  feedback.classList.remove("error", "success");
  feedback.classList.toggle("visible", message !== "");
}

function validateAccountType(form) {
  const options = form.querySelectorAll('input[name="tipo_conta"]');

  if (options.length === 0) {
    return true;
  }

  const errorElement = form.querySelector(".account-type-error");
  const hasSelectedOption = Array.from(options).some(function (option) {
    return option.checked;
  });

  errorElement.textContent = hasSelectedOption
    ? ""
    : "Escolha um tipo de conta";

  return hasSelectedOption;
}

function clearForm(form) {
  form.reset();
  setFormFeedback(form, "");

  form.querySelectorAll("input").forEach(function (input) {
    input.classList.remove("input-error");
  });

  form.querySelectorAll(".error-message").forEach(function (errorElement) {
    errorElement.textContent = "";
  });
}

function showPanel(panelName) {
  const activePanel = document.querySelector(".auth-panel.active");

  if (activePanel.dataset.panel === panelName) {
    return;
  }

  loginBox.classList.add("is-changing");

  setTimeout(function () {
    panels.forEach(function (panel) {
      const isTargetPanel = panel.dataset.panel === panelName;
      panel.classList.toggle("active", isTargetPanel);

      const form = panel.querySelector("form");
      if (form) {
        clearForm(form);
      }
    });

    requestAnimationFrame(function () {
      loginBox.classList.remove("is-changing");
    });
  }, 180);
}

switchButtons.forEach(function (button) {
  button.addEventListener("click", function () {
    showPanel(button.dataset.switchPanel);
  });
});

authForms.forEach(function (form) {
  form.addEventListener("submit", function (event) {
    const inputs = form.querySelectorAll('input[required]:not([type="radio"])');
    let formIsValid = true;
    let firstInvalidInput = null;

    inputs.forEach(function (input) {
      if (!validateField(input)) {
        formIsValid = false;
        firstInvalidInput = firstInvalidInput || input;
      }
    });

    if (!validateAccountType(form)) {
      formIsValid = false;
      firstInvalidInput = firstInvalidInput || form.querySelector('input[name="tipo_conta"]');
    }

    if (!formIsValid) {
      event.preventDefault();
      firstInvalidInput.focus();
    }
  });

  form.querySelectorAll('input[required]:not([type="radio"])').forEach(function (input) {
    input.addEventListener("input", function () {
      setFormFeedback(form, "");
      validateField(input);
    });
  });

  form.querySelectorAll('input[name="tipo_conta"]').forEach(function (input) {
    input.addEventListener("change", function () {
      setFormFeedback(form, "");
      validateAccountType(form);
    });
  });
});
