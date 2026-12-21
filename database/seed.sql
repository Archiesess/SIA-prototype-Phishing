USE phishdefense;

-- Remove only this project's prior fixed demo rows, then insert the replacement set.
DELETE FROM activity_events WHERE campaign_id BETWEEN 9001 AND 9017;
DELETE FROM respondent WHERE id BETWEEN 9001 AND 9017;
DELETE FROM campaigns WHERE id BETWEEN 9001 AND 9017;
DELETE FROM members WHERE id BETWEEN 9001 AND 9017;
DELETE FROM templates WHERE id BETWEEN 9001 AND 9017;

-- Remove records using organizations outside the approved list.
DELETE FROM respondent WHERE organization NOT IN ('IbITS','Microsoft','AWS','GDG','CISCO','AsCII','ARK');
DELETE FROM members WHERE organization NOT IN ('IbITS','Microsoft','AWS','GDG','CISCO','AsCII','ARK');
DELETE FROM templates WHERE organization NOT IN ('IbITS','Microsoft','AWS','GDG','CISCO','AsCII','ARK');
DELETE FROM campaigns WHERE organization REGEXP '(^|, *)(IbITS|Microsoft|AWS|GDG|CISCO|AsCII|ARK)(, *|$)' = 0;

INSERT INTO templates (id,name,organization,subject,body_preview,red_flags_json) VALUES
(9001,'Account security notice','IbITS','Review your account safety notice','Disclosed practice message for an IbITS awareness exercise. Use fictional details only.',JSON_ARRAY('Unexpected urgency','Generic greeting','Check the sender and link')),
(9002,'Cloud workshop invitation','Microsoft','Review the cloud workshop invitation','Disclosed practice invitation for the PUP Microsoft Student Community.',JSON_ARRAY('Unexpected invitation','Verify the sender','Check the link destination')),
(9003,'Cloud lab update','AWS','Review the cloud lab update','Disclosed practice message for the AWS Cloud Club at PUP.',JSON_ARRAY('Unexpected request','Pressure to act quickly','Verify through a known channel')),
(9004,'Developer event notice','GDG','Review the developer event notice','Disclosed practice message for Google Developer Groups on Campus – PUP.',JSON_ARRAY('Unexpected request','Lookalike sender','Check the destination')),
(9005,'Network training reminder','CISCO','Review the network training reminder','Disclosed practice message for Cisco NetConnect PUP – Manila.',JSON_ARRAY('Unexpected urgency','Unfamiliar sender','Verify independently')),
(9006,'Computing community update','AsCII','Review the community update','Disclosed practice message for AsCII awareness training.',JSON_ARRAY('Unexpected request','Generic greeting','Check the link')),
(9007,'Research resource notice','ARK','Review the research resource notice','Disclosed practice message for AcademiTech Research and Knowledge.',JSON_ARRAY('Unexpected file or link','Urgent language','Verify the sender'));

INSERT INTO members (id,full_name,email,organization,department) VALUES
(9001,'Alex Sample','alex.sample@example.org','IbITS','Student'),(9002,'Casey Sample','casey.sample@example.org','Microsoft','Student'),
(9003,'Jordan Sample','jordan.sample@example.org','AWS','Student'),(9004,'Taylor Sample','taylor.sample@example.org','GDG','Student'),
(9005,'Morgan Sample','morgan.sample@example.org','CISCO','Student'),(9006,'Riley Sample','riley.sample@example.org','AsCII','Student'),
(9007,'Avery Sample','avery.sample@example.org','ARK','Student'),(9008,'Quinn Sample','quinn.sample@example.org','IbITS','Student'),
(9009,'Jamie Sample','jamie.sample@example.org','Microsoft','Student'),(9010,'Drew Sample','drew.sample@example.org','AWS','Student'),
(9011,'Parker Sample','parker.sample@example.org','GDG','Student'),(9012,'Skyler Sample','skyler.sample@example.org','CISCO','Student'),
(9013,'Robin Sample','robin.sample@example.org','AsCII','Student'),(9014,'Kai Sample','kai.sample@example.org','ARK','Student');

INSERT INTO campaigns (id,title,organization,scenario_type,template_id,status,created_by)
SELECT x.id,x.title,x.organization,x.scenario_type,x.template_id,'active',u.id FROM (
 SELECT 9001 id,'IbITS account safety practice' title,'IbITS' organization,'Account notice' scenario_type,9001 template_id UNION ALL
 SELECT 9002,'Microsoft cloud workshop practice','Microsoft','Workshop invitation',9002 UNION ALL
 SELECT 9003,'AWS lab update practice','AWS','Cloud lab notice',9003 UNION ALL
 SELECT 9004,'GDG event notice practice','GDG','Event notice',9004 UNION ALL
 SELECT 9005,'CISCO network reminder practice','CISCO','Training reminder',9005 UNION ALL
 SELECT 9006,'AsCII community update practice','AsCII','Community update',9006 UNION ALL
 SELECT 9007,'ARK research notice practice','ARK','Research resource',9007
) x CROSS JOIN (SELECT id FROM `user` WHERE role='admin' ORDER BY id LIMIT 1) u;

