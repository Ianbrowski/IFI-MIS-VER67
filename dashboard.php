<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$role     = $_SESSION['role'];
$username = $_SESSION['username'];
$full_name = $_SESSION['full_name'] ?? $username;
require 'config.php';

if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_token'];

$flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
$flash_type = $_SESSION['flash_type'] ?? 'success'; unset($_SESSION['flash_type']);

// ─────────────────────────────────────────────────────────────────────────────
// SECTION: PERMISSIONS
// Defines what each role can access/do throughout the dashboard.
// ─────────────────────────────────────────────────────────────────────────────
$can_manage_users   = ($role === 'Super Admin');
$can_manage_chapels = in_array($role, ['Super Admin','Cathedral Admin']);
$can_reports        = in_array($role, ['Super Admin','Cathedral Admin']);
$can_cathedral_sched= in_array($role, ['Super Admin','Cathedral Admin']);
$can_cathedral_rec  = in_array($role, ['Super Admin','Cathedral Admin','Staff']);
$can_chapel_sched   = in_array($role, ['Super Admin','Chapel Admin']);
$can_chapel_rec     = in_array($role, ['Super Admin','Chapel Admin','Staff']);
$can_view_sched     = true;
$can_update_events  = in_array($role, ['Super Admin','Cathedral Admin','Chapel Admin','Staff','Pastor']);
$can_assist_rec     = in_array($role, ['Super Admin','Cathedral Admin','Chapel Admin','Staff']);

// ─────────────────────────────────────────────────────────────────────────────
// SECTION: POST ACTIONS
// Handles all form submissions (users, chapels, events, records).
// Each sub-block is labeled by the form_section it handles.
// ─────────────────────────────────────────────────────────────────────────────

// --- POST: Users (create / update / delete) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_section']) && $_POST['form_section'] === 'users') {
    if (!isset($_POST['csrf']) || $_POST['csrf'] !== $_SESSION['csrf_token']) { $_SESSION['flash']='Invalid CSRF.'; header('Location: dashboard.php#users'); exit(); }
    if (!$can_manage_users) { $_SESSION['flash']='Permission denied.'; header('Location: dashboard.php#users'); exit(); }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $uname = trim($_POST['user']??''); $pwd = trim($_POST['password']??''); $role_new = trim($_POST['role']??'');
        $errors=[];
        if ($uname==='') $errors[]='Username required.';
        if ($pwd==='') $errors[]='Password required.';
        if (!in_array($role_new,['Super Admin','Cathedral Admin','Chapel Admin','Pastor','Staff'],true)) $errors[]='Invalid role.';
        if (empty($errors)) {
            $ck=$conn->prepare('SELECT id FROM users WHERE user=?'); $ck->bind_param('s',$uname); $ck->execute();
            if ($ck->get_result()->num_rows>0) $errors[]='Username already exists.'; $ck->close();
        }
        if (empty($errors)) {
            $hash=password_hash($pwd,PASSWORD_DEFAULT);
            $ins=$conn->prepare('INSERT INTO users (`user`,`password`,`role`) VALUES (?,?,?)');
            $ins->bind_param('sss',$uname,$hash,$role_new); $ins->execute() ? $_SESSION['flash']='User created.' : $_SESSION['flash']='DB error.'; $ins->close();
        } else { $_SESSION['flash']=implode(' ',$errors); $_SESSION['flash_type']='error'; }
        header('Location: dashboard.php#users'); exit();
    }
    if ($action === 'update') {
        $id=intval($_POST['id']??0); $uname=trim($_POST['user']??''); $pwd=trim($_POST['password']??''); $role_new=trim($_POST['role']??'');
        $errors=[];
        if ($uname==='') $errors[]='Username required.';
        if (!in_array($role_new,['Super Admin','Cathedral Admin','Chapel Admin','Pastor','Staff'],true)) $errors[]='Invalid role.';
        if (empty($errors)) {
            $ck=$conn->prepare('SELECT id FROM users WHERE user=? AND id!=?'); $ck->bind_param('si',$uname,$id); $ck->execute();
            if ($ck->get_result()->num_rows>0) $errors[]='Username exists.'; $ck->close();
        }
        if (empty($errors)) {
            if ($pwd!=='') { $hash=password_hash($pwd,PASSWORD_DEFAULT); $s=$conn->prepare('UPDATE users SET `user`=?,`password`=?,`role`=? WHERE id=?'); $s->bind_param('sssi',$uname,$hash,$role_new,$id); }
            else { $s=$conn->prepare('UPDATE users SET `user`=?,`role`=? WHERE id=?'); $s->bind_param('ssi',$uname,$role_new,$id); }
            $s->execute() ? $_SESSION['flash']='User updated.' : $_SESSION['flash']='DB error.'; $s->close();
        } else { $_SESSION['flash']=implode(' ',$errors); $_SESSION['flash_type']='error'; }
        header('Location: dashboard.php#users'); exit();
    }
    if ($action === 'delete') {
        $id=intval($_POST['id']??0);
        $d=$conn->prepare('DELETE FROM users WHERE id=?'); $d->bind_param('i',$id); $d->execute() ? $_SESSION['flash']='User deleted.' : $_SESSION['flash']='Delete failed.'; $d->close();
        header('Location: dashboard.php#users'); exit();
    }
}

// --- POST: Chapels (create / update / delete) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_section']) && $_POST['form_section'] === 'chapels') {
    if (!$can_manage_chapels) { header('Location: dashboard.php#chapels'); exit(); }
    $action=$_POST['action']??'';
    if ($action==='delete') {
        $id=intval($_POST['id']??0);
        $d=$conn->prepare("DELETE FROM chapels WHERE chapel_id=?"); $d->bind_param('i',$id); $d->execute() ? $_SESSION['flash']='Chapel deleted.' : $_SESSION['flash']='Delete failed.'; $d->close();
        header('Location: dashboard.php#chapels'); exit();
    }
    if (in_array($action,['create','update'])) {
        $id=intval($_POST['id']??0); $cname=trim($_POST['chapel_name']??''); $loc=trim($_POST['location']??'');
        if ($cname==='') { $_SESSION['flash']='Name required.'; $_SESSION['flash_type']='error'; header('Location: dashboard.php#chapels'); exit(); }
        if ($action==='create') { $s=$conn->prepare("INSERT INTO chapels (chapel_name,location) VALUES (?,?)"); $s->bind_param('ss',$cname,$loc); }
        else { $s=$conn->prepare("UPDATE chapels SET chapel_name=?,location=? WHERE chapel_id=?"); $s->bind_param('ssi',$cname,$loc,$id); }
        $s->execute() ? $_SESSION['flash']=($action==='create'?'Chapel added.':'Chapel updated.') : $_SESSION['flash']='Failed.'; $s->close();
        header('Location: dashboard.php#chapels'); exit();
    }
}

