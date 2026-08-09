-- Run after replacing __PUBLIC_FQDN__ if not using scripts/install.sh.
INSERT INTO vicidial_campaigns
 (campaign_id,campaign_name,active,dial_method,auto_dial_level,campaign_allow_inbound,closer_campaigns,screen_labels,manual_dial_override,manual_dial_list_id,omit_phone_code)
VALUES
 ('INBOUND','Inbound Helpdesk','Y','INBOUND_MAN','1.000','Y',' CALLCENTER MARKETING ADMINISTRATION TECHNICAL ','FRC_INBOUND','ALLOW_ALL',1000,'Y'),
 ('OUTBOUND','Outbound Manual','Y','MANUAL','0','N','','--SYSTEM-SETTINGS--','ALLOW_ALL',1001,'Y')
ON DUPLICATE KEY UPDATE campaign_name=VALUES(campaign_name),active=VALUES(active),dial_method=VALUES(dial_method),auto_dial_level=VALUES(auto_dial_level),campaign_allow_inbound=VALUES(campaign_allow_inbound),closer_campaigns=VALUES(closer_campaigns),screen_labels=VALUES(screen_labels),manual_dial_override=VALUES(manual_dial_override),manual_dial_list_id=VALUES(manual_dial_list_id),omit_phone_code=VALUES(omit_phone_code);

INSERT INTO vicidial_lists (list_id,list_name,campaign_id,active)
VALUES (1000,'Inbound Helpdesk List','INBOUND','Y'),(1001,'Outbound Manual List','OUTBOUND','Y')
ON DUPLICATE KEY UPDATE list_name=VALUES(list_name),campaign_id=VALUES(campaign_id),active=VALUES(active);

UPDATE vicidial_lists SET campaign_id='OUTBOUND' WHERE list_id=998;
UPDATE vicidial_lists SET campaign_id='INBOUND' WHERE list_id=999;

INSERT INTO vicidial_inbound_groups
 (group_id,group_name,active,next_agent_call,call_time_id,moh_context,get_call_launch,web_form_address)
VALUES
 ('CALLCENTER','Call Center','Y','longest_wait_time','24hours','default','NONE','VARhttps://__PUBLIC_FQDN__/frcbd/customer_lookup.php?phone=--A--phone_number--B--&user=--A--user--B--&session_id=--A--session_id--B--&lead_id=--A--lead_id--B--'),
 ('MARKETING','Marketing','Y','longest_wait_time','24hours','default','NONE','VARhttps://__PUBLIC_FQDN__/frcbd/customer_lookup.php?phone=--A--phone_number--B--&user=--A--user--B--&session_id=--A--session_id--B--&lead_id=--A--lead_id--B--'),
 ('ADMINISTRATION','Administration','Y','longest_wait_time','24hours','default','NONE','VARhttps://__PUBLIC_FQDN__/frcbd/customer_lookup.php?phone=--A--phone_number--B--&user=--A--user--B--&session_id=--A--session_id--B--&lead_id=--A--lead_id--B--'),
 ('TECHNICAL','Technical Support','Y','longest_wait_time','24hours','default','NONE','VARhttps://__PUBLIC_FQDN__/frcbd/customer_lookup.php?phone=--A--phone_number--B--&user=--A--user--B--&session_id=--A--session_id--B--&lead_id=--A--lead_id--B--')
ON DUPLICATE KEY UPDATE group_name=VALUES(group_name),active='Y',next_agent_call=VALUES(next_agent_call),call_time_id='24hours',moh_context='default',get_call_launch='NONE',web_form_address=VALUES(web_form_address);
