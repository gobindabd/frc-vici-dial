-- Enable VICIdial's built-in agent-to-agent and agent-to-manager chat.
-- Customer-facing web chat is not configured by this file.
UPDATE system_settings SET allow_chats='1';

UPDATE vicidial_campaigns
SET allow_chats='Y'
WHERE campaign_id IN ('INBOUND','OUTBOUND');

UPDATE vicidial_user_groups
SET agent_allowed_chat_groups=' --ALL-GROUPS-- '
WHERE user_group='AGENTS';

SELECT allow_chats AS system_chat_enabled FROM system_settings;
SELECT campaign_id, active, allow_chats
FROM vicidial_campaigns WHERE campaign_id IN ('INBOUND','OUTBOUND');
SELECT user_group, agent_allowed_chat_groups
FROM vicidial_user_groups WHERE user_group='AGENTS';
