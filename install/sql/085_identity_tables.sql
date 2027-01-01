-- Tables for identity providers and the accounts linked to them.
-- Nothing in 5.1 reads or writes these tables: SQL and LDAP sign-in still
-- use auth_method and the ldap_* settings. 5.2 fills them.
--
-- CREATE TABLE IF NOT EXISTS, so running this again changes nothing.

CREATE TABLE IF NOT EXISTS `identity_providers` (
  `provider_id` int unsigned NOT NULL AUTO_INCREMENT,
  `provider_slug` varchar(64) NOT NULL,
  `provider_type` varchar(16) NOT NULL,
  `provider_name` varchar(255) NOT NULL,
  `provider_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `provider_order` int NOT NULL DEFAULT 0,
  `provider_config` text,
  `provider_secrets` text,
  `jit_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `jit_default_role` varchar(64) DEFAULT NULL,
  `link_policy` varchar(32) NOT NULL DEFAULT 'admin-only',
  `role_mode` varchar(16) NOT NULL DEFAULT 'additive',
  `attribute_map` text,
  PRIMARY KEY (`provider_id`),
  UNIQUE KEY `provider_slug` (`provider_slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `user_identities` (
  `identity_id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `provider_id` int unsigned NOT NULL,
  `subject` varchar(255) NOT NULL,
  `issuer` varchar(255) NOT NULL DEFAULT '',
  `linked_at` datetime NOT NULL,
  `last_used_at` datetime DEFAULT NULL,
  PRIMARY KEY (`identity_id`),
  UNIQUE KEY `provider_subject` (`provider_id`, `subject`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
