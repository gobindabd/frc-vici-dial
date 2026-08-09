INSERT INTO vicidial_screen_labels
    (label_id, label_name, active, user_group,
     label_first_name, label_last_name, label_vendor_lead_code,
     label_address1, label_address2, label_city)
VALUES
    ('FRC_INBOUND', 'FRC Inbound Customer Fields', 'Y', '---ALL---',
     'First Name', 'Last Name', 'Customer ID',
     'Package', 'Package Status', 'Current Balance')
ON DUPLICATE KEY UPDATE
    label_name=VALUES(label_name), active='Y', user_group='---ALL---',
    label_first_name=VALUES(label_first_name), label_last_name=VALUES(label_last_name),
    label_vendor_lead_code=VALUES(label_vendor_lead_code),
    label_address1=VALUES(label_address1), label_address2=VALUES(label_address2),
    label_city=VALUES(label_city);

UPDATE vicidial_campaigns
SET screen_labels='FRC_INBOUND'
WHERE campaign_id='INBOUND';
