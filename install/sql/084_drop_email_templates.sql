-- The email_templates table (migration 053) was never used: nothing in
-- core reads or writes it. Drop it. Migrations 053, 057 and 061 stay, so
-- an upgrade from an older version still creates and alters the table
-- before this drop.
--
-- DROP TABLE IF EXISTS, so running this again changes nothing.

DROP TABLE IF EXISTS `email_templates`;
