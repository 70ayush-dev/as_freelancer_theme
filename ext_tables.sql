#
# AS Freelancer Theme database schema additions.
# tt_content columns come from TCA/default schema (no CREATE TABLE tt_content here:
# merging with EXT:container's index breaks SQLite on existing instances).
#

CREATE TABLE tx_asft_item (
	uid_foreign int(11) unsigned DEFAULT '0' NOT NULL,
	tablename varchar(255) DEFAULT '' NOT NULL,
	fieldname varchar(255) DEFAULT '' NOT NULL,
	title varchar(255) DEFAULT '' NOT NULL,
	subtitle varchar(255) DEFAULT '' NOT NULL,
	bodytext text,
	tags varchar(255) DEFAULT '' NOT NULL,
	category varchar(100) DEFAULT '' NOT NULL,
	category_label varchar(100) DEFAULT '' NOT NULL,
	featured smallint(5) unsigned DEFAULT '0' NOT NULL,
	link varchar(1024) DEFAULT '' NOT NULL,
	link_label varchar(255) DEFAULT '' NOT NULL,
	image int(11) unsigned DEFAULT '0' NOT NULL
);

CREATE TABLE tx_asft_project (
	title varchar(255) DEFAULT '' NOT NULL,
	slug varchar(255) DEFAULT '' NOT NULL,
	teaser text,
	description mediumtext,
	client varchar(255) DEFAULT '' NOT NULL,
	year varchar(32) DEFAULT '' NOT NULL,
	services varchar(255) DEFAULT '' NOT NULL,
	category varchar(100) DEFAULT '' NOT NULL,
	link varchar(1024) DEFAULT '' NOT NULL,
	main_image int(11) unsigned DEFAULT '0' NOT NULL,
	gallery_images int(11) unsigned DEFAULT '0' NOT NULL,
	results text,
	featured smallint(5) unsigned DEFAULT '0' NOT NULL,
	seo_title varchar(255) DEFAULT '' NOT NULL,
	seo_description text,
	og_image int(11) unsigned DEFAULT '0' NOT NULL
);
