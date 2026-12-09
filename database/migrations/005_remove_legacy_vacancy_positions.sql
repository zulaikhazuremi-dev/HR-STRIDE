-- The vacancy module now uses positions and position_establishments.
-- Migration 004 copies any records from the earlier temporary table first.
DROP TABLE IF EXISTS vacancy_positions;
