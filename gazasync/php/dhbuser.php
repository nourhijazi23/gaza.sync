<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'beneficiary') {
    header('Location: login.php');
    exit();
}
require_once 'db.php';

if (!function_exists('gs_real_display_name')) {
    function gs_real_display_name($pdo, $userId, $username, $role) {
        try {
            if ($role === 'beneficiary') {
                $st = $pdo->prepare("SELECT full_name FROM beneficiaries WHERE user_id=:uid OR national_id=:nid LIMIT 1");
                $st->execute([':uid'=>$userId, ':nid'=>$username]);
                $name = $st->fetchColumn();
                if ($name) { return $name; }
            }
            $known = [
                '407722859' => 'نجاح التقى',
                '408663979' => 'نور حجاري',
                '409048972' => 'تسنيم اشتيوي',
            ];
            if (isset($known[$username])) { return $known[$username]; }
        } catch (Exception $e) {}
        return $username ?: 'مستخدم';
    }
}

$current_user_id=(int)$_SESSION['user_id'];
$username=$_SESSION['username'] ?? '';
$beneficiary=null;

$stmt=$pdo->prepare("SELECT * FROM beneficiaries WHERE user_id=:uid OR national_id=:nid LIMIT 1");
$stmt->execute([':uid'=>$current_user_id,':nid'=>$username]);
$beneficiary=$stmt->fetch(PDO::FETCH_ASSOC);

if (!function_exists('gs_user_column_exists')) {
    function gs_user_column_exists($pdo, $table, $column) {
        try {
            $st = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE :c");
            $st->execute([':c'=>$column]);
            return (bool)$st->fetchColumn();
        } catch(Exception $e) { return false; }
    }
}
if (!function_exists('gs_clean_name')) {
    function gs_clean_name($name) {
        $name = trim((string)$name);
        if ($name === '' || in_array(strtolower($name), ['<?= gs_h($firstName) ?>','user','beneficiary','مستخدم','مستفيد'], true)) {
            return '';
        }
        return $name;
    }
}

$displayName = gs_clean_name($_SESSION['display_name'] ?? '');
if ($displayName === '') {
    $displayName = gs_clean_name($beneficiary['full_name'] ?? '');
}
if ($displayName === '') {
    try {
        $nameColumn = null;
        foreach (['full_name','name','display_name'] as $col) {
            if (gs_user_column_exists($pdo, 'users', $col)) { $nameColumn = $col; break; }
        }
        if ($nameColumn) {
            $st = $pdo->prepare("SELECT `$nameColumn` FROM users WHERE id=:id OR username=:u LIMIT 1");
            $st->execute([':id'=>$current_user_id, ':u'=>$username]);
            $displayName = gs_clean_name($st->fetchColumn());
        }
    } catch(Exception $e) {}
}
if ($displayName === '') {
    $displayName = 'المستفيد';
}

$firstNameParts = preg_split('/\s+/', trim((string)$displayName));
$firstName = $firstNameParts[0] ?? $displayName;

$beneficiaryZone = $beneficiary['zone'] ?? '';
function gs_user_fetch_all($pdo, $sql, $params = []) { $st=$pdo->prepare($sql); $st->execute($params); return $st->fetchAll(PDO::FETCH_ASSOC); }
$beneficiaryShipments = $beneficiaryZone === ''
    ? []
    : gs_user_fetch_all($pdo, "SELECT id,item_type,quantity,target_zone,status,created_at FROM shipments WHERE target_zone=:zone AND status='approved' ORDER BY id DESC LIMIT 12", [':zone'=>$beneficiaryZone]);
