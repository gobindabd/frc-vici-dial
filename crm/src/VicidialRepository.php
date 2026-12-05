<?php
declare(strict_types=1);

namespace FRC\CRM;

use PDO;

final class VicidialRepository
{
    public function __construct(private PDO $db) {}

    public function dashboard(): array
    {
        $agents = $this->db->query("SELECT
            COUNT(*) logged_in,
            SUM(status IN ('READY','CLOSER','QUEUE')) available,
            SUM(status='INCALL') on_call,
            SUM(status='PAUSED') paused,
            SUM(status='PAUSED' AND pause_code='LUNCH') lunch,
            SUM(status='PAUSED' AND pause_code LIKE 'BRK%') break_count,
            SUM(last_update_time < NOW() - INTERVAL 45 SECOND) disconnected
            FROM vicidial_live_agents")->fetch() ?: [];

        $calls = $this->db->query("SELECT
            SUM(direction='IN') inbound_calls,
            SUM(direction='OUT') outbound_calls,
            COUNT(*) total_calls,
            SUM(status NOT IN ('DROP','AB','N','NA')) answered,
            SUM(status IN ('DROP','AB')) dropped,
            SUM(length_in_sec) total_seconds,
            ROUND(AVG(NULLIF(length_in_sec,0))) avg_seconds
            FROM (
              SELECT 'OUT' direction,status,length_in_sec FROM vicidial_log
               WHERE call_date>=CURDATE() AND call_date<CURDATE()+INTERVAL 1 DAY
              UNION ALL
              SELECT 'IN',status,length_in_sec FROM vicidial_closer_log
               WHERE call_date>=CURDATE() AND call_date<CURDATE()+INTERVAL 1 DAY
            ) x")->fetch() ?: [];

        $queue = $this->db->query("SELECT
            SUM(call_type='IN' AND status IN ('LIVE','CLOSER','IVR')) waiting,
            SUM(call_type='IN') active_inbound,
            SUM(call_type IN ('OUT','OUTBALANCE')) active_outbound
            FROM vicidial_auto_calls")->fetch() ?: [];
        $recordings = (int)$this->db->query("SELECT COUNT(*) FROM recording_log WHERE start_time>=CURDATE() AND start_time<CURDATE()+INTERVAL 1 DAY")->fetchColumn();
        $hours = $this->db->query("SELECT HOUR(call_date) hour,SUM(direction='IN') inbound,SUM(direction='OUT') outbound,COUNT(*) calls
            FROM (
              SELECT call_date,'OUT' direction FROM vicidial_log WHERE call_date>=CURDATE()
              UNION ALL SELECT call_date,'IN' FROM vicidial_closer_log WHERE call_date>=CURDATE()
            ) h GROUP BY HOUR(call_date) ORDER BY hour")->fetchAll();
        return ['agents' => $agents, 'calls' => $calls, 'queue' => $queue, 'recordings' => $recordings, 'hours' => $hours, 'generated_at' => date('c')];
    }

    public function liveAgents(): array
    {
        return $this->db->query("SELECT la.user,u.full_name,u.user_group,la.campaign_id,la.extension,
            la.status,la.pause_code,la.conf_exten,la.channel,la.callerid,la.calls_today,
            la.last_state_change,la.last_call_time,la.last_call_finish,la.last_update_time,
            TIMESTAMPDIFF(SECOND,la.last_state_change,NOW()) state_seconds,
            TIMESTAMPDIFF(SECOND,la.last_update_time,NOW()) heartbeat_age,
            COALESCE(t.calls,0) calls_handled,COALESCE(t.talk_seconds,0) talk_seconds,
            COALESCE(ROUND(t.talk_seconds/NULLIF(t.calls,0)),0) avg_talk_seconds
          FROM vicidial_live_agents la
          JOIN vicidial_users u ON u.user=la.user
          LEFT JOIN (
            SELECT user,COUNT(*) calls,SUM(talk_sec) talk_seconds
            FROM vicidial_agent_log WHERE event_time>=CURDATE() GROUP BY user
          ) t ON t.user=la.user
          ORDER BY FIELD(la.status,'INCALL','READY','CLOSER','QUEUE','PAUSED'),u.full_name")->fetchAll();
    }

    public function liveCalls(): array
    {
        return $this->db->query("SELECT ac.auto_call_id,ac.call_type,ac.status,ac.campaign_id,
            ac.phone_number,ac.call_time,ac.server_ip,ac.channel,ac.callerid,ac.queue_position,
            la.user,u.full_name,la.conf_exten,la.extension,
            TIMESTAMPDIFF(SECOND,ac.call_time,NOW()) duration_seconds
          FROM vicidial_auto_calls ac
          LEFT JOIN vicidial_live_agents la ON la.lead_id=ac.lead_id OR la.uniqueid=ac.uniqueid
          LEFT JOIN vicidial_users u ON u.user=la.user
          ORDER BY ac.call_time")->fetchAll();
    }

    public function campaigns(): array
    {
        return $this->db->query("SELECT c.campaign_id,c.campaign_name,c.active,c.dial_method,c.auto_dial_level,c.hopper_level,
          COALESCE(a.logged_in,0) logged_in,COALESCE(a.available,0) available,COALESCE(a.on_call,0) on_call,COALESCE(a.paused,0) paused,
          COALESCE(h.leads,0) hopper_leads,COALESCE(d.calls,0) calls_today,COALESCE(d.answered,0) answered,
          COALESCE(d.drops,0) drops,COALESCE(d.avg_talk,0) avg_talk
          FROM vicidial_campaigns c
          LEFT JOIN (SELECT campaign_id,COUNT(*) logged_in,SUM(status IN ('READY','CLOSER','QUEUE')) available,
            SUM(status='INCALL') on_call,SUM(status='PAUSED') paused FROM vicidial_live_agents GROUP BY campaign_id) a ON a.campaign_id=c.campaign_id
          LEFT JOIN (SELECT campaign_id,COUNT(*) leads FROM vicidial_hopper GROUP BY campaign_id) h ON h.campaign_id=c.campaign_id
          LEFT JOIN (SELECT campaign_id,COUNT(*) calls,SUM(status NOT IN ('DROP','AB','N','NA')) answered,
            SUM(status IN ('DROP','AB')) drops,ROUND(AVG(NULLIF(length_in_sec,0))) avg_talk
            FROM vicidial_log WHERE call_date>=CURDATE() GROUP BY campaign_id) d ON d.campaign_id=c.campaign_id
          WHERE c.active='Y' ORDER BY c.campaign_id")->fetchAll();
    }

    public function agentPerformance(string $start, string $end): array
    {
        $stmt = $this->db->prepare("SELECT al.user,u.full_name,u.user_group,COUNT(*) calls,
          SUM(al.pause_sec) pause_seconds,SUM(al.wait_sec) wait_seconds,SUM(al.talk_sec) talk_seconds,
          SUM(al.dispo_sec) dispo_seconds,SUM(al.dead_sec) dead_seconds,
          SUM(CASE WHEN al.sub_status IN ('BRK05','BRK10','BRK20','BRK30','BRK60','BRK90') THEN al.pause_sec ELSE 0 END) break_seconds,
          SUM(CASE WHEN al.sub_status='LUNCH' THEN al.pause_sec ELSE 0 END) lunch_seconds,
          SUM(CASE WHEN al.sub_status='MEET' THEN al.pause_sec ELSE 0 END) meeting_seconds,
          ROUND(AVG(NULLIF(al.talk_sec,0))) avg_talk,MAX(al.talk_sec) max_talk,
          SUM(al.status IN ('SALE','SUCCESS')) successful
          FROM vicidial_agent_log al JOIN vicidial_users u ON u.user=al.user
          WHERE al.event_time>=:start AND al.event_time<:end
          GROUP BY al.user,u.full_name,u.user_group ORDER BY calls DESC LIMIT 500");
        $stmt->execute(['start' => $start, 'end' => $end]);
        return $stmt->fetchAll();
    }

    public function agentDetail(string $user, string $start, string $end): array
    {
        $profile = $this->db->prepare("SELECT u.user,u.full_name,u.user_group,u.user_level,
          la.campaign_id,la.extension,la.status,la.pause_code,la.last_state_change,la.last_update_time
          FROM vicidial_users u LEFT JOIN vicidial_live_agents la ON la.user=u.user WHERE u.user=:user LIMIT 1");
        $profile->execute(['user' => $user]);
        $stats = $this->db->prepare("SELECT COUNT(*) calls,SUM(pause_sec) pause_seconds,SUM(wait_sec) wait_seconds,
          SUM(talk_sec) talk_seconds,SUM(dispo_sec) dispo_seconds,SUM(dead_sec) dead_seconds,
          SUM(CASE WHEN sub_status IN ('BRK05','BRK10','BRK20','BRK30','BRK60','BRK90') THEN pause_sec ELSE 0 END) break_seconds,
          SUM(CASE WHEN sub_status='LUNCH' THEN pause_sec ELSE 0 END) lunch_seconds,
          SUM(CASE WHEN sub_status='MEET' THEN pause_sec ELSE 0 END) meeting_seconds,
          ROUND(AVG(NULLIF(talk_sec,0))) avg_talk,MAX(talk_sec) max_talk
          FROM vicidial_agent_log WHERE user=:user AND event_time>=:start AND event_time<:end");
        $stats->execute(['user' => $user, 'start' => $start, 'end' => $end]);
        $timeline = $this->db->prepare("SELECT event_time,status,sub_status,pause_sec,wait_sec,talk_sec,dispo_sec,lead_id,campaign_id
          FROM vicidial_agent_log WHERE user=:user AND event_time>=:start AND event_time<:end ORDER BY event_time DESC LIMIT 200");
        $timeline->execute(['user' => $user, 'start' => $start, 'end' => $end]);
        return ['profile' => $profile->fetch(), 'stats' => $stats->fetch(), 'timeline' => $timeline->fetchAll()];
    }

    public function callHistory(string $start, string $end, array $filters, int $page): array
    {
        $page = max(1, min(10000, $page));
        $limit = 50;
        $offset = ($page - 1) * $limit;
        $where = '';
        $params = ['start_out' => $start, 'end_out' => $end, 'start_in' => $start, 'end_in' => $end];
        if (!empty($filters['agent']) && preg_match('/^[A-Za-z0-9_.-]{1,20}$/', $filters['agent'])) {
            $where .= ' AND user=:agent'; $params['agent'] = $filters['agent'];
        }
        if (!empty($filters['phone']) && preg_match('/^[0-9+ -]{3,20}$/', $filters['phone'])) {
            $where .= ' AND phone_number LIKE :phone'; $params['phone'] = '%' . preg_replace('/\D/', '', $filters['phone']) . '%';
        }
        $whereIn = str_replace([':agent', ':phone'], [':agent_in', ':phone_in'], $where);
        if (isset($params['agent'])) $params['agent_in'] = $params['agent'];
        if (isset($params['phone'])) $params['phone_in'] = $params['phone'];
        $sql = "SELECT call_id,call_date,user,campaign_id,phone_number,status,length_in_sec,direction,queue_seconds,lead_id FROM (
          SELECT uniqueid call_id,call_date,user,campaign_id,phone_number,status,length_in_sec,'OUT' direction,0 queue_seconds,lead_id
          FROM vicidial_log WHERE call_date>=:start_out AND call_date<:end_out $where
          UNION ALL
          SELECT uniqueid,call_date,user,campaign_id,phone_number,status,length_in_sec,'IN',queue_seconds,lead_id
          FROM vicidial_closer_log WHERE call_date>=:start_in AND call_date<:end_in $whereIn
        ) calls ORDER BY call_date DESC LIMIT $limit OFFSET $offset";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'page' => $page, 'has_more' => $stmt->rowCount() === $limit];
    }

    public function recordings(string $start, string $end, int $page): array
    {
        $limit = 50; $offset = (max(1, $page) - 1) * $limit;
        $stmt = $this->db->prepare("SELECT r.recording_id,r.start_time,r.length_in_sec,r.filename,
                 r.lead_id,r.user,r.vicidial_id,COALESCE(l.phone_number,'') phone_number
          FROM recording_log r LEFT JOIN vicidial_list l ON l.lead_id=r.lead_id
          WHERE r.start_time>=:start AND r.start_time<:end
          ORDER BY r.start_time DESC LIMIT $limit OFFSET $offset");
        $stmt->execute(['start' => $start, 'end' => $end]);
        return $stmt->fetchAll();
    }

    public function recording(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT recording_id,start_time,length_in_sec,filename,location,lead_id,user,vicidial_id
          FROM recording_log WHERE recording_id=:id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function vendors(string $start, string $end): array
    {
        $stmt = $this->db->prepare("SELECT COALESCE((SELECT carrier_id FROM vicidial_server_carriers WHERE active='Y' LIMIT 1),'UNMAPPED') vendor,
          COUNT(*) calls,SUM(dialstatus='ANSWER') answered,SUM(dialstatus<>'ANSWER') failed,
          SUM(answered_time) answered_seconds,ROUND(AVG(NULLIF(answered_time,0))) acd,
          ROUND(100*SUM(dialstatus='ANSWER')/NULLIF(COUNT(*),0),1) asr
          FROM vicidial_carrier_log WHERE call_date>=:start AND call_date<:end");
        $stmt->execute(['start' => $start, 'end' => $end]);
        return $stmt->fetchAll();
    }

    public function system(): array
    {
        return $this->db->query("SELECT s.server_id,s.server_description,s.server_ip,s.active,s.active_asterisk_server,
          s.asterisk_version,s.channels_total,s.cpu_idle_percent,s.disk_usage,s.system_uptime,s.carrier_logging_active,
          su.last_update,TIMESTAMPDIFF(SECOND,su.last_update,NOW()) heartbeat_age
          FROM servers s LEFT JOIN server_updater su ON su.server_ip=s.server_ip ORDER BY s.server_id")->fetchAll();
    }

    public function attention(): array
    {
        $alerts = [];
        foreach ($this->liveAgents() as $agent) {
            if ((int)$agent['heartbeat_age'] > 45) {
                $alerts[] = ['severity'=>'critical','issue'=>'Agent disconnected','subject'=>$agent['full_name'],'value'=>$agent['heartbeat_age'].' seconds stale','opened_at'=>$agent['last_update_time']];
            }
            $limits = ['BRK05'=>300,'BRK10'=>600,'BRK20'=>1200,'BRK30'=>1800,'BRK60'=>3600,'BRK90'=>5400];
            if ($agent['status'] === 'PAUSED' && isset($limits[$agent['pause_code']]) && (int)$agent['state_seconds'] > $limits[$agent['pause_code']]) {
                $alerts[] = ['severity'=>'warning','issue'=>'Break over selected limit','subject'=>$agent['full_name'],'value'=>$agent['pause_code'].' · '.$agent['state_seconds'].' seconds','opened_at'=>$agent['last_state_change']];
            }
        }
        foreach ($this->liveCalls() as $call) {
            if ((int)$call['duration_seconds'] >= 7200) {
                $alerts[] = ['severity'=>'warning','issue'=>'Abnormally long call','subject'=>$call['full_name'] ?: $call['campaign_id'],'value'=>$call['duration_seconds'].' seconds','opened_at'=>$call['call_time']];
            }
        }
        return $alerts;
    }

    public function filters(): array
    {
        return [
            'agents' => $this->db->query("SELECT user,full_name FROM vicidial_users WHERE active='Y' ORDER BY full_name LIMIT 500")->fetchAll(),
            'campaigns' => $this->db->query("SELECT campaign_id,campaign_name FROM vicidial_campaigns WHERE active='Y' ORDER BY campaign_id")->fetchAll(),
        ];
    }
}
