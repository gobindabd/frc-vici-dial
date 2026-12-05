<?php
declare(strict_types=1);

namespace FRC\CRM;

final class View
{
    private array $titles = [
        'dashboard' => ['Owner overview','Your contact center, at a glance.'],
        'live-agents' => ['Live agents','Every agent state, updated automatically.'],
        'live-calls' => ['Live calls','Calls and queues across the operation.'],
        'campaigns' => ['Campaign monitor','Readiness, traffic and dialer health.'],
        'agents' => ['Agent performance','Productivity and time allocation.'],
        'agent' => ['Agent intelligence','A focused performance timeline.'],
        'history' => ['Call history','Search inbound and outbound conversations.'],
        'recordings' => ['Recordings','Secure, permission-controlled playback.'],
        'vendors' => ['Carrier intelligence','Quality, volume and usage trends.'],
        'reports' => ['Management reports','Decision-ready operational metrics.'],
        'system' => ['System health','Infrastructure signals without shell access.'],
        'alerts' => ['Attention center','Exceptions that deserve owner attention.'],
        'audit' => ['Audit trail','Sensitive administrative actions.'],
        'settings' => ['CRM settings','Owner preferences and thresholds.'],
    ];

    public function __construct(private array $config, private Auth $auth) {}

    public function render(string $page, mixed $data, string $start, string $end): void
    {
        $user = $this->auth->user(); [$title,$subtitle] = $this->titles[$page];
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>' . Security::e($title) . ' · FRC Command Center</title><link rel="stylesheet" href="' . $this->base('/assets/app.css') . '"><link rel="stylesheet" href="' . $this->base('/assets/owner.css') . '"><link rel="stylesheet" href="' . $this->base('/assets/charts.css') . '"></head>';
        echo '<body data-page="' . Security::e($page) . '" data-base="' . Security::e($this->config['base_path']) . '">';
        echo '<div class="app-shell">' . $this->sidebar($page) . '<main class="workspace"><header class="topbar">';
        echo '<button class="icon-btn mobile-menu" data-menu aria-label="Open menu">☰</button><div class="page-title"><span class="eyebrow">FRC command center</span><h1>' . Security::e($title) . '</h1><p>' . Security::e($subtitle) . '</p></div>';
        echo '<div class="top-actions"><div class="live-pill"><i></i><span>Live system</span></div><div class="clock" data-clock>—</div><div class="owner-chip"><span>' . Security::e(strtoupper(substr($user['full_name'],0,1))) . '</span><div><b>' . Security::e($user['full_name']) . '</b><small>' . Security::e($user['role_name']) . '</small></div></div></div></header>';
        echo '<section class="content">';
        $this->content($page, $data, $start, $end);
        echo '</section></main></div><script src="' . $this->base('/assets/app.js') . '" defer></script></body></html>';
    }

    private function sidebar(string $page): string
    {
        $groups = [
            'Overview' => [['dashboard','Overview','⌂']],
            'Live monitoring' => [['live-agents','Live agents','◉'],['live-calls','Live calls','↗'],['campaigns','Campaigns','▦']],
            'Intelligence' => [['agents','Agent performance','◎'],['history','Call history','≡'],['recordings','Recordings','▶'],['vendors','Vendors','◇'],['reports','Reports','▥']],
            'Control' => [['system','System health','⌁'],['alerts','Attention center','△'],['audit','Audit trail','✓'],['settings','Settings','⚙']],
        ];
        $html = '<aside class="sidebar"><div class="brand"><img src="' . $this->base('/assets/frc-logo.png') . '" alt="FRC"><div><b>Command</b><span>Center</span></div></div><nav>';
        foreach ($groups as $label => $items) {
            $html .= '<span class="nav-label">' . Security::e($label) . '</span>';
            foreach ($items as [$key,$text,$icon]) {
                $html .= '<a class="nav-item ' . ($page === $key ? 'active' : '') . '" href="?page=' . $key . '"><i>' . $icon . '</i><span>' . Security::e($text) . '</span></a>';
            }
        }
        $html .= '</nav><div class="sidebar-foot"><div class="owner-mode"><i>◆</i><div><b>Owner mode</b><span>Full operational view</span></div></div><form method="post" action="?action=logout"><input type="hidden" name="csrf" value="' . Security::csrf() . '"><button type="submit">Sign out ↗</button></form></div></aside>';
        return $html;
    }

