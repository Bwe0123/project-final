// Admin panel → Messages from the contact form: mark as read / unread and delete.
// The number of unread messages is shown next to "Messages" in the side menu.

const messagesList = document.getElementById("messages-list");

function updateUnreadCount(count) {
  const badge = document.getElementById("unread-count");
  badge.textContent = count;
  badge.hidden = count === 0;
}

function messageHtml(message) {
  const readButtonText = message.isRead ? "Mark as unread" : "Mark as read";
  return `
    <article class="message-card${message.isRead ? "" : " is-unread"}">
      <div class="message-head">
        <div>
          <strong>${escapeHtml(message.name)}</strong>
          <a href="mailto:${escapeHtml(message.email)}">${escapeHtml(message.email)}</a>
          ${message.userId ? '<span class="badge badge-user">registered</span>' : ""}
          <p class="muted small no-margin">${escapeHtml(message.topic)} · ${formatDateTime(message.sentAt)}</p>
        </div>
        ${message.isRead ? "" : '<span class="badge badge-pending">new</span>'}
      </div>
      <p>${escapeHtml(message.message)}</p>
      <button type="button" class="btn btn-ghost btn-sm" data-toggle-read="${message.id}" data-is-read="${message.isRead}">${readButtonText}</button>
      <button type="button" class="btn btn-danger btn-sm" data-delete-message="${message.id}">Delete</button>
    </article>`;
}

async function loadMessages() {
  showLoading(messagesList, "Loading messages…");
  try {
    const messages = await api.getMessages();
    updateUnreadCount(messages.filter((message) => !message.isRead).length);

    if (messages.length === 0) {
      showEmpty(messagesList, "No messages yet.");
      return;
    }
    doneLoading(messagesList);
    messagesList.innerHTML = messages.map(messageHtml).join("");
  } catch (error) {
    showError(messagesList, error.message, loadMessages);
  }
}

async function toggleRead(button) {
  const isReadNow = button.dataset.isRead === "true";
  await api.setMessageRead(Number(button.dataset.toggleRead), !isReadNow);
  await loadMessages();
}

async function deleteMessage(button) {
  if (!confirm("Delete this message? This can't be undone.")) return;
  await api.deleteMessage(Number(button.dataset.deleteMessage));
  showToast("Message deleted");
  await loadMessages();
}

async function handleMessageClick(event) {
  const toggleButton = event.target.closest("[data-toggle-read]");
  const deleteButton = event.target.closest("[data-delete-message]");

  try {
    if (toggleButton) await toggleRead(toggleButton);
    if (deleteButton) await deleteMessage(deleteButton);
  } catch (error) {
    showToast(error.message);
  }
}

function setUpMessagesSection() {
  loadMessages();
  messagesList.addEventListener("click", handleMessageClick);
}
