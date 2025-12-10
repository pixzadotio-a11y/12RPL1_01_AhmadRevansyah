<?php

$view = isset($_GET['view']) ? $_GET['view'] : 'members';

if ($view === 'dashboard') {
    require_once __DIR__ . '/dashboard_view.php';
} elseif ($view === 'members') {
    require_once __DIR__ . '/members_view.php';
} elseif ($view === 'schedule') {
    require_once __DIR__ . '/schedule_view.php';
} elseif ($view === 'edit') {
    require_once __DIR__ . '/edit_view.php';
} elseif ($view === 'project') {
    require_once __DIR__ . '/project_view.php';
} elseif ($view === 'storage') {
    require_once __DIR__ . '/storage_view.php';
} elseif ($view === 'approval') {
    require_once __DIR__ . '/approval_view.php';
}


?>