    private function content(string $page, mixed $data, string $start, string $end): void
    {
        match ($page) {
            'dashboard' => $this->dashboard($data),
            'live-agents' => $this->liveAgents($data),
            'live-calls' => $this->liveCalls($data),
            'campaigns' => $this->campaigns($data),
            'agents', 'reports' => $this->performance($data, $start, $end, $page),
            'agent' => $this->agent($data, $start, $end),
            'history' => $this->history($data, $start, $end),
            'recordings' => $this->recordings($data, $start, $end),
            'vendors' => $this->vendors($data, $start, $end),
            'system' => $this->system($data),
            'alerts' => $this->simpleTable('Active and recent alerts', $data, 'No alerts have been generated yet.'),
            'audit' => $this->simpleTable('Recent owner and administrator actions', $data, 'No audit events are available.'),
            'settings' => $this->settingsForm($data),
        };
    }

    private function dashboard(array $d): void
    {
        $a=$d['agents']; $c=$d['calls']; $q=$d['queue'];
        $cards = [
            ['Agents online',$a['logged_in']??0,'Live workforce','blue'],
            ['Available',$a['available']??0,'Ready for customers','green'],
            ['On calls',$a['on_call']??0,'Conversations now','violet'],
            ['Paused',$a['paused']??0,'Break + lunch','amber'],
            ['Calls today',$c['total_calls']??0,'Inbound + outbound','blue'],
            ['Answered',$c['answered']??0,'Completed connections','green'],
            ['Waiting',$q['waiting']??0,'In queue now','amber'],
            ['Talk time',$this->duration((int)($c['total_seconds']??0)),'Avg '.$this->duration((int)($c['avg_seconds']??0)),'violet'],
        ];
        echo '<div class="welcome-banner"><div><span class="eyebrow">Owner briefing · ' . date('l, d F') . '</span><h2>Good ' . $this->dayPart() . '. Your operation is <em>' . (((int)($a['disconnected']??0)>0) ? 'asking for attention.' : 'running smoothly.') . '</em></h2><p>Live decisions begin with a clear signal. This view refreshes automatically.</p></div><div class="pulse-orb"><span>' . (int)($a['logged_in']??0) . '</span><small>agents live</small></div></div>';
        echo '<div class="kpi-grid" data-dashboard-cards>';
        foreach($cards as [$label,$value,$meta,$tone]) echo $this->card($label,$value,$meta,$tone);
        $totalCalls=max(1,(int)($c['total_calls']??0)); $answeredPct=(int)round(100*(int)($c['answered']??0)/$totalCalls);
        $directionTotal=max(1,(int)($c['inbound_calls']??0)+(int)($c['outbound_calls']??0)); $inboundPct=(int)round(100*(int)($c['inbound_calls']??0)/$directionTotal);
        $agentTotal=max(1,(int)($a['logged_in']??0)); $availablePct=(int)round(100*(int)($a['available']??0)/$agentTotal);
        echo '</div><div class="insight-grid">'.$this->donut('Connection quality',$answeredPct,'Answered',(int)($c['answered']??0),(int)($c['dropped']??0),'Answered','Dropped','green');
        echo $this->donut('Call direction',$inboundPct,'Inbound',(int)($c['inbound_calls']??0),(int)($c['outbound_calls']??0),'Inbound','Outbound','blue');
        echo $this->donut('Agent readiness',$availablePct,'Available',(int)($a['available']??0),max(0,(int)($a['logged_in']??0)-(int)($a['available']??0)),'Available','Other states','violet').'</div>';
        echo '<div class="dashboard-grid"><section class="panel chart-panel"><div class="panel-head"><div><span class="eyebrow">Traffic pulse</span><h3>Calls by hour</h3></div><div class="chart-legend"><span><i class="in"></i>Inbound</span><span><i class="out"></i>Outbound</span></div></div><div class="hour-chart" data-hour-chart>' . $this->bars($d['hours']) . '</div></section>';
        echo '<section class="panel"><div class="panel-head"><div><span class="eyebrow">Workforce now</span><h3>Status distribution</h3></div><a href="?page=live-agents">Open live view →</a></div>';
        echo '<div class="status-stack">' . $this->statusRow('Available',(int)($a['available']??0),'green') . $this->statusRow('On call',(int)($a['on_call']??0),'violet') . $this->statusRow('Break',(int)($a['break_count']??0),'amber') . $this->statusRow('Lunch',(int)($a['lunch']??0),'blue') . $this->statusRow('Disconnected',(int)($a['disconnected']??0),'red') . '</div></section></div>';
        echo '<div class="quick-grid"><a href="?page=live-agents"><i>◉</i><div><b>Live agents</b><span>Watch every state</span></div><em>→</em></a><a href="?page=agents"><i>◎</i><div><b>Performance</b><span>Compare productivity</span></div><em>→</em></a><a href="?page=vendors"><i>◇</i><div><b>Carrier health</b><span>Quality and usage</span></div><em>→</em></a></div>';
    }

