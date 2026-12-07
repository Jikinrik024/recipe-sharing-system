school project only *-*

### Database update

For an existing database, apply the matching MySQL or PostgreSQL migration files in this order before deploying.

1. `20261207_recipe_catalog`
2. `20261207_user_module`
3. `20261207_admin_module`

For a new database, use the current schema in `database/`.

### Browser assets

Stylesheets in `public/assets/css/` are grouped into base styles, navigation, shared components, recipes, and admin.

Edit browser JavaScript in `src/browser/`. Run `npm ci` and `npm run build:js` to regenerate the obfuscated files in `public/assets/js/`.
