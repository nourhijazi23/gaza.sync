<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'supplier') {
    header('Location: login.php');
    exit();
}
require_once 'db.php';

if (!function_exists('gs_real_display_name')) {
    function gs_real_display_name($pdo, $userId, $username, $role) {
        return $username ?: 'مستخدم';
    }
}

if (!function_exists('gs_status_ar')) { function gs_status_ar($s){ $m=['pending'=>'قيد المراجعة','approved'=>'معتمد','rejected'=>'مرفوض']; return $m[$s] ?? $s; }}
$current_supplier_id=(int)$_SESSION['user_id'];
$csrfToken = gs_csrf_token();
$success_msg = $_SESSION['supplier_success'] ?? '';
unset($_SESSION['supplier_success']);
$error_msg='';
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action'] ?? '')==='add_shipment') {
    if (!gs_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error_msg='انتهت صلاحية النموذج، يرجى تحديث الصفحة والمحاولة مرة أخرى.';
    } else {
    $item_type=trim($_POST['item_type'] ?? '');
    $quantity=filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
    $target_zone=trim($_POST['target_zone'] ?? '');
    if($item_type==='' || strlen($item_type)>255 || $quantity===false || $quantity<=0 || $target_zone==='' || strlen($target_zone)>100) { $error_msg='يرجى تعبئة بيانات الشحنة بشكل صحيح.'; }
    else {
        try {
            $stmt=$pdo->prepare("INSERT INTO shipments (supplier_id,item_type,quantity,target_zone,status) VALUES (:sid,:it,:q,:z,'pending')");
            $stmt->execute([':sid'=>$current_supplier_id,':it'=>$item_type,':q'=>$quantity,':z'=>$target_zone]);
            $_SESSION['supplier_success']='تم تسجيل الشحنة بنجاح.';
            $_SESSION['csrf_token']=bin2hex(random_bytes(32));
            header('Location: dhbm.php');
            exit();
        } catch(PDOException $e){ $error_msg='تعذر حفظ الشحنة في قاعدة البيانات.'; }
    }
    }
}
$displayName = $_SESSION['display_name'] ?? gs_real_display_name($pdo, (int)($_SESSION['user_id'] ?? 0), (string)($_SESSION['username'] ?? ''), 'supplier');
$firstNameParts = preg_split('/\\s+/', trim((string)$displayName));
$firstName = $firstNameParts[0] ?? $displayName;

