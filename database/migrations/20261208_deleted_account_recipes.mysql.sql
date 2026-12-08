ALTER TABLE recipes
    MODIFY COLUMN user_id INT NULL,
    ADD COLUMN deleted_owner_id INT NULL,
    ADD INDEX recipes_deleted_owner_idx (deleted_owner_id);
