CREATE TABLE llx_letsfixtickets_idempotency (
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    entity integer NOT NULL DEFAULT 1,
    idem_key varchar(128) NOT NULL,
    operation varchar(255) NOT NULL,
    payload_hash varchar(64) NOT NULL,
    response mediumtext NOT NULL,
    date_created datetime NOT NULL
) ENGINE=innodb;
