-- Give every current and future member of the AGENTS user group the same UI visibility.
-- Per-user Agent Call Log View Override should normally remain DISABLED so this group policy applies.
UPDATE vicidial_user_groups
SET agent_status_view_time='Y',
    agent_call_log_view='Y'
WHERE user_group='AGENTS';

SELECT user_group, agent_status_viewable_groups,
       agent_status_view_time, agent_call_log_view
FROM vicidial_user_groups
WHERE user_group='AGENTS';