// --- POST: Events (create_event / update_event / delete_event) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_section']) && $_POST['form_section'] === 'events') {
    $action=$_POST['action']??'';
    if ($action==='create_event') {
        $title=trim($_POST['title']??''); $event_type=trim($_POST['event_type']??'');
        $start_time=trim($_POST['start_time']??''); $chapel_loc=trim($_POST['chapel_location']??'');
        $pastor=trim($_POST['pastor_assigned']??''); $status=trim($_POST['status']??'Pending');
        $errors=[];
        if ($title==='') $errors[]='Title required.';
        if ($event_type==='') $errors[]='Type required.';
        if ($start_time==='') $errors[]='Start time required.';
        if (empty($errors)) {
            $dt=date_create(str_replace('T',' ',$start_time));
            if (!$dt) $errors[]='Invalid date.';
            else {
                $start_db=$dt->format('Y-m-d H:i:s');
                $c=$conn->prepare("SELECT title FROM events WHERE start_time=? AND (pastor_assigned=? OR chapel_location=?)");
                $c->bind_param('sss',$start_db,$pastor,$chapel_loc); $c->execute();
                if ($c->get_result()->num_rows>0) { $cf=$c->get_result(); $errors[]="Schedule conflict."; }
                $c->close();
            }
        }
        if (empty($errors)) {
            $s=$conn->prepare('INSERT INTO events (title,event_type,start_time,chapel_location,pastor_assigned,status) VALUES (?,?,?,?,?,?)');
            $s->bind_param('ssssss',$title,$event_type,$start_db,$chapel_loc,$pastor,$status);
            $s->execute() ? $_SESSION['flash']='Event created.' : $_SESSION['flash']='DB error.'; $s->close();
        } else { $_SESSION['flash']=implode(' ',$errors); $_SESSION['flash_type']='error'; }
        header('Location: dashboard.php#events'); exit();
    }
    if ($action==='update_event') {
        $id=intval($_POST['id']??0); $title=trim($_POST['title']??''); $event_type=trim($_POST['event_type']??'');
        $start_time=trim($_POST['start_time']??''); $chapel_loc=trim($_POST['chapel_location']??'');
        $pastor=trim($_POST['pastor_assigned']??''); $status=trim($_POST['status']??'Pending');
        $errors=[];
        if ($title==='') $errors[]='Title required.';
        if (empty($errors)) {
            $dt=date_create(str_replace('T',' ',$start_time));
            if (!$dt) $errors[]='Invalid date.';
            else {
                $start_db=$dt->format('Y-m-d H:i:s');
                $s=$conn->prepare("UPDATE events SET title=?,event_type=?,start_time=?,chapel_location=?,pastor_assigned=?,status=? WHERE event_id=?");
                $s->bind_param('ssssssi',$title,$event_type,$start_db,$chapel_loc,$pastor,$status,$id);
                $s->execute() ? $_SESSION['flash']='Event updated.' : $_SESSION['flash']='Update failed.'; $s->close();
            }
        }
        if (!empty($errors)) { $_SESSION['flash']=implode(' ',$errors); $_SESSION['flash_type']='error'; }
        header('Location: dashboard.php#events'); exit();
    }
    if ($action==='delete_event') {
        $id=intval($_POST['id']??0);
        $d=$conn->prepare("DELETE FROM events WHERE event_id=?"); $d->bind_param('i',$id);
        $d->execute() ? $_SESSION['flash']='Event deleted.' : $_SESSION['flash']='Delete failed.'; $d->close();
        header('Location: dashboard.php#events'); exit();
    }
}

