const initialRecipe = document.querySelector('#recipe-data');
const root = document.querySelector('#recipe');

function element(tag, value = '') {
  const node = document.createElement(tag);
  node.textContent = value;
  return node;
}


function ratingPanel(recipe, user) {
  const panel = element('div');
  panel.className = 'recipe-rating';
  const summary = element('p');
  summary.setAttribute('role', 'status');
  const controls = element(user ? 'div' : 'a');
  controls.className = 'recipe-stars';
  if (!user) {
    controls.href = url('/login');
    controls.setAttribute('aria-label', 'Sign in to rate this recipe');
  }
  const stars = Array.from({ length: 5 }, (_, index) => {
    const star = element(user ? 'button' : 'span');
    if (user) {
      star.type = 'button';
      const rating = index + 1;
      star.setAttribute('aria-label', `Rate ${rating} ${rating === 1 ? 'star' : 'stars'}`);
      star.addEventListener('click', async () => {
        stars.forEach(button => { button.disabled = true; });
        try {
          const result = await postJSON(`/recipes/${recipe.id}/rating`, { rating });
          recipe.my_rating = rating;
          recipe.average_rating = result.average_rating;
          recipe.rating_count = result.rating_count;
          updateRating();
        } catch (error) {
          alert(error.message);
        } finally {
          stars.forEach(button => { button.disabled = false; });
        }
      });
    } else {
      star.setAttribute('aria-hidden', 'true');
    }
    controls.append(star);
    return star;
  });

  function updateRating() {
    const count = Number(recipe.rating_count);
    const score = Number(recipe.average_rating);
    summary.textContent = count ? `${score.toFixed(1)} from ${count} ${count === 1 ? 'rating' : 'ratings'}` : 'No ratings yet';
    stars.forEach((star, index) => {
      const filled = index < Math.round(score);
      star.textContent = filled ? '★' : '☆';
      star.classList.toggle('filled', filled);
      if (user) star.setAttribute('aria-pressed', String(index + 1 === Number(recipe.my_rating)));
    });
  }

  updateRating();
  panel.append(controls, summary);
  if (user) panel.append(reportButton('Report recipe', '/recipes/' + recipe.id + '/report'));
  return panel;
}

function saveControl(recipe, user) {
  const control = element(user ? 'button' : 'a');
  control.className = 'recipe-save';
  const heart = element('span');
  heart.setAttribute('aria-hidden', 'true');
  control.append(heart);

  if (!user) {
    heart.textContent = '♥';
    control.href = url('/login');
    control.setAttribute('aria-label', 'Sign in to save this recipe');
    return control;
  }

  control.type = 'button';
  control.setAttribute('aria-label', 'Save recipe');
  function update(saved) {
    heart.textContent = '♥';
    control.title = saved ? 'Remove from Saved' : 'Save recipe';
    control.setAttribute('aria-pressed', String(saved));
  }

  update(recipe.is_saved);
  control.addEventListener('click', async () => {
    control.disabled = true;
    try {
      const result = await postJSON(`/recipes/${recipe.id}/save`, {});
      update(result.saved);
    } catch (error) {
      alert(error.message);
    } finally {
      control.disabled = false;
    }
  });
  return control;
}

function initializeRecipeTabs() {
  const tabs = root.querySelector('.recipe-tabs');
  const sections = Array.from(tabs.querySelectorAll('[role="tab"]'), (button, index) => {
    const panel = document.getElementById(button.getAttribute('aria-controls'));
    button.addEventListener('click', () => select(index));
    return { panel, button };
  });

  function select(index) {
    sections.forEach(({ button, panel }, position) => {
      button.setAttribute('aria-selected', String(position === index));
      button.tabIndex = position === index ? 0 : -1;
      panel.hidden = position !== index;
    });
  }

  tabs.addEventListener('keydown', event => {
    const index = sections.findIndex(({ button }) => button === event.target);
    if (index < 0) return;
    const target = {
      ArrowLeft: (index - 1 + sections.length) % sections.length,
      ArrowRight: (index + 1) % sections.length,
      Home: 0,
      End: sections.length - 1,
    }[event.key];
    if (target === undefined) return;
    event.preventDefault();
    select(target);
    sections[target].button.focus();
  });
  const linkedTab = sections.findIndex(({ panel }) => location.hash === '#' + panel.id);
  select(Math.max(0, linkedTab));

}

