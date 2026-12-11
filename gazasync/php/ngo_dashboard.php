<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'organization') {
    header('Location: login.php');
    exit();
}
require_once 'db.php';

$userId = (int)$_SESSION['user_id'];
$displayName = (string)($_SESSION['display_name'] ?? $_SESSION['username'] ?? 'المؤسسة');
$errorMessage = '';
$organization = null;
$distributionPoints = [];
$deliveries = [];

try {
    if (gs_table_exists($pdo, 'organizations')) {
        $organizationStmt = $pdo->prepare('SELECT id, name FROM organizations WHERE user_id = :uid LIMIT 1');
        $organizationStmt->execute([':uid' => $userId]);
        $organization = $organizationStmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    if ($organization && gs_table_exists($pdo, 'distribution_points')) {
        $pointsStmt = $pdo->prepare(
            'SELECT id, name, zone, opening_hours, is_active
             FROM distribution_points
             WHERE organization_id = :organization_id
             ORDER BY id DESC'
        );
        $pointsStmt->execute([':organization_id' => (int)$organization['id']]);
        $distributionPoints = $pointsStmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($organization && gs_table_exists($pdo, 'aid_deliveries')) {
        $deliveriesStmt = $pdo->prepare(
            'SELECT COUNT(*) AS total_deliveries,
                    COALESCE(SUM(quantity), 0) AS total_quantity
             FROM aid_deliveries ad
             LEFT JOIN distribution_points dp ON dp.id = ad.distribution_point_id
             WHERE dp.organization_id = :organization_id'
        );
        $deliveriesStmt->execute([':organization_id' => (int)$organization['id']]);
        $deliveries = $deliveriesStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }
} catch (PDOException $e) {
    error_log('Gaza Sync organization dashboard failed: ' . $e->getMessage());
    $errorMessage = 'تعذر تحميل بيانات المؤسسة حالياً.';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gaza Sync - لوحة المؤسسة</title>
  <link rel="stylesheet" href="../css/professional.css">
  <style>
    body { background: #0f172a; color: #e2e8f0; min-height: 100vh; }
    .shell { width: min(1100px, calc(100% - 32px)); margin: 32px auto; }
    .topbar, .stats { display: grid; gap: 16px; }
    .topbar { grid-template-columns: 1fr auto; align-items: center; margin-bottom: 24px; }
    .stats { grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
    .card { background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.12); border-radius: 16px; padding: 20px; }
    .card strong { display: block; font-size: 2rem; margin-top: 8px; }
    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    th, td { padding: 12px; border-bottom: 1px solid rgba(255,255,255,.1); text-align: right; }
    a { color: #93c5fd; }
  </style>
</head>
<body>
  <main class="shell">
    <header class="topbar">
      <div>
        <h1><?= htmlspecialchars((string)($organization['name'] ?? $displayName), ENT_QUOTES, 'UTF-8') ?></h1>
        <p>لوحة المؤسسة</p>
      </div>
      <a href="logout.php">تسجيل الخروج</a>
    </header>

    <?php if ($errorMessage): ?>
      <p><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php elseif (!$organization): ?>
      <section class="card">
        <h2>الحساب غير مرتبط بمؤسسة</h2>
        <p>راجع المشرف لإضافة حساب المؤسسة إلى جدول organizations.</p>
      </section>
    <?php else: ?>
      <section class="stats">
        <article class="card">
          <span>نقاط التوزيع</span>
          <strong><?= count($distributionPoints) ?></strong>
        </article>
        <article class="card">
          <span>عمليات التسليم المسجلة</span>
          <strong><?= (int)($deliveries['total_deliveries'] ?? 0) ?></strong>
        </article>
        <article class="card">
          <span>إجمالي الكميات</span>
          <strong><?= gs_h($deliveries['total_quantity'] ?? 0) ?></strong>
        </article>
      </section>

      <section class="card" style="margin-top:16px">
        <h2>نقاط التوزيع</h2>
        <?php if (!$distributionPoints): ?>
          <p>لا توجد نقاط توزيع مرتبطة بالمؤسسة.</p>
        <?php else: ?>
          <table>
            <thead><tr><th>الاسم</th><th>المنطقة</th><th>ساعات العمل</th><th>الحالة</th></tr></thead>
            <tbody>
              <?php foreach ($distributionPoints as $point): ?>
                <tr>
                  <td><?= htmlspecialchars((string)$point['name'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars((string)$point['zone'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= htmlspecialchars((string)($point['opening_hours'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                  <td><?= ((int)$point['is_active'] === 1) ? 'نشطة' : 'غير نشطة' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </main>
</body>
</html>