    private function liveAgents(array $rows): void
    {
        echo $this->liveToolbar('Live workforce', count($rows) . ' agents connected', 'live-agents');
        echo '<section class="panel table-panel"><div class="table-wrap"><table data-live-table="agents"><thead><tr><th>Agent</th><th>Campaign</th><th>Status</th><th>State time</th><th>Extension</th><th>Calls</th><th>Talk time</th><th>Last signal</th></tr></thead><tbody>';
        foreach($rows as $r) echo $this->agentRow($r);
        echo '</tbody></table></div></section>';
    }

    private function liveCalls(array $rows): void
    {
        echo $this->liveToolbar('Calls in motion', count($rows) . ' active call records', 'live-calls');
        echo '<section class="panel table-panel"><div class="table-wrap"><table data-live-table="calls"><thead><tr><th>Agent</th><th>Direction</th><th>Campaign</th><th>Customer</th><th>Status</th><th>Duration</th><th>Server</th><th>Channel</th></tr></thead><tbody>';
        if(!$rows) echo '<tr><td colspan="8" class="empty">No active calls right now.</td></tr>';
        foreach($rows as $r) echo '<tr><td><b>'.Security::e($r['full_name']?:'Waiting').'</b><small>'.Security::e($r['user']?:'Unassigned').'</small></td><td>'.$this->badge($r['call_type']).'</td><td>'.Security::e($r['campaign_id']).'</td><td class="mono">'.Security::e($this->phone($r['phone_number'])).'</td><td>'.$this->badge($r['status']).'</td><td>'.$this->duration((int)$r['duration_seconds']).'</td><td>'.Security::e($r['server_ip']).'</td><td class="truncate">'.Security::e($r['channel']).'</td></tr>';
        echo '</tbody></table></div></section>';
    }

    private function campaigns(array $rows): void
    {
        echo '<div class="campaign-grid">';
        foreach($rows as $r) {
            $answerRate=(int)$r['calls_today'] ? round(100*(int)$r['answered']/(int)$r['calls_today']) : 0;
            echo '<article class="campaign-card"><div class="campaign-top"><span class="status-dot green"></span><div><h3>'.Security::e($r['campaign_name']).'</h3><small>'.Security::e($r['campaign_id'].' · '.$r['dial_method']).'</small></div><span class="dial-level">'.$r['auto_dial_level'].'×</span></div>';
            echo '<div class="campaign-numbers"><div><b>'.$r['logged_in'].'</b><span>Agents</span></div><div><b>'.$r['available'].'</b><span>Ready</span></div><div><b>'.$r['on_call'].'</b><span>On call</span></div><div><b>'.$r['paused'].'</b><span>Paused</span></div></div>';
            echo '<div class="metric-line"><span>Answer rate</span><b>'.$answerRate.'%</b></div><div class="progress"><i style="width:'.$answerRate.'%"></i></div><div class="campaign-foot"><span>'.$r['calls_today'].' calls today</span><span>'.$r['hopper_leads'].' in hopper</span><span>'.$this->duration((int)$r['avg_talk']).' avg</span></div></article>';
        }
        echo '</div>';
    }