function gs_supplier_fetch_all($pdo, $sql, $params = []) { $st=$pdo->prepare($sql); $st->execute($params); return $st->fetchAll(PDO::FETCH_ASSOC); }
$supplierShipments = gs_supplier_fetch_all($pdo, "SELECT id,item_type,quantity,target_zone,status,created_at FROM shipments WHERE supplier_id=:sid ORDER BY id DESC LIMIT 30", [':sid'=>$current_supplier_id]);
$supplierStatsRows = gs_supplier_fetch_all($pdo, "SELECT COUNT(*) total, COALESCE(SUM(quantity), 0) total_quantity, COALESCE(SUM(status = 'pending'), 0) pending, COALESCE(SUM(status = 'approved'), 0) approved FROM shipments WHERE supplier_id = :sid", [':sid'=>$current_supplier_id]);
$supplierStats = $supplierStatsRows[0];
$supplierTotal = (int)$supplierStats['total'];
$supplierQuantity = (int)$supplierStats['total_quantity'];
$supplierPending = (int)$supplierStats['pending'];
$supplierApproved = (int)$supplierStats['approved'];
$supplierUsers = [];
$supplierChartRows = array_map(function ($shipment) {
    return [
        'id' => (int)$shipment['id'],
        'type' => (string)$shipment['item_type'],
        'quantity' => (int)$shipment['quantity'],
        'region' => (string)$shipment['target_zone'],
        'date' => (string)$shipment['created_at'],
        'status' => (string)$shipment['status']
    ];
}, $supplierShipments);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gaza Sync - لوحة تحكم المورد</title>
    
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Font Awesome CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts - Cairo -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;800;900&display=swap" rel="stylesheet">
    
     <style>
        :root {
            --primary-blue: #2563eb;
            --dark-blue: #1e40af;
            --light-blue: #3b82f6;
            --teal: #14b8a6;
            --light-teal: #5eead4;
            --white: #ffffff;
            --gray-50: #f8fafc;
            --gray-100: #f1f5f9;
            --gray-200: #e2e8f0;
            --gray-300: #cbd5e1;
            --gray-600: #475569;
            --gray-700: #334155;
            --gray-800: #1e293b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Cairo', sans-serif;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            color: var(--gray-800);
            line-height: 1.6;
            min-height: 100vh;
        }

        /* ===== Header ===== */
        .header {
            background: rgba(255, 255, 255, 0.05);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            
           margin-top: 30px;
           max-width: 1800px;
        }

        .header-content {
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

        .logo-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo-container {
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary-blue), var(--teal));
            border-radius: 16px;
            box-shadow: 0 4px 15px rgba(37, 99, 235, 0.2);
        }

        .logo-container img {
            width: 60px;
            height: 60px;
            object-fit: contain;
        }

        .logo-text h1 {
            font-size: 1.8rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-blue), var(--teal));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
            line-height: 1.2;
        }

        .logo-text p {
            font-size: 0.9rem;
            color: var(--gray-600);
            margin: 0;
            font-weight: 600;
        }

        .user-section {
            display: flex;
            align-items: center;
            gap: 1rem;
            background: var(--gray-50);
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            border: 2px solid var(--gray-200);
        }

        .user-avatar {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, var(--primary-blue), var(--teal));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 1.3rem;
            font-weight: 700;
        }

        .user-info h3 {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--gray-800);
            margin: 0;
        }

        .user-info p {
            font-size: 0.8rem;
            color: var(--gray-600);
            margin: 0;
        }

        /* ===== Main Container ===== */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        /* ===== Welcome Section ===== */
        .welcome-section {
             background: linear-gradient(135deg, rgba(30, 136, 229, 0.2), rgba(0, 188, 212, 0.1));
             border: 1px solid rgba(30, 136, 229, 0.2);
               border-radius: 20px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            color: var(--white);
            box-shadow: var(--shadow-xl);
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 400px;
            height: 400px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }

        .welcome-section h2 {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .welcome-section p {
            font-size: 1.1rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        /* ===== Stats Grid ===== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1.8rem;
            box-shadow: var(--shadow-md);
            display: flex;
            align-items: center;
            gap: 1.2rem;
            transition: all 0.3s ease;
           
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 5px;
            height: 100%;
            background: linear-gradient(180deg, var(--primary-blue), var(--teal));
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
            border-color: var(--light-blue);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            flex-shrink: 0;
        }

        .stat-icon.blue {
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: var(--primary-blue);
        }

        .stat-icon.teal {
            background: linear-gradient(135deg, #ccfbf1, #99f6e4);
            color: var(--teal);
        }

        .stat-icon.orange {
            background: linear-gradient(135deg, #fed7aa, #fdba74);
            color: #ea580c;
        }

        .stat-icon.green {
            background: linear-gradient(135deg, #bbf7d0, #86efac);
            color: var(--success);
        }

        .stat-content h3 {
            font-size: 0.95rem;
            color: rgba(255,255,255,0.5);
            margin-bottom: 0.4rem;
            font-weight: 600;
        }

        .stat-content p {
            font-size: 2rem;
            font-weight: 800;
            color: rgba(255,255,255,0.5);
            margin: 0;
            line-height: 1;
        }

        .stat-content span {
            font-size: 0.85rem;
            color: var(--success);
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            margin-top: 0.3rem;
        }

        /* ===== Quick Actions ===== */
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .action-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 2rem;
            box-shadow: var(--shadow-md);
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            display: block;
        }

        .action-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
            border-color: var(--primary-blue);
        }

        .action-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.2rem;
            background: linear-gradient(135deg, var(--primary-blue), var(--teal));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            color: var(--white);
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.3);
        }

        .action-card h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: white;
            margin-bottom: 0.5rem;
        }

        .action-card p {
            color: rgba(255,255,255,0.5);
            font-size: 0.95rem;
        }

        /* ===== Alerts Section ===== */
        .alerts-section {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 1.8rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-md);
           
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }

        .section-header h2 {
            font-size: 1.4rem;
            font-weight: 700;
            color: white;
            display: flex;
            align-items: center;
            gap: 0.7rem;
        }

        .section-header h2 i {
            color: var(--warning);
            font-size: 1.5rem;
        }

        .alert-item {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border-right: 5px solid var(--warning);
            padding: 1.3rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            transition: all 0.3s ease;
        }

        .alert-item:hover {
            transform: translateX(-5px);
            box-shadow: var(--shadow-md);
        }

        .alert-item:last-child {
            margin-bottom: 0;
        }

        .alert-body {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .alert-icon-box {
            width: 50px;
            height: 50px;
            background: var(--warning);
            color: var(--white);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .alert-text h4 {
            font-size: 1rem;
            color: var(--gray-800);
            margin-bottom: 0.3rem;
            font-weight: 700;
        }

        .alert-text p {
            font-size: 0.9rem;
            color: var(--gray-600);
        }

        .alert-btn {
            padding: 0.7rem 1.5rem;
            background: var(--primary-blue);
            color: var(--white);
            border: none;
            border-radius: 10px;
            font-family: 'Cairo', sans-serif;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-btn:hover {
            background: var(--dark-blue);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.3);
        }

        /* ===== Content Grid ===== */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 968px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        /* ===== Card Styles ===== */
        .card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            box-shadow: var(--shadow-md);
            overflow: hidden;
           
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            color: var(--white);
            padding: 1.3rem 1.8rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-header h2 {
            font-size: 1.2rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .card-header h2 i {
            font-size: 1.3rem;
        }

        .card-body {
            padding: 1.8rem;
        }

        /* ===== Table Styles ===== */
        .table-responsive {
            overflow-x: auto;
            border-radius: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead {
            background: var(--gray-100);
        }

        th {
            padding: 1rem;
            text-align: right;
            font-weight: 700;
            color: var(--gray-700);
            font-size: 0.9rem;
            border-bottom: 2px solid var(--gray-200);
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 0.9rem;
            color: white;
        }

        tbody tr {
            transition: background 0.2s ease;
        }

        tbody tr:hover {
             border-color: rgba(30, 136, 229, 0.3);
            background: rgba(255,255,255,0.06);
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 700;
            display: inline-block;
        }

        .status-received {
            background: #d1fae5;
            color: #065f46;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-transit {
            background: #dbeafe;
            color: #1e40af;
        }

        .action-btns {
            display: flex;
            gap: 0.5rem;
        }

        .btn-icon {
            width: 36px;
            height: 36px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .btn-edit {
            background: #dbeafe;
            color: var(--primary-blue);
        }

        .btn-edit:hover {
            background: var(--primary-blue);
            color: var(--white);
        }

        .btn-delete {
            background: #fee2e2;
            color: var(--danger);
        }

        .btn-delete:hover {
            background: var(--danger);
            color: var(--white);
        }

        /* ===== Chart Container ===== */
        .chart-wrapper {
            position: relative;
            height: 320px;
        }

        /* ===== Modal Styles ===== */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            padding: 1rem;
        }

        .modal-overlay.active {
            display: flex;
        }

        .modal {
            background: var(--white);
            border-radius: 20px;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            animation: modalSlide 0.3s ease;
            box-shadow: var(--shadow-xl);
        }

        @keyframes modalSlide {
            from {
                opacity: 0;
                transform: scale(0.9) translateY(20px);
            }
            to {
                opacity: 1;
                transform: scale(1) translateY(0);
            }
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            color: var(--white);
            padding: 1.5rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-radius: 20px 20px 0 0;
        }

        .modal-header h3 {
            font-size: 1.4rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.7rem;
        }

        .modal-close {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            color: var(--white);
            font-size: 1.3rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 2rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.2rem;
        }

        .form-group {
            margin-bottom: 0.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 700;
            margin-bottom: 0.6rem;
            color: var(--gray-700);
            font-size: 0.95rem;
        }

        .form-group label .required {
            color: var(--danger);
            margin-right: 0.2rem;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.9rem 1.2rem;
            border: 2px solid var(--gray-200);
            border-radius: 12px;
            font-family: 'Cairo', sans-serif;
            font-size: 1rem;
            transition: all 0.3s ease;
            outline: none;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        }

        .modal-footer {
            padding: 1.5rem 2rem;
            border-top: 2px solid var(--gray-100);
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .btn {
            padding: 0.9rem 2rem;
            border: none;
            border-radius: 12px;
            font-family: 'Cairo', sans-serif;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-blue), var(--dark-blue));
            color: var(--white);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(37, 99, 235, 0.3);
        }

        .btn-secondary {
            background: var(--gray-200);
            color: var(--gray-700);
        }

        .btn-secondary:hover {
            background: var(--gray-300);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success), #34d399);
            color: var(--white);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(16, 185, 129, 0.3);
        }

        /* ===== Reports Modal ===== */
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .report-card {
            background: linear-gradient(135deg, var(--gray-50), var(--white));
            border: 2px solid var(--gray-200);
            border-radius: 16px;
            padding: 1.8rem;
            text-align: center;
            transition: all 0.3s ease;
        }

        .report-card:hover {
            border-color: var(--primary-blue);
            transform: translateY(-3px);
            box-shadow: var(--shadow-md);
        }

        .report-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 1rem;
            background: linear-gradient(135deg, var(--primary-blue), var(--teal));
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: var(--white);
        }

        .report-card h4 {
            font-size: 1.1rem;
            color: var(--gray-800);
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .report-card p {
            color: var(--gray-600);
            font-size: 0.9rem;
        }

        .report-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary-blue);
            margin: 0.5rem 0;
        }

        /* ===== Delete Modal ===== */
        .delete-modal .modal-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            background: #fee2e2;
            color: var(--danger);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
        }

        .delete-modal .modal-body {
            text-align: center;
            padding: 2.5rem 2rem;
        }

        .delete-modal h3 {
            font-size: 1.5rem;
            color: var(--gray-800);
            margin-bottom: 1rem;
            font-weight: 700;
        }

        .delete-modal p {
            color: var(--gray-600);
            font-size: 1rem;
            line-height: 1.8;
        }

        /* ===== Success Modal ===== */
        .success-modal .modal-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            background: #d1fae5;
            color: var(--success);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
        }

        .success-modal .modal-body {
            text-align: center;
            padding: 2.5rem 2rem;
        }

        /* ===== Responsive ===== */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }

            .logo-text h1 {
                font-size: 1.4rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }

            .container {
                padding: 1rem;
            }

            .welcome-section {
                padding: 1.8rem;
            }

            .welcome-section h2 {
                font-size: 1.5rem;
            }

            .modal-footer {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }

        /* ===== Empty State ===== */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--gray-600);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
            color: var(--primary-blue);
        }

        .empty-state p {
            font-size: 1.1rem;
            font-weight: 600;
        }

        /* ===== Notification ===== */
        .notification {
            position: fixed;
            top: 100px;
            left: 50%;
            transform: translateX(-50%) translateY(-20px);
            background: var(--white);
            padding: 1.2rem 2.5rem;
            border-radius: 12px;
            box-shadow: var(--shadow-xl);
            z-index: 3000;
            font-weight: 600;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            border-right: 5px solid var(--primary-blue);
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .notification.show {
            opacity: 1;
            visibility: visible;
            transform: translateX(-50%) translateY(0);
        }

        .notification.success {
            border-right-color: var(--success);
        }

        .notification.error {
            border-right-color: var(--danger);
        }

        .notification i {
            font-size: 1.3rem;
        }
    .logo-section .logo-img {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    object-fit:contain;
    background: rgba(255, 255, 255, 0.05);
    padding: 3px;}
    
.logo-icon img{width:100%!important;height:100%!important;object-fit:contain!important;display:block!important;border-radius:50%}
.logo-box img,.logo-container img,.logo-img,.header-logo img,.navbar-brand .logo-img{object-fit:contain!important}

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

</style>
<link rel="stylesheet" href="../css/professional.css">
</head>
<body>

    <!-- Header -->
    <header class="header">
        <div class="header-content">
            <div class="logo-section">
                <img src="../assets/logo.jpg" alt="Gaza Sync" class="logo-img">
                <div class="logo-text">
                    <h1>Gaza Sync</h1>
                    <p>لوحة تحكم المورد</p>
                </div>
            </div>
            <div class="user-section">
                <div class="user-avatar"><?= gs_h(mb_substr($firstName,0,1,'UTF-8')) ?></div>
                <div class="user-info">
                    <h3><?= gs_h($firstName) ?></h3>
                    <p>مورد معتمد</p>
                </div>
                <button onclick="window.location.href='logout.php'" style="padding:8px 14px;border-radius:12px;background:#fee2e2;color:#991b1b;border:0;font-weight:800;cursor:pointer">خروج</button>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <?php if($success_msg): ?><div style="margin:15px auto;max-width:900px;background:#d1fae5;color:#065f46;padding:12px;border-radius:12px;text-align:center;font-weight:800"><?= htmlspecialchars($success_msg,ENT_QUOTES,'UTF-8') ?></div><?php endif; ?>
<?php if($error_msg): ?><div style="margin:15px auto;max-width:900px;background:#fee2e2;color:#991b1b;padding:12px;border-radius:12px;text-align:center;font-weight:800"><?= htmlspecialchars($error_msg,ENT_QUOTES,'UTF-8') ?></div><?php endif; ?>
<div class="container">

        <!-- Welcome Section -->
        <div class="welcome-section">
            <h2>أهلاً وسهلاً يا <?= gs_h($firstName) ?> 👋</h2>
            <p>لوحة التحكم الخاصة بك - تابع شحناتك وإحصائياتك بكل سهولة</p>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-box-open"></i>
                </div>
                <div class="stat-content">
                    <h3>إجمالي الشحنات</h3>
                    <p id="totalShipments"><?= $supplierTotal ?></p>
                    <span><i class="fas fa-arrow-up"></i> 12% هذا الشهر</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon teal">
                    <i class="fas fa-weight-hanging"></i>
                </div>
                <div class="stat-content">
                    <h3>إجمالي الكمية (طن)</h3>
                    <p id="totalQuantity"><?= $supplierQuantity ?></p>
                    <span><i class="fas fa-arrow-up"></i> 8% هذا الشهر</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <h3>قيد الانتظار</h3>
                    <p id="pendingShipments"><?= $supplierPending ?></p>
                    <span>بانتظار الاستلام</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-check-double"></i>
                </div>
                <div class="stat-content">
                    <h3>تم الاستلام</h3>
                    <p id="receivedShipments"><?= $supplierApproved ?></p>
                    <span><i class="fas fa-check"></i> مكتملة</span>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <div class="action-card" onclick="openAddShipmentModal()">
                <div class="action-icon">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <h3>إضافة شحنة جديدة</h3>
                <p>تسجيل شحنة توريد جديدة للنظام</p>
            </div>
            <div class="action-card" onclick="openReportsModal()">
                <div class="action-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h3>التقارير والإحصائيات</h3>
                <p>عرض التقارير التفصيلية والإحصائيات</p>
            </div>
            <div class="action-card" onclick="openUsersModal()">
                <div class="action-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h3>إدارة المستخدمين</h3>
                <p>إضافة وتعديل بيانات الأفراد</p>
            </div>
        </div>

        
        <div class="alerts-section">
          <div class="section-header"><h2><i class="fas fa-truck"></i> شحناتي الأخيرة</h2><button class="btn btn-primary" onclick="window.print()">تصدير تقرير</button></div>
          <div style="overflow:auto"><table style="width:100%;border-collapse:collapse"><thead><tr><th style="color:white;padding:10px">#</th><th style="color:white;padding:10px">النوع</th><th style="color:white;padding:10px">الكمية</th><th style="color:white;padding:10px">المنطقة</th><th style="color:white;padding:10px">الحالة</th><th style="color:white;padding:10px">التاريخ</th></tr></thead><tbody>
          <?php foreach($supplierShipments as $sh): ?><tr><td style="color:white;padding:10px"><?= gs_h($sh['id']) ?></td><td style="color:white;padding:10px"><?= gs_h($sh['item_type']) ?></td><td style="color:white;padding:10px"><?= gs_h($sh['quantity']) ?></td><td style="color:white;padding:10px"><?= gs_h($sh['target_zone']) ?></td><td style="color:white;padding:10px"><?= gs_h(gs_status_ar($sh['status'] ?? 'pending')) ?></td><td style="color:white;padding:10px"><?= gs_h($sh['created_at'] ?? '') ?></td></tr><?php endforeach; ?>
          <?php if (!$supplierShipments): ?><tr><td colspan="6" style="color:white;padding:10px;text-align:center">لا توجد شحنات مسجلة.</td></tr><?php endif; ?>
          </tbody></table></div>
        </div>

        <!-- Alerts Section -->
        <div class="alerts-section">
            <div class="section-header">
                <h2><i class="fas fa-bell"></i> التنبيهات والنواقص</h2>
            </div>
            <div class="alert-item">
                <div class="alert-body">
                    <div class="alert-icon-box"><i class="fas fa-info-circle"></i></div>
                    <div class="alert-text">
                        <h4><?= $supplierPending ?> شحنة قيد المراجعة</h4>
                        <p><?= $supplierPending > 0 ? 'تظهر الشحنات هنا بعد تسجيلها.' : 'لا توجد شحنات معلقة حالياً.' ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">

            <!-- Shipments Table -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-clipboard-list"></i> آخر الشحنات</h2>
                </div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>الصنف</th>
                                    <th>الكمية</th>
                                    <th>المنطقة</th>
                                    <th>الحالة</th>
                                    <th>التاريخ</th>
                                </tr>
                            </thead>
                            <tbody id="shipmentsTable">
                                <!-- Data will be populated by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Chart -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-chart-bar"></i> إحصائيات التوريد</h2>
                </div>
                <div class="card-body">
                    <div class="chart-wrapper">
                        <canvas id="shipmentChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Management Table -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-users"></i> البيانات المسجلة</h2>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الاسم</th>
                                <th>رقم الهوية</th>
                                <th>المنطقة</th>
                                <th>الهاتف</th>
                                <th>إجراءات</th>
                            </tr>
                        </thead>
                        <tbody id="dataTable">
                            <!-- Data will be populated by JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <!-- Add Shipment Modal -->
    <div class="modal-overlay" id="addShipmentModal">
        <div class="modal">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle"></i> إضافة شحنة جديدة</h3>
                <button class="modal-close" onclick="closeAddShipmentModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="addShipmentForm" method="POST" action="dhbm.php"><input type="hidden" name="action" value="add_shipment"><input type="hidden" name="csrf_token" value="<?= gs_h($csrfToken) ?>">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label><span class="required">*</span> نوع الصنف</label>
                            <select id="itemType" name="item_type" required>
                                <option value="">اختر الصنف</option>
                                <option value="دقيق">دقيق</option>
                                <option value="أرز">أرز</option>
                                <option value="سكر">سكر</option>
                                <option value="زيت">زيت</option>
                                <option value="معكرونة">معكرونة</option>
                                <option value="بقوليات">بقوليات</option>
                                <option value="أخرى">أخرى</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><span class="required">*</span> الكمية (كجم)</label>
                            <input type="number" id="quantity" name="quantity" placeholder="أدخل الكمية" min="1" required>
                        </div>
                        <div class="form-group">
                            <label><span class="required">*</span> المنطقة الموجه لها</label>
                            <select id="region" name="target_zone" required>
                                <option value="">اختر المنطقة</option>
                                <option value="غزة">غزة</option>
                                <option value="غزة الشمالية">غزة الشمالية</option>
                                <option value="الوسطى">الوسطى</option>
                                <option value="خان يونس">خان يونس</option>
                                <option value="رفح">رفح</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label><span class="required">*</span> تاريخ الصلاحية</label>
                            <input type="date" id="expiryDate" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeAddShipmentModal()">إلغاء</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> حفظ الشحنة
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reports Modal -->
    <div class="modal-overlay" id="reportsModal">
        <div class="modal" style="max-width: 800px;">
            <div class="modal-header">
                <h3><i class="fas fa-chart-pie"></i> التقارير والإحصائيات</h3>
                <button class="modal-close" onclick="closeReportsModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="reports-grid">
                    <div class="report-card">
                        <div class="report-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <h4>إجمالي الشحنات</h4>
                        <div class="report-number" id="reportTotalShipments">48</div>
                        <p>شحنة مسجلة</p>
                    </div>
                    <div class="report-card">
                        <div class="report-icon">
                            <i class="fas fa-weight-hanging"></i>
                        </div>
                        <h4>إجمالي الوزن</h4>
                        <div class="report-number" id="reportTotalWeight">156.5</div>
                        <p>طن</p>
                    </div>
                    <div class="report-card">
                        <div class="report-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h4>الشحنات المكتملة</h4>
                        <div class="report-number" id="reportCompleted">43</div>
                        <p>شحنة تم استلامها</p>
                    </div>
                    <div class="report-card">
                        <div class="report-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h4>قيد الانتظار</h4>
                        <div class="report-number" id="reportPending">5</div>
                        <p>شحنة قيد المعالجة</p>
                    </div>
                </div>
                
                <div class="card" style="margin-top: 1.5rem;">
                    <div class="card-header" style="padding: 1rem 1.5rem;">
                        <h2 style="font-size: 1.1rem;"><i class="fas fa-chart-line"></i> الأداء الشهري</h2>
                    </div>
                    <div class="card-body">
                        <div class="chart-wrapper" style="height: 250px;">
                            <canvas id="reportsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeReportsModal()">إغلاق</button>
                <button class="btn btn-primary" onclick="showNotification('جاري تصدير التقرير...', 'info')">
                    <i class="fas fa-download"></i> تصدير التقرير
                </button>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <div class="modal-overlay" id="successModal">
        <div class="modal success-modal">
            <div class="modal-body">
                <div class="modal-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h3>تم بنجاح! 🎉</h3>
                <p>تم إضافة الشحنة الجديدة بنجاح إلى النظام</p>
                <button class="btn btn-success" onclick="closeSuccessModal()" style="margin-top: 1.5rem;">
                    <i class="fas fa-check"></i> موافق
                </button>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal delete-modal">
            <div class="modal-body">
                <div class="modal-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <h3>تأكيد الحذف</h3>
                <p>هل أنت متأكد من رغبتك في حذف هذا العنصر؟<br>لا يمكن التراجع عن هذا الإجراء.</p>
                <div style="display: flex; gap: 1rem; margin-top: 2rem; justify-content: center;">
                    <button class="btn btn-secondary" onclick="closeDeleteModal()">إلغاء</button>
                    <button class="btn btn-danger" onclick="confirmDelete()">حذف</button>
                </div>
            </div>
        </div>
    </div>


    <div class="modal-overlay" id="editPersonModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-user-edit"></i> تعديل بيانات الفرد</h3>
            <button class="modal-close" onclick="closeEditPersonModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form id="editPersonForm">
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label><span class="required">*</span> الاسم الكامل</label>
                        <input type="text" id="personName" required>
                    </div>
                    <div class="form-group">
                        <label>رقم الهوية (لا يمكن تعديله)</label>
                        <input type="text" id="personNationalId" readonly style="background: var(--gray-100); cursor: not-allowed;">
                    </div>
                    <div class="form-group">
                        <label><span class="required">*</span> المنطقة</label>
                        <select id="personRegion" required>
                            <option value="غزة">غزة</option>
                            <option value="غزة الشمالية">غزة الشمالية</option>
                            <option value="الوسطى">الوسطى</option>
                            <option value="خان يونس">خان يونس</option>
                            <option value="رفح">رفح</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label><span class="required">*</span> رقم الهاتف</label>
                        <input type="text" id="personPhone" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeEditPersonModal()">إلغاء</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sync-alt"></i> تحديث البيانات
                </button>
            </div>
        </form>
    </div>
</div>

    <!-- Notification -->
    <div class="notification" id="notification">
        <i class="fas fa-info-circle"></i>
        <span id="notificationText"></span>
    </div>

    <script>
        // ===== Data Storage =====
        let shipments = <?= json_encode($supplierChartRows, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const shipmentTotals = <?= json_encode([
            'total' => $supplierTotal,
            'quantity' => $supplierQuantity,
            'pending' => $supplierPending,
            'approved' => $supplierApproved
        ]) ?>;
        let persons = [];
        let deleteIndex = -1;
        let deleteType = '';
        let reportsChartInstance = null;

        // ===== Initialize Charts =====
        let mainChart;
        function initMainChart() {
            const ctx = document.getElementById('shipmentChart').getContext('2d');
            const monthlyData = calculateMonthlyData();
            
            mainChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: monthlyData.labels,
                    datasets: [{
                        label: 'الكمية (طن)',
                        data: monthlyData.quantities,
                        backgroundColor: 'rgba(37, 99, 235, 0.8)',
                        borderColor: 'rgba(37, 99, 235, 1)',
                        borderWidth: 2,
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: function(value) {
                                    return value + ' طن';
                                }
                            }
                        }
                    }
                }
            });
        }

        function initReportsChart() {
            const ctx = document.getElementById('reportsChart').getContext('2d');
            const monthlyData = calculateMonthlyData();
            
            if (reportsChartInstance) {
                reportsChartInstance.destroy();
            }
            
            reportsChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: monthlyData.labels,
                    datasets: [{
                        label: 'الشحنات',
                        data: monthlyData.counts,
                        borderColor: 'rgba(20, 184, 166, 1)',
                        backgroundColor: 'rgba(20, 184, 166, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: 'rgba(20, 184, 166, 1)',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 6,
                        pointHoverRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        }

        function calculateMonthlyData() {
            const months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو'];
            const quantities = [0, 0, 0, 0, 0, 0];
            const counts = [0, 0, 0, 0, 0, 0];
            
            shipments.forEach(shipment => {
                const date = new Date(shipment.date);
                const month = date.getMonth();
                if (month < 6) {
                    quantities[month] += shipment.quantity / 1000;
                    counts[month] += 1;
                }
            });
            
            return { labels: months, quantities, counts };
        }

        // ===== Render Tables =====
        function renderTables() {
            // Shipments Table
            const shipmentsTbody = document.getElementById('shipmentsTable');
            shipmentsTbody.innerHTML = '';
            
            if (shipments.length === 0) {
                shipmentsTbody.innerHTML = `
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <i class="fas fa-box-open"></i>
                                <p>لا توجد شحنات مسجلة</p>
                            </div>
                        </td>
                    </tr>
                `;
            } else {
                shipments.slice(0, 5).forEach((shipment, index) => {
                    const row = document.createElement('tr');
                    const statusClass = `status-${shipment.status}`;
                    const statusText = getStatusText(shipment.status);
                    const itemCell = document.createElement('td');
                    const itemName = document.createElement('strong');
                    itemName.textContent = shipment.type;
                    itemCell.appendChild(itemName);
                    row.appendChild(itemCell);

                    [String(shipment.quantity) + ' كجم', shipment.region].forEach(value => {
                        const cell = document.createElement('td');
                        cell.textContent = value;
                        row.appendChild(cell);
                    });

                    const statusCell = document.createElement('td');
                    const statusBadge = document.createElement('span');
                    statusBadge.className = `status-badge ${statusClass}`;
                    statusBadge.textContent = statusText;
                    statusCell.appendChild(statusBadge);
                    row.appendChild(statusCell);

                    const dateCell = document.createElement('td');
                    dateCell.textContent = shipment.date;
                    row.appendChild(dateCell);
                    shipmentsTbody.appendChild(row);
                });
            }

            // Data Table
            const dataTbody = document.getElementById('dataTable');
            dataTbody.innerHTML = '';
            
            if (persons.length === 0) {
                dataTbody.innerHTML = `
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <i class="fas fa-users-slash"></i>
                                <p>لا توجد بيانات مسجلة</p>
                            </div>
                        </td>
                    </tr>
                `;
            } else {
                persons.forEach((person, index) => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${index + 1}</td>
                        <td><strong>${person.name}</strong></td>
                        <td>${person.nationalId}</td>
                        <td>${person.region}</td>
                        <td>${person.phone}</td>
                        <td>
                            <div class="action-btns">
                               <button class="btn-icon btn-edit" onclick="openEditPersonModal(${index})">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-icon btn-delete" onclick="deleteItem('person', ${index})">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    `;
                    dataTbody.appendChild(row);
                });
            }
            
            updateStats();
        }

        function getStatusText(status) {
            const statuses = {
                'approved': 'معتمد',
                'pending': 'قيد المراجعة',
                'rejected': 'مرفوض'
            };
            return statuses[status] || 'غير معروف';
        }

        function updateStats() {
            const totalShipments = shipmentTotals.total;
            const totalQuantity = shipmentTotals.quantity;
            const pending = shipmentTotals.pending;
            const received = shipmentTotals.approved;
            
            document.getElementById('totalShipments').textContent = totalShipments;
            document.getElementById('totalQuantity').textContent = totalQuantity;
            document.getElementById('pendingShipments').textContent = pending;
            document.getElementById('receivedShipments').textContent = received;
            
            // Update reports modal
            document.getElementById('reportTotalShipments').textContent = totalShipments;
            document.getElementById('reportTotalWeight').textContent = totalQuantity;
            document.getElementById('reportCompleted').textContent = received;
            document.getElementById('reportPending').textContent = pending;
        }

        // ===== Modal Functions =====
        function openAddShipmentModal() {
            document.getElementById('addShipmentModal').classList.add('active');
            document.getElementById('addShipmentForm').reset();
        }

        function closeAddShipmentModal() {
            document.getElementById('addShipmentModal').classList.remove('active');
        }

        function openReportsModal() {
            document.getElementById('reportsModal').classList.add('active');
            initReportsChart();
        }

        function closeReportsModal() {
            document.getElementById('reportsModal').classList.remove('active');
        }

        function closeSuccessModal() {
            document.getElementById('successModal').classList.remove('active');
            closeAddShipmentModal();
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('active');
            deleteIndex = -1;
            deleteType = '';
        }

        // ===== Form Submission =====
        /* PHP handles addShipmentForm */

        // ===== Delete Functions =====
        function deleteItem(type, index) {
            deleteType = type;
            deleteIndex = index;
            document.getElementById('deleteModal').classList.add('active');
        }

        function confirmDelete() {
            if (deleteType === 'shipment') {
                shipments.splice(deleteIndex, 1);
                localStorage.setItem('shipments', JSON.stringify(shipments));
                renderTables();
                if (mainChart) {
                    const monthlyData = calculateMonthlyData();
                    mainChart.data.labels = monthlyData.labels;
                    mainChart.data.datasets[0].data = monthlyData.quantities;
                    mainChart.update();
                }
            } else if (deleteType === 'person') {
                persons.splice(deleteIndex, 1);
                localStorage.setItem('persons', JSON.stringify(persons));
                renderTables();
            }
            
            closeDeleteModal();
            showNotification('تم الحذف بنجاح', 'success');
        }

        // ===== Notification =====
        function showNotification(message, type = 'info') {
            const notification = document.getElementById('notification');
            const notificationText = document.getElementById('notificationText');
            const icon = notification.querySelector('i');
            
            notificationText.textContent = message;
            notification.className = 'notification show ' + type;
            
            if (type === 'success') {
                icon.className = 'fas fa-check-circle';
            } else if (type === 'error') {
                icon.className = 'fas fa-exclamation-circle';
            } else {
                icon.className = 'fas fa-info-circle';
            }
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 3000);
        }

        // ===== Initialize =====
        window.addEventListener('load', function() {
            initMainChart();
            renderTables();
        });

        // Close modals on outside click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('active');
                }
            });
        });

        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal-overlay').forEach(modal => {
                    modal.classList.remove('active');
                });
            }
        });
        let editShipmentIndex = -1;

