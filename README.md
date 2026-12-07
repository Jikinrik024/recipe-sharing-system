school project only *-*

### Database update

For an existing database, apply the matching MySQL or PostgreSQL migration files in this order before deploying.

1. `20261207_recipe_catalog`
2. `20261207_user_module`
3. `20261207_admin_module`

For a new database, use the current schema in `database/`.
