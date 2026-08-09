-- Convert standard agent phones to chan_sip WebRTC webphones.
-- Certificate files are installed separately by scripts/sync_webrtc_cert.sh.
INSERT INTO vicidial_conf_templates
    (template_id, template_name, template_contents, user_group)
VALUES
    ('frm_webphone', 'FRC chan_sip WebRTC webphone',
     'type=friend\nhost=dynamic\ncontext=default\nencryption=yes\navpf=yes\nicesupport=yes\ndirectmedia=no\ntransport=wss\nforce_avp=yes\ndtlsenable=yes\ndtlsverify=no\ndtlscertfile=/etc/asterisk/keys/__PUBLIC_FQDN__.crt\ndtlsprivatekey=/etc/asterisk/keys/__PUBLIC_FQDN__.key\ndtlssetup=actpass\nrtcp_mux=yes\nnat=force_rport,comedia',
     '---ALL---')
ON DUPLICATE KEY UPDATE
    template_name=VALUES(template_name), template_contents=VALUES(template_contents),
    user_group=VALUES(user_group);

UPDATE phones
SET protocol='SIP', is_webphone='Y', template_id='frm_webphone',
    use_external_server_ip='N', codecs_list='opus,ulaw,alaw', codecs_with_template='1',
    webphone_dialpad='TOGGLE_OFF', webphone_auto_answer='Y', webphone_dialbox='N',
    webphone_mute='Y', webphone_volume='Y', webphone_debug='N',
    webphone_settings='VICIPHONE_SETTINGS', conf_qualify='Y',
    conf_secret=IF(conf_secret IS NULL OR LENGTH(conf_secret)<8 OR conf_secret IN ('test','1234'),
        CONCAT(SUBSTRING(MD5(CONCAT(UUID(),extension,RAND())),1,8),
               UPPER(SUBSTRING(MD5(CONCAT(RAND(),UUID(),extension)),1,8)),'9a'),
        conf_secret)
WHERE active='Y' AND user_group='AGENTS';

UPDATE system_settings
SET default_webphone='1',
    webphone_url=IF(LENGTH(webphone_url)>5,webphone_url,'https://phone.viciphone.com/viciphone.php');

UPDATE servers SET rebuild_conf_files='Y' WHERE active='Y';

SELECT protocol,is_webphone,template_id,COUNT(*) phones
FROM phones WHERE active='Y' AND user_group='AGENTS'
GROUP BY protocol,is_webphone,template_id;
