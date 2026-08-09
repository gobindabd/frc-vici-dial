-- Copy this file, replace every uppercase placeholder below, review, and run against database `asterisk`.
-- Use unique numeric credentials. Do not commit the rendered file containing real passwords.
START TRANSACTION;

INSERT INTO phones
    (extension, dialplan_number, voicemail_id, server_ip, login, pass,
     protocol, active, fullname, template_id, conf_secret, is_webphone,
     codecs_list, codecs_with_template, webphone_auto_answer, webphone_settings)
VALUES
    ('__EXTENSION__', '__EXTENSION__', '__EXTENSION__', '__SERVER_IP__',
     '__EXTENSION__', '__PHONE_PASSWORD__', 'SIP', 'Y', '__FULL_NAME__',
     'frm_webphone', '__REGISTRATION_SECRET__', 'Y', 'opus,ulaw,alaw', '1', 'Y',
     'VICIPHONE_SETTINGS')
ON DUPLICATE KEY UPDATE
    dialplan_number=VALUES(dialplan_number), voicemail_id=VALUES(voicemail_id),
    server_ip=VALUES(server_ip), login=VALUES(login), protocol='SIP', active='Y',
    fullname=VALUES(fullname),
    template_id='frm_webphone', is_webphone='Y', codecs_list=VALUES(codecs_list),
    codecs_with_template='1', webphone_auto_answer='Y',
    webphone_settings='VICIPHONE_SETTINGS';

INSERT INTO vicidial_users
    (user, pass, full_name, user_level, user_group, active,
     agent_choose_ingroups, agentcall_manual)
VALUES
    ('__AGENT_USER__', '__AGENT_PASSWORD__', '__FULL_NAME__', 1,
     '__USER_GROUP__', 'Y', '1', '0')
ON DUPLICATE KEY UPDATE
    full_name=VALUES(full_name), user_level=VALUES(user_level),
    user_group=VALUES(user_group), active='Y', agent_choose_ingroups='1';

COMMIT;

SELECT extension, dialplan_number, server_ip, login, protocol, active, fullname
FROM phones WHERE extension='__EXTENSION__';
SELECT user, full_name, user_level, user_group, active, agent_choose_ingroups, agentcall_manual
FROM vicidial_users WHERE user='__AGENT_USER__';
