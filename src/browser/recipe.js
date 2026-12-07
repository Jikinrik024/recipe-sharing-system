const id = new URLSearchParams(location.search).get('id');
const root = document.querySelector('#recipe');

function element(tag, value = '') {
  const node = document.createElement(tag);
  node.textContent = value;
  return node;
}

function addSection(root, title, child, id) {
  const section = document.createElement('section');
  section.className = 'recipe-section';
  section.id = id;
  section.append(element('h2', title), child);
  root.append(section);
}

function ratingPanel(recipe, user) {
  const panel = document.createElement('section');
  panel.className = 'rating-panel';

  const summaryText = recipe.rating_count
    ? `★ ${recipe.average_rating} from ${recipe.rating_count} rating${recipe.rating_count === 1 ? '' : 's'}`
    : 'No ratings yet';
  const summary = element('p', summaryText);
  panel.append(element('h2', 'Ratings'), summary);

  if (!user) {
    const link = document.createElement('a');
    link.href = url('/login');
    link.textContent = 'Log in to rate this recipe';
    panel.append(link);
    return panel;
  }

  const controls = document.createElement('div');
  controls.className = 'star-controls';
  for (let value = 1; value <= 5; value++) {
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = '★';
    button.className = value <= Number(recipe.my_rating || 0) ? 'selected' : '';
    button.title = `${value} star${value === 1 ? '' : 's'}`;
    button.onclick = async () => {
      try {
        const result = await postJSON(`/recipes/${recipe.id}/rating`, { rating: value });
        recipe.my_rating = value;
        recipe.average_rating = result.average_rating;
        recipe.rating_count = result.rating_count;
        summary.textContent = `★ ${result.average_rating} from ${result.rating_count} rating${result.rating_count === 1 ? '' : 's'}`;
        [...controls.children].forEach((star, index) => {
          star.classList.toggle('selected', index < value);
        });
      } catch (error) {
        alert(error.message);
      }
    };
    controls.append(button);
  }

  panel.append(element('p', 'Your rating:'), controls);
  return panel;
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
    const layout = document.createElement('div');
    layout.className = 'recipe-layout';
    const media = document.createElement('div');
    const content = document.createElement('div');
    content.append(element('h1', recipeData.title));
    layout.append(media, content);
    root.append(layout);
    if (recipeData.status === 'pending_approval') {
      const notice = element('p', 'This recipe is awaiting admin approval before appearing in the catalog.');
      notice.className = 'approval-notice';
      content.append(notice);
    } else if (recipeData.status === 'hidden') {
      const notice = element('p', 'This recipe is hidden from the catalog.');
      notice.className = 'approval-notice';
      content.append(notice);
    } else if (recipeData.status === 'rejected') {
      const notice = element('p', 'Submission rejected. ' + (recipeData.rejection_reason || ''));
      notice.className = 'approval-notice';
      content.append(notice);
    }

    const details = [
      recipeData.category_name,
      recipeData.cuisine_name,
      recipeData.prep_time ? `${recipeData.prep_time} min prep` : '',
      recipeData.cook_time ? `${recipeData.cook_time} min cook` : '',
    ].filter(Boolean);
    if (details.length) {
      const tags = element('p', details.join(' · '));
      tags.className = 'tags';
      content.append(tags);
    }

    if (recipeData.description) content.append(element('p', recipeData.description));
    if (recipeData.images.length) {
      const gallery = document.createElement('div');
      gallery.className = 'gallery';
      recipeData.images.forEach(image => {
        const tag = document.createElement('img');
        tag.src = imageUrl(image.image_path);
        tag.alt = recipeData.title;
        gallery.append(tag);
      });
      media.append(gallery);
    }

    const author = element('p', 'By @' + recipeData.username);
    media.append(author);
    const save = document.createElement('button');
    function showSavedState(isSaved) {
      save.textContent = isSaved ? 'Remove from Saved' : 'Save recipe';
      save.setAttribute('aria-pressed', String(isSaved));
    }
    showSavedState(recipeData.is_saved);
    if (user) {
      save.onclick = async () => {
        save.disabled = true;
        try {
          const result = await postJSON(`/recipes/${recipeData.id}/save`, {});
          showSavedState(result.saved);
        } catch (error) {
          alert(error.message);
        } finally {
          save.disabled = false;
        }
      };
    } else {
      save.onclick = () => location.href = url('/login');
    }
    if (recipeData.status === 'active') {
      content.append(save, ratingPanel(recipeData, user));
    }

    const links = document.createElement('nav');
    links.className = 'recipe-anchors';
    links.setAttribute('aria-label', 'Recipe sections');
    for (const [target, label] of [['ingredients', 'Ingredients'], ['instructions', 'Instructions']]) {
      const link = element('a', label);
      link.href = '#' + target;
      links.append(link);
    }
    content.append(links);
    const ingredients = document.createElement('ul');
    recipeData.ingredients.forEach(ingredient => {
      ingredients.append(element(
        'li',
        [ingredient.quantity, ingredient.unit, ingredient.name].filter(Boolean).join(' '),
      ));
    });
    addSection(content, 'Ingredients', ingredients, 'ingredients');

    const steps = document.createElement('ol');
    recipeData.steps.forEach(step => {
      steps.append(element('li', step.instruction));
    });
    addSection(content, 'Instructions', steps, 'instructions');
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
