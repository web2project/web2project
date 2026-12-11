-- The update check (#576) keeps its results in config rows: the latest
-- release (available_version) and when it last checked. System
-- Configuration listed them as editable text boxes; they move to the group
-- internal, which it doesn't list, with the rows the check now adds
-- (install_id, available_version_security, available_version_url,
-- system_update_last_attempt). System Admin shows the results instead.
--
-- Running this again changes nothing.

UPDATE `config` SET `config_group` = 'internal'
  WHERE `config_name` IN ('available_version', 'system_update_last_check');