// دالة فتح نافذة التعديل وتعبئة البيانات تلقائياً
function openEditShipmentModal(index) {
    editShipmentIndex = index;
    const shipment = shipments[index]; // جلب بيانات الشحنة المحددة
    
    // 1. فتح المودال الخاص بالشحنات الموجود مسبقاً في صفحتك
    document.getElementById('addShipmentModal').classList.add('active');
    
    // 2. تغيير عنوان المودال ليصبح "تعديل" بدلاً من "إضافة"
    document.querySelector('#addShipmentModal .modal-header h3').innerHTML = '<i class="fas fa-edit"></i> تعديل بيانات الشحنة';
    
    // 3. تعبئة الحقول بالبيانات الحالية للشحنة تلقائياً
    document.getElementById('itemType').value = shipment.type;
    document.getElementById('quantity').value = shipment.quantity;
    document.getElementById('region').value = shipment.region;
    document.getElementById('expiryDate').value = shipment.expiry || '';
    
    // 4. تغيير نص زر الحفظ ليصبح "تحديث الشحنة"
    document.querySelector('#addShipmentForm .btn-primary').innerHTML = '<i class="fas fa-sync-alt"></i> تحديث الشحنة';
}

// تعديل بسيط على كود فورم الإرسال الحالي ليدعم التعديل والإضافة معاً
// ابحثي عن الكود الحالي لـ (document.getElementById('addShipmentForm').addEventListener) واستبدليه بالكامل بهذا:
/* PHP handles addShipmentForm */


