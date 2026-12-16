
-- This allows us to track the percent complete at the task_log level which lets
--   us attach it to specific dates and track progress over time.

ALTER TABLE  `task_log` ADD  `task_log_percent_complete` TINYINT( 4 ) NOT NULL DEFAULT '0' AFTER `task_log_date`;

-- task_id is the primary key, so each subquery returns at most one row. They
-- used to add GROUP BY tasks.task_id, which MariaDB rejects when
-- ONLY_FULL_GROUP_BY is set.
UPDATE `task_log` SET `task_log_percent_complete` = IFNULL(
    (SELECT `task_percent_complete` FROM `tasks` 
        WHERE tasks.task_id = task_log_task), 0
);

ALTER TABLE  `task_log` ADD  `task_log_task_end_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `task_log_percent_complete`;

UPDATE `task_log` SET `task_log_task_end_date` = IFNULL(
    (SELECT `task_end_date` FROM `tasks` 
        WHERE tasks.task_id = task_log_task), NOW()
);

-- These are some random fixes scheduled for this release.

DELETE FROM `module_config` WHERE `module_config_value` = 'project_scheduled_hours';