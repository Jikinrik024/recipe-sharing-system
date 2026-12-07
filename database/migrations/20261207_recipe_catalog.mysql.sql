ALTER TABLE recipes
  ADD COLUMN taste VARCHAR(10) NULL CHECK (taste IN ('sweet', 'savory', 'sour', 'spicy'));

INSERT IGNORE INTO categories (name) VALUES ('Appetizer'), ('Main Dish'), ('Side Dish');
