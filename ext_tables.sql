#
# AS Freelancer Theme database schema additions.
# NOTE: No extra KEY/index on tt_content custom columns to keep TYPO3 14 + SQLite
# schema migration clean.
#
CREATE TABLE tt_content (
	tx_asft_items int(11) unsigned DEFAULT '0' NOT NULL,
	tx_asft_badge varchar(255) DEFAULT '' NOT NULL,
	tx_asft_rotating_words varchar(255) DEFAULT '' NOT NULL,
	tx_asft_header_line2 varchar(255) DEFAULT '' NOT NULL,
	tx_asft_marquee text,
	tx_asft_link varchar(1024) DEFAULT '' NOT NULL,
	tx_asft_link_label varchar(255) DEFAULT '' NOT NULL,
	tx_asft_link2 varchar(1024) DEFAULT '' NOT NULL,
	tx_asft_link2_label varchar(255) DEFAULT '' NOT NULL,
	tx_asft_show_filters smallint(5) unsigned DEFAULT '0' NOT NULL,
	tx_asft_item_limit int(11) unsigned DEFAULT '0' NOT NULL,
	tx_asft_category varchar(100) DEFAULT '' NOT NULL,
	tx_asft_container_parent int(11) unsigned DEFAULT '0' NOT NULL,
	tx_asft_container_column int(11) unsigned DEFAULT '0' NOT NULL,
	tx_asft_children_1 int(11) unsigned DEFAULT '0' NOT NULL,
	tx_asft_children_2 int(11) unsigned DEFAULT '0' NOT NULL,
	tx_asft_children_3 int(11) unsigned DEFAULT '0' NOT NULL
);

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
