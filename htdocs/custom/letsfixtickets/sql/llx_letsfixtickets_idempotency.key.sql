ALTER TABLE llx_letsfixtickets_idempotency
    ADD UNIQUE INDEX uk_letsfixtickets_idem (entity, idem_key);
