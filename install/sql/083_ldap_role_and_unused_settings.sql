-- A role for users that LDAP sign-in creates. Until now a first-time
-- directory user was created without a role, so the login was refused
-- until an administrator added one. The value is a role's id name (the
-- `value` in gacl_aro_groups, such as normal or guest), or empty to keep
-- that behaviour. System Configuration offers every role except
-- Administrator. Empty by default, so nothing changes until it is set.

INSERT INTO `config` (`config_name`, `config_value`, `config_group`, `config_type`)
  SELECT 'ldap_default_role', '', 'ldap', 'select' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `config` WHERE `config_name` = 'ldap_default_role');

-- Two settings that did nothing, removed with their stored values:
--
-- "Full LDAP Connect String" (ldap_complete_string, added by migration 034)
-- was meant to override the other LDAP settings, but the code stopped
-- reading it in web2Project 3.0.
--
-- The "Show Parent Tasks Expanded by Default" preference (TASKSEXPANDED,
-- default added by migration 039) was saved but never used to show the
-- task list, and the code that read it is gone.

DELETE FROM `config` WHERE `config_name` = 'ldap_complete_string';
DELETE FROM `user_preferences` WHERE `pref_name` = 'TASKSEXPANDED';

-- Running this again changes nothing.