$qrPayload = 'GazaSync|'.($beneficiary['national_id'] ?? $username).'|'.($displayName ?? 'beneficiary');
$beneficiaryData = [
    'full_name' => $displayName,
    'national_id' => (string)($beneficiary['national_id'] ?? $username),
    'nationality' => (string)($beneficiary['nationality'] ?? ''),
    'birth_date' => (string)($beneficiary['birth_date'] ?? ''),
    'gender' => (string)($beneficiary['gender'] ?? ''),
    'marital_status' => (string)($beneficiary['marital_status'] ?? ''),
    'zone' => (string)($beneficiary['zone'] ?? ''),
    'previous_residence' => (string)($beneficiary['previous_residence'] ?? ''),
    'phone' => (string)($beneficiary['phone'] ?? ''),
    'email' => (string)($beneficiary['email'] ?? ''),
    'status' => (string)($beneficiary['status'] ?? 'pending')
];
$beneficiaryShipmentData = array_map(function ($shipment) {
    return [
        'id' => (int)$shipment['id'],
        'name' => (string)$shipment['item_type'],
        'quantity' => (int)$shipment['quantity'],
        'region' => (string)$shipment['target_zone'],
        'created_at' => (string)$shipment['created_at'],
        'status' => (string)$shipment['status']
    ];
}, $beneficiaryShipments);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gaza Sync - لوحة التحكم</title>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800;900&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background:
                radial-gradient(circle at 20% 50%, rgba(120, 119, 198, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 115, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 50% 80%, rgba(76, 190, 243, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px 15px;
            position: relative;
            z-index: 1;
        }

        /* ===== Header / Navbar ===== */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 25px;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            margin-bottom: 25px;
        }

        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .navbar-brand .logo-img {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit:contain;
            background: rgba(255,255,255,0.05);
            padding: 3px;
        }

        .navbar-brand span {
            color: #fff;
            font-size: 22px;
            font-weight: 800;
        }

        .navbar-brand span .sync-text {
            color: #00bcd4;
        }

        .navbar-user {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .navbar-user .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .navbar-user .user-avatar svg {
            width: 22px;
            height: 22px;
            fill: white;
        }

        .navbar-user .user-name {
            color: #fff;
            font-size: 14px;
            font-weight: 600;
        }

        .btn-logout {
            padding: 8px 20px;
            background: rgba(255, 107, 107, 0.15);
            border: 1px solid rgba(255, 107, 107, 0.3);
            border-radius: 12px;
            color: #ff6b6b;
            font-family: 'Cairo', sans-serif;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-logout:hover {
            background: rgba(255, 107, 107, 0.25);
        }

        .btn-logout svg {
            width: 16px;
            height: 16px;
            fill: #ff6b6b;
        }

        /* ===== Welcome Banner ===== */
        .welcome-banner {
            background: linear-gradient(135deg, rgba(30, 136, 229, 0.2), rgba(0, 188, 212, 0.1));
            border: 1px solid rgba(30, 136, 229, 0.2);
            border-radius: 20px;
            padding: 25px 30px;
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .welcome-banner h2 {
            color: #fff;
            font-size: 24px;
            font-weight: 800;
        }

        .welcome-banner h2 .wave {
            display: inline-block;
            animation: wave 1.5s ease-in-out infinite;
        }

        @keyframes wave {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(20deg); }
            50% { transform: rotate(-10deg); }
            75% { transform: rotate(15deg); }
        }

        .welcome-banner p {
            color: rgba(255,255,255,0.6);
            font-size: 14px;
        }

        .welcome-banner .current-date {
            color: rgba(255,255,255,0.5);
            font-size: 13px;
            text-align: left;
        }

        /* ===== Stats Grid ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 22px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 80px;
            height: 80px;
            border-radius: 0 20px 0 80px;
            opacity: 0.15;
        }

        .stat-card.life::before { background: #51cf66; }
        .stat-card.water::before { background: #339af0; }
        .stat-card.fuel::before { background: #ff922b; }
        .stat-card.eta::before { background: #e64980; }

        .stat-card:hover {
            transform: translateY(-4px);
            border-color: rgba(30, 136, 229, 0.3);
        }

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 15px;
        }

        .stat-card.life .stat-icon { background: rgba(81, 207, 102, 0.15); }
        .stat-card.water .stat-icon { background: rgba(51, 154, 240, 0.15); }
        .stat-card.fuel .stat-icon { background: rgba(255, 146, 43, 0.15); }
        .stat-card.eta .stat-icon { background: rgba(230, 73, 128, 0.15); }

        .stat-card .stat-icon svg {
            width: 24px;
            height: 24px;
        }

        .stat-card.life .stat-icon svg { fill: #51cf66; }
        .stat-card.water .stat-icon svg { fill: #339af0; }
        .stat-card.fuel .stat-icon svg { fill: #ff922b; }
        .stat-card.eta .stat-icon svg { fill: #e64980; }

        .stat-card .stat-label {
            color: rgba(255,255,255,0.5);
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .stat-card .stat-value {
            color: #fff;
            font-size: 28px;
            font-weight: 800;
            line-height: 1;
        }

        .stat-card .stat-value .unit {
            font-size: 14px;
            font-weight: 600;
            opacity: 0.6;
        }

        .stat-card .stat-bar {
            width: 100%;
            height: 6px;
            background: rgba(255,255,255,0.1);
            border-radius: 3px;
            margin-top: 12px;
            overflow: hidden;
        }

        .stat-card .stat-bar .fill {
            height: 100%;
            border-radius: 3px;
            transition: width 1s ease;
        }

        .stat-card.life .stat-bar .fill { background: linear-gradient(90deg, #51cf66, #2ecc71); }
        .stat-card.water .stat-bar .fill { background: linear-gradient(90deg, #339af0, #00bcd4); }
        .stat-card.fuel .stat-bar .fill { background: linear-gradient(90deg, #ff922b, #f76707); }
        .stat-card.eta .stat-bar .fill { background: linear-gradient(90deg, #e64980, #f06595); }

        /* ===== Main Content Grid ===== */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }

        @media (max-width: 900px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        /* ===== Card Base ===== */
        .card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            padding: 25px;
            transition: all 0.3s;
        }

        .card:hover {
            border-color: rgba(30, 136, 229, 0.2);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }

        .card-header h3 {
            color: #fff;
            font-size: 17px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-header h3 .icon {
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card-header h3 .icon svg {
            width: 16px;
            height: 16px;
            fill: white;
        }

        /* ===== User Profile Card ===== */
        .profile-section {
            grid-column: 1 / -1;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .profile-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 8px 30px rgba(30, 136, 229, 0.3);
        }

        .profile-avatar svg {
            width: 40px;
            height: 40px;
            fill: white;
        }

        .profile-info h4 {
            color: #fff;
            font-size: 20px;
            font-weight: 800;
        }

        .profile-info p {
            color: rgba(255,255,255,0.5);
            font-size: 13px;
        }

        .profile-info .profile-id {
            color: #1e88e5;
            font-size: 13px;
            font-weight: 600;
            margin-top: 4px;
        }

        .btn-edit-profile {
            padding: 10px 25px;
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
            border: none;
            border-radius: 14px;
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-right: auto;
        }

        .btn-edit-profile:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(30, 136, 229, 0.4);
        }

        .btn-edit-profile svg {
            width: 18px;
            height: 18px;
            fill: white;
        }

        .profile-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .detail-item {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 14px;
            padding: 15px;
        }

        .detail-item .detail-label {
            color: rgba(255,255,255,0.4);
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .detail-item .detail-value {
            color: #fff;
            font-size: 15px;
            font-weight: 600;
        }

        /* ===== Map Section ===== */
        .map-container {
            width: 100%;
            height: 400px;
            border-radius: 16px;
            overflow: hidden;
            position: relative;
            background: #0a1628;
        }

        .map-container canvas {
            width: 100%;
            height: 100%;
        }

        .map-legend {
            position: absolute;
            bottom: 15px;
            right: 15px;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 12px 16px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .map-legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: rgba(255,255,255,0.8);
            font-size: 11px;
        }

        .map-legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
        }

        .map-legend-dot.green { background: #51cf66; }
        .map-legend-dot.blue { background: #339af0; }
        .map-legend-dot.orange { background: #ff922b; }
        .map-legend-dot.red { background: #ff6b6b; }
        .map-legend-dot.purple { background: #e64980; }

        .map-location-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 10px 16px;
            color: #fff;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .map-location-badge svg {
            width: 18px;
            height: 18px;
            fill: #1e88e5;
        }

        .map-pulse {
            position: absolute;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #51cf66;
        }

        .map-pulse::before, .map-pulse::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border-radius: 50%;
            border: 2px solid #51cf66;
            animation: mapPulse 2s ease-out infinite;
        }

        .map-pulse::after {
            animation-delay: 1s;
        }

        @keyframes mapPulse {
            0% { width: 16px; height: 16px; opacity: 1; }
            100% { width: 60px; height: 60px; opacity: 0; }
        }

        /* ===== Shipment Cards ===== */
        .shipments-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .shipment-card {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 14px;
            padding: 16px;
            display: flex;
            align-items: center;
            gap: 14px;
            transition: all 0.3s;
        }

        .shipment-card:hover {
            border-color: rgba(30, 136, 229, 0.3);
            background: rgba(255,255,255,0.06);
        }

        .shipment-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .shipment-icon.water { background: rgba(51, 154, 240, 0.15); }
        .shipment-icon.food { background: rgba(81, 207, 102, 0.15); }
        .shipment-icon.fuel { background: rgba(255, 146, 43, 0.15); }
        .shipment-icon.medical { background: rgba(230, 73, 128, 0.15); }

        .shipment-icon svg {
            width: 22px;
            height: 22px;
        }

        .shipment-icon.water svg { fill: #339af0; }
        .shipment-icon.food svg { fill: #51cf66; }
        .shipment-icon.fuel svg { fill: #ff922b; }
        .shipment-icon.medical svg { fill: #e64980; }

        .shipment-info {
            flex: 1;
        }

        .shipment-info .shipment-name {
            color: #fff;
            font-size: 14px;
            font-weight: 700;
        }

        .shipment-info .shipment-detail {
            color: rgba(255,255,255,0.4);
            font-size: 12px;
        }

        .shipment-status {
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .shipment-status.in-transit {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .shipment-status.arrived {
            background: rgba(81, 207, 102, 0.15);
            color: #51cf66;
            border: 1px solid rgba(81, 207, 102, 0.3);
        }

        .shipment-status.delivered {
            background: rgba(30, 136, 229, 0.15);
            color: #1e88e5;
            border: 1px solid rgba(30, 136, 229, 0.3);
        }

        .btn-verify {
            padding: 8px 18px;
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
            border: none;
            border-radius: 10px;
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .btn-verify:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 136, 229, 0.4);
        }

        .btn-verify svg {
            width: 16px;
            height: 16px;
            fill: white;
        }

        .btn-verify.verified {
            background: linear-gradient(135deg, #51cf66, #2ecc71);
            pointer-events: none;
        }

        /* ===== QR Scanner Section ===== */
        .qr-section {
            grid-column: 1 / -1;
        }

        .qr-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .qr-grid {
                grid-template-columns: 1fr;
            }
        }

        .qr-box {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px;
            padding: 20px;
            text-align: center;
        }

        .qr-box h4 {
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .qr-box h4 svg {
            width: 20px;
            height: 20px;
        }

        .qr-box h4 .qr-icon-blue { fill: #1e88e5; }
        .qr-box h4 .qr-icon-green { fill: #51cf66; }

        .qr-scanner-container {
            width: 100%;
            max-width: 300px;
            margin: 0 auto;
            border-radius: 14px;
            overflow: hidden;
            border: 2px solid rgba(30, 136, 229, 0.3);
            background: #000;
            min-height: 250px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .qr-scanner-container video {
            width: 100% !important;
            height: auto !important;
            display: block;
        }

        .qr-scanner-placeholder {
            color: rgba(255,255,255,0.3);
            font-size: 13px;
            padding: 40px 20px;
        }

        .qr-scanner-placeholder svg {
            width: 60px;
            height: 60px;
            fill: rgba(255,255,255,0.15);
            margin-bottom: 12px;
        }

        .btn-scan {
            padding: 12px 30px;
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
            border: none;
            border-radius: 14px;
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 15px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-scan:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(30, 136, 229, 0.4);
        }

        .btn-scan svg {
            width: 20px;
            height: 20px;
            fill: white;
        }

        .btn-scan.stop {
            background: linear-gradient(135deg, #ff6b6b, #e03131);
        }

        .btn-scan.stop:hover {
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
        }

        .btn-generate-qr {
            padding: 12px 30px;
            background: linear-gradient(135deg, #51cf66, #2ecc71);
            border: none;
            border-radius: 14px;
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 15px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-generate-qr:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(81, 207, 102, 0.4);
        }

        .btn-generate-qr svg {
            width: 20px;
            height: 20px;
            fill: white;
        }

        .qr-output {
            margin-top: 15px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }

        #qrCodeDisplay {
            background: #fff;
            padding: 15px;
            border-radius: 14px;
            display: none;
        }

        #qrCodeDisplay img {
            width: 180px;
            height: 180px;
        }

        .qr-result {
            color: #51cf66;
            font-size: 14px;
            font-weight: 600;
            display: none;
            align-items: center;
            gap: 6px;
        }

        .qr-result svg {
            width: 18px;
            height: 18px;
            fill: #51cf66;
        }

        .qr-result.show {
            display: flex;
        }

        .scan-result {
            color: #51cf66;
            font-size: 14px;
            font-weight: 600;
            margin-top: 10px;
            display: none;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .scan-result svg {
            width: 18px;
            height: 18px;
            fill: #51cf66;
        }

        .scan-result.show {
            display: flex;
        }

        .scan-error {
            color: #ff6b6b;
            font-size: 14px;
            font-weight: 600;
            margin-top: 10px;
            display: none;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .scan-error svg {
            width: 18px;
            height: 18px;
            fill: #ff6b6b;
        }

        .scan-error.show {
            display: flex;
        }

        /* ===== Aid Timeline ===== */
        .aid-timeline {
            position: relative;
            padding-right: 30px;
        }

        .aid-timeline::before {
            content: '';
            position: absolute;
            right: 8px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: rgba(255,255,255,0.1);
        }

        .timeline-item {
            position: relative;
            padding-bottom: 20px;
            padding-right: 25px;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            right: -26px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            border: 2px solid;
        }

        .timeline-item.pending::before {
            border-color: #ffc107;
            background: rgba(255, 193, 7, 0.3);
        }

        .timeline-item.in-progress::before {
            border-color: #339af0;
            background: rgba(51, 154, 240, 0.3);
            animation: pulseDot 1.5s ease-in-out infinite;
        }

        .timeline-item.completed::before {
            border-color: #51cf66;
            background: #51cf66;
        }

        @keyframes pulseDot {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.4); }
        }

        .timeline-item .tl-title {
            color: #fff;
            font-size: 14px;
            font-weight: 700;
        }

        .timeline-item .tl-desc {
            color: rgba(255,255,255,0.4);
            font-size: 12px;
            margin-top: 3px;
        }

        .timeline-item .tl-time {
            color: rgba(255,255,255,0.3);
            font-size: 11px;
            margin-top: 5px;
        }

        /* ===== Modal ===== */
        .modal-overlay {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(8px);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }

        .modal-overlay.active {
            display: flex;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-box {
            background: linear-gradient(135deg, #1a1a2e, #16213e);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 24px;
            padding: 40px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            text-align: center;
            animation: modalSlide 0.4s ease;
            box-shadow: 0 30px 80px rgba(0,0,0,0.5);
        }

        @keyframes modalSlide {
            from { opacity: 0; transform: scale(0.8) translateY(30px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .modal-box h3 {
            color: #fff;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .modal-box p {
            color: rgba(255,255,255,0.6);
            font-size: 14px;
            line-height: 1.8;
            margin-bottom: 20px;
        }

        .modal-verify-info {
            background: rgba(81, 207, 102, 0.1);
            border: 1px solid rgba(81, 207, 102, 0.3);
            border-radius: 14px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .modal-verify-info .verify-title {
            color: #51cf66;
            font-size: 16px;
            font-weight: 700;
        }

        .modal-verify-info .verify-detail {
            color: rgba(255,255,255,0.6);
            font-size: 13px;
            margin-top: 5px;
        }

        .modal-buttons {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .modal-btn {
            padding: 12px 30px;
            border: none;
            border-radius: 14px;
            font-family: 'Cairo', sans-serif;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .modal-btn:hover {
            transform: translateY(-2px);
        }

        .modal-btn.primary {
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
            color: #fff;
        }

        .modal-btn.success {
            background: linear-gradient(135deg, #51cf66, #2ecc71);
            color: #fff;
        }

        .modal-btn.danger {
            background: rgba(255,107,107,0.15);
            color: #ff6b6b;
            border: 1px solid rgba(255,107,107,0.3);
        }

        /* ===== Responsive ===== */
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 12px;
                padding: 12px 15px;
            }

            .welcome-banner {
                padding: 20px;
            }

            .welcome-banner h2 {
                font-size: 18px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }

            .profile-details {
                grid-template-columns: 1fr 1fr;
            }

            .profile-header {
                flex-direction: column;
                text-align: center;
            }

            .btn-edit-profile {
                margin-right: 0;
            }

            .map-container {
                height: 300px;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .profile-details {
                grid-template-columns: 1fr;
            }
        }

        /* ===== Scrollbar ===== */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: rgba(255,255,255,0.05); }
        ::-webkit-scrollbar-thumb { background: rgba(30,136,229,0.3); border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(30,136,229,0.5); }

        /* ===== Shimmer animation ===== */
        @keyframes shimmer {
            0% { background-position: -200% 0; }
            100% { background-position: 200% 0; }
        }

        .loading-shimmer {
            background: linear-gradient(90deg, rgba(255,255,255,0.05) 25%, rgba(255,255,255,0.1) 50%, rgba(255,255,255,0.05) 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
            border-radius: 8px;
        }

        /* ===== Notification toast ===== */
        .toast {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%) translateY(-100px);
            background: rgba(81, 207, 102, 0.95);
            backdrop-filter: blur(10px);
            color: #fff;
            padding: 14px 28px;
            border-radius: 14px;
            font-size: 14px;
            font-weight: 600;
            z-index: 2000;
            transition: transform 0.4s ease;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 40px rgba(81, 207, 102, 0.3);
        }

        .toast.show {
            transform: translateX(-50%) translateY(0);
        }

        .toast.error {
            background: rgba(255, 107, 107, 0.95);
            box-shadow: 0 10px 40px rgba(255, 107, 107, 0.3);
        }

        .toast svg {
            width: 20px;
            height: 20px;
            fill: white;
        }
    
/* ===== FINAL logo + unified header fix ===== */
.logo-img,
.navbar-brand .logo-img,
.logo-container img,
.logo-section img {
    width:64px !important;
    height:64px !important;
    border-radius:50% !important;
    object-fit:contain !important;
    background:#ffffff !important;
    padding:5px !important;
    box-shadow:0 6px 18px rgba(37,99,235,.18) !important;
}
.logo-container{background:transparent!important;box-shadow:none!important}


/* ===== FINAL beneficiary logo fix ===== */
.navbar-brand .logo-img,
.logo-img {
    width:64px !important;
    height:64px !important;
    border-radius:50% !important;
    object-fit:contain !important;
    background:#ffffff !important;
    padding:5px !important;
    display:block !important;
    box-shadow:0 6px 18px rgba(37,99,235,.20) !important;
}
.navbar-brand{min-width:220px;}

</style>
<link rel="stylesheet" href="../css/professional.css">
</head>
<body>

    <!-- Toast Notification -->
    <div class="toast" id="toast">
        <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
        <span id="toastMessage">تم بنجاح</span>
    </div>

    <div class="container">
        <!-- Navbar -->
        <nav class="navbar">
            <div class="navbar-brand">
            <img src="../assets/logo.jpg" onerror="this.src='../assets/logo.png'; this.onerror=null;" alt="Gaza Sync" class="logo-img">
            <span>Gaza <span class="sync-text">Sync</span></span>
        </div>
            <div class="navbar-user">
                <div class="user-avatar">
                    <svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                </div>
                <span class="user-name" id="navUsername">المستخدم</span>
                <button class="btn-logout" type="button" onclick="window.location.href='logout.php'">
                    <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
                    خروج
                </button>
            </div>
        </nav>

        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div>
                <h2><span class="wave"></span> أهلاً بك، <span id="welcomeName">المستخدم</span></h2>
                <p>مرحباً بك في لوحة التحكم - غزة سينك</p>
            </div>
            <div class="current-date" id="currentDate"></div>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card life">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                </div>
                <div class="stat-label">نسبة الحياة في المنطقة</div>
                <div class="stat-value" id="lifePercent">0<span class="unit">%</span></div>
                <div class="stat-bar"><div class="fill" id="lifeBar" style="width: 0%"></div></div>
            </div>

            <div class="stat-card water">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2c-5.33 4.55-8 8.48-8 11.8 0 4.98 3.8 8.2 8 8.2s8-3.22 8-8.2C20 10.48 17.33 6.55 12 2zm0 18c-3.35 0-6-2.57-6-6.2 0-2.34 1.95-5.44 6-9.14 4.05 3.7 6 6.79 6 9.14 0 3.63-2.65 6.2-6 6.2z"/></svg>
                </div>
                <div class="stat-label">شحنات المياه المتوفرة</div>
                <div class="stat-value" id="waterShipments">0 <span class="unit">شحنة</span></div>
                <div class="stat-bar"><div class="fill" id="waterBar" style="width: 0%"></div></div>
            </div>

            <div class="stat-card fuel">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24"><path d="M19.77 7.23l.01-.01-3.72-3.72L15 4.56l2.11 2.11c-.94.36-1.61 1.26-1.61 2.33 0 1.38 1.12 2.5 2.5 2.5.36 0 .69-.08 1-.21v7.21c0 .55-.45 1-1 1s-1-.45-1-1V14c0-1.1-.9-2-2-2h-1V5c0-1.1-.9-2-2-2H6c-1.1 0-2 .9-2 2v16h10v-7.5h1.5v5c0 1.38 1.12 2.5 2.5 2.5s2.5-1.12 2.5-2.5V9c0-.69-.28-1.32-.73-1.77zM12 10H6V5h6v5z"/></svg>
                </div>
                <div class="stat-label">شحنات الوقود المتوفرة</div>
                <div class="stat-value" id="fuelShipments">0 <span class="unit">شحنة</span></div>
                <div class="stat-bar"><div class="fill" id="fuelBar" style="width: 0%"></div></div>
            </div>

            <div class="stat-card eta">
                <div class="stat-icon">
                    <svg viewBox="0 0 24 24"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z"/></svg>
                </div>
                <div class="stat-label">الوقت المتوقع للوصول</div>
                <div class="stat-value" id="etaTime">-- <span class="unit">ساعة</span></div>
                <div class="stat-bar"><div class="fill" id="etaBar" style="width: 0%"></div></div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- User Profile Card -->
            <div class="card profile-section">
                <div class="card-header">
                    <h3>
                        <span class="icon">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z"/></svg>
                        </span>
                        بياناتي الشخصية
                    </h3>
                    <button class="btn-edit-profile" type="button" onclick="window.location.href='register.php'">
                        <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                        تعديل البيانات
                    </button>
                </div>

                <div class="profile-header">
                    <div class="profile-avatar">
                        <svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
                    </div>
                    <div class="profile-info">
                        <h4 id="profileFullName">--</h4>
                        <p id="profileNationality">--</p>
                        <div class="profile-id" id="profileNationalId">رقم الهوية: --</div>
                    </div>
                </div>

                <div class="profile-details" id="profileDetails">
                    <!-- Filled by JS -->
                </div>
            </div>

            <!-- Map Card -->
            <div class="card">
                <div class="card-header">
                    <h3>
                        <span class="icon">
                            <svg viewBox="0 0 24 24"><path d="M20.5 3l-.16.03L15 5.1 9 3 3.36 4.9c-.21.07-.36.25-.36.48V20.5c0 .28.22.5.5.5l.16-.03L9 18.9l6 2.1 5.64-1.9c.21-.07.36-.25.36-.48V3.5c0-.28-.22-.5-.5-.5zM15 19l-6-2.11V5l6 2.11V19z"/></svg>
                        </span>
                        خريطة المنطقة
                    </h3>
                </div>
                <div class="map-container" id="mapContainer">
                    <canvas id="mapCanvas"></canvas>
                    <div class="map-location-badge">
                        <svg viewBox="0 0 24 24"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
                        <span id="mapLocation">جاري التحميل...</span>
                    </div>
                    <div class="map-legend">
                        <div class="map-legend-item"><div class="map-legend-dot green"></div> مناطق آمنة</div>
                        <div class="map-legend-item"><div class="map-legend-dot blue"></div> نقاط توزيع المياه</div>
                        <div class="map-legend-item"><div class="map-legend-dot orange"></div> نقاط توزيع الوقود</div>
                        <div class="map-legend-item"><div class="map-legend-dot red"></div> مناطق خطرة</div>
                        <div class="map-legend-item"><div class="map-legend-dot purple"></div> مواقع الشحنات</div>
                    </div>
                </div>
            </div>

            <!-- Shipments Card -->
            <div class="card">
                <div class="card-header">
                    <h3>
                        <span class="icon">
                            <svg viewBox="0 0 24 24"><path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9l1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>
                        </span>
                        الشحنات القادمة
                    </h3>
                </div>
                <div class="shipments-list" id="shipmentsList">
                    <!-- Filled by JS -->
                </div>
            </div>

            <!-- Aid Timeline Card -->
            <div class="card">
                <div class="card-header">
                    <h3>
                        <span class="icon">
                            <svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14zM7 10h2v7H7zm4-3h2v10h-2zm4 6h2v4h-2z"/></svg>
                        </span>
                        تتبع المساعدة
                    </h3>
                </div>
                <div class="aid-timeline" id="aidTimeline">
                    <!-- Filled by JS -->
                </div>
            </div>
        </div>

        <!-- QR Scanner Section -->
        <div class="qr-section">
            <div class="card">
                <div class="card-header">
                    <h3>
                        <span class="icon">
                            <svg viewBox="0 0 24 24"><path d="M3 11h8V3H3v8zm2-6h4v4H5V5zm8-2v8h8V3h-8zm6 6h-4V5h4v4zM3 21h8v-8H3v8zm2-6h4v4H5v-4zm13-2h-2v2h2v-2zm-2 6h2v-2h-2v2zm-2-2h2v2h-2v-2zm2-6h2v2h-2v-2zm0-2h2V7h-2v2zm2 2h2v2h-2v-2zm2 2h2v2h-2v-2zm-4 4h2v2h-2v-2zm-2 2h2v2h-2v-2zm-2-2h2v2h-2v-2zm6-2h2v2h-2v-2zm2 2h2v2h-2v-2zm-2 2h2v2h-2v-2z"/></svg>
                        </span>
                        نظام التحقق بـ QR Code
                    </h3>
                </div>
                <div class="qr-grid">
                    <!-- QR Scanner -->
                    <div class="qr-box">
                        <h4>
                            <svg class="qr-icon-blue" viewBox="0 0 24 24"><path d="M3 11h8V3H3v8zm2-6h4v4H5V5zm8-2v8h8V3h-8zm6 6h-4V5h4v4zM3 21h8v-8H3v8zm2-6h4v4H5v-4zm13-2h-2v2h2v-2zm-2 6h2v-2h-2v2zm-2-2h2v2h-2v-2zm2-6h2v2h-2v-2zm0-2h2V7h-2v2zm2 2h2v2h-2v-2zm2 2h2v2h-2v-2zm-4 4h2v2h-2v-2zm-2 2h2v2h-2v-2zm-2-2h2v2h-2v-2zm6-2h2v2h-2v-2zm2 2h2v2h-2v-2zm-2 2h2v2h-2v-2z"/></svg>
                            مسح QR Code للشحنة
                        </h4>
                        <div class="qr-scanner-container" id="qr-scanner-container">
                            <div class="qr-scanner-placeholder" id="scannerPlaceholder">
                                <svg viewBox="0 0 24 24"><path d="M3 11h8V3H3v8zm2-6h4v4H5V5zm8-2v8h8V3h-8zm6 6h-4V5h4v4zM3 21h8v-8H3v8zm2-6h4v4H5v-4zm13-2h-2v2h2v-2zm-2 6h2v-2h-2v2zm-2-2h2v2h-2v-2zm2-6h2v2h-2v-2zm0-2h2V7h-2v2zm2 2h2v2h-2v-2zm2 2h2v2h-2v-2zm-4 4h2v2h-2v-2zm-2 2h2v2h-2v-2zm-2-2h2v2h-2v-2zm6-2h2v2h-2v-2zm2 2h2v2h-2v-2zm-2 2h2v2h-2v-2z"/></svg>
                                <p>اضغط "بدء المسح" لتفعيل الكاميرا</p>
                            </div>
                            <div id="qr-reader" style="width:100%;display:none;"></div>
                        </div>
                        <button class="btn-scan" id="btnScan" onclick="toggleScanner()">
                            <svg viewBox="0 0 24 24"><path d="M12 9c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3zm0-8c-4.42 0-8 3.58-8 8s3.58 8 8 8 8-3.58 8-8-3.58-8-8-8z"/></svg>
                            بدء المسح
                        </button>
                        <div class="scan-result" id="scanResult">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                            <span id="scanResultText"></span>
                        </div>
                        <div class="scan-error" id="scanError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span id="scanErrorText"></span>
                        </div>
                    </div>

                    <!-- QR Generator -->
                    <div class="qr-box">
                        <h4>
                            <svg class="qr-icon-green" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                            إنشاء QR Code للاستلام
                        </h4>
                        <p style="color: rgba(255,255,255,0.5); font-size: 13px; margin-bottom: 15px;">أنشئ رمز QR للتحقق من استلام المساعدة</p>

                        <div class="qr-output">
                            <div id="qrCodeDisplay"></div>
                            <p style="color: rgba(255,255,255,0.4); font-size: 12px;" id="qrLabel"></p>
                        </div>

                        <button class="btn-generate-qr" onclick="generateQRCode()">
                            <svg viewBox="0 0 24 24"><path d="M3 11h8V3H3v8zm2-6h4v4H5V5zm8-2v8h8V3h-8zm6 6h-4V5h4v4zM3 21h8v-8H3v8zm2-6h4v4H5v-4zm13-2h-2v2h2v-2zm-2 6h2v-2h-2v2zm-2-2h2v2h-2v-2zm2-6h2v2h-2v-2zm0-2h2V7h-2v2zm2 2h2v2h-2v-2zm2 2h2v2h-2v-2zm-4 4h2v2h-2v-2zm-2 2h2v2h-2v-2zm-2-2h2v2h-2v-2zm6-2h2v2h-2v-2zm2 2h2v2h-2v-2zm-2 2h2v2h-2v-2z"/></svg>
                            إنشاء رمز QR
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Verify Modal -->
    <div class="modal-overlay" id="verifyModal">
        <div class="modal-box">
            <div class="modal-verify-info">
                <div class="verify-title" id="verifyTitle">✅ تم التحقق بنجاح</div>
                <div class="verify-detail" id="verifyDetail"></div>
            </div>
            <h3 id="verifyModalTitle">تأكيد الاستلام</h3>
            <p id="verifyModalDesc"></p>
            <div class="modal-buttons">
                <button class="modal-btn success" onclick="confirmDelivery()">تأكيد الاستلام</button>
                <button class="modal-btn danger" onclick="closeVerifyModal()">إغلاق</button>
            </div>
        </div>
    </div>

    <script>
        // ===== Load user data from localStorage =====
        const beneficiaryData = <?= json_encode($beneficiaryData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const beneficiaryShipments = <?= json_encode($beneficiaryShipmentData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let currentUser = null;
        let currentUserIndex = -1;
        let html5QrCode = null;
        let isScanning = false;

        let shipments = beneficiaryShipments.map(s => ({
            id: 'SH' + s.id,
            name: s.name,
            type: ['مياه','ماء','water'].includes(s.name) ? 'water'
                : ['وقود','fuel'].includes(s.name) ? 'fuel'
                : ['دواء','مستلزمات طبية','medical'].includes(s.name) ? 'medical'
                : 'food',
            status: 'arrived',
            qty: s.quantity + ' وحدة',
            origin: s.region,
            eta: s.created_at ? s.created_at.substring(0, 10) : 'غير محدد',
            verified: false
        }));

        let aidTimeline = beneficiaryData.status === 'delivered'
            ? [
                { title: 'تم تسجيل الطلب', desc: 'تم تسجيل بيانات المستفيد', time: '', status: 'completed' },
                { title: 'تم اعتماد الشحنة', desc: 'تم اعتماد شحنة لصالح منطقتك', time: '', status: 'completed' },
                { title: 'تم التسليم', desc: 'تم تحديث حالة المستفيد إلى مستلم', time: '', status: 'completed' }
              ]
            : [
                { title: 'تم تسجيل الطلب', desc: 'تم تسجيل بيانات المستفيد', time: '', status: 'completed' },
                { title: 'قيد المراجعة', desc: 'يتم مراجعة الطلب من قبل المشرف', time: '', status: 'in-progress' },
                { title: 'التسليم', desc: 'سيتم تحديث حالة التسليم عند اكتماله', time: '--', status: 'pending' }
              ];

        // ===== Initialize =====
        function init() {
            loadCurrentUser();
            setCurrentDate();
            loadDashboardData();
            renderShipments();
            renderTimeline();
            initMap();
        }

        // ===== Load Current User =====
        function loadCurrentUser() {
            currentUser = {
                username: beneficiaryData.full_name || 'المستفيد',
                nationalId: beneficiaryData.national_id,
                nationality: beneficiaryData.nationality || 'غير محدد',
                birthDate: beneficiaryData.birth_date,
                gender: beneficiaryData.gender || 'غير محدد',
                maritalStatus: beneficiaryData.marital_status || 'غير محدد',
                displacementLocation: beneficiaryData.zone || 'غير محدد',
                previousResidence: beneficiaryData.previous_residence || 'غير محدد',
                phone: beneficiaryData.phone || 'غير محدد',
                email: beneficiaryData.email || 'غير محدد',
                familyMembers: []
            };

            // Update UI with user data
            document.getElementById('navUsername').textContent = currentUser.username;
            document.getElementById('welcomeName').textContent = currentUser.username;
            document.getElementById('profileFullName').textContent = currentUser.username;
            document.getElementById('profileNationality').textContent = currentUser.nationality;
            document.getElementById('profileNationalId').textContent = 'رقم الهوية: ' + currentUser.nationalId;

            // Build profile details
            const detailsContainer = document.getElementById('profileDetails');
            const details = [
                { label: 'الجنس', value: currentUser.gender },
                { label: 'الحالة الاجتماعية', value: currentUser.maritalStatus },
                { label: 'تاريخ الميلاد', value: currentUser.birthDate },
                { label: 'مكان النزوح', value: currentUser.displacementLocation },
                { label: 'السكن السابق', value: currentUser.previousResidence },
                { label: 'رقم الهاتف', value: currentUser.phone },
                { label: 'البريد الإلكتروني', value: currentUser.email }
            ];

            detailsContainer.innerHTML = details.map(d => `
                <div class="detail-item">
                    <div class="detail-label">${d.label}</div>
                    <div class="detail-value">${d.value}</div>
                </div>
            `).join('');
        }

        // ===== Set Current Date =====
        function setCurrentDate() {
            const now = new Date();
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            document.getElementById('currentDate').textContent = now.toLocaleDateString('ar-PS', options);
        }

        // ===== Load Dashboard Data (simulated) =====
        function loadDashboardData() {
            const location = currentUser.displacementLocation || 'غير محدد';
            const approvedCount = beneficiaryShipments.length;
            const waterCount = beneficiaryShipments.filter(s => /مياه|ماء|water/i.test(s.name)).length;
            const fuelCount = beneficiaryShipments.filter(s => /وقود|fuel/i.test(s.name)).length;
            const aidPercent = beneficiaryData.status === 'delivered' ? 100 : (approvedCount > 0 ? 75 : 25);

            animateValue('lifePercent', 0, aidPercent, 1500, '%');
            document.getElementById('lifeBar').style.width = aidPercent + '%';

            animateValue('waterShipments', 0, waterCount, 1200, ' شحنة');
            document.getElementById('waterBar').style.width = Math.min(waterCount * 10, 100) + '%';

            animateValue('fuelShipments', 0, fuelCount, 1200, ' شحنة');
            document.getElementById('fuelBar').style.width = Math.min(fuelCount * 15, 100) + '%';

            animateValue('etaTime', 0, approvedCount, 1200, ' شحنة');
            document.getElementById('etaBar').style.width = Math.min(approvedCount * 10, 100) + '%';

            // Map location
            document.getElementById('mapLocation').textContent = location;
        }

        // ===== Animate Counter =====
        function animateValue(elementId, start, end, duration, suffix) {
            const el = document.getElementById(elementId);
            const startTime = performance.now();

            function update(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                const current = Math.floor(start + (end - start) * eased);
                el.innerHTML = current + '<span class="unit">' + suffix + '</span>';
                if (progress < 1) requestAnimationFrame(update);
            }
            requestAnimationFrame(update);
        }

        // ===== Render Shipments =====
        function renderShipments() {
            const container = document.getElementById('shipmentsList');
            const icons = {
                water: '<svg viewBox="0 0 24 24"><path d="M12 2c-5.33 4.55-8 8.48-8 11.8 0 4.98 3.8 8.2 8 8.2s8-3.22 8-8.2C20 10.48 17.33 6.55 12 2zm0 18c-3.35 0-6-2.57-6-6.2 0-2.34 1.95-5.44 6-9.14 4.05 3.7 6 6.79 6 9.14 0 3.63-2.65 6.2-6 6.2z"/></svg>',
                food: '<svg viewBox="0 0 24 24"><path d="M18.06 22.99h1.66c.84 0 1.53-.65 1.63-1.48L23 5.05h-5V1h-1.97v4.05h-4.97l.3 2.34c1.71.47 3.31 1.32 4.27 2.26 1.44 1.42 2.43 2.89 2.43 5.29v8.05zM1 21.99V21h15.03v.99c0 .55-.45 1-1 1H2c-.55 0-1-.45-1-1zm15.03-7c0-4-5.97-4-5.97-4H1v7h15.03v-3z"/></svg>',
                fuel: '<svg viewBox="0 0 24 24"><path d="M19.77 7.23l.01-.01-3.72-3.72L15 4.56l2.11 2.11c-.94.36-1.61 1.26-1.61 2.33 0 1.38 1.12 2.5 2.5 2.5.36 0 .69-.08 1-.21v7.21c0 .55-.45 1-1 1s-1-.45-1-1V14c0-1.1-.9-2-2-2h-1V5c0-1.1-.9-2-2-2H6c-1.1 0-2 .9-2 2v16h10v-7.5h1.5v5c0 1.38 1.12 2.5 2.5 2.5s2.5-1.12 2.5-2.5V9c0-.69-.28-1.32-.73-1.77zM12 10H6V5h6v5z"/></svg>',
                medical: '<svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-1.99.9-1.99 2L3 19c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-1 11h-4v4h-4v-4H6v-4h4V6h4v4h4v4z"/></svg>'
            };

            const statusMap = {
                'in-transit': { class: 'in-transit', text: 'في الطريق' },
                'arrived': { class: 'arrived', text: 'وصلت' },
                'delivered': { class: 'delivered', text: 'تم التسليم' }
            };

            container.innerHTML = shipments.map((s, i) => {
                const st = statusMap[s.status];
                return `
                    <div class="shipment-card" id="shipment-${i}">
                        <div class="shipment-icon ${s.type}">${icons[s.type]}</div>
                        <div class="shipment-info">
                            <div class="shipment-name">${s.name}</div>
                            <div class="shipment-detail">${s.qty} • من: ${s.origin} • الوصول: ${s.eta}</div>
                        </div>
                        <span class="shipment-status ${st.class}">${st.text}</span>
                        ${s.status !== 'delivered' ? `
                            <button class="btn-verify ${s.verified ? 'verified' : ''}" onclick="verifyShipment(${i})" ${s.verified ? 'disabled' : ''}>
                                <svg viewBox="0 0 24 24"><path d="M3 11h8V3H3v8zm2-6h4v4H5V5zm8-2v8h8V3h-8zm6 6h-4V5h4v4zM3 21h8v-8H3v8zm2-6h4v4H5v-4zm13-2h-2v2h2v-2zm-2 6h2v-2h-2v2zm-2-2h2v2h-2v-2zm2-6h2v2h-2v-2zm0-2h2V7h-2v2zm2 2h2v2h-2v-2zm2 2h2v2h-2v-2zm-4 4h2v2h-2v-2zm-2 2h2v2h-2v-2zm-2-2h2v2h-2v-2zm6-2h2v2h-2v-2zm2 2h2v2h-2v-2zm-2 2h2v2h-2v-2z"/></svg>
                                ${s.verified ? 'تم التحقق' : 'تحقق'}
                            </button>
                        ` : ''}
                    </div>
                `;
            }).join('');
        }

        // ===== Render Timeline =====
        function renderTimeline() {
            const container = document.getElementById('aidTimeline');
            container.innerHTML = aidTimeline.map(item => `
                <div class="timeline-item ${item.status}">
                    <div class="tl-title">${item.title}</div>
                    <div class="tl-desc">${item.desc}</div>
                    <div class="tl-time">${item.time}</div>
                </div>
            `).join('');
        }

        // ===== Map Drawing =====
        function initMap() {
            const canvas = document.getElementById('mapCanvas');
            const container = document.getElementById('mapContainer');
            canvas.width = container.offsetWidth;
            canvas.height = container.offsetHeight;

            const ctx = canvas.getContext('2d');
            const W = canvas.width;
            const H = canvas.height;

            // Background
            ctx.fillStyle = '#0a1628';
            ctx.fillRect(0, 0, W, H);

            // Grid
            ctx.strokeStyle = 'rgba(255,255,255,0.03)';
            ctx.lineWidth = 1;
            for (let x = 0; x < W; x += 40) {
                ctx.beginPath();
                ctx.moveTo(x, 0);
                ctx.lineTo(x, H);
                ctx.stroke();
            }
            for (let y = 0; y < H; y += 40) {
                ctx.beginPath();
                ctx.moveTo(0, y);
                ctx.lineTo(W, y);
                ctx.stroke();
            }

            // Gaza strip outline (simplified)
            ctx.strokeStyle = 'rgba(30, 136, 229, 0.4)';
            ctx.lineWidth = 2;
            ctx.beginPath();
            const gx = W * 0.15;
            const gy = H * 0.1;
            const gw = W * 0.7;
            const gh = H * 0.8;

            ctx.moveTo(gx, gy);
            ctx.quadraticCurveTo(gx + gw * 0.3, gy - 5, gx + gw * 0.5, gy + gh * 0.05);
            ctx.quadraticCurveTo(gx + gw * 0.7, gy + gh * 0.02, gx + gw, gy + gh * 0.1);
            ctx.lineTo(gx + gw, gy + gh * 0.9);
            ctx.quadraticCurveTo(gx + gw * 0.7, gy + gh, gx + gw * 0.5, gy + gh);
            ctx.quadraticCurveTo(gx + gw * 0.3, gy + gh * 0.98, gx, gy + gh);
            ctx.lineTo(gx, gy);
            ctx.stroke();

            // Area divisions
            ctx.strokeStyle = 'rgba(255,255,255,0.08)';
            ctx.lineWidth = 1;
            ctx.setLineDash([5, 5]);

            // North, Middle, South lines
            const thirdH = gh / 3;
            ctx.beginPath();
            ctx.moveTo(gx, gy + thirdH);
            ctx.lineTo(gx + gw, gy + thirdH);
            ctx.stroke();

            ctx.beginPath();
            ctx.moveTo(gx, gy + thirdH * 2);
            ctx.lineTo(gx + gw, gy + thirdH * 2);
            ctx.stroke();

            ctx.setLineDash([]);

            // Labels
            ctx.fillStyle = 'rgba(255,255,255,0.25)';
            ctx.font = '12px Cairo';
            ctx.textAlign = 'center';
            ctx.fillText('شمال غزة', gx + gw * 0.2, gy + thirdH * 0.5);
            ctx.fillText('وسط غزة', gx + gw * 0.5, gy + thirdH * 1.5);
            ctx.fillText('جنوب غزة (خان يونس)', gx + gw * 0.5, gy + thirdH * 2.6);

            // Points of interest
            const points = [
                { x: gx + gw * 0.3, y: gy + thirdH * 0.4, color: '#51cf66', r: 8, label: 'منطقة آمنة' },
                { x: gx + gw * 0.6, y: gy + thirdH * 0.5, color: '#339af0', r: 6, label: 'نقطة مياه' },
                { x: gx + gw * 0.75, y: gy + thirdH * 0.7, color: '#ff922b', r: 6, label: 'وقود' },
                { x: gx + gw * 0.25, y: gy + thirdH * 1.5, color: '#51cf66', r: 8, label: 'منطقة آمنة' },
                { x: gx + gw * 0.55, y: gy + thirdH * 1.6, color: '#e64980', r: 7, label: 'شحنة قادمة' },
                { x: gx + gw * 0.4, y: gy + thirdH * 2.5, color: '#51cf66', r: 8, label: 'منطقة آمنة' },
                { x: gx + gw * 0.65, y: gy + thirdH * 2.7, color: '#339af0', r: 6, label: 'نقطة مياه' },
                { x: gx + gw * 0.15, y: gy + thirdH * 0.8, color: '#ff6b6b', r: 5, label: 'خطر' },
                { x: gx + gw * 0.85, y: gy + thirdH * 2.2, color: '#ff6b6b', r: 5, label: 'خطر' },
                { x: gx + gw * 0.45, y: gy + thirdH * 0.3, color: '#e64980', r: 7, label: 'شحنة قادمة' },
            ];

            points.forEach(p => {
                // Glow
                const gradient = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r * 3);
                gradient.addColorStop(0, p.color + '40');
                gradient.addColorStop(1, 'transparent');
                ctx.fillStyle = gradient;
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r * 3, 0, Math.PI * 2);
                ctx.fill();

                // Dot
                ctx.fillStyle = p.color;
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fill();

                // Label
                ctx.fillStyle = 'rgba(255,255,255,0.6)';
                ctx.font = '10px Cairo';
                ctx.textAlign = 'center';
                ctx.fillText(p.label, p.x, p.y - p.r - 6);
            });

            // User location marker
            const userX = gx + gw * 0.45;
            const userY = gy + thirdH * 2.5;

            // Pulse animation (static for now)
            ctx.fillStyle = 'rgba(30, 136, 229, 0.15)';
            ctx.beginPath();
            ctx.arc(userX, userY, 25, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#1e88e5';
            ctx.beginPath();
            ctx.arc(userX, userY, 10, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#fff';
            ctx.beginPath();
            ctx.arc(userX, userY, 4, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#fff';
            ctx.font = 'bold 11px Cairo';
            ctx.textAlign = 'center';
            ctx.fillText('📍 موقعك', userX, userY + 22);

            // Animate points pulse
            let frame = 0;
            function animateMap() {
                frame++;
                // We won't clear the whole canvas, just redraw animated elements
                // For simplicity, we skip continuous animation
            }
            // Static map is fine for this use case
        }

        // ===== Verify Shipment =====
        function verifyShipment(index) {
            const shipment = shipments[index];
            document.getElementById('verifyTitle').textContent = `📦 ${shipment.name}`;
            document.getElementById('verifyDetail').textContent = `من: ${shipment.origin} | الكمية: ${shipment.qty} | الوصول: ${shipment.eta}`;
            document.getElementById('verifyModalTitle').textContent = 'تأكيد استلام الشحنة';
            document.getElementById('verifyModalDesc').textContent = `هل تؤكد استلام "${shipment.name}"؟ سيتم تسجيل الاستلام في النظام.`;
            document.getElementById('verifyModal').classList.add('active');
            document.getElementById('verifyModal').dataset.shipmentIndex = index;
        }

        function confirmDelivery() {
            const index = parseInt(document.getElementById('verifyModal').dataset.shipmentIndex);
            if (isNaN(index)) return;

            shipments[index].verified = true;
            if (shipments[index].status === 'in-transit') {
                shipments[index].status = 'arrived';
            } else if (shipments[index].status === 'arrived') {
                shipments[index].status = 'delivered';
            }

            renderShipments();
            closeVerifyModal();
            showToast('✅ تم تأكيد الاستلام بنجاح!');
        }

        function closeVerifyModal() {
            document.getElementById('verifyModal').classList.remove('active');
        }

        // ===== QR Scanner =====
        function toggleScanner() {
            const btn = document.getElementById('btnScan');
            const readerEl = document.getElementById('qr-reader');
            const placeholder = document.getElementById('scannerPlaceholder');

            if (!isScanning) {
                // Start scanning
                html5QrCode = new Html5Qrcode("qr-reader");
                html5QrCode.start(
                    { facingMode: "environment" },
                    { fps: 10, qrbox: { width: 250, height: 250 } },
                    onScanSuccess,
                    onScanFailure
                ).then(() => {
                    isScanning = true;
                    btn.innerHTML = '<svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm5 11h-4v4h-2v-4H7v-2h4V7h2v4h4v2z"/></svg> إيقاف المسح';
                    btn.classList.add('stop');
                    readerEl.style.display = 'block';
                    placeholder.style.display = 'none';
                    document.getElementById('scanResult').classList.remove('show');
                    document.getElementById('scanError').classList.remove('show');
                }).catch(err => {
                    showToast('⚠️ خطأ في تفعيل الكاميرا: ' + err, true);
                });
            } else {
                // Stop scanning
                if (html5QrCode) {
                    html5QrCode.stop().then(() => {
                        isScanning = false;
                        btn.innerHTML = '<svg viewBox="0 0 24 24"><path d="M12 9c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3zm0-8c-4.42 0-8 3.58-8 8s3.58 8 8 8 8-3.58 8-8-3.58-8-8-8z"/></svg> بدء المسح';
                        btn.classList.remove('stop');
                        readerEl.style.display = 'none';
                        placeholder.style.display = 'flex';
                    });
                }
            }
        }

        function onScanSuccess(decodedText) {
            // Stop scanning
            if (html5QrCode && isScanning) {
                html5QrCode.stop().then(() => {
                    isScanning = false;
                    const btn = document.getElementById('btnScan');
                    btn.innerHTML = '<svg viewBox="0 0 24 24"><path d="M12 9c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3zm0-8c-4.42 0-8 3.58-8 8s3.58 8 8 8 8-3.58 8-8-3.58-8-8-8z"/></svg> بدء المسح';
                    btn.classList.remove('stop');
                    document.getElementById('qr-reader').style.display = 'none';
                    document.getElementById('scannerPlaceholder').style.display = 'flex';
                });
            }

            // Parse QR code data
            try {
                const data = JSON.parse(decodedText);

                if (data.type === 'shipment' && data.id) {
                    // Find matching shipment
                    const matchIndex = shipments.findIndex(s => s.id === data.id);
                    if (matchIndex !== -1) {
                        document.getElementById('scanResultText').textContent = `تم مسح شحنة: ${shipments[matchIndex].name}`;
                        document.getElementById('scanResult').classList.add('show');
                        document.getElementById('scanError').classList.remove('show');
                        verifyShipment(matchIndex);
                        showToast('✅ تم التعرف على الشحنة!');
                    } else {
                        document.getElementById('scanErrorText').textContent = 'رقم الشحنة غير موجود في النظام';
                        document.getElementById('scanError').classList.add('show');
                        document.getElementById('scanResult').classList.remove('show');
                        showToast('⚠️ الشحنة غير موجودة', true);
                    }
                } else if (data.type === 'delivery' && data.id) {
                    // Delivery confirmation
                    document.getElementById('scanResultText').textContent = `تم تأكيد استلام المساعدة: ${data.id}`;
                    document.getElementById('scanResult').classList.add('show');
                    document.getElementById('scanError').classList.remove('show');
                    showToast('✅ تم تأكيد استلام المساعدة!');
                } else {
                    document.getElementById('scanErrorText').textContent = 'رمز QR غير صالح';
                    document.getElementById('scanError').classList.add('show');
                    document.getElementById('scanResult').classList.remove('show');
                    showToast('⚠️ رمز QR غير صالح', true);
                }
            } catch (e) {
                // Plain text QR
                document.getElementById('scanResultText').textContent = `تم المسح: ${decodedText.substring(0, 50)}`;
                document.getElementById('scanResult').classList.add('show');
                document.getElementById('scanError').classList.remove('show');
                showToast('📱 تم مسح الرمز بنجاح');
            }
        }

        function onScanFailure(error) {
            // Silently ignore scan failures (too frequent)
        }

        // ===== Generate QR Code =====
        function generateQRCode() {
            const display = document.getElementById('qrCodeDisplay');
            const label = document.getElementById('qrLabel');

            display.innerHTML = '';
            display.style.display = 'block';

            // Generate unique delivery code
            const deliveryId = 'GZ-' + Date.now().toString(36).toUpperCase();
            const qrData = JSON.stringify({
                type: 'delivery',
                id: deliveryId,
                user: currentUser.nationalId,
                username: currentUser.username,
                location: currentUser.displacementLocation,
                timestamp: new Date().toISOString()
            });

            new QRCode(display, {
                text: qrData,
                width: 180,
                height: 180,
                colorDark: '#0f0c29',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.H
            });

            label.textContent = `رمز الاستلام: ${deliveryId}`;
            label.style.color = '#51cf66';
            label.style.fontWeight = '600';

            showToast('✅ تم إنشاء رمز QR بنجاح!');
        }

        // ===== Toast Notification =====
        function showToast(message, isError = false) {
            const toast = document.getElementById('toast');
            const msgEl = document.getElementById('toastMessage');
            msgEl.textContent = message;

            if (isError) {
                toast.classList.add('error');
            } else {
                toast.classList.remove('error');
            }

            toast.classList.add('show');
            setTimeout(() => toast.classList.remove('show'), 3000);
        }

        // ===== Go to Edit Page =====
        function goToEditPage() {
            // In real app, navigate to edit page
            // For demo, we'll show an alert
            if (currentUserIndex >= 0) {
                sessionStorage.setItem('editUserIndex', currentUserIndex);
            }
             window.location.href = 'register.php';
            
            
        }

        // ===== Logout =====
   function logout() {
       window.location.href = 'logout.php';
}
        // ===== Handle window resize for map =====
        window.addEventListener('resize', () => {
            const canvas = document.getElementById('mapCanvas');
            const container = document.getElementById('mapContainer');
            canvas.width = container.offsetWidth;
            canvas.height = container.offsetHeight;
            initMap();
        });

        // ===== Initialize on load =====
        window.addEventListener('DOMContentLoaded', init);
    </script>
<script>
function goEditProfile(){ window.location.href='register.php'; }
function exportBeneficiaryReport(){window.print();}
function generateBeneficiaryQR(){
  const el=document.getElementById('qrcode')||document.getElementById('qrCode')||document.querySelector('.qr-code');
  if(!el){return;}
  el.innerHTML='';
  if(window.QRCode){new QRCode(el,{text:<?= json_encode($qrPayload ?? '', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,width:180,height:180});}
}
document.addEventListener('DOMContentLoaded',function(){try{generateBeneficiaryQR();}catch(e){}});
</script>

<a href="register.php" class="family-update-backup-btn">تحديث ملف العائلة</a>
<style>
.family-update-backup-btn{
  position:fixed;right:18px;bottom:18px;z-index:99999;
  background:linear-gradient(135deg,#1e88e5,#00bcd4);
  color:#fff;text-decoration:none;border-radius:14px;
  padding:12px 20px;font-family:'Cairo',sans-serif;font-weight:800;
  box-shadow:0 8px 24px rgba(30,136,229,.35)
}
</style>

</body>
</html>

