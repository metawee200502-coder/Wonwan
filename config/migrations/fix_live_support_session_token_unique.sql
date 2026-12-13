-- Allow users to start new live support sessions after closing old ones
-- Drop UNIQUE constraint on session_token if it exists (idx_token index remains)
ALTER TABLE `live_support_sessions` DROP INDEX `session_token`;
