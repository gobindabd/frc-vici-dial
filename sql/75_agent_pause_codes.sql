-- Native VICIdial pause reasons for agent break/lunch reporting.
-- FORCE requires agents to select a reason whenever they pause.
UPDATE vicidial_campaigns
SET agent_pause_codes_active='FORCE'
WHERE campaign_id IN ('INBOUND','OUTBOUND');

UPDATE vicidial_pause_codes
SET pause_code_name='5 Minute Break', billable='NO', time_limit=300,
    require_mgr_approval='NO'
WHERE campaign_id IN ('INBOUND','OUTBOUND') AND pause_code='BRK05';
INSERT INTO vicidial_pause_codes
    (pause_code,pause_code_name,billable,campaign_id,time_limit,require_mgr_approval)
SELECT 'BRK05','5 Minute Break','NO',c.campaign_id,300,'NO'
FROM vicidial_campaigns c
WHERE c.campaign_id IN ('INBOUND','OUTBOUND')
  AND NOT EXISTS (
    SELECT 1 FROM vicidial_pause_codes p
    WHERE p.campaign_id=c.campaign_id AND p.pause_code='BRK05'
  );

UPDATE vicidial_pause_codes
SET pause_code_name='10 Minute Break', billable='NO', time_limit=600,
    require_mgr_approval='NO'
WHERE campaign_id IN ('INBOUND','OUTBOUND') AND pause_code='BRK10';
INSERT INTO vicidial_pause_codes
    (pause_code,pause_code_name,billable,campaign_id,time_limit,require_mgr_approval)
SELECT 'BRK10','10 Minute Break','NO',c.campaign_id,600,'NO'
FROM vicidial_campaigns c
WHERE c.campaign_id IN ('INBOUND','OUTBOUND')
  AND NOT EXISTS (
    SELECT 1 FROM vicidial_pause_codes p
    WHERE p.campaign_id=c.campaign_id AND p.pause_code='BRK10'
  );

UPDATE vicidial_pause_codes
SET pause_code_name='20 Minute Break', billable='NO', time_limit=1200,
    require_mgr_approval='NO'
WHERE campaign_id IN ('INBOUND','OUTBOUND') AND pause_code='BRK20';
INSERT INTO vicidial_pause_codes
    (pause_code,pause_code_name,billable,campaign_id,time_limit,require_mgr_approval)
SELECT 'BRK20','20 Minute Break','NO',c.campaign_id,1200,'NO'
FROM vicidial_campaigns c
WHERE c.campaign_id IN ('INBOUND','OUTBOUND')
  AND NOT EXISTS (
    SELECT 1 FROM vicidial_pause_codes p
    WHERE p.campaign_id=c.campaign_id AND p.pause_code='BRK20'
  );

UPDATE vicidial_pause_codes
SET pause_code_name='30 Minute Break', billable='NO', time_limit=1800,
    require_mgr_approval='NO'
WHERE campaign_id IN ('INBOUND','OUTBOUND') AND pause_code='BRK30';
INSERT INTO vicidial_pause_codes
    (pause_code,pause_code_name,billable,campaign_id,time_limit,require_mgr_approval)
SELECT 'BRK30','30 Minute Break','NO',c.campaign_id,1800,'NO'
FROM vicidial_campaigns c
WHERE c.campaign_id IN ('INBOUND','OUTBOUND')
  AND NOT EXISTS (
    SELECT 1 FROM vicidial_pause_codes p
    WHERE p.campaign_id=c.campaign_id AND p.pause_code='BRK30'
  );

UPDATE vicidial_pause_codes
SET pause_code_name='60 Minute Break', billable='NO', time_limit=3600,
    require_mgr_approval='NO'
WHERE campaign_id IN ('INBOUND','OUTBOUND') AND pause_code='BRK60';
INSERT INTO vicidial_pause_codes
    (pause_code,pause_code_name,billable,campaign_id,time_limit,require_mgr_approval)
SELECT 'BRK60','60 Minute Break','NO',c.campaign_id,3600,'NO'
FROM vicidial_campaigns c
WHERE c.campaign_id IN ('INBOUND','OUTBOUND')
  AND NOT EXISTS (
    SELECT 1 FROM vicidial_pause_codes p
    WHERE p.campaign_id=c.campaign_id AND p.pause_code='BRK60'
  );

UPDATE vicidial_pause_codes
SET pause_code_name='90 Minute Break', billable='NO', time_limit=5400,
    require_mgr_approval='NO'
WHERE campaign_id IN ('INBOUND','OUTBOUND') AND pause_code='BRK90';
INSERT INTO vicidial_pause_codes
    (pause_code,pause_code_name,billable,campaign_id,time_limit,require_mgr_approval)
SELECT 'BRK90','90 Minute Break','NO',c.campaign_id,5400,'NO'
FROM vicidial_campaigns c
WHERE c.campaign_id IN ('INBOUND','OUTBOUND')
  AND NOT EXISTS (
    SELECT 1 FROM vicidial_pause_codes p
    WHERE p.campaign_id=c.campaign_id AND p.pause_code='BRK90'
  );

UPDATE vicidial_pause_codes
SET pause_code_name='Lunch Break', billable='NO', time_limit=0,
    require_mgr_approval='NO'
WHERE campaign_id IN ('INBOUND','OUTBOUND') AND pause_code='LUNCH';
INSERT INTO vicidial_pause_codes
    (pause_code,pause_code_name,billable,campaign_id,time_limit,require_mgr_approval)
SELECT 'LUNCH','Lunch Break','NO',c.campaign_id,0,'NO'
FROM vicidial_campaigns c
WHERE c.campaign_id IN ('INBOUND','OUTBOUND')
  AND NOT EXISTS (
    SELECT 1 FROM vicidial_pause_codes p
    WHERE p.campaign_id=c.campaign_id AND p.pause_code='LUNCH'
  );

UPDATE vicidial_pause_codes
SET pause_code_name='Meeting Break', billable='NO', time_limit=0,
    require_mgr_approval='NO'
WHERE campaign_id IN ('INBOUND','OUTBOUND') AND pause_code='MEET';
INSERT INTO vicidial_pause_codes
    (pause_code,pause_code_name,billable,campaign_id,time_limit,require_mgr_approval)
SELECT 'MEET','Meeting Break','NO',c.campaign_id,0,'NO'
FROM vicidial_campaigns c
WHERE c.campaign_id IN ('INBOUND','OUTBOUND')
  AND NOT EXISTS (
    SELECT 1 FROM vicidial_pause_codes p
    WHERE p.campaign_id=c.campaign_id AND p.pause_code='MEET'
  );

SELECT campaign_id,agent_pause_codes_active
FROM vicidial_campaigns WHERE campaign_id IN ('INBOUND','OUTBOUND');
SELECT campaign_id,pause_code,pause_code_name,time_limit
FROM vicidial_pause_codes
WHERE campaign_id IN ('INBOUND','OUTBOUND')
ORDER BY campaign_id,pause_code;
