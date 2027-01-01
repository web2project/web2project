-- An index on task_dependencies.dependencies_req_task_id.
--
-- The table's only index is its primary key (dependencies_task_id,
-- dependencies_req_task_id), which can't find "which tasks depend on this
-- one?" (CTask::shiftDependentTasks() on every task date change, the
-- dependency checks and the Gantt chart): each of those read the whole table.
--
-- Added only when no index starts with the column already, so running this
-- again, or on a database that has one under another name, changes nothing.

SET @w2p_sql = IF((SELECT COUNT(*) FROM information_schema.statistics
        WHERE table_schema = DATABASE() AND table_name = 'task_dependencies'
          AND column_name = 'dependencies_req_task_id' AND seq_in_index = 1) = 0,
    'ALTER TABLE `task_dependencies` ADD INDEX `dependencies_req_task_id` (`dependencies_req_task_id`)', 'DO 0');
PREPARE w2p_stmt FROM @w2p_sql;
EXECUTE w2p_stmt;
DEALLOCATE PREPARE w2p_stmt;
