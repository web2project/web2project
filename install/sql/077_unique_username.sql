-- users.user_username gets a unique index (#438). Until now only
-- CUser::isValid() checked for duplicates, so two creates at the same time
-- (self-registration, an LDAP user's first login) could add two users with
-- the same login, and login then used whichever row came back first.
--
-- Existing duplicates are kept apart first: the oldest user (lowest user_id)
-- keeps the name and each later one becomes "<name>-<user_id>", which is
-- unique because user_id is. Names are compared the way the index compares
-- them (the column's collation, so "Bob" and "bob" are the same name). Each
-- rename is written to the history table, so an administrator can find the
-- users who now log in with a new name:
--   SELECT * FROM history WHERE history_table = 'users'
--     AND history_description LIKE 'Migration 077%';
-- Where the History module was removed (its table is gone) the renames are
-- made without that record (#609).
--
-- The old non-unique indexes are dropped; where one is missing the installer
-- ignores the "check that it exists" error. Running this again finds no
-- duplicates and changes nothing.

SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'history') > 0,
    'INSERT INTO `history` (`history_datetime`, `history_user`, `history_action`, `history_item`, `history_table`, `history_project`, `history_name`, `history_changes`, `history_description`)
  SELECT NOW(), 0, ''update'', `u`.`user_id`, ''users'', 0, `u`.`user_username`, '''',
         CONCAT(''Migration 077: username "'', `u`.`user_username`, ''" was also used by user '', `d`.`keep_id`, '', renamed to "'', `u`.`user_username`, ''-'', `u`.`user_id`, ''"'')
  FROM `users` `u`
  INNER JOIN (SELECT `user_username` AS `name`, MIN(`user_id`) AS `keep_id`
              FROM `users` GROUP BY `user_username` HAVING COUNT(*) > 1) `d`
    ON `u`.`user_username` = `d`.`name` AND `u`.`user_id` <> `d`.`keep_id`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;

UPDATE `users` `u`
  INNER JOIN (SELECT `user_username` AS `name`, MIN(`user_id`) AS `keep_id`
              FROM `users` GROUP BY `user_username` HAVING COUNT(*) > 1) `d`
    ON `u`.`user_username` = `d`.`name` AND `u`.`user_id` <> `d`.`keep_id`
  SET `u`.`user_username` = CONCAT(`u`.`user_username`, '-', `u`.`user_id`);

-- Converted databases can still have zero dates in this obsolete column.
-- MySQL validates every date in users when an index change rebuilds the table.
-- Make the column nullable while zero dates are allowed, restore the normal
-- mode, then clear invalid values before the index changes.
SET @w2p_saved_sql_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = '';
SET @w2p_user_birthday_type = (
    SELECT column_type FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'user_birthday'
    LIMIT 1
);
SET @w2p_sql = IF(@w2p_user_birthday_type IS NOT NULL,
    CONCAT('ALTER TABLE `users` MODIFY `user_birthday` ', @w2p_user_birthday_type, ' NULL DEFAULT NULL'),
    'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;
SET SESSION sql_mode = @w2p_saved_sql_mode;

SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'user_birthday') > 0,
    'UPDATE `users` SET `user_birthday` = NULL WHERE CAST(`user_birthday` AS CHAR(20)) LIKE ''0000-00-00%''',
    'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;

ALTER TABLE `users` DROP INDEX `idx_uid`;

ALTER TABLE `users` DROP INDEX `user_username`;

ALTER TABLE `users` ADD UNIQUE KEY `user_username` (`user_username`);
