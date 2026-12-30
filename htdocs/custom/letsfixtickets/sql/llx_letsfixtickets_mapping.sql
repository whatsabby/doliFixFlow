CREATE TABLE llx_letsfixtickets_mapping (
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    entity integer NOT NULL DEFAULT 1,
    source_system varchar(64) NOT NULL,
    source_entity varchar(64) NOT NULL,
    source_id varchar(128) NOT NULL,
    target_type varchar(64) NOT NULL,
    target_id integer NOT NULL,
    date_created datetime NOT NULL,
    date_updated datetime NULL,
    status integer NOT NULL DEFAULT 1
) ENGINE=innodb;
