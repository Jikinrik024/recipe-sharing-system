<main class="container">
  <section class="page-heading">
    <p class="eyebrow">Admin area</p>
    <h1>Recipe moderation</h1>
    <p>Review community submissions before they appear publicly, or request removal of a published recipe.</p>
  </section>
  <p id="error" class="error"></p>
  <p id="notice" class="success" role="status"></p>
  <section>
    <h2>Waiting for approval</h2>
    <div id="pending" class="admin-list"></div>
  </section>
  <section>
    <h2>Published recipes</h2>
    <div id="posts" class="admin-list"></div>
  </section>
  <section>
    <h2>Removal requests</h2>
    <div id="requests" class="admin-list"></div>
  </section>
</main>
<script>
const reasonByCode = new Map();

function approvalRow(recipe) {
  const card = document.createElement('article');
  card.className = 'moderation-card';
  const title = document.createElement('h3');
  const link = document.createElement('a');
  link.href = url('/recipe?id=' + recipe.id);
  link.textContent = recipe.title;
  title.append(link);

  const author = document.createElement('p');
  author.textContent = `by ${recipe.username} · submitted ${new Date(recipe.created_at).toLocaleDateString()}`;
  const description = document.createElement('p');
  description.textContent = recipe.description || 'No description provided.';
  const message = document.createElement('p');
  message.className = 'error';
  const button = document.createElement('button');
  button.textContent = 'Approve and publish';
  button.onclick = async () => {
    try {
      button.disabled = true;
      const result = await postJSON(`/admin/recipes/${recipe.id}/approve`, {});
      message.className = result.notification_status === 'failed' ? 'error' : 'success';
      message.textContent = result.notification_status === 'sent'
        ? 'Approved and published. The owner was notified by email.'
        : result.notification_status === 'failed'
          ? 'Approved and published, but the notification email could not be sent.'
          : 'Approved and published. The owner has no verified email address.';
      await Promise.all([loadPending(), loadPublished()]);
      notice.className = result.notification_status === 'failed' ? 'error' : 'success';
      notice.textContent = message.textContent;
    } catch (reason) {
      message.textContent = reason.message;
      button.disabled = false;
    }
  };
  card.append(title, author, description, message, button);
  return card;
}

function makeSelect() {
  const select = document.createElement('select');
  reasonByCode.forEach((label, code) => {
    const option = document.createElement('option');
    option.value = code;
    option.textContent = label;
    select.append(option);
  });
  return select;
}

function postRow(post) {
  const card = document.createElement('article');
  card.className = 'moderation-card';
  const title = document.createElement('h2');
  const link = document.createElement('a');
  link.href = url('/recipe?id=' + post.id);
  link.textContent = post.title;
  title.append(link);

  const description = document.createElement('p');
  description.textContent = `by ${post.username}`;
  const select = makeSelect();
  const details = document.createElement('textarea');
  details.rows = 2;
  details.maxLength = 400;
  details.placeholder = 'Optional details (required for Other policy violation)';
  const message = document.createElement('p');
  message.className = 'error';
  const button = document.createElement('button');
  button.textContent = 'Request removal';

  select.onchange = () => details.required = select.value === 'other';
  button.onclick = async () => {
    try {
      button.disabled = true;
      await postJSON(`/admin/recipes/${post.id}/request-removal`, {
        reason_code: select.value,
        details: details.value,
      });
      card.replaceChildren(Object.assign(document.createElement('p'), {
        textContent: 'Removal requested. The owner can now accept or appeal.',
      }));
      loadRequests();
    } catch (reason) {
      message.textContent = reason.message;
      button.disabled = false;
    }
  };
  card.append(title, description, select, details, message, button);
  return card;
}

async function loadPending() {
  const recipes = await api('/admin/recipes/pending-approval');
  pending.replaceChildren(...recipes.map(approvalRow));
  if (!recipes.length) pending.textContent = 'No recipes are waiting for approval.';
}

async function loadPublished() {
  const recipes = await api('/recipes');
  posts.replaceChildren(...recipes.map(postRow));
  if (!recipes.length) posts.textContent = 'No published recipes to moderate.';
}

async function loadRequests() {
  const data = await api('/admin/deletion-requests');
  requests.replaceChildren(...data.map(request => {
    const item = document.createElement('article');
    item.className = 'request';
    const text = document.createElement('p');
    text.textContent = `${request.title} by ${request.owner_name} — ${request.reason} (${request.status})`;
    item.append(text);
    return item;
  }));
  if (!data.length) requests.textContent = 'No removal requests yet.';
}

async function init() {
  try {
    const reasons = await api('/admin/removal-reasons');
    reasons.forEach(reason => reasonByCode.set(reason.code, reason.label));
    await Promise.all([loadPending(), loadPublished(), loadRequests()]);
  } catch (reason) {
    error.textContent = reason.message;
  }
}

init();
</script>