let editPersonIndex = -1;

// دالة فتح نافذة تعديل الفرد وتعبئة بياناته
function openEditPersonModal(index) {
    editPersonIndex = index;
    const person = persons[index]; // جلب بيانات الشخص المحدد من الذاكرة
    
    // فتح النافذة
    document.getElementById('editPersonModal').classList.add('active');
    
    // تعبئة الحقول بالبيانات الحالية للشخص تلقائياً
    document.getElementById('personName').value = person.name;
    document.getElementById('personNationalId').value = person.nationalId;
    document.getElementById('personRegion').value = person.region;
    document.getElementById('personPhone').value = person.phone;
}

// دالة إغلاق نافذة تعديل الفرد
function closeEditPersonModal() {
    document.getElementById('editPersonModal').classList.remove('active');
    editPersonIndex = -1;
}

// معالجة إرسال الفورم وحفظ التعديلات الجديدة للأفراد
document.getElementById('editPersonForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if (editPersonIndex > -1) {
        // تحديث بيانات الشخص في المصفوفة
        persons[editPersonIndex].name = document.getElementById('personName').value;
        persons[editPersonIndex].region = document.getElementById('personRegion').value;
        persons[editPersonIndex].phone = document.getElementById('personPhone').value;
        
        // حفظ التعديلات في متصفح المستخدم وتحديث الجدول فوراً
        localStorage.setItem('persons', JSON.stringify(persons));
        
        closeEditPersonModal();
        showNotification('تم تحديث بيانات الفرد بنجاح', 'success');
        renderTables();
    }
});
    </script>

