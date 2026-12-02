// Admin panel → Users: the list with a search (done by the server in SQL),
// changing the role and deleting an account. An admin can't change or delete
// their own account (the server checks this too).

const USER_COLUMNS = 8;
const USER_SEARCH_DELAY = 300;

const userSearch = document.getElementById("user-search");
const usersTable = document.getElementById("users-body");

function roleControlHtml(user, isMe) {
  if (isMe) {
    return `<span class="badge badge-admin">admin (you)</span>`;
  }
  const options = ["user", "admin"].map((role) =>
    `<option value="${role}" ${role === user.role ? "selected" : ""}>${role}</option>`);
  return `
    <select class="status-select" data-role-user="${user.id}" data-old-role="${user.role}"
            aria-label="Role of ${escapeHtml(user.firstName)} ${escapeHtml(user.lastName)}">
      ${options.join("")}
    </select>`;
}

function userRowHtml(user, currentAdminId) {
  const isMe = user.id === currentAdminId;
  const fullName = `${user.firstName} ${user.lastName}`;
  const deleteButton = isMe
    ? ""
    : `<button type="button" class="btn btn-danger btn-sm" data-delete-user="${user.id}" data-name="${escapeHtml(fullName)}">Delete</button>`;

  return `
    <tr>
      <td><div class="user-cell">${avatarHtml(user)} ${escapeHtml(fullName)}</div></td>
      <td>${escapeHtml(user.email)}</td>
      <td>${user.phone ? escapeHtml(user.phone) : "—"}</td>
      <td>${roleControlHtml(user, isMe)}</td>
      <td>${formatDate(user.createdAt)}</td>
      <td>${user.bookingsCount}</td>
      <td>${formatPrice(user.totalSpent)}</td>
      <td class="actions">${deleteButton}</td>
    </tr>`;
}

async function loadUsers() {
  showTableLoading(usersTable, USER_COLUMNS);
  try {
    const [users, admin] = await Promise.all([api.getUsers(userSearch.value.trim()), getCurrentUser()]);
    if (users.length === 0) {
      showTableMessage(usersTable, USER_COLUMNS, "No users found");
      return;
    }
    usersTable.innerHTML = users.map((user) => userRowHtml(user, admin.id)).join("");
  } catch (error) {
    showTableError(usersTable, USER_COLUMNS, error.message, loadUsers);
  }
}

async function handleRoleChange(event) {
  const select = event.target.closest("[data-role-user]");
  if (!select) return;

  const newRole = select.value;
  const question = newRole === "admin"
    ? "Make this user an administrator? They will be able to manage everything."
    : "Take the administrator rights away from this user?";
  if (!confirm(question)) {
    select.value = select.dataset.oldRole;
    return;
  }

  try {
    await api.setUserRole(Number(select.dataset.roleUser), newRole);
    select.dataset.oldRole = newRole;
    showToast("Role changed");
  } catch (error) {
    select.value = select.dataset.oldRole;
    showToast(error.message);
  }
}

async function handleUserDelete(event) {
  const button = event.target.closest("[data-delete-user]");
  if (!button) return;

  const question = `Delete ${button.dataset.name}?\n\nTheir bookings, reviews and saved trips will be deleted too. This can't be undone.`;
  if (!confirm(question)) return;

  try {
    await api.deleteUser(Number(button.dataset.deleteUser));
    showToast("User deleted");
    await Promise.all([loadUsers(), loadBookings(), showDashboard()]);
  } catch (error) {
    showToast(error.message);
  }
}

function setUpUsersSection() {
  loadUsers();

  let searchTimer = null;
  userSearch.addEventListener("input", () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(loadUsers, USER_SEARCH_DELAY);
  });
  usersTable.addEventListener("change", handleRoleChange);
  usersTable.addEventListener("click", handleUserDelete);
}