function reportButton(label, path) {
  const button = element('button');
  const flag = element('span', '⚐');
  flag.setAttribute('aria-hidden', 'true');
  button.append(flag, 'Report');
  button.type = 'button';
  button.className = 'report-button';
  button.setAttribute('aria-label', label);
  button.title = label;
  button.dataset.reportPath = path;
  return button;
}

function commentsPanel(recipe, user) {
  const panel = element('section');
  panel.className = 'comments';
  const heading = element('h2');
  const list = element('div');
  const composerHome = element('div');
  const threads = new Map();
  const commentsById = new Map(recipe.comments.map(comment => [Number(comment.id), comment]));
  const commentsPath = `/recipes/${recipe.id}/comments`;
  let count = recipe.comments.filter(comment => !comment.deleted_at).length;
  let replyTo = null;
  let openCommentMenu = null;

  function closeCommentMenu() {
    if (openCommentMenu) openCommentMenu.open = false;
    openCommentMenu = null;
  }

  if (user) {
    document.addEventListener('click', event => {
      if (openCommentMenu && !openCommentMenu.contains(event.target)) closeCommentMenu();
    });
    panel.addEventListener('keydown', event => {
      if (event.key !== 'Escape' || !openCommentMenu) return;
      event.preventDefault();
      const toggle = openCommentMenu.querySelector('summary');
      closeCommentMenu();
      toggle.focus();
    });
  }

  function commentMenu(commentId) {
    const menu = element('details');
    menu.className = 'comment-menu';
    const toggle = element('summary', '⋮');
    toggle.setAttribute('aria-label', 'Comment options');
    const report = reportButton('Report comment', commentsPath + '/' + commentId + '/report');
    menu.append(toggle, report);
    menu.addEventListener('toggle', () => {
      if (menu.open) {
        if (openCommentMenu !== menu) closeCommentMenu();
        openCommentMenu = menu;
      } else if (openCommentMenu === menu) {
        openCommentMenu = null;
      }
    });
    return menu;
  }

  function updateCount() {
    heading.textContent = `Comments (${count})`;
  }

  updateCount();
  panel.append(heading, list, composerHome);
  const form = element('form');
  form.className = 'comment-form';
  const formLabel = element('label', 'Add a comment');
  const input = element('textarea');
  input.id = 'recipe-comment-body';
  input.rows = 3;
  input.maxLength = 1000;
  input.required = true;
  formLabel.htmlFor = input.id;
  const formError = element('p');
  formError.className = 'error';
  formError.setAttribute('role', 'alert');
  const formActions = element('div');
  formActions.className = 'comment-actions';
  const submit = element('button', 'Post comment');
  submit.type = 'submit';
  const cancel = element('button', 'Cancel reply');
  cancel.type = 'button';
  cancel.hidden = true;
  formActions.append(submit, cancel);
  form.append(formLabel, input, formError, formActions);

  function resetComposer() {
    replyTo = null;
    input.value = '';
    formError.textContent = '';
    formLabel.textContent = 'Add a comment';
    submit.textContent = 'Post comment';
    cancel.hidden = true;
    composerHome.append(form);
  }

  function canReply(comment) {
    for (let level = 0; comment && level < recipe.max_reply_depth; level += 1) {
      comment = commentsById.get(Number(comment.parent_id));
    }
    return !comment;
  }

  function addNode(comment) {
    const node = element('article');
    node.className = 'comment';
    const content = element('div');
    const replies = element('div');
    replies.className = 'comment-replies';
    node.append(content, replies);

    if (comment.deleted_at) {
      content.append(element('p', 'Comment deleted'));
      content.className = 'comment-deleted';
    } else {
      const meta = element('p');
      meta.className = 'meta';
      const author = element('a', `@${comment.username}`);
      author.className = 'author-link';
      author.href = authorUrl(comment.username);
      meta.append(author, ` \u00b7 ${new Date(comment.created_at).toLocaleDateString()}`);
      const body = element('p', comment.body);
      body.className = 'comment-body';
      content.append(meta, body);

      if (user) {
        content.classList.add('comment-content');
        content.prepend(commentMenu(comment.id));
        const actions = element('div');
        actions.className = 'comment-actions';
        if (canReply(comment)) {
          const reply = element('button', 'Reply');
          reply.type = 'button';
          reply.addEventListener('click', () => {
            if (submit.disabled) return;
            if (replyTo?.id !== Number(comment.id)) {
              replyTo = { id: Number(comment.id), trigger: reply, mention: `@${comment.username}` };
              input.value = replyTo.mention + ' ';
              formError.textContent = '';
            }
            formLabel.textContent = `Reply to ${replyTo.mention}`;
            submit.textContent = 'Post reply';
            cancel.hidden = false;
            content.append(form);
            input.focus();
          });
          actions.append(reply);
        }
        content.append(actions);

        if (user.id === Number(comment.user_id) || user.role === 'admin') {
          const remove = element('button', 'Delete');
          remove.type = 'button';
          remove.className = 'comment-delete';
          const error = element('p');
          error.className = 'error';
          error.setAttribute('role', 'alert');
          error.hidden = true;
          remove.addEventListener('click', async () => {
            if (!confirm('Are you sure you want to delete this comment?')) return;
            remove.disabled = true;
            error.hidden = true;
            try {
              await api(commentsPath + '/' + comment.id, { method: 'DELETE' });
              const wasReplyingHere = replyTo?.id === Number(comment.id);
              if (wasReplyingHere) resetComposer();
              content.className = 'comment-deleted';
              content.replaceChildren(element('p', 'Comment deleted'));
              if (wasReplyingHere) input.focus();
              count -= 1;
              updateCount();
            } catch (reason) {
              error.textContent = reason.message;
              error.hidden = false;
              remove.disabled = false;
            }
          });
          actions.append(remove);
          content.append(error);
        }
      }
    }
    const thread = { node, replies };
    threads.set(Number(comment.id), thread);
    return thread;
  }

  // Build all nodes before attaching replies so their order in the API is independent of their parents.
  recipe.comments.forEach(addNode);
  for (const comment of recipe.comments) {
    const { node } = threads.get(Number(comment.id));
    const parent = threads.get(Number(comment.parent_id));
    if (parent) parent.replies.prepend(node);
    else list.append(node);
  }

  if (user) {
    composerHome.append(form);
    cancel.addEventListener('click', () => {
      const trigger = replyTo?.trigger;
      resetComposer();
      trigger?.focus();
    });
    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (submit.disabled) return;
      const target = replyTo;
      const body = input.value.trim();
      if (!body || body === target?.mention) {
        formError.textContent = target ? 'Write a reply before posting.' : 'Write a comment before posting.';
        return;
      }
      submit.disabled = true;
      cancel.disabled = true;
      formError.textContent = '';
      try {
        const comment = await postJSON(commentsPath, { body, parent_id: target?.id });
        commentsById.set(Number(comment.id), comment);
        const { node } = addNode(comment);
        if (target) threads.get(target.id).replies.append(node);
        else list.prepend(node);
        count += 1;
        updateCount();
        resetComposer();
        if (target?.trigger.isConnected) target.trigger.focus();
        else input.focus();
      } catch (error) {
        formError.textContent = error.message;
      } finally {
        submit.disabled = false;
        cancel.disabled = false;
      }
    });
  } else {
    const link = element('a', 'Log in to add a comment');
    link.href = url('/login');
    composerHome.append(link);
  }

  return panel;
}
if (initialRecipe) {
  const recipeData = JSON.parse(initialRecipe.textContent);
  const user = SAVORE.user;
  initializeRecipeTabs();

  if (recipeData.status === 'active') {
    root.querySelector('.recipe-title-line').append(saveControl(recipeData, user));
    root.querySelector('.recipe-heading').append(ratingPanel(recipeData, user));
    root.append(commentsPanel(recipeData, user));
  }

  if (user && user.id === +recipeData.user_id) {
    const actions = document.createElement('div');
    actions.className = 'recipe-actions';
    const dashboard = element('a', 'My Recipes');
    dashboard.href = url('/my-recipes');
    actions.append(dashboard);
    const remove = document.createElement('button');
    remove.className = 'danger';
    remove.textContent = 'Delete recipe';
    remove.onclick = async () => {
      if (confirm('Delete this recipe permanently?')) {
        try {
          await api(`/recipes/${recipeData.id}`, { method: 'DELETE' });
          location.href = url('/my-recipes');
        } catch (error) {
          alert(error.message);
        }
      }
    };
    if (recipeData.status !== 'pending_deletion') actions.append(remove);
    root.append(actions);
  }
}
