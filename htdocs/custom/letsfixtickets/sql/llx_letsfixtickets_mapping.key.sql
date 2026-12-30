ALTER TABLE llx_letsfixtickets_mapping
    ADD UNIQUE INDEX uk_letsfixtickets_source (entity, source_system, source_entity, source_id);
ALTER TABLE llx_letsfixtickets_mapping
    ADD INDEX idx_letsfixtickets_target (entity, target_type, target_id);