<script id="REAL_SUPPLIER_POST_FIX">
document.addEventListener('DOMContentLoaded', function(){
  const f=document.getElementById('addShipmentForm');
  if(f){ f.method='POST'; f.action='dhbm.php'; }
  const it=document.getElementById('itemType'); if(it) it.name='item_type';
  const q=document.getElementById('quantity'); if(q) q.name='quantity';
  const r=document.getElementById('region'); if(r) r.name='target_zone';
});
</script>

    <div class="modal-overlay" id="usersModal">
        <div class="modal" style="max-width:760px;">
            <div class="modal-header"><h3><i class="fas fa-users-cog"></i> إدارة المستخدمين</h3><button class="modal-close" onclick="closeUsersModal()"><i class="fas fa-times"></i></button></div>
            <div class="modal-body"><p style="color:#e2e8f0;margin-bottom:15px;font-weight:700">المستخدمون المرتبطون بحساب المورد <?= gs_h($firstName) ?></p><div style="overflow:auto"><table style="width:100%;border-collapse:collapse"><thead><tr><th style="padding:12px;color:#fff">الاسم</th><th style="padding:12px;color:#fff">الدور</th><th style="padding:12px;color:#fff">الحالة</th><th style="padding:12px;color:#fff">إجراء</th></tr></thead><tbody><?php foreach($supplierUsers as $su): ?><tr><td style="padding:12px;color:#fff"><?= gs_h($su['name']) ?></td><td style="padding:12px;color:#fff"><?= gs_h($su['role']) ?></td><td style="padding:12px;color:#51cf66"><?= gs_h($su['status']) ?></td><td style="padding:12px"><button class="btn btn-primary" onclick="showNotification('تم عرض بيانات المستخدم','success')">عرض</button></td></tr><?php endforeach; ?></tbody></table></div></div>
        </div>
    </div>
    <script>function openUsersModal(){document.getElementById('usersModal').classList.add('active')}function closeUsersModal(){document.getElementById('usersModal').classList.remove('active')}</script>
