// User picture: the uploaded photo, or a circle with initials if there is none.
// (PHP builds the same in app/Views/partials/avatar.php.)

function getInitials(user) {
  return `${user.firstName[0] ?? ""}${user.lastName[0] ?? ""}`.toUpperCase();
}

function avatarHtml(user) {
  if (user.photo) {
    return `<img class="avatar" src="${escapeHtml(user.photo)}" alt="">`;
  }
  return `<span class="avatar" aria-hidden="true">${escapeHtml(getInitials(user))}</span>`;
}
