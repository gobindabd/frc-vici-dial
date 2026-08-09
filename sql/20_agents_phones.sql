-- Generates fresh numeric credentials. Query the final SELECT once and store it securely.
DROP TEMPORARY TABLE IF EXISTS frc_accounts;
CREATE TEMPORARY TABLE frc_accounts (extension VARCHAR(20) PRIMARY KEY, full_name VARCHAR(100));
INSERT INTO frc_accounts VALUES
('100','Help_Line1'),('101','Help_Line2'),('102','Help_Line3'),('103','Help_Line4'),
('500','MD_Sir'),('501','HR_Admin'),('200','NOC_1'),('201','NOC_2'),('519','Manager'),('619','Accounts'),('700','Marketing'),
('1001','Ullapara'),('1010','Shahzadpur'),('1020','Kodda'),('1030','Belkuchi'),('1040','Tarash'),('1050','Raiganj'),('1060','Pipulbaria'),('1070','Enayetpur'),('1080','Kamarkhanda'),('1090','Dhunat'),('1100','Hatikumrul'),('1110','Chandaikona'),('2001','E-COM_01'),('2002','E-COM_02');

INSERT INTO phones (extension,dialplan_number,voicemail_id,server_ip,login,pass,protocol,active,fullname,template_id)
SELECT extension,extension,extension,'__SERVER_IP__',extension,LPAD(FLOOR(RAND()*9000)+1000,4,'0'),'SIP','Y',full_name,'' FROM frc_accounts
ON DUPLICATE KEY UPDATE dialplan_number=VALUES(dialplan_number),voicemail_id=VALUES(voicemail_id),server_ip=VALUES(server_ip),protocol='SIP',active='Y',fullname=VALUES(fullname);

INSERT INTO vicidial_users (user,pass,full_name,user_level,user_group,active,agent_choose_ingroups)
SELECT extension,LPAD(FLOOR(RAND()*90000)+10000,5,'0'),full_name,1,'AGENTS','Y','1' FROM frc_accounts
ON DUPLICATE KEY UPDATE full_name=VALUES(full_name),user_level=1,user_group='AGENTS',active='Y',agent_choose_ingroups='1';

SELECT p.extension,p.fullname,p.pass AS sip_password,u.user,u.pass AS agent_password
FROM phones p JOIN vicidial_users u ON u.user=p.extension JOIN frc_accounts a ON a.extension=p.extension ORDER BY p.extension+0;
