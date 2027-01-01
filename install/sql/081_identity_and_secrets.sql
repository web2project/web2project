-- Authentication state used to invalidate sessions after account changes.
ALTER TABLE `users`
  ADD COLUMN `user_status` varchar(16) NOT NULL DEFAULT 'active',
  ADD COLUMN `user_auth_epoch` int unsigned NOT NULL DEFAULT 0,
  ADD COLUMN `user_source` varchar(32) NOT NULL DEFAULT 'local',
  ADD COLUMN `user_external_id` varchar(191) DEFAULT NULL,
  ADD COLUMN `user_last_login` datetime DEFAULT NULL,
  ADD COLUMN `user_allow_local_login` tinyint(1) NOT NULL DEFAULT 1;

-- Application and per-user credentials are encrypted by SecretStore before
-- they reach this table. The unique key gives each scope/name one value.
CREATE TABLE `app_secrets` (
  `secret_id` int unsigned NOT NULL AUTO_INCREMENT,
  `secret_scope` varchar(16) NOT NULL,
  `secret_owner_id` int unsigned NOT NULL DEFAULT 0,
  `secret_name` varchar(128) NOT NULL,
  `secret_kind` varchar(32) NOT NULL DEFAULT 'credential',
  `secret_ciphertext` text NOT NULL,
  `secret_key_version` smallint unsigned NOT NULL DEFAULT 1,
  `secret_updated_at` datetime NOT NULL,
  PRIMARY KEY (`secret_id`),
  UNIQUE KEY `secret_scope_name` (`secret_scope`, `secret_owner_id`, `secret_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
