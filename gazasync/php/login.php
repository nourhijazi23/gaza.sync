
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';
$error_message = '';
$success_message = $_SESSION['success'] ?? '';
unset($_SESSION['success']);
$csrf_token = gs_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gs_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error_message = "انتهت صلاحية النموذج، يرجى تحديث الصفحة والمحاولة مرة أخرى.";
    } else {
        $username = trim($_POST['username'] ?? $_POST['loginId'] ?? '');
        $password = (string)($_POST['password'] ?? $_POST['loginPass'] ?? '');

        if ($username === '' || $password === '') {
            $error_message = "يرجى كتابة رقم الهوية/اسم المستخدم وكلمة المرور.";
        } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username LIMIT 1");
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            $storedPassword = (string)($user['password'] ?? '');
            $loginOk = $user && password_verify($password, $storedPassword);

            if ($user && $loginOk) {
                $roleRaw = (string)($user['role'] ?? '');
                $roleMap = [
                    'admin' => 'admin',
                    'مشرف' => 'admin',
                    'supervisor' => 'admin',
                    'supplier' => 'supplier',
                    'مورد' => 'supplier',
                    'field_worker' => 'field_worker',
                    'عامل ميداني' => 'field_worker',
                    'organization' => 'organization',
                    'مؤسسة' => 'organization',
                    'beneficiary' => 'beneficiary',
                    'مستفيد' => 'beneficiary',
                    'user' => 'beneficiary'
                ];
                $normalizedRole = $roleMap[$roleRaw] ?? $roleRaw;
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_role'] = $normalizedRole;
                $_SESSION['username'] = $user['username'];
                $displayName = $user['username'];
                try {
                    if ($normalizedRole === 'beneficiary') {
                        $nameStmt = $pdo->prepare("SELECT full_name FROM beneficiaries WHERE user_id = :uid OR national_id = :nid LIMIT 1");
                        $nameStmt->execute([':uid' => $user['id'], ':nid' => $user['username']]);
                        $realName = $nameStmt->fetchColumn();
                        if ($realName) { $displayName = $realName; }
                    } elseif ($normalizedRole === 'supplier') {
                        $displayName = (string)$user['username'];
                    } elseif ($normalizedRole === 'admin') {
                        $uname = trim((string)$user['username']);
                        $displayName = preg_match('/^[0-9]+$/', $uname) ? 'المشرف' : $uname;
                    }
                } catch (PDOException $e) {
                    error_log('Gaza Sync login profile lookup failed: ' . $e->getMessage());
                    $displayName = (string)$user['username'];
                }
                $_SESSION['display_name'] = $displayName;
                $firstParts = preg_split('/\s+/', trim($displayName));
                $_SESSION['first_name'] = $firstParts[0] ?? $displayName;

                if ($normalizedRole === 'admin') {
                    header("Location: dhad.php");
                    exit();
                } elseif ($normalizedRole === 'supplier') {
                    header("Location: dhbm.php");
                    exit();
                } elseif ($normalizedRole === 'field_worker') {
                    header("Location: ../html/field_worker.html");
                    exit();
                } elseif ($normalizedRole === 'organization') {
                    header("Location: ngo_dashboard.php");
                    exit();
                } elseif ($normalizedRole === 'beneficiary') {
                    header("Location: dhbuser.php");
                    exit();
                } else {
                    $error_message = "نوع الحساب غير معروف داخل قاعدة البيانات.";
                }
            } else {
                $error_message = "رقم الهوية غير مسجل أو كلمة المرور خاطئة.";
            }
        } catch (PDOException $e) {
            error_log('Gaza Sync login query failed: ' . $e->getMessage());
            $error_message = "حدث خطأ في الاتصال بقاعدة البيانات.";
        }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>بوابة الدخول الآمنة</title>
<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../css/professional.css">
  <link rel="stylesheet" href="../css/login.css">
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-card">
    <div class="header">
      <div class="logo-box"><img src="../assets/logo.jpg" alt="Gaza Sync"></div>
      <h1>بوابة الدخول الآمنة</h1>
      <p>أدخل بياناتك للوصول إلى لوحة التحكم المناسبة</p>
    </div>

    <?php if (!empty($success_message)): ?>
      <div class="server-message success"><?= htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if (!empty($error_message)): ?>
      <div class="server-message error"><?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form id="loginForm" method="POST" action="login.php" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= gs_h($csrf_token) ?>">
      <div class="form-group">
        <label class="form-label" for="loginId">رقم الهوية / اسم الحساب</label>
        <div class="input-wrap">
          <input class="form-input" type="text" id="loginId" name="username" placeholder="أدخل رقم الهوية أو اسم الحساب" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label" for="loginPass">كلمة المرور</label>
        <div class="input-wrap">
          <input class="form-input" type="password" id="loginPass" name="password" placeholder="أدخل كلمة المرور" required>
          <button class="password-toggle" type="button" id="passwordToggle" aria-label="إظهار كلمة المرور" onclick="togglePassword()">إظهار</button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary">تسجيل الدخول</button>
    </form>

    <div class="links-row">
      <a class="link-btn" href="register.php">تسجيل مستفيد جديد</a>
      <a class="link-btn" href="../html/FF.htm">الدخول إلى الرئيسية</a>
    </div>
  </div>
</div>

  <script src="../js/login.js"></script>
</body>
</html>
