const coverInput = document.querySelector('#serviceCover');
const coverPreview = document.querySelector('#serviceCoverPreview');
const coverPlaceholder = document.querySelector('#serviceCoverPlaceholder');
const coverError = document.querySelector('#serviceCoverError');

if (coverInput && coverPreview && coverPlaceholder && coverError) {
  coverInput.addEventListener('change', () => {
    const file = coverInput.files[0];
    coverError.textContent = '';

    if (!file) {
      coverPreview.hidden = true;
      coverPlaceholder.hidden = false;
      return;
    }

    const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

    if (!allowedTypes.includes(file.type)) {
      coverInput.value = '';
      coverError.textContent = 'Use uma imagem JPEG, PNG ou WebP.';
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      coverInput.value = '';
      coverError.textContent = 'A imagem deve ter no maximo 5 MB.';
      return;
    }

    coverPreview.src = URL.createObjectURL(file);
    coverPreview.hidden = false;
    coverPlaceholder.hidden = true;
  });
}
