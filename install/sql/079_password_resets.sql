-- Lost password (#443): instead of replacing a user's password and e-mailing
-- it, web2project e-mails a link to choose a new one. Each link carries a
-- random token; only its SHA-256 hash is stored here. A token works once and
-- expires after an hour (see w2p_Authenticators_PasswordReset).
--
-- CREATE TABLE IF NOT EXISTS, so running this again changes nothing.

CREATE TABLE IF NOT EXISTS `password_resets` (
  `reset_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reset_user` int(10) unsigned NOT NULL DEFAULT '0',
  `reset_token_hash` char(64) NOT NULL DEFAULT '',
  `reset_created` datetime NOT NULL,
  `reset_expires` datetime NOT NULL,
  PRIMARY KEY (`reset_id`),
  UNIQUE KEY `reset_token_hash` (`reset_token_hash`),
  KEY `reset_user` (`reset_user`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;
