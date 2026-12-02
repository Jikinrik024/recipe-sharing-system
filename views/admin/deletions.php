<main class="container">
  <section class="page-heading">
    <p class="eyebrow">Admin area</p>
    <h1>Post moderation</h1>
    <p>Choose a reason before requesting removal. The post is hidden from public listings while its owner can respond.</p>
  </section>
  <p id="error" class="error"></p>
  <div id="posts" class="admin-list"></div>
  <section>
    <h2>Removal requests</h2>
    <div id="requests" class="admin-list"></div>
  </section>
</main>
<script>
const reasonByCode = new Map();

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
    const [reasons, recipes] = await Promise.all([
      api('/admin/removal-reasons'),
      api('/recipes'),
    ]);
    reasons.forEach(reason => reasonByCode.set(reason.code, reason.label));
    posts.replaceChildren(...recipes.map(postRow));
    if (!recipes.length) posts.textContent = 'No active posts to moderate.';
    await loadRequests();
  } catch (reason) {
    error.textContent = reason.message;
  }
}

init();
</script>
