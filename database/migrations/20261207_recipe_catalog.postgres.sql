ALTER TABLE recipes
  ADD COLUMN IF NOT EXISTS taste VARCHAR(10) CHECK (taste IN ('sweet', 'savory', 'sour', 'spicy'));

INSERT INTO categories (name) VALUES ('Appetizer'), ('Main Dish'), ('Side Dish')
ON CONFLICT (name) DO NOTHING;