    private function performance(array $rows,string $start,string $end,string $page): void
    {
        echo $this->dateToolbar($start,$end,$page, $this->auth->can('reports.export') ? '?export=agents' : '');
        $talk=array_sum(array_column($rows,'talk_seconds')); $calls=array_sum(array_column($rows,'calls'));
        echo '<div class="kpi-grid compact">'.$this->card('Agents measured',count($rows),'Selected period','blue').$this->card('Calls handled',$calls,'All outcomes','green').$this->card('Total talk',$this->duration($talk),'Connected time','violet').$this->card('Average talk',$this->duration($calls?(int)($talk/$calls):0),'Per handled call','amber').'</div>';
        echo '<section class="panel table-panel"><div class="panel-head"><div><span class="eyebrow">Team comparison</span><h3>Agent performance</h3></div></div><div class="table-wrap"><table><thead><tr><th>Agent</th><th>Calls</th><th>Talk</th><th>Average</th><th>Wait</th><th>Break</th><th>Lunch</th><th>Total pause</th><th>Disposition</th><th>Success</th></tr></thead><tbody>';
        if(!$rows) echo '<tr><td colspan="10" class="empty">No activity in the selected period.</td></tr>';
        foreach($rows as $r) echo '<tr><td><a class="agent-link" href="?page=agent&amp;user='.rawurlencode($r['user']).'"><span>'.Security::e(strtoupper(substr($r['full_name'],0,1))).'</span><div><b>'.Security::e($r['full_name']).'</b><small>'.Security::e($r['user'].' · '.$r['user_group']).'</small></div></a></td><td><b>'.$r['calls'].'</b></td><td>'.$this->duration((int)$r['talk_seconds']).'</td><td>'.$this->duration((int)$r['avg_talk']).'</td><td>'.$this->duration((int)$r['wait_seconds']).'</td><td>'.$this->duration((int)$r['break_seconds']).'</td><td>'.$this->duration((int)$r['lunch_seconds']).'</td><td>'.$this->duration((int)$r['pause_seconds']).'</td><td>'.$this->duration((int)$r['dispo_seconds']).'</td><td>'.$r['successful'].'</td></tr>';
        echo '</tbody></table></div></section>';
    }

    private function agent(array $d,string $start,string $end): void
    {
        $p=$d['profile']; if(!$p){ echo '<div class="empty-state"><h2>Agent not found</h2></div>'; return; }
        $s=$d['stats']; echo $this->dateToolbar($start,$end,'agent','');
        echo '<section class="agent-hero"><div class="avatar-xl">'.Security::e(strtoupper(substr($p['full_name'],0,1))).'</div><div><span class="eyebrow">Individual intelligence</span><h2>'.Security::e($p['full_name']).'</h2><p>'.Security::e($p['user'].' · '.$p['user_group'].' · '.($p['campaign_id']?:'Offline')).'</p></div><div class="agent-live">'.$this->badge($p['status']?:'LOGOUT').'<small>'.Security::e($p['extension']?:'No live extension').'</small></div></section>';
        echo '<div class="kpi-grid compact">'.$this->card('Calls',$s['calls']??0,'Selected period','blue').$this->card('Talk time',$this->duration((int)($s['talk_seconds']??0)),'Connected','green').$this->card('Break / lunch',$this->duration((int)($s['break_seconds']??0)).' / '.$this->duration((int)($s['lunch_seconds']??0)),'Selected pause reasons','amber').$this->card('Average talk',$this->duration((int)($s['avg_talk']??0)),'Per call','violet').'</div>';
        echo '<section class="panel"><div class="panel-head"><div><span class="eyebrow">Activity story</span><h3>Agent timeline</h3></div></div><div class="timeline">';
        foreach($d['timeline'] as $r) echo '<div class="timeline-item"><i></i><time>'.date('d M · h:i A',strtotime($r['event_time'])).'</time><div><b>'.Security::e($r['status']?:($r['sub_status']?:'Activity')).'</b><span>Talk '.$this->duration((int)$r['talk_sec']).' · Wait '.$this->duration((int)$r['wait_sec']).' · Pause '.$this->duration((int)$r['pause_sec']).'</span></div></div>';
        if(!$d['timeline']) echo '<div class="empty">No timeline activity for this period.</div>'; echo '</div></section>';
    }

