<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';

$success_msg = '';
$error_msg = '';
$csrf_token = gs_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gs_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error_msg = 'انتهت صلاحية النموذج، يرجى تحديث الصفحة والمحاولة مرة أخرى.';
    } else {
        $id_number = trim($_POST['id_number'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $complaint_text = trim($_POST['complaint_text'] ?? '');
        
        if ($id_number === '' || $email === '' || $complaint_text === '') {
            $error_msg = 'يرجى تعبئة جميع الحقول.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_msg = 'البريد الإلكتروني غير صحيح.';
        } elseif (!preg_match('/^[0-9]{9,14}$/', $id_number) || strlen($email) > 254) {
            $error_msg = 'تحقق من رقم الهوية والبريد الإلكتروني.';
        } elseif (strlen($complaint_text) > 10000) {
            $error_msg = 'يجب ألا يتجاوز نص الشكوى 10000 حرف.';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO complaints (id_number, email, complaint_text, status, created_at) VALUES (:idn, :email, :txt, 'pending', NOW())");
                $stmt->execute([
                    ':idn' => $id_number,
                    ':email' => $email,
                    ':txt' => $complaint_text
                ]);
                $_SESSION['complaint_success'] = 'تم إرسال الشكوى بنجاح، وسيتم مراجعتها من قبل الفريق المختص.';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: complaint.php');
                exit();
            } catch (PDOException $e) {
                $error_msg = 'تعذر حفظ الشكوى في قاعدة البيانات. يرجى المحاولة لاحقاً.';
            }
        }
    }
}
$success_msg = $_SESSION['complaint_success'] ?? '';
unset($_SESSION['complaint_success']);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>تقديم شكوى | Gaza Sync</title>
<style>
:root {
    --primary: #0056b3;
    --primary-hover: #004494;
    --bg: #f8f9fa;
    --white: #ffffff;
    --text: #333;
    --border: #e0e0e0;
    --success: #28a745;
}
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: var(--bg);
    color: var(--text);
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    padding: 20px;
}
.form-container {
    background: var(--white);
    padding: 40px;
    border-radius: 16px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.08);
    width: 100%;
    max-width: 520px;
}
h2 { text-align: center; color: var(--primary); margin-bottom: 30px; font-size: 24px; }
.form-group { margin-bottom: 22px; }
label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 15px; }
input, textarea {
    width: 100%; padding: 14px; border: 2px solid var(--border);
    border-radius: 10px; font-size: 16px; transition: border-color 0.3s ease;
    background: #fafafa;
}
input:focus, textarea:focus { outline: none; border-color: var(--primary); background: #fff; }
textarea { resize: vertical; min-height: 130px; }
.btn-submit {
    background: var(--primary); color: #fff; padding: 15px; border: none;
    border-radius: 10px; font-size: 18px; font-weight: bold; cursor: pointer;
    width: 100%; transition: background 0.3s ease, transform 0.2s ease;
}
.btn-submit:hover { background: var(--primary-hover); }
.btn-submit:active { transform: scale(0.98); }
.back-link { display: block; text-align: center; margin-top: 25px; color: #666; text-decoration: none; font-size: 15px; }
.back-link:hover { color: var(--primary); }
.success-modal {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 10000;
    justify-content: center;
    align-items: center;
    backdrop-filter: blur(4px);
}
.modal-box {
    background: var(--white);
    padding: 35px 25px;
    border-radius: 16px;
    text-align: center;
    max-width: 420px;
    width: 90%;
    box-shadow: 0 12px 30px rgba(0,0,0,0.15);
    animation: slideUp 0.4s ease forwards;
}
.success-icon { font-size: 50px; margin-bottom: 15px; }
.modal-box h3 { color: var(--success); margin-bottom: 10px; font-size: 22px; }
.modal-box p { color: #555; line-height: 1.6; margin-bottom: 15px; }
.redirect-msg { font-size: 14px; color: #888; margin-top: 10px; }
@keyframes slideUp {
    from { opacity: 0; transform: translateY(25px); }
    to { opacity: 1; transform: translateY(0); }
}
.server-alert{padding:12px;border-radius:10px;text-align:center;font-weight:bold;margin-bottom:15px}
.server-alert.ok{background:#d1fae5;color:#065f46}
.server-alert.bad{background:#fee2e2;color:#991b1b}
.logo-icon img{width:100%!important;height:100%!important;object-fit:contain!important;display:block!important;border-radius:50%}
.logo-box img,.logo-container img,.logo-img,.header-logo img,.navbar-brand .logo-img{object-fit:contain!important}
</style>
<link rel="stylesheet" href="../css/professional.css">
</head>
<body>
<div class="form-container">
    <h2>📝 نموذج تقديم شكوى</h2>
    <?php if (!empty($success_msg)): ?>
        <div class="server-alert ok"><?= htmlspecialchars($success_msg, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if (!empty($error_msg)): ?>
        <div class="server-alert bad"><?= htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    
    <form id="complaintForm" method="POST" action="complaint.php">
        <!-- 🔒 CSRF Token -->
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
        
        <div class="form-group">
            <label for="id_number">رقم الهوية</label>
            <input type="text" id="id_number" name="id_number" placeholder="أدخل رقم الهوية الوطنية" required>
        </div>
        <div class="form-group">
            <label for="email">البريد الإلكتروني</label>
            <input type="email" id="email" name="email" placeholder="example@email.com" required>
        </div>
        <div class="form-group">
            <label for="complaint_text">نص الشكوى</label>
            <textarea id="complaint_text" name="complaint_text" maxlength="10000" placeholder="اكتب تفاصيل شكواك أو ملاحظتك هنا..." required></textarea>
        </div>
        <button type="submit" class="btn-submit">إرسال الشكوى</button>
    </form>
    <a href="../html/FF.htm" class="back-link">← العودة إلى الصفحة الرئيسية</a>
</div>

<!-- مربع نجاح الإرسال -->
<div id="successModal" class="success-modal">
    <div class="modal-box">
        <div class="success-icon">✅</div>
        <h3>تم إرسال الشكوى بنجاح</h3>
        <p>شكراً لك، تم استلام بياناتك وسيتم مراجعتها من قبل الفريق المختص والرد عليك في أقرب وقت.</p>
        <p class="redirect-msg">جاري إعادتك للصفحة الرئيسية...</p>
    </div>
</div>
</body>
</html>