// --- POST: Sacramental Records — Cathedral & Chapel (create / update / delete) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['form_section']) && in_array($_POST['form_section'],['records_cathedral','records_chapel'])) {
    $scope_map=['records_cathedral'=>'cathedral','records_chapel'=>'chapel'];
    $scope=$scope_map[$_POST['form_section']];
    $action=$_POST['action']??'';
    $anchor='#records_'.($scope==='cathedral'?'cathedral':'chapel');
    if ($action==='delete_record') {
        $id=intval($_POST['id']??0);
        $d=$conn->prepare("DELETE FROM sacramental_records WHERE record_id=? AND scope=?");
        $d->bind_param('is',$id,$scope); $d->execute() ? $_SESSION['flash']='Record deleted.' : $_SESSION['flash']='Delete failed.'; $d->close();
        header('Location: dashboard.php'.$anchor); exit();
    }
    if (in_array($action,['create_record','update_record'])) {
        $id=intval($_POST['id']??0); $person=trim($_POST['person_name']??''); $rtype=trim($_POST['record_type']??'');
        $edate=trim($_POST['event_date']??''); $chapel_id=intval($_POST['chapel_id']??0)?:null;
        $book=trim($_POST['book_number']??'')?:null; $page=trim($_POST['page_number']??'')?:null;
        $enc=$_SESSION['user_id'];
        $errors=[];
        if ($person==='') $errors[]='Name required.';
        if ($rtype==='') $errors[]='Type required.';
        if ($edate==='') $errors[]='Date required.';
        if (empty($errors)) {
            if ($action==='create_record') {
                $s=$conn->prepare("INSERT INTO sacramental_records (scope,record_type,person_name,event_date,chapel_id,book_number,page_number,encoded_by) VALUES (?,?,?,?,?,?,?,?)");
                $s->bind_param('sssissi',$scope,$rtype,$person,$edate,$chapel_id,$book,$page,$enc);
            } else {
                $s=$conn->prepare("UPDATE sacramental_records SET record_type=?,person_name=?,event_date=?,chapel_id=?,book_number=?,page_number=? WHERE record_id=? AND scope=?");
                $s->bind_param('sssissis',$rtype,$person,$edate,$chapel_id,$book,$page,$id,$scope);
            }
            $s->execute() ? $_SESSION['flash']='Record saved.' : $_SESSION['flash']='DB error: '.$conn->error; $s->close();
        } else { $_SESSION['flash']=implode(' ',$errors); $_SESSION['flash_type']='error'; }
        header('Location: dashboard.php'.$anchor); exit();
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// SECTION: DATA FETCHING
// Queries all data needed to render every dashboard section.
// ─────────────────────────────────────────────────────────────────────────────

// --- Fetch: Users (Super Admin only) ---
$users = [];
if ($can_manage_users) {
    $res=$conn->query("SELECT id, user, role FROM users ORDER BY id DESC");
    if ($res) while ($r=$res->fetch_assoc()) $users[]=$r;
}

// --- Fetch: Chapels (all roles need this for dropdowns) ---
$chapels = [];
$chapels_res=$conn->query("SELECT chapel_id, chapel_name, location FROM chapels ORDER BY chapel_name ASC");
if ($chapels_res) while ($r=$chapels_res->fetch_assoc()) $chapels[]=$r;

// --- Fetch: Events (Pastors see only their own) ---
$events = [];
$eq = "SELECT * FROM events";
if ($role === 'Pastor') $eq .= " WHERE pastor_assigned = '".mysqli_real_escape_string($conn,$full_name)."'";
$eq .= " ORDER BY start_time DESC LIMIT 100";
$er=$conn->query($eq);
if ($er) while ($r=$er->fetch_assoc()) $events[]=$r;

// --- Fetch: Pastors list (used in event form dropdowns) ---
$pastors=[];
$pr=$conn->query("SELECT id, user FROM users WHERE role IN ('Pastor','Cathedral Admin','Chapel Admin','Super Admin') ORDER BY user ASC");
if ($pr) while ($p=$pr->fetch_assoc()) $pastors[]=$p;

// --- Fetch: Cathedral Sacramental Records ---
$cath_records=[];
if ($can_cathedral_rec) {
    $res=$conn->query("SELECT r.*, c.chapel_name FROM sacramental_records r LEFT JOIN chapels c ON r.chapel_id=c.chapel_id WHERE r.scope='cathedral' ORDER BY r.event_date DESC LIMIT 100");
    if ($res) while ($r=$res->fetch_assoc()) $cath_records[]=$r;
}

// --- Fetch: Chapel Sacramental Records ---
$chap_records=[];
if ($can_chapel_rec) {
    $res=$conn->query("SELECT r.*, c.chapel_name FROM sacramental_records r LEFT JOIN chapels c ON r.chapel_id=c.chapel_id WHERE r.scope='chapel' ORDER BY r.event_date DESC LIMIT 100");
    if ($res) while ($r=$res->fetch_assoc()) $chap_records[]=$r;
}

// --- Fetch: Overview Stats (counts for stat cards) ---
$stats = [];
$stats['total_events'] = $conn->query("SELECT COUNT(*) as c FROM events")->fetch_assoc()['c'] ?? 0;
$stats['pending'] = $conn->query("SELECT COUNT(*) as c FROM events WHERE status='Pending'")->fetch_assoc()['c'] ?? 0;
$stats['confirmed'] = $conn->query("SELECT COUNT(*) as c FROM events WHERE status='Confirmed'")->fetch_assoc()['c'] ?? 0;
$stats['total_records'] = $conn->query("SELECT COUNT(*) as c FROM sacramental_records")->fetch_assoc()['c'] ?? 0;
$stats['chapels_count'] = count($chapels);
$stats['users_count'] = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'] ?? 0;

// --- Fetch: Upcoming Events (next 5, for Overview panel) ---
$upcoming=[];
$ur=$conn->query("SELECT title, start_time, chapel_location, status FROM events WHERE start_time >= NOW() ORDER BY start_time ASC LIMIT 5");
if ($ur) while ($r=$ur->fetch_assoc()) $upcoming[]=$r;

// Active section from URL
$active_section = $_GET['section'] ?? 'overview';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Cathedral Management System</title>
    <link rel="icon" href="img/2323.png">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,300&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>

<!-- Overlay for mobile sidebar -->
<div class="overlay-bg" id="overlayBg" onclick="closeSidebar()"></div>

<!-- ─── SIDEBAR ─────────────────────────────────────────────────────────── -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <img src="img/2323.png" alt="logo">
        <div class="sidebar-logo-text">Cathedral<br>Management</div>
    </div>

    <div class="sidebar-user">
        <div class="sidebar-avatar"><?php echo strtoupper(substr($username,0,1)); ?></div>
        <div class="sidebar-user-info">
            <div class="sidebar-username"><?php echo htmlspecialchars($username); ?></div>
            <div class="sidebar-role"><?php echo htmlspecialchars($role); ?></div>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-section-label">Main</div>
        <a class="nav-item active" data-section="overview" onclick="showSection('overview',this)">
            <i class="fa-solid fa-gauge-high"></i> Overview
        </a>
        <a class="nav-item" data-section="events" onclick="showSection('events',this)">
            <i class="fa-solid fa-calendar-days"></i> Events & Schedule
        </a>

        <?php if ($can_assist_rec): ?>
        <a class="nav-item" data-section="assist" onclick="showSection('assist',this)">
            <i class="fa-solid fa-clipboard-check"></i> Assist Records
        </a>
        <?php endif; ?>

        <?php if ($can_cathedral_sched || $can_cathedral_rec): ?>
        <div class="nav-section-label">Cathedral</div>
        <?php if ($can_cathedral_sched): ?>
        <a class="nav-item" data-section="schedule_cathedral" onclick="showSection('schedule_cathedral',this)">
            <i class="fa-solid fa-calendar-check"></i> Cathedral Schedule
        </a>
        <?php endif; ?>
        <?php if ($can_cathedral_rec): ?>
        <a class="nav-item" data-section="records_cathedral" onclick="showSection('records_cathedral',this)">
            <i class="fa-solid fa-book-bible"></i> Cathedral Records
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($can_chapel_sched || $can_chapel_rec): ?>
        <div class="nav-section-label">Chapel</div>
        <?php if ($can_chapel_sched): ?>
        <a class="nav-item" data-section="schedule_chapel" onclick="showSection('schedule_chapel',this)">
            <i class="fa-solid fa-church"></i> Chapel Schedule
        </a>
        <?php endif; ?>
        <?php if ($can_chapel_rec): ?>
        <a class="nav-item" data-section="records_chapel" onclick="showSection('records_chapel',this)">
            <i class="fa-solid fa-file-invoice"></i> Chapel Records
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <?php if ($can_reports || $can_manage_chapels || $can_manage_users): ?>
        <div class="nav-section-label">Administration</div>
        <?php if ($can_reports): ?>
        <a class="nav-item" data-section="reports" onclick="showSection('reports',this)">
            <i class="fa-solid fa-chart-line"></i> Reports
        </a>
        <?php endif; ?>
        <?php if ($can_manage_chapels): ?>
        <a class="nav-item" data-section="chapels" onclick="showSection('chapels',this)">
            <i class="fa-solid fa-place-of-worship"></i> Manage Chapels
        </a>
        <?php endif; ?>
        <?php if ($can_manage_users): ?>
        <a class="nav-item" data-section="users" onclick="showSection('users',this)">
            <i class="fa-solid fa-users-gear"></i> Manage Users
        </a>
        <?php endif; ?>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <a href="logout.php" class="logout-link">
            <i class="fa-solid fa-right-from-bracket"></i> Sign Out
        </a>
    </div>
</aside>

<!-- ─── MAIN ─────────────────────────────────────────────────────────────── -->
<div class="main">
    <div class="topbar">
        <div style="display:flex;align-items:center;gap:14px;">
            <button class="hamburger" onclick="toggleSidebar()"><i class="fa-solid fa-bars"></i></button>
            <span class="topbar-title" id="topbarTitle">Overview</span>
        </div>
        <div class="topbar-right">
            <i class="fa-regular fa-clock"></i>
            <span id="currentTime"></span>
        </div>
    </div>

    <div class="content">
        <?php if ($flash): ?>
        <div class="flash flash-<?php echo $flash_type==='error'?'error':'success'; ?>">
            <i class="fa-solid <?php echo $flash_type==='error'?'fa-circle-exclamation':'fa-circle-check'; ?>"></i>
            <?php echo htmlspecialchars($flash); ?>
        </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- HTML SECTION: OVERVIEW                                          -->
        <!-- Stat cards + upcoming events list + quick-access module grid    -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <div class="section active" id="sec-overview">
            <div class="section-header">
                <h1>Overview</h1>
                <p>Welcome back, <strong><?php echo htmlspecialchars($username); ?></strong>. Here's what's happening.</p>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-num"><?php echo $stats['total_events']; ?></div>
                    <div class="stat-label">Total Events</div>
                </div>
                <div class="stat-card">
                    <div class="stat-num" style="color:#fbbf24;"><?php echo $stats['pending']; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <div class="stat-num" style="color:#60a5fa;"><?php echo $stats['confirmed']; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-num"><?php echo $stats['total_records']; ?></div>
                    <div class="stat-label">Records</div>
                </div>
                <?php if ($can_manage_chapels): ?>
                <div class="stat-card">
                    <div class="stat-num"><?php echo $stats['chapels_count']; ?></div>
                    <div class="stat-label">Chapels</div>
                </div>
                <?php endif; ?>
                <?php if ($can_manage_users): ?>
                <div class="stat-card">
                    <div class="stat-num"><?php echo $stats['users_count']; ?></div>
                    <div class="stat-label">Users</div>
                </div>
                <?php endif; ?>
            </div>

            <div class="two-col">
                <div class="card">
                    <div class="card-title"><i class="fa-solid fa-calendar-check"></i> Upcoming Events</div>
                    <?php if (empty($upcoming)): ?>
                        <p style="color:var(--text2);font-size:13px;">No upcoming events.</p>
                    <?php else: ?>
                        <?php foreach ($upcoming as $u): ?>
                        <div class="upcoming-item">
                            <div class="upcoming-date-box">
                                <div class="upcoming-month"><?php echo date('M',strtotime($u['start_time'])); ?></div>
                                <div class="upcoming-day"><?php echo date('d',strtotime($u['start_time'])); ?></div>
                            </div>
                            <div style="flex:1;min-width:0;">
                                <div style="font-weight:500;font-size:13px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?php echo htmlspecialchars($u['title']); ?></div>
                                <div style="font-size:11px;color:var(--text2);"><?php echo date('h:i A',strtotime($u['start_time'])); ?> · <?php echo htmlspecialchars($u['chapel_location']); ?></div>
                            </div>
                            <?php $s=$u['status']; echo '<span class="badge badge-'.strtolower($s).'">'.htmlspecialchars($s).'</span>'; ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <div class="card-title"><i class="fa-solid fa-grid-2"></i> Quick Access</div>
                    <div class="module-grid">
                        <div class="module-card" onclick="showSection('events',null)">
                            <i class="fa-solid fa-calendar-days"></i><span>Events</span>
                        </div>
                        <?php if ($can_assist_rec): ?>
                        <div class="module-card" onclick="showSection('assist',null)">
                            <i class="fa-solid fa-clipboard-check"></i><span>Assist</span>
                        </div>
                        <?php endif; ?>
                        <?php if ($can_cathedral_rec): ?>
                        <div class="module-card" onclick="showSection('records_cathedral',null)">
                            <i class="fa-solid fa-book-bible"></i><span>Cath. Records</span>
                        </div>
                        <?php endif; ?>
                        <?php if ($can_chapel_rec): ?>
                        <div class="module-card" onclick="showSection('records_chapel',null)">
                            <i class="fa-solid fa-file-invoice"></i><span>Chapel Records</span>
                        </div>
                        <?php endif; ?>
                        <?php if ($can_reports): ?>
                        <div class="module-card" onclick="showSection('reports',null)">
                            <i class="fa-solid fa-chart-line"></i><span>Reports</span>
                        </div>
                        <?php endif; ?>
                        <?php if ($can_manage_users): ?>
                        <div class="module-card" onclick="showSection('users',null)">
                            <i class="fa-solid fa-users-gear"></i><span>Users</span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- HTML SECTION: EVENTS & SCHEDULE                                 -->
        <!-- Full events table with edit/delete; New Event button for staff  -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <div class="section" id="sec-events">
            <div class="section-header">
                <h1>Events & Schedule</h1>
                <p>View, create, and manage all scheduled events.</p>
            </div>
            <?php if ($can_assist_rec): ?>
            <div style="margin-bottom:16px;">
                <button class="btn btn-green" onclick="openModal('modal-add-event')"><i class="fa-solid fa-plus"></i> New Event</button>
            </div>
            <?php endif; ?>
            <div class="card">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Title</th>
                                <th>Type</th>
                                <th>Location</th>
                                <th>Pastor</th>
                                <th>Status</th>
                                <?php if ($can_update_events): ?><th>Actions</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($events)): ?>
                            <tr><td colspan="7" style="text-align:center;color:var(--text2);padding:30px;">No events found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($events as $ev):
                                $s=$ev['status'];
                                $cls='badge-'.(strtolower($s)==='completed'?'completed':(strtolower($s)==='confirmed'?'confirmed':(strtolower($s)==='cancelled'?'cancelled':'pending')));
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo date('M d, Y',strtotime($ev['start_time'])); ?></strong><br>
                                    <small style="color:var(--text2);"><?php echo date('h:i A',strtotime($ev['start_time'])); ?></small>
                                </td>
                                <td><strong><?php echo htmlspecialchars($ev['title']); ?></strong></td>
                                <td style="color:var(--text2);"><?php echo htmlspecialchars($ev['event_type']); ?></td>
                                <td><?php echo htmlspecialchars($ev['chapel_location']?:'—'); ?></td>
                                <td><?php echo htmlspecialchars($ev['pastor_assigned']?:'—'); ?></td>
                                <td><span class="badge <?php echo $cls; ?>"><?php echo htmlspecialchars($s); ?></span></td>
                                <?php if ($can_update_events): ?>
                                <td>
                                    <button class="btn btn-ghost btn-icon" onclick="openEditEventModal(<?php echo htmlspecialchars(json_encode($ev)); ?>)" title="Edit"><i class="fa-solid fa-pen"></i></button>
                                    <?php if (in_array($role,['Super Admin','Cathedral Admin','Chapel Admin'])): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this event?')">
                                        <input type="hidden" name="form_section" value="events">
                                        <input type="hidden" name="action" value="delete_event">
                                        <input type="hidden" name="id" value="<?php echo $ev['event_id']; ?>">
                                        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                                        <button type="submit" class="btn btn-ghost btn-icon" style="color:#f87171;" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- HTML SECTION: ASSIST RECORDS                                    -->
        <!-- Inline form to create a new event record with conflict check    -->
        <!-- Visible to: Super Admin, Cathedral Admin, Chapel Admin, Staff   -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <?php if ($can_assist_rec): ?>
        <div class="section" id="sec-assist">
            <div class="section-header">
                <h1>Assist Records</h1>
                <p>Create conflict-checked event records for baptisms, weddings, and more.</p>
            </div>
            <div class="card">
                <div class="card-title"><i class="fa-solid fa-plus-circle"></i> New Event Record</div>
                <form method="POST">
                    <input type="hidden" name="form_section" value="events">
                    <input type="hidden" name="action" value="create_event">
                    <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                    <div class="form-grid">
                        <div class="form-group" style="grid-column:1/-1;">
                            <label>Event Title</label>
                            <input type="text" name="title" placeholder="e.g. Smith-Jones Wedding" required>
                        </div>
                        <div class="form-group">
                            <label>Event Type</label>
                            <select name="event_type" required>
                                <option value="">Select type</option>
                                <option>Baptism</option><option>Wedding</option><option>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Start Date & Time</label>
                            <input type="datetime-local" name="start_time" required>
                        </div>
                        <div class="form-group">
                            <label>Chapel / Location</label>
                            <input type="text" name="chapel_location" placeholder="Enter chapel or wing">
                        </div>
                        <div class="form-group">
                            <label>Pastor Assigned</label>
                            <input type="text" name="pastor_assigned" placeholder="Pastor name">
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <option>Pending</option><option>Confirmed</option><option>Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="btn-actions">
                        <button type="submit" class="btn btn-primary">Save Event Record</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- HTML SECTION: CATHEDRAL SCHEDULE                                -->
        <!-- Form to schedule cathedral events + table of all events         -->
        <!-- Visible to: Super Admin, Cathedral Admin                        -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <?php if ($can_cathedral_sched): ?>
        <div class="section" id="sec-schedule_cathedral">
            <div class="section-header">
                <h1>Cathedral Schedule</h1>
                <p>Plan and manage main cathedral events.</p>
            </div>
            <div class="card">
                <div class="card-title"><i class="fa-solid fa-plus-circle"></i> Schedule Cathedral Event</div>
                <form method="POST">
                    <input type="hidden" name="form_section" value="events">
                    <input type="hidden" name="action" value="create_event">
                    <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                    <div class="form-grid">
                        <div class="form-group" style="grid-column:1/-1;">
                            <label>Event Title</label>
                            <input type="text" name="title" placeholder="e.g. Sunday Mass" required>
                        </div>
                        <div class="form-group">
                            <label>Event Type</label>
                            <select name="event_type" required>
                                <option value="">Select type</option>
                                <option>Baptism</option><option>Wedding</option><option>Mass</option><option>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Start Date & Time</label>
                            <input type="datetime-local" name="start_time" required>
                        </div>
                        <div class="form-group">
                            <label>Location</label>
                            <input type="text" name="chapel_location" placeholder="Main Cathedral">
                        </div>
                        <div class="form-group">
                            <label>Pastor</label>
                            <select name="pastor_assigned">
                                <option value="">— Unassigned —</option>
                                <?php foreach ($pastors as $p): ?>
                                <option value="<?php echo htmlspecialchars($p['user']); ?>"><?php echo htmlspecialchars($p['user']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <option>Pending</option><option>Confirmed</option><option>Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="btn-actions">
                        <button type="submit" class="btn btn-primary">Schedule Event</button>
                    </div>
                </form>
            </div>
            <!-- Cathedral events table (reuse events, filter by location) -->
            <div class="card">
                <div class="card-title"><i class="fa-solid fa-list"></i> Cathedral Events</div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Date</th><th>Title</th><th>Type</th><th>Pastor</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($events as $ev): ?>
                        <tr>
                            <td><?php echo date('M d, Y',strtotime($ev['start_time'])); ?></td>
                            <td><?php echo htmlspecialchars($ev['title']); ?></td>
                            <td style="color:var(--text2);"><?php echo htmlspecialchars($ev['event_type']); ?></td>
                            <td><?php echo htmlspecialchars($ev['pastor_assigned']?:'—'); ?></td>
                            <td><span class="badge badge-<?php echo strtolower($ev['status']); ?>"><?php echo $ev['status']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- HTML SECTION: CHAPEL SCHEDULE                                   -->
        <!-- Form to schedule chapel events; chapel dropdown from DB         -->
        <!-- Visible to: Super Admin, Chapel Admin                           -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <?php if ($can_chapel_sched): ?>
        <div class="section" id="sec-schedule_chapel">
            <div class="section-header">
                <h1>Chapel Schedule</h1>
                <p>Manage secondary chapel events and bookings.</p>
            </div>
            <div class="card">
                <div class="card-title"><i class="fa-solid fa-plus-circle"></i> Schedule Chapel Event</div>
                <form method="POST">
                    <input type="hidden" name="form_section" value="events">
                    <input type="hidden" name="action" value="create_event">
                    <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                    <div class="form-grid">
                        <div class="form-group" style="grid-column:1/-1;">
                            <label>Event Title</label>
                            <input type="text" name="title" required>
                        </div>
                        <div class="form-group">
                            <label>Type</label>
                            <select name="event_type" required>
                                <option value="">Select</option>
                                <option>Baptism</option><option>Wedding</option><option>Mass</option><option>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Date & Time</label>
                            <input type="datetime-local" name="start_time" required>
                        </div>
                        <div class="form-group">
                            <label>Chapel</label>
                            <select name="chapel_location">
                                <option value="">Select Chapel</option>
                                <?php foreach ($chapels as $ch): ?>
                                <option value="<?php echo htmlspecialchars($ch['chapel_name']); ?>"><?php echo htmlspecialchars($ch['chapel_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Pastor</label>
                            <select name="pastor_assigned">
                                <option value="">— Unassigned —</option>
                                <?php foreach ($pastors as $p): ?>
                                <option><?php echo htmlspecialchars($p['user']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="status">
                                <option>Pending</option><option>Confirmed</option><option>Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="btn-actions">
                        <button type="submit" class="btn btn-primary">Schedule Event</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- HTML SECTION: CATHEDRAL RECORDS                                 -->
        <!-- Sacramental records table for the main cathedral                -->
        <!-- Visible to: Super Admin, Cathedral Admin, Staff                 -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <?php if ($can_cathedral_rec): ?>
        <div class="section" id="sec-records_cathedral">
            <div class="section-header">
                <h1>Cathedral Records</h1>
                <p>Sacramental records for the main cathedral.</p>
            </div>
            <?php if (in_array($role,['Super Admin','Cathedral Admin','Staff'])): ?>
            <div style="margin-bottom:16px;">
                <button class="btn btn-green" onclick="openModal('modal-add-cath-record')"><i class="fa-solid fa-plus"></i> Add Record</button>
            </div>
            <?php endif; ?>
            <div class="card">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>ID</th><th>Person</th><th>Type</th><th>Date</th><th>Chapel</th><th>Book</th><th>Page</th><?php if (in_array($role,['Super Admin','Cathedral Admin','Staff'])): ?><th>Actions</th><?php endif; ?></tr></thead>
                        <tbody>
                        <?php if (empty($cath_records)): ?>
                            <tr><td colspan="8" style="text-align:center;color:var(--text2);padding:30px;">No records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($cath_records as $r): ?>
                            <tr>
                                <td style="color:var(--text2);"><?php echo $r['record_id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($r['person_name']); ?></strong></td>
                                <td><span class="badge badge-confirmed"><?php echo htmlspecialchars($r['record_type']); ?></span></td>
                                <td><?php echo date('M d, Y',strtotime($r['event_date'])); ?></td>
                                <td><?php echo htmlspecialchars($r['chapel_name']??'—'); ?></td>
                                <td><?php echo htmlspecialchars($r['book_number']??'—'); ?></td>
                                <td><?php echo htmlspecialchars($r['page_number']??'—'); ?></td>
                                <?php if (in_array($role,['Super Admin','Cathedral Admin','Staff'])): ?>
                                <td>
                                    <button class="btn btn-ghost btn-icon" onclick="openEditRecordModal('cathedral',<?php echo htmlspecialchars(json_encode($r)); ?>)" title="Edit"><i class="fa-solid fa-pen"></i></button>
                                    <?php if (in_array($role,['Super Admin','Cathedral Admin'])): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?')">
                                        <input type="hidden" name="form_section" value="records_cathedral">
                                        <input type="hidden" name="action" value="delete_record">
                                        <input type="hidden" name="id" value="<?php echo $r['record_id']; ?>">
                                        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                                        <button type="submit" class="btn btn-ghost btn-icon" style="color:#f87171;"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- HTML SECTION: CHAPEL RECORDS                                    -->
        <!-- Sacramental records table for the chapels                       -->
        <!-- Visible to: Super Admin, Chapel Admin, Staff                    -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <?php if ($can_chapel_rec): ?>
        <div class="section" id="sec-records_chapel">
            <div class="section-header">
                <h1>Chapel Records</h1>
                <p>Sacramental records for the chapels.</p>
            </div>
            <?php if (in_array($role,['Super Admin','Chapel Admin','Staff'])): ?>
            <div style="margin-bottom:16px;">
                <button class="btn btn-green" onclick="openModal('modal-add-chap-record')"><i class="fa-solid fa-plus"></i> Add Record</button>
            </div>
            <?php endif; ?>
            <div class="card">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>ID</th><th>Person</th><th>Type</th><th>Date</th><th>Chapel</th><th>Book</th><th>Page</th><?php if (in_array($role,['Super Admin','Chapel Admin','Staff'])): ?><th>Actions</th><?php endif; ?></tr></thead>
                        <tbody>
                        <?php if (empty($chap_records)): ?>
                            <tr><td colspan="8" style="text-align:center;color:var(--text2);padding:30px;">No records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($chap_records as $r): ?>
                            <tr>
                                <td style="color:var(--text2);"><?php echo $r['record_id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($r['person_name']); ?></strong></td>
                                <td><span class="badge badge-completed"><?php echo htmlspecialchars($r['record_type']); ?></span></td>
                                <td><?php echo date('M d, Y',strtotime($r['event_date'])); ?></td>
                                <td><?php echo htmlspecialchars($r['chapel_name']??'—'); ?></td>
                                <td><?php echo htmlspecialchars($r['book_number']??'—'); ?></td>
                                <td><?php echo htmlspecialchars($r['page_number']??'—'); ?></td>
                                <?php if (in_array($role,['Super Admin','Chapel Admin','Staff'])): ?>
                                <td>
                                    <button class="btn btn-ghost btn-icon" onclick="openEditRecordModal('chapel',<?php echo htmlspecialchars(json_encode($r)); ?>)" title="Edit"><i class="fa-solid fa-pen"></i></button>
                                    <?php if (in_array($role,['Super Admin','Chapel Admin'])): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete?')">
                                        <input type="hidden" name="form_section" value="records_chapel">
                                        <input type="hidden" name="action" value="delete_record">
                                        <input type="hidden" name="id" value="<?php echo $r['record_id']; ?>">
                                        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                                        <button type="submit" class="btn btn-ghost btn-icon" style="color:#f87171;"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- HTML SECTION: REPORTS                                           -->
        <!-- Date-range filter form + results table + CSV export             -->
        <!-- Visible to: Super Admin, Cathedral Admin                        -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <?php if ($can_reports): ?>
        <div class="section" id="sec-reports">
            <div class="section-header">
                <h1>Reports</h1>
                <p>Generate and export event reports by date range.</p>
            </div>
            <div class="card">
                <div class="card-title"><i class="fa-solid fa-filter"></i> Filter</div>
                <form method="GET" id="reportForm" style="display:flex;gap:14px;flex-wrap:wrap;align-items:flex-end;">
                    <input type="hidden" name="section" value="reports">
                    <div class="form-group" style="min-width:160px;">
                        <label>From</label>
                        <input type="date" name="from" value="<?php echo htmlspecialchars($_GET['from']??''); ?>">
                    </div>
                    <div class="form-group" style="min-width:160px;">
                        <label>To</label>
                        <input type="date" name="to" value="<?php echo htmlspecialchars($_GET['to']??''); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Generate</button>
                    <a href="?section=reports&from=<?php echo urlencode($_GET['from']??''); ?>&to=<?php echo urlencode($_GET['to']??''); ?>&export=csv" class="btn btn-gray"><i class="fa-solid fa-download"></i> CSV</a>
                </form>
            </div>
            <?php
            // Report data
            $rep_events=[];
            $rfrom=$_GET['from']??''; $rto=$_GET['to']??'';
            if (isset($_GET['section']) && $_GET['section']==='reports') {
                $rsql='SELECT * FROM events';
                $rp=[]; $rc='';
                if ($rfrom||$rto) {
                    $rw=[];
                    if ($rfrom) { $rw[]='start_time >= ?'; $rp[]=$rfrom.' 00:00:00'; $rc.='s'; }
                    if ($rto) { $rw[]='start_time <= ?'; $rp[]=$rto.' 23:59:59'; $rc.='s'; }
                    $rsql.=' WHERE '.implode(' AND ',$rw);
                }
                $rsql.=' ORDER BY start_time DESC';
                if ($rs=$conn->prepare($rsql)) {
                    if ($rp) $rs->bind_param($rc,...$rp);
                    $rs->execute(); $rr=$rs->get_result();
                    while ($r=$rr->fetch_assoc()) $rep_events[]=$r; $rs->close();
                }
                // CSV
                if (isset($_GET['export']) && $_GET['export']==='csv') {
                    header('Content-Type: text/csv');
                    header('Content-Disposition: attachment; filename="events_report.csv"');
                    $out=fopen('php://output','w');
                    fputcsv($out,['ID','Title','Type','Start Time','Location','Pastor','Status']);
                    foreach ($rep_events as $e) fputcsv($out,[$e['event_id'],$e['title'],$e['event_type'],$e['start_time'],$e['chapel_location'],$e['pastor_assigned'],$e['status']]);
                    fclose($out); exit();
                }
            }
            ?>
            <?php if (!empty($rep_events)): ?>
            <div class="card">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>ID</th><th>Title</th><th>Type</th><th>Date</th><th>Location</th><th>Pastor</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($rep_events as $ev): ?>
                        <tr>
                            <td><?php echo $ev['event_id']; ?></td>
                            <td><?php echo htmlspecialchars($ev['title']); ?></td>
                            <td><?php echo htmlspecialchars($ev['event_type']); ?></td>
                            <td><?php echo htmlspecialchars($ev['start_time']); ?></td>
                            <td><?php echo htmlspecialchars($ev['chapel_location']); ?></td>
                            <td><?php echo htmlspecialchars($ev['pastor_assigned']); ?></td>
                            <td><span class="badge badge-<?php echo strtolower($ev['status']); ?>"><?php echo $ev['status']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- HTML SECTION: MANAGE CHAPELS                                    -->
        <!-- Chapel list with add/edit/delete; delete restricted to SA       -->
        <!-- Visible to: Super Admin, Cathedral Admin                        -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <?php if ($can_manage_chapels): ?>
        <div class="section" id="sec-chapels">
            <div class="section-header">
                <h1>Manage Chapels</h1>
                <p>Add, edit, and remove chapel locations.</p>
            </div>
            <div style="margin-bottom:16px;">
                <button class="btn btn-green" onclick="openModal('modal-add-chapel')"><i class="fa-solid fa-plus"></i> Add Chapel</button>
            </div>
            <div class="card">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>ID</th><th>Chapel Name</th><th>Location</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php if (empty($chapels)): ?>
                            <tr><td colspan="4" style="text-align:center;color:var(--text2);padding:30px;">No chapels registered.</td></tr>
                        <?php else: ?>
                            <?php foreach ($chapels as $ch): ?>
                            <tr>
                                <td style="color:var(--text2);"><?php echo $ch['chapel_id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($ch['chapel_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($ch['location']??'—'); ?></td>
                                <td>
                                    <button class="btn btn-ghost btn-icon" onclick="openEditChapelModal(<?php echo $ch['chapel_id']; ?>,'<?php echo addslashes(htmlspecialchars($ch['chapel_name'])); ?>','<?php echo addslashes(htmlspecialchars($ch['location']??'')); ?>')" title="Edit"><i class="fa-solid fa-pen"></i></button>
                                    <?php if ($role === 'Super Admin'): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete chapel?')">
                                        <input type="hidden" name="form_section" value="chapels">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $ch['chapel_id']; ?>">
                                        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                                        <button type="submit" class="btn btn-ghost btn-icon" style="color:#f87171;"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- HTML SECTION: MANAGE USERS                                      -->
        <!-- User list with add/edit/delete                                  -->
        <!-- Visible to: Super Admin only                                    -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <?php if ($can_manage_users): ?>
        <div class="section" id="sec-users">
            <div class="section-header">
                <h1>Manage Users</h1>
                <p>Create, edit, and remove system user accounts.</p>
            </div>
            <div style="margin-bottom:16px;">
                <button class="btn btn-green" onclick="openModal('modal-add-user')"><i class="fa-solid fa-user-plus"></i> Add User</button>
            </div>
            <div class="card">
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="4" style="text-align:center;color:var(--text2);padding:30px;">No users found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td style="color:var(--text2);"><?php echo $u['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($u['user']); ?></strong></td>
                                <td><span class="badge badge-confirmed"><?php echo htmlspecialchars($u['role']); ?></span></td>
                                <td>
                                    <button class="btn btn-ghost btn-icon" onclick="openEditUserModal(<?php echo $u['id']; ?>,'<?php echo addslashes(htmlspecialchars($u['user'])); ?>','<?php echo htmlspecialchars($u['role']); ?>')" title="Edit"><i class="fa-solid fa-pen"></i></button>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete user?')">
                                        <input type="hidden" name="form_section" value="users">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                                        <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
                                        <button type="submit" class="btn btn-ghost btn-icon" style="color:#f87171;"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div><!-- /content -->
</div><!-- /main -->


<!-- ═══════════════════════════════════════════════════════════════════════ -->
<!-- MODALS                                                                  -->
<!-- All modal dialogs used across the dashboard. Opened via openModal() JS  -->
<!-- Modals: add/edit event, add/edit user, add/edit chapel,                 -->
<!--         add/edit cathedral record, add/edit chapel record               -->
<!-- ═══════════════════════════════════════════════════════════════════════ -->

<!-- MODAL: Add Event -->
<div class="modal-overlay" id="modal-add-event">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">New Event</div>
            <button class="modal-close" onclick="closeModal('modal-add-event')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="form_section" value="events">
            <input type="hidden" name="action" value="create_event">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <div class="form-grid">
                <div class="form-group" style="grid-column:1/-1;"><label>Title</label><input name="title" required></div>
                <div class="form-group"><label>Type</label><select name="event_type" required><option value="">Select</option><option>Baptism</option><option>Wedding</option><option>Mass</option><option>Other</option></select></div>
                <div class="form-group"><label>Date & Time</label><input type="datetime-local" name="start_time" required></div>
                <div class="form-group"><label>Location</label><input name="chapel_location"></div>
                <div class="form-group"><label>Pastor</label><input name="pastor_assigned"></div>
                <div class="form-group"><label>Status</label><select name="status"><option>Pending</option><option>Confirmed</option><option>Completed</option></select></div>
            </div>
            <div class="btn-actions"><button type="submit" class="btn btn-primary">Save</button><button type="button" class="btn btn-gray" onclick="closeModal('modal-add-event')">Cancel</button></div>
        </form>
    </div>
</div>

<!-- MODAL: Edit Event (populated via openEditEventModal() JS) -->
<div class="modal-overlay" id="modal-edit-event">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Edit Event</div>
            <button class="modal-close" onclick="closeModal('modal-edit-event')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="form_section" value="events">
            <input type="hidden" name="action" value="update_event">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <input type="hidden" name="id" id="edit-event-id">
            <div class="form-grid">
                <div class="form-group" style="grid-column:1/-1;"><label>Title</label><input name="title" id="edit-event-title" required></div>
                <div class="form-group"><label>Type</label><select name="event_type" id="edit-event-type"><option>Baptism</option><option>Wedding</option><option>Mass</option><option>Other</option></select></div>
                <div class="form-group"><label>Date & Time</label><input type="datetime-local" name="start_time" id="edit-event-time" required></div>
                <div class="form-group"><label>Location</label><input name="chapel_location" id="edit-event-loc"></div>
                <div class="form-group"><label>Pastor</label><input name="pastor_assigned" id="edit-event-pastor"></div>
                <div class="form-group"><label>Status</label>
                    <select name="status" id="edit-event-status">
                        <option>Pending</option><option>Confirmed</option><option>Completed</option><option>Cancelled</option>
                    </select>
                </div>
            </div>
            <div class="btn-actions"><button type="submit" class="btn btn-primary">Save Changes</button><button type="button" class="btn btn-gray" onclick="closeModal('modal-edit-event')">Cancel</button></div>
        </form>
    </div>
</div>

<!-- MODAL: Add User -->
<div class="modal-overlay" id="modal-add-user">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Add User</div>
            <button class="modal-close" onclick="closeModal('modal-add-user')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="form_section" value="users">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <div class="form-grid">
                <div class="form-group" style="grid-column:1/-1;"><label>Username</label><input name="user" required></div>
                <div class="form-group" style="grid-column:1/-1;"><label>Password</label><input type="password" name="password" required></div>
                <div class="form-group" style="grid-column:1/-1;"><label>Role</label>
                    <select name="role" required>
                        <option value="">Select role</option>
                        <option>Super Admin</option><option>Cathedral Admin</option><option>Chapel Admin</option><option>Pastor</option><option>Staff</option>
                    </select>
                </div>
            </div>
            <div class="btn-actions"><button type="submit" class="btn btn-primary">Create User</button><button type="button" class="btn btn-gray" onclick="closeModal('modal-add-user')">Cancel</button></div>
        </form>
    </div>
</div>

<!-- MODAL: Edit User (populated via openEditUserModal() JS) -->
<div class="modal-overlay" id="modal-edit-user">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Edit User</div>
            <button class="modal-close" onclick="closeModal('modal-edit-user')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="form_section" value="users">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <input type="hidden" name="id" id="edit-user-id">
            <div class="form-grid">
                <div class="form-group" style="grid-column:1/-1;"><label>Username</label><input name="user" id="edit-user-name" required></div>
                <div class="form-group" style="grid-column:1/-1;"><label>Password <span style="color:var(--text2);font-weight:400;">(leave blank to keep)</span></label><input type="password" name="password"></div>
                <div class="form-group" style="grid-column:1/-1;"><label>Role</label>
                    <select name="role" id="edit-user-role" required>
                        <option>Super Admin</option><option>Cathedral Admin</option><option>Chapel Admin</option><option>Pastor</option><option>Staff</option>
                    </select>
                </div>
            </div>
            <div class="btn-actions"><button type="submit" class="btn btn-primary">Save</button><button type="button" class="btn btn-gray" onclick="closeModal('modal-edit-user')">Cancel</button></div>
        </form>
    </div>
</div>

<!-- MODAL: Add Chapel -->
<div class="modal-overlay" id="modal-add-chapel">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Add Chapel</div>
            <button class="modal-close" onclick="closeModal('modal-add-chapel')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="form_section" value="chapels">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <div class="form-grid">
                <div class="form-group" style="grid-column:1/-1;"><label>Chapel Name</label><input name="chapel_name" required></div>
                <div class="form-group" style="grid-column:1/-1;"><label>Location / Address</label><input name="location"></div>
            </div>
            <div class="btn-actions"><button type="submit" class="btn btn-primary">Add Chapel</button><button type="button" class="btn btn-gray" onclick="closeModal('modal-add-chapel')">Cancel</button></div>
        </form>
    </div>
</div>

<!-- MODAL: Edit Chapel (populated via openEditChapelModal() JS) -->
<div class="modal-overlay" id="modal-edit-chapel">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Edit Chapel</div>
            <button class="modal-close" onclick="closeModal('modal-edit-chapel')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="form_section" value="chapels">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <input type="hidden" name="id" id="edit-chapel-id">
            <div class="form-grid">
                <div class="form-group" style="grid-column:1/-1;"><label>Chapel Name</label><input name="chapel_name" id="edit-chapel-name" required></div>
                <div class="form-group" style="grid-column:1/-1;"><label>Location</label><input name="location" id="edit-chapel-loc"></div>
            </div>
            <div class="btn-actions"><button type="submit" class="btn btn-primary">Save</button><button type="button" class="btn btn-gray" onclick="closeModal('modal-edit-chapel')">Cancel</button></div>
        </form>
    </div>
</div>

<!-- MODAL: Add Cathedral Record -->
<div class="modal-overlay" id="modal-add-cath-record">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Add Cathedral Record</div>
            <button class="modal-close" onclick="closeModal('modal-add-cath-record')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="form_section" value="records_cathedral">
            <input type="hidden" name="action" value="create_record">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <?php echo recordFormFields($chapels); ?>
            <div class="btn-actions"><button type="submit" class="btn btn-primary">Save</button><button type="button" class="btn btn-gray" onclick="closeModal('modal-add-cath-record')">Cancel</button></div>
        </form>
    </div>
</div>

<!-- MODAL: Edit Cathedral Record (populated via openEditRecordModal() JS) -->
<div class="modal-overlay" id="modal-edit-cath-record">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Edit Cathedral Record</div>
            <button class="modal-close" onclick="closeModal('modal-edit-cath-record')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="form_section" value="records_cathedral">
            <input type="hidden" name="action" value="update_record">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <input type="hidden" name="id" id="edit-cath-rec-id">
            <?php echo recordFormFields($chapels, 'cath'); ?>
            <div class="btn-actions"><button type="submit" class="btn btn-primary">Save</button><button type="button" class="btn btn-gray" onclick="closeModal('modal-edit-cath-record')">Cancel</button></div>
        </form>
    </div>
</div>

<!-- MODAL: Add Chapel Record -->
<div class="modal-overlay" id="modal-add-chap-record">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Add Chapel Record</div>
            <button class="modal-close" onclick="closeModal('modal-add-chap-record')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="form_section" value="records_chapel">
            <input type="hidden" name="action" value="create_record">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <?php echo recordFormFields($chapels); ?>
            <div class="btn-actions"><button type="submit" class="btn btn-primary">Save</button><button type="button" class="btn btn-gray" onclick="closeModal('modal-add-chap-record')">Cancel</button></div>
        </form>
    </div>
</div>

<!-- MODAL: Edit Chapel Record (populated via openEditRecordModal() JS) -->
<div class="modal-overlay" id="modal-edit-chap-record">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title">Edit Chapel Record</div>
            <button class="modal-close" onclick="closeModal('modal-edit-chap-record')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="form_section" value="records_chapel">
            <input type="hidden" name="action" value="update_record">
            <input type="hidden" name="csrf" value="<?php echo $csrf; ?>">
            <input type="hidden" name="id" id="edit-chap-rec-id">
            <?php echo recordFormFields($chapels, 'chap'); ?>
            <div class="btn-actions"><button type="submit" class="btn btn-primary">Save</button><button type="button" class="btn btn-gray" onclick="closeModal('modal-edit-chap-record')">Cancel</button></div>
        </form>
    </div>
</div>

<?php
function recordFormFields($chapels, $prefix='') {
    $p = $prefix ? $prefix.'-' : '';
    ob_start();
?>
<div class="form-grid">
    <div class="form-group" style="grid-column:1/-1;">
        <label>Person Name</label>
        <input type="text" name="person_name" id="<?php echo $p; ?>rec-person" required>
    </div>
    <div class="form-group">
        <label>Record Type</label>
        <select name="record_type" id="<?php echo $p; ?>rec-type" required>
            <option value="">Select…</option>
            <option>Baptism</option><option>Wedding</option><option>Funeral</option>
        </select>
    </div>
    <div class="form-group">
        <label>Date</label>
        <input type="date" name="event_date" id="<?php echo $p; ?>rec-date" required>
    </div>
    <div class="form-group">
        <label>Chapel</label>
        <select name="chapel_id" id="<?php echo $p; ?>rec-chapel">
            <option value="0">— Select —</option>
            <?php foreach ($chapels as $ch): ?>
            <option value="<?php echo $ch['chapel_id']; ?>"><?php echo htmlspecialchars($ch['chapel_name']); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-group">
        <label>Book Number</label>
        <input type="text" name="book_number" id="<?php echo $p; ?>rec-book" placeholder="e.g. Book 12">
    </div>
    <div class="form-group">
        <label>Page Number</label>
        <input type="text" name="page_number" id="<?php echo $p; ?>rec-page" placeholder="e.g. Page 45">
    </div>
</div>
<?php
    return ob_get_clean();
}

?>
<script src="func.js">

</script>


</body>
</html>