    private function history(array $d,string $start,string $end): void
    {
        echo $this->dateToolbar($start,$end,'history',$this->auth->can('reports.export')?'?export=calls':'',true);
        echo '<section class="panel table-panel"><div class="table-wrap"><table><thead><tr><th>Time</th><th>Direction</th><th>Agent</th><th>Campaign</th><th>Customer</th><th>Outcome</th><th>Duration</th><th>Queue</th><th>Call ID</th></tr></thead><tbody>';
        if(!$d['rows']) echo '<tr><td colspan="9" class="empty">No calls match the selected filters.</td></tr>';
        foreach($d['rows'] as $r) echo '<tr><td><b>'.date('d M',strtotime($r['call_date'])).'</b><small>'.date('h:i:s A',strtotime($r['call_date'])).'</small></td><td>'.$this->badge($r['direction']).'</td><td>'.Security::e($r['user']).'</td><td>'.Security::e($r['campaign_id']).'</td><td class="mono">'.Security::e($this->phone($r['phone_number'])).'</td><td>'.$this->badge($r['status']).'</td><td>'.$this->duration((int)$r['length_in_sec']).'</td><td>'.$this->duration((int)$r['queue_seconds']).'</td><td class="mono small">'.Security::e($r['call_id']).'</td></tr>';
        echo '</tbody></table></div></section>';
    }

    private function recordings(array $rows,string $start,string $end): void
    {
        echo $this->dateToolbar($start,$end,'recordings','');
        echo '<section class="panel table-panel"><div class="table-wrap"><table><thead><tr><th>Recorded</th><th>Agent</th><th>Mobile number</th><th>Lead</th><th>Call ID</th><th>Duration</th><th>Playback</th></tr></thead><tbody>';
        if(!$rows) echo '<tr><td colspan="7" class="empty">No recordings exist in this period. Campaign recording is enabled for every agent call.</td></tr>';
        foreach($rows as $r) { $play=(($this->auth->user()['access_recordings']??'0')==='1')?'<audio controls preload="none" src="?recording='.$r['recording_id'].'"></audio>':'<span class="locked">Permission required</span>'; echo '<tr><td>'.Security::e($r['start_time']).'</td><td>'.Security::e($r['user']).'</td><td class="mono">'.Security::e($this->phone((string)$r['phone_number'])).'</td><td>'.$r['lead_id'].'</td><td class="mono">'.Security::e($r['vicidial_id']).'</td><td>'.$this->duration((int)$r['length_in_sec']).'</td><td>'.$play.'</td></tr>'; }
        echo '</tbody></table></div></section>';
    }

    private function vendors(array $rows,string $start,string $end): void
    {
        echo $this->dateToolbar($start,$end,'vendors','');
        foreach($rows as $r) echo '<section class="vendor-hero"><div><span class="eyebrow">Primary carrier</span><h2>'.Security::e($r['vendor']).'</h2><p>Quality and connected usage for the selected period.</p></div><div class="quality-score"><span>'.($r['asr']??0).'%</span><small>Answer rate</small></div></section><div class="kpi-grid compact">'.$this->card('Total attempts',$r['calls']??0,'Carrier log','blue').$this->card('Answered',$r['answered']??0,'Successful calls','green').$this->card('Failed',$r['failed']??0,'Review SIP causes','red').$this->card('Answered minutes',round(((int)($r['answered_seconds']??0))/60,1),'ACD '.$this->duration((int)($r['acd']??0)),'violet').'</div>';
        echo '<div class="notice"><b>Vendor attribution note</b><span>BTCL096 is currently the only active carrier. Add explicit mapping rules before introducing another vendor or using these figures for billing.</span></div>';
    }

