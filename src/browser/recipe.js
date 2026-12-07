const id = new URLSearchParams(location.search).get('id');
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

function recipeSections(recipe) {
  const section = element('div');
  const tabs = element('div');
  tabs.className = 'recipe-tabs';
  tabs.setAttribute('role', 'tablist');
  tabs.setAttribute('aria-label', 'Recipe details');
  section.append(tabs);

  const ingredients = recipe.ingredients.map(ingredient =>
    [ingredient.quantity, ingredient.unit, ingredient.name].filter(Boolean).join(' '));
  const steps = recipe.steps.map(step => step.instruction);
  const materials = typeof recipe.materials === 'string'
    ? recipe.materials.split(/\r\n?|\n/).map(item => item.trim()).filter(Boolean)
    : [];
  const entries = [
    ['ingredients', 'Ingredients', 'ul', ingredients, 'No ingredients listed for this recipe.'],
    ['instructions', 'Instructions', 'ol', steps, 'No instructions listed for this recipe.'],
  ];
  if (materials.length) entries.splice(1, 0, ['materials', 'Materials', 'ul', materials]);
  const sections = entries.map(([id, label, listType, items, empty], index) => {
    const button = element('button', label);
    button.type = 'button';
    button.id = `recipe-tab-${id}`;
    button.setAttribute('role', 'tab');
    button.setAttribute('aria-controls', id);
    tabs.append(button);

    const panel = element('div');
    panel.className = 'recipe-tab-panel';
    panel.id = id;
    panel.setAttribute('role', 'tabpanel');
    panel.setAttribute('aria-labelledby', button.id);
    panel.tabIndex = 0;
    if (items.length) {
      const list = element(listType);
      list.append(...items.map(item => element('li', item)));
      panel.append(list);
    } else {
      panel.append(element('p', empty));
    }
    section.append(panel);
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
  const linkedTab = entries.findIndex(([id]) => location.hash === '#' + id);
  select(Math.max(0, linkedTab));
  return section;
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

async function load() {
  const user = SAVORE.user;
  try {
    const recipeData = await api('/recipes/' + encodeURIComponent(id));
    document.title = recipeData.title + ' · Savore';

    document.querySelector('#recipeCategory').textContent = recipeData.category_name || 'Recipe';
    if (recipeData.category_id) {
      document.querySelector('#recipeFilter').href = url('/catalog?filters=1&category=' + encodeURIComponent(recipeData.category_id));
    }

    const layout = element('div');
    layout.className = 'recipe-layout';
    const media = element('div');
    media.className = 'recipe-media';
    const content = element('div');
    const header = element('div');
    header.className = 'recipe-heading';
    const title = element('div');
    title.className = 'recipe-heading-main';
    const name = element('div');
    name.className = 'recipe-title-line';
    name.append(element('h1', recipeData.title));
    title.append(name);
    header.append(title);
    content.append(header);
    layout.append(media, content);
    root.append(layout);

    const stateMessage = {
      pending_approval: 'This recipe is awaiting admin approval before appearing in the catalog.',
      hidden: 'This recipe is hidden from the catalog.',
      rejected: 'Submission rejected. ' + (recipeData.rejection_reason || ''),
    }[recipeData.status];
    if (stateMessage) {
      const notice = element('p', stateMessage);
      notice.className = 'approval-notice';
      content.append(notice);
    }

    const minutes = Number(recipeData.prep_time || 0) + Number(recipeData.cook_time || 0);
    const details = [recipeData.cuisine_name, recipeData.taste, minutes ? minutes + ' min' : ''].filter(Boolean);
    if (details.length) {
      const tags = element('p', details.join(' · '));
      tags.className = 'recipe-summary';
      title.append(tags);
    }
    if (recipeData.status === 'active') {
      name.append(saveControl(recipeData, user));
      header.append(ratingPanel(recipeData, user));
    }
    if (recipeData.description) {
      const description = element('p', recipeData.description);
      description.className = 'recipe-description';
      content.append(description);
    }

    if (recipeData.images.length) {
      const gallery = element('div');
      gallery.className = 'gallery';
      recipeData.images.forEach((image, index) => {
        const tag = element('img');
        tag.src = imageUrl(image.image_path);
        tag.alt = recipeData.title + (index ? ` (photo ${index + 1})` : '');
        tag.loading = index ? 'lazy' : 'eager';
        tag.decoding = 'async';
        gallery.append(tag);
      });
      media.append(gallery);
    } else {
      layout.classList.add('recipe-without-image');
    }

    const author = element('p', 'By @' + recipeData.username);
    author.className = 'recipe-author';
    media.append(author);
    content.append(recipeSections(recipeData));

    if (recipeData.status === 'active') {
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
  } catch (error) {
    root.append(element('p', error.message));
  }
}

load();
