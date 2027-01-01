#
# Container element relations (asft_section / asft_grid2 / asft_grid3).
# Children are tt_content records on the same page; tx_asft_children_* are
# the inline (IRRE) relation counters maintained by TYPO3 core.
#
# NOTE: deliberately no KEY/index on tx_asft_container_parent here.
# Verified on TYPO3 14.3 + SQLite: an added index on a newly added
# tt_content column makes the schema migrator rebuild tt_content from the
# old table definition, silently dropping the new columns and creating an
# index on a non-existent column (which then breaks DB introspection).
# The columns below are what matters; add an index manually on
# MySQL/MariaDB if a very large tt_content table ever needs it.
#
CREATE TABLE tt_content (
	tx_asft_container_parent int(11) unsigned DEFAULT '0' NOT NULL,
	tx_asft_container_column int(11) unsigned DEFAULT '0' NOT NULL,
	tx_asft_children_1 int(11) unsigned DEFAULT '0' NOT NULL,
	tx_asft_children_2 int(11) unsigned DEFAULT '0' NOT NULL,
	tx_asft_children_3 int(11) unsigned DEFAULT '0' NOT NULL
);
