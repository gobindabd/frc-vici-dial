-- Copy this file, replace every uppercase placeholder below, review, and run against database `asterisk`.
-- CAMPAIGN_ID: maximum 8 characters. LIST_ID: unused numeric ID.
-- For inbound plus manual outbound use INBOUND_MAN/Y/1.000/ALLOW_ALL.
-- For manual outbound only use MANUAL/N/0/ALLOW_ALL and leave CLOSER_CAMPAIGNS empty.
START TRANSACTION;

INSERT INTO vicidial_campaigns
    (campaign_id, campaign_name, active, dial_method, auto_dial_level,
     campaign_allow_inbound, closer_campaigns, local_call_time, dial_prefix, omit_phone_code,
     manual_dial_override, manual_dial_list_id, campaign_recording)
VALUES
    ('__CAMPAIGN_ID__', '__CAMPAIGN_NAME__', 'Y', '__DIAL_METHOD__', '__AUTO_DIAL_LEVEL__',
     '__ALLOW_INBOUND__', '__CLOSER_CAMPAIGNS__', '24hours', '9', 'Y',
     'ALLOW_ALL', __LIST_ID__, 'ONDEMAND')
ON DUPLICATE KEY UPDATE
    campaign_name=VALUES(campaign_name), active='Y', dial_method=VALUES(dial_method),
    auto_dial_level=VALUES(auto_dial_level), campaign_allow_inbound=VALUES(campaign_allow_inbound),
    closer_campaigns=VALUES(closer_campaigns), local_call_time=VALUES(local_call_time),
    dial_prefix=VALUES(dial_prefix), omit_phone_code=VALUES(omit_phone_code), manual_dial_override=VALUES(manual_dial_override),
    manual_dial_list_id=VALUES(manual_dial_list_id), campaign_recording=VALUES(campaign_recording);

INSERT INTO vicidial_lists (list_id, list_name, campaign_id, active)
VALUES (__LIST_ID__, '__LIST_NAME__', '__CAMPAIGN_ID__', 'Y')
ON DUPLICATE KEY UPDATE
    list_name=VALUES(list_name), campaign_id=VALUES(campaign_id), active='Y';

COMMIT;

SELECT campaign_id, campaign_name, active, dial_method, auto_dial_level,
       campaign_allow_inbound, closer_campaigns, manual_dial_override, manual_dial_list_id
FROM vicidial_campaigns WHERE campaign_id='__CAMPAIGN_ID__';
SELECT list_id, list_name, campaign_id, active
FROM vicidial_lists WHERE list_id=__LIST_ID__;
