-- Drop the indexes that repeat another index.
--
-- Each index below has one column, and another index of the same table starts
-- with that column (a second index on it, or the primary key): the database
-- can use the other one for every lookup, and each copy slows every write and
-- takes space. Some came from old migrations that added an index again under
-- a new name, some from the primary keys of the link tables.
--
-- Each is dropped only if, on this database, it exists, has that one column,
-- isn't unique, and another index of the same kind starts with the same
-- column (and the same prefix length). Databases that were upgraded from
-- older releases or converted from dotProject and lack the other index keep
-- theirs. Running this again changes nothing.
--
-- users.user_password is dropped whatever else there is: nothing looks users
-- up by their password hash.


-- companies
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'companies' AND index_name = 'idx_cpy1') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'companies' AND `x`.index_name = 'idx_cpy1'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `companies` DROP INDEX `idx_cpy1`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- events
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'events' AND index_name = 'idx_ev1') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'events' AND `x`.index_name = 'idx_ev1'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `events` DROP INDEX `idx_ev1`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;

SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'events' AND index_name = 'idx_ev2') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'events' AND `x`.index_name = 'idx_ev2'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `events` DROP INDEX `idx_ev2`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;

SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'events' AND index_name = 'id_eed') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'events' AND `x`.index_name = 'id_eed'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `events` DROP INDEX `id_eed`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;

SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'events' AND index_name = 'id_esd') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'events' AND `x`.index_name = 'id_esd'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `events` DROP INDEX `id_esd`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;

SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'events' AND index_name = 'id_evp') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'events' AND `x`.index_name = 'id_evp'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `events` DROP INDEX `id_evp`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- files
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'files' AND index_name = 'idx_file_parent') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'files' AND `x`.index_name = 'idx_file_parent'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `files` DROP INDEX `idx_file_parent`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;

SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'files' AND index_name = 'idx_file_project') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'files' AND `x`.index_name = 'idx_file_project'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `files` DROP INDEX `idx_file_project`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;

SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'files' AND index_name = 'idx_file_task') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'files' AND `x`.index_name = 'idx_file_task'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `files` DROP INDEX `idx_file_task`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- tasks
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'tasks' AND index_name = 'idx_task1') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'tasks' AND `x`.index_name = 'idx_task1'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `tasks` DROP INDEX `idx_task1`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;

SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'tasks' AND index_name = 'idx_task2') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'tasks' AND `x`.index_name = 'idx_task2'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `tasks` DROP INDEX `idx_task2`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- billingcode
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'billingcode' AND index_name = 'billingcode_name_2') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'billingcode' AND `x`.index_name = 'billingcode_name_2'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `billingcode` DROP INDEX `billingcode_name_2`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- custom_fields_struct
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'custom_fields_struct' AND index_name = 'cfs_field_order') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'custom_fields_struct' AND `x`.index_name = 'cfs_field_order'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `custom_fields_struct` DROP INDEX `cfs_field_order`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- user_preferences
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'user_preferences' AND index_name = 'pref_user_2') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'user_preferences' AND `x`.index_name = 'pref_user_2'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `user_preferences` DROP INDEX `pref_user_2`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;

SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'user_preferences' AND index_name = 'pref_user') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'user_preferences' AND `x`.index_name = 'pref_user'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `user_preferences` DROP INDEX `pref_user`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- user_tasks
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'user_tasks' AND index_name = 'user_id') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'user_tasks' AND `x`.index_name = 'user_id'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `user_tasks` DROP INDEX `user_id`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;

SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'user_tasks' AND index_name = 'index_ut_to_tasks') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'user_tasks' AND `x`.index_name = 'index_ut_to_tasks'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `user_tasks` DROP INDEX `index_ut_to_tasks`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- project_contacts
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'project_contacts' AND index_name = 'project_id') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'project_contacts' AND `x`.index_name = 'project_id'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `project_contacts` DROP INDEX `project_id`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- project_departments
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'project_departments' AND index_name = 'project_id') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'project_departments' AND `x`.index_name = 'project_id'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `project_departments` DROP INDEX `project_id`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- task_contacts
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'task_contacts' AND index_name = 'task_id') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'task_contacts' AND `x`.index_name = 'task_id'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `task_contacts` DROP INDEX `task_id`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- task_departments
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'task_departments' AND index_name = 'task_id') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'task_departments' AND `x`.index_name = 'task_id'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `task_departments` DROP INDEX `task_id`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- user_events
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'user_events' AND index_name = 'user_id') = 1
    AND (SELECT COUNT(*) FROM information_schema.statistics `x`
        INNER JOIN information_schema.statistics `y` ON `y`.table_schema = `x`.table_schema
            AND `y`.table_name = `x`.table_name AND `y`.index_name <> `x`.index_name AND `y`.seq_in_index = 1
            AND `y`.column_name = `x`.column_name AND `y`.index_type = `x`.index_type AND `y`.sub_part <=> `x`.sub_part
        WHERE `x`.table_schema = DATABASE() AND `x`.table_name = 'user_events' AND `x`.index_name = 'user_id'
            AND `x`.seq_in_index = 1 AND `x`.non_unique = 1) > 0,
    'ALTER TABLE `user_events` DROP INDEX `user_id`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;


-- users
SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'users' AND index_name = 'user_password') > 0,
    'ALTER TABLE `users` DROP INDEX `user_password`', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;