<script>
function openSupplierUsers(){const box=document.getElementById('supplierUsersBox'); if(box){box.scrollIntoView({behavior:'smooth'});box.style.outline='2px solid #3b82f6';setTimeout(()=>box.style.outline='none',1200);}}
function openSupplierReports(){const box=document.getElementById('supplierReportsBox'); if(box){box.scrollIntoView({behavior:'smooth'});box.style.outline='2px solid #10b981';setTimeout(()=>box.style.outline='none',1200);}}
function openSupplierHelp(){alert('المساعدة والدعم:\n1- أضف شحنة من نموذج إضافة الشحنة.\n2- تابع حالة الشحنات من جدول الشحنات.\n3- للتعديل الإداري تواصل مع المشرف.');}
function exportSupplierReport(){window.print();}
</script>

<div class="container">
  <div class="card" id="supplierUsersBox" style="margin:25px 0">
    <div class="card-header"><h2><i class="fas fa-users-cog"></i> إدارة المستخدمين</h2></div>
    <div class="card-body"><div class="table-responsive"><table><thead><tr><th>الاسم</th><th>الدور</th><th>الحالة</th></tr></thead><tbody>
      <?php foreach(($supplierUsers ?? []) as $su): ?><tr><td><?= gs_h($su['name']) ?></td><td><?= gs_h($su['role']) ?></td><td><span class="status-badge status-received"><?= gs_h($su['status']) ?></span></td></tr><?php endforeach; ?>
    </tbody></table></div></div>
  </div>
  <div class="card" id="supplierReportsBox" style="margin:25px 0">
    <div class="card-header"><h2><i class="fas fa-file-export"></i> التقارير</h2><button class="alert-btn" type="button" onclick="exportSupplierReport()">تصدير</button></div>
    <div class="card-body"><p style="color:white">إجمالي الشحنات: <?= gs_h($supplierTotal ?? 0) ?> | المعلقة: <?= gs_h($supplierPending ?? 0) ?> | المعتمدة: <?= gs_h($supplierApproved ?? 0) ?></p></div>
  </div>
</div>

</body>
</html>