    private function system(array $rows): void
    {
        echo '<div class="system-grid">'; foreach($rows as $r){$healthy=$r['active']==='Y'&&$r['active_asterisk_server']==='Y'&&(int)$r['heartbeat_age']<60; echo '<article class="system-card"><div class="system-head"><i class="'.($healthy?'ok':'bad').'"></i><div><h3>'.Security::e($r['server_description']).'</h3><span>'.Security::e($r['server_ip']).'</span></div><b>'.($healthy?'Healthy':'Attention').'</b></div><div class="system-metrics"><div><span>CPU available</span><b>'.$r['cpu_idle_percent'].'%</b></div><div><span>Channels</span><b>'.$r['channels_total'].'</b></div><div><span>Heartbeat</span><b>'.$r['heartbeat_age'].'s</b></div><div><span>Uptime</span><b>'.Security::e($r['system_uptime']).'</b></div></div><small>Asterisk '.Security::e($r['asterisk_version']).' · Carrier logging '.Security::e($r['carrier_logging_active']).'</small></article>'; } echo '</div>';
    }

    private function simpleTable(string $title,array $rows,string $empty): void
    {
        echo '<section class="panel table-panel"><div class="panel-head"><h3>'.Security::e($title).'</h3></div><div class="table-wrap"><table><tbody>';
        if(!$rows) echo '<tr><td class="empty">'.Security::e($empty).'</td></tr>'; else {echo '<thead><tr>';foreach(array_keys($rows[0]) as $h)echo'<th>'.Security::e(str_replace('_',' ',$h)).'</th>';echo'</tr></thead>';foreach($rows as $r){echo'<tr>';foreach($r as $v)echo'<td>'.Security::e($v).'</td>';echo'</tr>';}}
        echo '</tbody></table></div></section>';
    }

    private function settingsForm(array $rows): void
    {
        $values=[]; foreach($rows as $r)$values[$r['setting_key']]=$r['setting_value'];
        if(isset($_GET['saved']))echo'<div class="flash success">Settings saved and audited.</div>';
        echo '<form class="panel settings-form" method="post" action="?action=settings-save"><input type="hidden" name="csrf" value="'.Security::csrf().'"><div class="panel-head"><div><span class="eyebrow">Owner controls</span><h3>Runtime preferences</h3></div><button class="btn primary" type="submit">Save settings</button></div><div class="settings-grid">';
        foreach([['live_poll_seconds','Live refresh interval','seconds',2,30],['stale_agent_seconds','Disconnected threshold','seconds',15,300],['default_report_days','Default report window','days',1,31],['maximum_interactive_days','Maximum interactive range','days',7,366]] as[$key,$label,$unit,$min,$max])echo'<label><span>'.$label.'</span><div><input type="number" name="'.$key.'" value="'.Security::e($values[$key]??$min).'" min="'.$min.'" max="'.$max.'"><small>'.$unit.'</small></div></label>';
        echo '</div><div class="notice"><b>Safe configuration</b><span>Changes affect only this CRM and are written to its separate database. VICIdial call handling is not modified.</span></div></form>';
    }

    private function dateToolbar(string $start,string $end,string $page,string $export='',bool $search=false): string
    {
        $s=substr($start,0,10);$e=date('Y-m-d',strtotime($end.' -1 day')); $html='<form class="filterbar" method="get"><input type="hidden" name="page" value="'.Security::e($page).'">';
        if($page==='agent')$html.='<input type="hidden" name="user" value="'.Security::e($_GET['user']??'').'">';
        if($search)$html.='<label>Phone or customer<input name="phone" value="'.Security::e($_GET['phone']??'').'" placeholder="Search number"></label><label>Agent<input name="agent" value="'.Security::e($_GET['agent']??'').'" placeholder="Agent ID"></label>';
        $html.='<label>From<input type="date" name="start" value="'.$s.'"></label><label>To<input type="date" name="end" value="'.$e.'"></label><button class="btn primary" type="submit">Apply range</button>';
        if($export)$html.='<a class="btn ghost" href="'.$export.'&amp;start='.$s.'&amp;end='.$e.'">Export CSV ↓</a>'; return $html.'</form>';
    }

