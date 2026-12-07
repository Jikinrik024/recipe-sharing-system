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

function commentNode(comment) {
  const item = document.createElement('article');
  item.className = 'comment';
  const meta = element(
    'p',
    `${comment.username} · ${new Date(comment.created_at).toLocaleDateString()}`,
  );
  meta.className = 'meta';
  item.append(meta, element('p', comment.body));
  return item;
}

function commentsPanel(recipe, user) {
  const panel = document.createElement('section');
  panel.className = 'comments';
  panel.append(element('h2', `Comments (${recipe.comments.length})`));

  const list = document.createElement('div');
  recipe.comments.forEach(comment => list.append(commentNode(comment)));
  panel.append(list);

  if (user) {
    const form = document.createElement('form');
    form.className = 'comment-form';
    const input = document.createElement('textarea');
    input.rows = 3;
    input.maxLength = 1000;
    input.placeholder = 'Share a helpful comment…';
    input.setAttribute('aria-label', 'Comment');
    input.required = true;
    const error = element('p');
    error.className = 'error';
    const submit = document.createElement('button');
    submit.textContent = 'Post comment';
    form.append(input, error, submit);
    form.onsubmit = async event => {
      event.preventDefault();
      try {
        const comment = await postJSON(
          `/recipes/${recipe.id}/comments`,
          { body: input.value },
        );
        list.prepend(commentNode(comment));
        input.value = '';
        panel.querySelector('h2').textContent = `Comments (${list.children.length})`;
        error.textContent = '';
      } catch (reason) {
        error.textContent = reason.message;
      }
    };
    panel.append(form);
  } else {
    const link = document.createElement('a');
    link.href = url('/login');
    link.textContent = 'Log in to add a comment';
    panel.append(link);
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
