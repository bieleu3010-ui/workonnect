const photoInput = document.querySelector("#profilePhoto");
const photoPreview = document.querySelector("#profilePreview");
const profileInitial = document.querySelector("#profileInitial");
const photoError = document.querySelector("#photoError");

if (photoInput && photoPreview && profileInitial && photoError) {
  let previewUrl = null;

  photoInput.addEventListener("change", function () {
    photoError.textContent = "";

    const file = photoInput.files[0];

    if (!file) {
      return;
    }

    const acceptedTypes = ["image/jpeg", "image/png", "image/webp"];

    if (!acceptedTypes.includes(file.type)) {
      photoError.textContent = "Use uma imagem JPEG, PNG ou WebP.";
      photoInput.value = "";
      return;
    }

    if (file.size > 2 * 1024 * 1024) {
      photoError.textContent = "A foto deve ter no maximo 2 MB.";
      photoInput.value = "";
      return;
    }

    if (previewUrl) {
      URL.revokeObjectURL(previewUrl);
    }

    previewUrl = URL.createObjectURL(file);
    photoPreview.src = previewUrl;
    photoPreview.hidden = false;
    profileInitial.hidden = true;
  });
}