    private function liveToolbar(string $title,string $meta,string $api): string {return '<div class="live-toolbar"><div><span class="live-dot"></span><b>'.Security::e($title).'</b><small>'.Security::e($meta).'</small></div><span data-refresh-api="'.$api.'">Refreshes in <b>5</b>s</span></div>';}
    private function card(string $label,mixed $value,string $meta,string $tone): string{return '<article class="kpi-card '.$tone.'"><div><span>'.Security::e($label).'</span><b>'.Security::e($value).'</b><small>'.Security::e($meta).'</small></div><i></i></article>';}
    private function statusRow(string $label,int $value,string $tone): string{return '<div class="status-row"><i class="'.$tone.'"></i><span>'.$label.'</span><b>'.$value.'</b></div>';}
    private function donut(string $title,int $percent,string $centerLabel,int $primary,int $secondary,string $primaryLabel,string $secondaryLabel,string $tone): string{$percent=max(0,min(100,$percent));return'<section class="donut-card panel"><div><span class="eyebrow">Today</span><h3>'.Security::e($title).'</h3><div class="donut-legend"><span><i class="'.$tone.'"></i>'.Security::e($primaryLabel).'<b>'.$primary.'</b></span><span><i class="muted"></i>'.Security::e($secondaryLabel).'<b>'.$secondary.'</b></span></div></div><div class="donut '.$tone.'" style="--value:'.$percent.'"><div><b>'.$percent.'%</b><small>'.Security::e($centerLabel).'</small></div></div></section>';}
    private function bars(array $hours): string{$max=max(1,...array_map(fn($r)=>(int)$r['calls'],$hours));$html='';foreach($hours as$r){$h=(int)$r['hour'];$html.='<div class="bar-group" title="'.$r['calls'].' calls"><span><i class="in" style="height:'.max(3,100*(int)$r['inbound']/$max).'%"></i><i class="out" style="height:'.max(3,100*(int)$r['outbound']/$max).'%"></i></span><small>'.sprintf('%02d',$h).'</small></div>';}return$html?:'<div class="empty">Call traffic will appear here.</div>';}
    private function badge(?string $status): string{$s=strtoupper((string)$status);$tone=match(true){in_array($s,['READY','ANSWER','IN','SUCCESS','SALE'])=>'green',in_array($s,['INCALL','OUT','LIVE'])=>'violet',in_array($s,['PAUSED','QUEUE','IVR'])=>'amber',in_array($s,['DROP','DEAD','FAIL','CANCEL'])=>'red',default=>'blue'};return'<span class="badge '.$tone.'">'.Security::e($s?:'—').'</span>';}
    private function agentRow(array $r): string{$stale=(int)$r['heartbeat_age']>45;$status=$stale?'DEAD':($r['status']==='PAUSED'&&$r['pause_code']?$r['pause_code']:$r['status']);return'<tr><td><a class="agent-link" href="?page=agent&amp;user='.rawurlencode($r['user']).'"><span>'.Security::e(strtoupper(substr($r['full_name'],0,1))).'</span><div><b>'.Security::e($r['full_name']).'</b><small>'.Security::e($r['user'].' · '.$r['user_group']).'</small></div></a></td><td>'.Security::e($r['campaign_id']).'</td><td>'.$this->badge($status).'</td><td>'.$this->duration((int)$r['state_seconds']).'</td><td>'.Security::e($r['extension']).'</td><td>'.$r['calls_handled'].'</td><td>'.$this->duration((int)$r['talk_seconds']).'</td><td>'.($stale?'<span class="danger">'.$r['heartbeat_age'].'s ago</span>':'<span class="healthy">Now</span>').'</td></tr>';}
    private function phone(string $number): string{return Security::phone($number,$this->auth->canViewPhoneData(),(int)$this->config['phone_mask_visible_digits']);}
    private function duration(int $s): string{$s=max(0,$s);return sprintf('%02d:%02d:%02d',intdiv($s,3600),intdiv($s%3600,60),$s%60);}
    private function dayPart(): string{$h=(int)date('G');return$h<12?'morning':($h<17?'afternoon':'evening');}
    private function base(string $path): string{return $this->config['base_path'].$path;}
}
