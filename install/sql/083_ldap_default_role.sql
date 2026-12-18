-- A role for users that LDAP sign-in creates. Until now a first-time
-- directory user was created without a role, so the login was refused
-- until an administrator added one. The value is a role's id name (the
-- `value` in gacl_aro_groups, such as normal or guest), or empty to keep
-- that behaviour. System Configuration offers every role except
-- Administrator. Empty by default, so nothing changes until it is set.
--
-- Running this again changes nothing.

INSERT INTO `config` (`config_name`, `config_value`, `config_group`, `config_type`)
  SELECT 'ldap_default_role', '', 'ldap', 'select' FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `config` WHERE `config_name` = 'ldap_default_role');