INSERT INTO respondent (id,full_name,organization,agreement_accepted,submitted_date,submitted_time,campaign_id) VALUES
(9001,'Practice Participant 01','IbITS',1,CURDATE(),'09:05:00',9001),(9002,'Practice Participant 02','Microsoft',1,CURDATE(),'09:20:00',9002),
(9003,'Practice Participant 03','AWS',1,DATE_SUB(CURDATE(),INTERVAL 1 DAY),'10:10:00',9003),(9004,'Practice Participant 04','GDG',1,DATE_SUB(CURDATE(),INTERVAL 1 DAY),'11:15:00',9004),
(9005,'Practice Participant 05','CISCO',1,DATE_SUB(CURDATE(),INTERVAL 2 DAY),'12:00:00',9005),(9006,'Practice Participant 06','AsCII',1,DATE_SUB(CURDATE(),INTERVAL 2 DAY),'13:10:00',9006),
(9007,'Practice Participant 07','ARK',1,DATE_SUB(CURDATE(),INTERVAL 3 DAY),'14:20:00',9007),(9008,'Practice Participant 08','IbITS',1,DATE_SUB(CURDATE(),INTERVAL 3 DAY),'15:30:00',9001),
(9009,'Practice Participant 09','Microsoft',1,DATE_SUB(CURDATE(),INTERVAL 4 DAY),'09:45:00',9002),(9010,'Practice Participant 10','AWS',1,DATE_SUB(CURDATE(),INTERVAL 4 DAY),'10:35:00',9003),
(9011,'Practice Participant 11','GDG',1,DATE_SUB(CURDATE(),INTERVAL 5 DAY),'11:25:00',9004),(9012,'Practice Participant 12','CISCO',1,DATE_SUB(CURDATE(),INTERVAL 5 DAY),'12:15:00',9005),
(9013,'Practice Participant 13','AsCII',1,DATE_SUB(CURDATE(),INTERVAL 6 DAY),'13:05:00',9006),(9014,'Practice Participant 14','ARK',1,DATE_SUB(CURDATE(),INTERVAL 6 DAY),'14:55:00',9007),(9015,'Practice Participant 15','IbITS',1,DATE_SUB(CURDATE(),INTERVAL 7 DAY),'15:40:00',9001);

INSERT INTO activity_events (campaign_id,participant_key,event_type,occurred_at) VALUES
(9001,SHA2('demo-1',256),'sent',DATE_SUB(NOW(),INTERVAL 7 DAY)),(9001,SHA2('demo-1',256),'opened_estimated',DATE_SUB(NOW(),INTERVAL 7 DAY)),(9001,SHA2('demo-1',256),'clicked',DATE_SUB(NOW(),INTERVAL 7 DAY)),
(9002,SHA2('demo-2',256),'sent',DATE_SUB(NOW(),INTERVAL 6 DAY)),(9002,SHA2('demo-2',256),'opened_estimated',DATE_SUB(NOW(),INTERVAL 6 DAY)),(9002,SHA2('demo-2',256),'submitted',DATE_SUB(NOW(),INTERVAL 6 DAY)),
(9003,SHA2('demo-3',256),'sent',DATE_SUB(NOW(),INTERVAL 5 DAY)),(9003,SHA2('demo-3',256),'opened_estimated',DATE_SUB(NOW(),INTERVAL 5 DAY)),(9003,SHA2('demo-3',256),'reported',DATE_SUB(NOW(),INTERVAL 5 DAY)),
(9004,SHA2('demo-4',256),'sent',DATE_SUB(NOW(),INTERVAL 4 DAY)),(9004,SHA2('demo-4',256),'clicked',DATE_SUB(NOW(),INTERVAL 4 DAY)),(9004,SHA2('demo-4',256),'lesson_completed',DATE_SUB(NOW(),INTERVAL 4 DAY)),
(9005,SHA2('demo-5',256),'sent',DATE_SUB(NOW(),INTERVAL 3 DAY)),(9006,SHA2('demo-6',256),'opened_estimated',DATE_SUB(NOW(),INTERVAL 2 DAY)),(9007,SHA2('demo-7',256),'lesson_completed',DATE_SUB(NOW(),INTERVAL 1 DAY));
