const chatRoot = document.querySelector('#chatRoot');
const chatMessages = document.querySelector('#chatMessages');
const chatForm = document.querySelector('#chatForm');
const chatInput = document.querySelector('#chatMessage');
const chatError = document.querySelector('#chatError');

if (chatRoot && chatMessages && chatForm && chatInput && chatError) {
  const conversationId = chatRoot.dataset.conversationId;
  const csrfToken = chatRoot.dataset.csrfToken;
  let lastMessageId = Number(chatRoot.dataset.lastMessageId || 0);
  let loadingMessages = false;

  const scrollToLatest = (smooth = false) => {
    chatMessages.scrollTo({
      top: chatMessages.scrollHeight,
      behavior: smooth ? 'smooth' : 'auto',
    });
  };

  const addMessage = (message, smooth = true) => {
    if (document.querySelector(`[data-message-id="${message.id}"]`)) {
      return;
    }

    document.querySelector('#chatStart')?.remove();

    const row = document.createElement('div');
    row.className = `message-row${message.propria ? ' own' : ''}`;
    row.dataset.messageId = message.id;

    const bubble = document.createElement('div');
    bubble.className = 'message-bubble';

    const text = document.createElement('p');
    text.textContent = message.mensagem;

    const time = document.createElement('time');
    time.textContent = message.horario;

    bubble.append(text, time);
    row.append(bubble);
    chatMessages.append(row);
    lastMessageId = Math.max(lastMessageId, Number(message.id));
    scrollToLatest(smooth);
  };

  const loadMessages = async () => {
    if (loadingMessages || document.hidden) {
      return;
    }

    loadingMessages = true;

    try {
      const response = await fetch(
        `buscar-mensagens.php?conversa_id=${conversationId}&depois_de=${lastMessageId}`,
        { headers: { Accept: 'application/json' } },
      );
      const data = await response.json();

      if (!response.ok) {
        throw new Error(data.erro || 'Nao foi possivel atualizar a conversa.');
      }

      data.mensagens.forEach((message) => addMessage(message));
    } catch (error) {
      chatError.textContent = error.message;
    } finally {
      loadingMessages = false;
    }
  };

  chatForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const message = chatInput.value.trim();

    if (!message) {
      chatError.textContent = 'Digite uma mensagem.';
      return;
    }

    chatError.textContent = '';
    const button = chatForm.querySelector('button');
    button.disabled = true;

    const formData = new FormData();
    formData.append('conversa_id', conversationId);
    formData.append('csrf_token', csrfToken);
    formData.append('mensagem', message);

    try {
      const response = await fetch('enviar-mensagem.php', {
        method: 'POST',
        body: formData,
        headers: { Accept: 'application/json' },
      });
      const data = await response.json();

      if (!response.ok) {
        throw new Error(data.erro || 'Nao foi possivel enviar a mensagem.');
      }

      addMessage(data);
      chatInput.value = '';
      chatInput.focus();
    } catch (error) {
      chatError.textContent = error.message;
    } finally {
      button.disabled = false;
    }
  });

  chatInput.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey) {
      event.preventDefault();
      chatForm.requestSubmit();
    }
  });

  scrollToLatest();
  setInterval(loadMessages, 3000);
}
