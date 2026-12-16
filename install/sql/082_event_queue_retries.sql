-- The event queue counts the failed runs of each entry. A failed entry waits
-- longer before each new try instead of running again on every scan, and is
-- marked dead after eight failures, or at once when its callback no longer
-- exists. Dead entries stay in the table with their last error, and the
-- scanner skips them.

ALTER TABLE `event_queue`
  ADD COLUMN `queue_attempts` int(10) NOT NULL DEFAULT 0,
  ADD COLUMN `queue_status` varchar(16) NOT NULL DEFAULT 'pending',
  ADD COLUMN `queue_last_error` varchar(255) NOT NULL DEFAULT '',
  ADD KEY `queue_status` (`queue_status`);
