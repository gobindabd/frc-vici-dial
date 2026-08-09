INSERT INTO vicidial_call_menu (menu_id,menu_name,menu_prompt,menu_timeout,menu_timeout_prompt,menu_invalid_prompt,menu_repeat,call_time_id,track_in_vdac,tracking_group,answer_signal)
VALUES ('HELPDESK_IVR','Main Helpdesk IVR','frc-main-menu',10,'NONE','invalid',2,'24hours',1,'CALLMENU','Y')
ON DUPLICATE KEY UPDATE menu_name=VALUES(menu_name),menu_prompt='frc-main-menu',menu_timeout=10,menu_invalid_prompt='invalid',menu_repeat=2,call_time_id='24hours';

INSERT INTO vicidial_call_menu_options
 (menu_id,option_value,option_description,option_route,option_route_value,option_route_value_context)
VALUES
 ('HELPDESK_IVR','0','Call Center','INGROUP','CALLCENTER','CID,LB,1000,INBOUND,880,,,,,'),
 ('HELPDESK_IVR','1','Marketing','INGROUP','MARKETING','CID,LB,1000,INBOUND,880,,,,,'),
 ('HELPDESK_IVR','2','Administration','INGROUP','ADMINISTRATION','CID,LB,1000,INBOUND,880,,,,,'),
 ('HELPDESK_IVR','3','Technical Support','INGROUP','TECHNICAL','CID,LB,1000,INBOUND,880,,,,,'),
 ('HELPDESK_IVR','TIMEOUT','No DTMF to Call Center','INGROUP','CALLCENTER','CID,LB,1000,INBOUND,880,,,,,'),
 ('HELPDESK_IVR','INVALID','Invalid after retries to Call Center','INGROUP','CALLCENTER','CID,LB,1000,INBOUND,880,,,,,')
ON DUPLICATE KEY UPDATE option_description=VALUES(option_description),option_route='INGROUP',option_route_value=VALUES(option_route_value),option_route_value_context=VALUES(option_route_value_context);

INSERT INTO vicidial_inbound_dids (did_pattern,did_description,did_active,did_route,menu_id,extension,server_ip)
VALUES ('__SIP_DID__','Main SIP DID __SIP_DID__','Y','CALLMENU','HELPDESK_IVR','9998811112','__SERVER_IP__')
ON DUPLICATE KEY UPDATE did_description=VALUES(did_description),did_active='Y',did_route='CALLMENU',menu_id='HELPDESK_IVR',server_ip=VALUES(server_ip);

INSERT INTO vicidial_server_carriers
 (carrier_id,carrier_name,registration_string,template_id,account_entry,protocol,globals_string,dialplan_entry,server_ip,active,carrier_description,user_group)
VALUES
 ('BTCL096','SIP __SIP_DID__',
  'register => __SIP_USERNAME__:__SIP_PASSWORD__@__SIP_PROVIDER_IP__:5060/__SIP_DID__','',
  '[BTCL096]\ntype=peer\ncontext=trunkinbound\nhost=__SIP_PROVIDER_IP__\nport=5060\nusername=__SIP_USERNAME__\nfromuser=__SIP_USERNAME__\nsecret=__SIP_PASSWORD__\ninsecure=port,invite\ndisallow=all\nallow=ulaw\nallow=alaw\ndtmfmode=rfc2833\nqualify=yes\nnat=force_rport,comedia',
  'SIP','',
  'exten => _90XXXXXXXXXX,1,AGI(agi://127.0.0.1:4577/call_log)\nexten => _90XXXXXXXXXX,n,Set(CALLERID(num)=__SIP_DID__)\nexten => _90XXXXXXXXXX,n,Dial(SIP/BTCL096/${EXTEN:1},60,tTo)\nexten => _90XXXXXXXXXX,n,Hangup()',
  '__SERVER_IP__','Y','Primary inbound/outbound SIP carrier','---ALL---')
ON DUPLICATE KEY UPDATE carrier_name=VALUES(carrier_name),registration_string=VALUES(registration_string),account_entry=VALUES(account_entry),protocol='SIP',dialplan_entry=VALUES(dialplan_entry),server_ip=VALUES(server_ip),active='Y';

-- Tell VICIdial's supported generator to rebuild extensions-vicidial.conf.
UPDATE servers SET rebuild_conf_files='Y' WHERE server_ip='__SERVER_IP__';
