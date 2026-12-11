<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit();
}
require_once 'db.php';

$csrfToken = gs_csrf_token();
$errors = [];
$updated = isset($_GET['updated']);
$profile = null;
$familyMembers = [];
$query = trim((string)($_GET['q'] ?? ''));
$beneficiaryId = (int)($_GET['id'] ?? $_POST['beneficiary_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gs_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $errors[] = 'انتهت صلاحية النموذج، يرجى تحديث الصفحة والمحاولة مرة أخرى.';
    } else {
        $stmt = $pdo->prepare("SELECT id, user_id FROM beneficiaries WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $beneficiaryId]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$record) {
            $errors[] = 'ملف المستفيد غير موجود.';
        }

        $fullName = trim((string)($_POST['full_name'] ?? ''));
        $nationalId = trim((string)($_POST['national_id'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $zone = trim((string)($_POST['zone'] ?? ''));
        $nationality = trim((string)($_POST['nationality'] ?? ''));
        $birthDate = trim((string)($_POST['birth_date'] ?? ''));
        $gender = trim((string)($_POST['gender'] ?? ''));
        $maritalStatus = trim((string)($_POST['marital_status'] ?? ''));
        $previousResidence = trim((string)($_POST['previous_residence'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $familyNames = $_POST['family_name'] ?? [];
        $familyIds = $_POST['family_id'] ?? [];
        $members = [];
        $parsedBirthDate = DateTime::createFromFormat('Y-m-d', $birthDate);
        $validBirthDate = $parsedBirthDate
            && $parsedBirthDate->format('Y-m-d') === $birthDate
            && $birthDate <= date('Y-m-d');

        if (
            $fullName === '' || strlen($fullName) > 255
            || !preg_match('/^[0-9]{9}$/', $nationalId)
            || !preg_match('/^[0-9+]{8,15}$/', $phone)
            || $zone === '' || strlen($zone) > 100
            || $nationality === '' || strlen($nationality) > 100
            || !$validBirthDate
            || !in_array($gender, ['ذكر', 'أنثى'], true)
            || !in_array($maritalStatus, ['أعزب', 'متزوج', 'مطلق', 'أرمل'], true)
            || $previousResidence === '' || strlen($previousResidence) > 100
            || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254
            || ($password !== '' && (strlen($password) < 8 || strlen($password) > 72))
        ) {
            $errors[] = 'يرجى تعبئة بيانات المستفيد بشكل صحيح. كلمة المرور الجديدة يجب ألا تقل عن 8 أحرف.';
        }
        if (
            !is_array($familyNames) || !is_array($familyIds)
            || count($familyNames) > 20 || count($familyNames) !== count($familyIds)
        ) {
            $errors[] = 'بيانات أفراد الأسرة غير صحيحة.';
        } else {
            $seenIds = [$nationalId => true];
            foreach ($familyNames as $index => $memberName) {
                $memberName = trim((string)$memberName);
                $memberId = trim((string)($familyIds[$index] ?? ''));
                if ($memberName === '' || strlen($memberName) > 255 || !preg_match('/^[0-9]{9}$/', $memberId)) {
                    $errors[] = 'أدخل اسمًا ورقم هوية من 9 أرقام لكل فرد.';
                    break;
                }
                if (isset($seenIds[$memberId])) {
                    $errors[] = 'لا يمكن تكرار رقم الهوية داخل الأسرة.';
                    break;
                }
                $seenIds[$memberId] = true;
                $members[] = ['name' => $memberName, 'id' => $memberId];
            }
        }

        if ($record && !$errors) {
            try {
                $identityCheck = $pdo->prepare(
                    "SELECT 1 FROM users WHERE username = :main_username AND id <> :user_id
                     UNION SELECT 1 FROM beneficiaries WHERE national_id = :main_national_id AND id <> :beneficiary_id
                     UNION SELECT 1 FROM family_members WHERE member_national_id = :main_member_id AND beneficiary_id <> :member_beneficiary_id
                     LIMIT 1"
                );
                $identityCheck->execute([
                    ':main_username' => $nationalId,
                    ':user_id' => (int)$record['user_id'],
                    ':main_national_id' => $nationalId,
                    ':beneficiary_id' => $beneficiaryId,
                    ':main_member_id' => $nationalId,
                    ':member_beneficiary_id' => $beneficiaryId
                ]);
                if ($identityCheck->fetchColumn()) {
                    $errors[] = 'رقم الهوية مستخدم في حساب أو أسرة أخرى.';
                }

                $memberCheck = $pdo->prepare(
                    "SELECT 1 FROM users WHERE username = :username AND id <> :user_id
                     UNION SELECT 1 FROM beneficiaries WHERE national_id = :national_id AND id <> :beneficiary_id
                     UNION SELECT 1 FROM family_members WHERE member_national_id = :member_id AND beneficiary_id <> :member_beneficiary_id
                     LIMIT 1"
                );
                foreach ($members as $member) {
                    $memberCheck->execute([
                        ':username' => $member['id'],
                        ':user_id' => (int)$record['user_id'],
                        ':national_id' => $member['id'],
                        ':beneficiary_id' => $beneficiaryId,
                        ':member_id' => $member['id'],
                        ':member_beneficiary_id' => $beneficiaryId
                    ]);
                    if ($memberCheck->fetchColumn()) {
                        $errors[] = 'رقم هوية أحد أفراد الأسرة مسجل في ملف آخر.';
                        break;
                    }
                }
            } catch (PDOException $e) {
                error_log('Gaza Sync beneficiary identity validation failed: ' . $e->getMessage());
                $errors[] = 'تعذر التحقق من أرقام الهوية في قاعدة البيانات.';
            }
        }

        if ($record && !$errors) {
            try {
                foreach (['nationality', 'birth_date', 'gender', 'marital_status', 'previous_residence', 'email'] as $column) {
                    if (!gs_column_exists($pdo, 'beneficiaries', $column)) {
                        throw new RuntimeException('قاعدة البيانات تحتاج إلى تحديث ملف upgrade_existing_db.sql.');
                    }
                }
                $pdo->beginTransaction();
                $lock = $pdo->prepare("SELECT id FROM beneficiaries WHERE id = :id FOR UPDATE");
                $lock->execute([':id' => $beneficiaryId]);
                if (!$lock->fetchColumn()) {
                    throw new RuntimeException('ملف المستفيد غير موجود.');
                }
                $update = $pdo->prepare(
                    "UPDATE beneficiaries SET full_name=:name, national_id=:national_id, phone=:phone,
                     zone=:zone, nationality=:nationality, birth_date=:birth_date, gender=:gender,
                     marital_status=:marital_status, previous_residence=:previous_residence, email=:email
                     WHERE id=:id"
                );
                $update->execute([
                    ':name' => $fullName,
                    ':national_id' => $nationalId,
                    ':phone' => $phone,
                    ':zone' => $zone,
                    ':nationality' => $nationality,
                    ':birth_date' => $birthDate,
                    ':gender' => $gender,
                    ':marital_status' => $maritalStatus,
                    ':previous_residence' => $previousResidence,
                    ':email' => $email,
                    ':id' => $beneficiaryId
                ]);
                $updateUser = $pdo->prepare("UPDATE users SET username=:username WHERE id=:id");
                $updateUser->execute([':username' => $nationalId, ':id' => (int)$record['user_id']]);
                if ($password !== '') {
                    $updatePassword = $pdo->prepare("UPDATE users SET password=:password WHERE id=:id");
                    $updatePassword->execute([
                        ':password' => password_hash($password, PASSWORD_BCRYPT),
                        ':id' => (int)$record['user_id']
                    ]);
                }
                $deleteMembers = $pdo->prepare("DELETE FROM family_members WHERE beneficiary_id=:id");
                $deleteMembers->execute([':id' => $beneficiaryId]);
                if ($members) {
                    $insertMember = $pdo->prepare(
                        "INSERT INTO family_members (beneficiary_id, member_name, member_national_id)
                         VALUES (:beneficiary_id, :name, :national_id)"
                    );
                    foreach ($members as $member) {
                        $insertMember->execute([
                            ':beneficiary_id' => $beneficiaryId,
                            ':name' => $member['name'],
                            ':national_id' => $member['id']
                        ]);
                    }
                }
                $pdo->commit();
                header('Location: admin_edit_beneficiary.php?id=' . $beneficiaryId . '&updated=1');
                exit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Gaza Sync beneficiary update failed: ' . $e->getMessage());
                $errors[] = 'تعذر حفظ تعديلات المستفيد. تحقق من قاعدة البيانات ثم أعد المحاولة.';
            }
        }

        if ($record) {
            $profile = [
                'id' => $beneficiaryId,
                'user_id' => (int)$record['user_id'],
                'full_name' => $fullName,
                'national_id' => $nationalId,
                'phone' => $phone,
                'zone' => $zone,
                'nationality' => $nationality,
                'birth_date' => $birthDate,
                'gender' => $gender,
                'marital_status' => $maritalStatus,
                'previous_residence' => $previousResidence,
                'email' => $email
            ];
            $familyMembers = $members;
        }
    }
}

if (!$profile && $beneficiaryId > 0) {
    $stmt = $pdo->prepare("SELECT * FROM beneficiaries WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $beneficiaryId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($profile) {
        $memberStmt = $pdo->prepare(
            "SELECT member_name, member_national_id FROM family_members
             WHERE beneficiary_id = :id ORDER BY id"
        );
        $memberStmt->execute([':id' => $beneficiaryId]);
        $familyMembers = array_map(static function ($member) {
            return ['name' => $member['member_name'], 'id' => $member['member_national_id']];
        }, $memberStmt->fetchAll(PDO::FETCH_ASSOC));
    }
}

if (!$profile && $query !== '') {
    $stmt = $pdo->prepare(
        "SELECT id, full_name, national_id FROM beneficiaries
         WHERE national_id = :exact_id OR full_name LIKE :name
         ORDER BY CASE WHEN national_id = :exact_match THEN 0 ELSE 1 END, id DESC
         LIMIT 1"
    );
    $stmt->execute([
        ':exact_id' => $query,
        ':name' => '%' . $query . '%',
        ':exact_match' => $query
    ]);
    $match = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($match) {
        header('Location: admin_edit_beneficiary.php?id=' . (int)$match['id']);
        exit();
    }
    $errors[] = 'لم يتم العثور على مستفيد بهذه البيانات.';
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>تعديل ملف مستفيد - Gaza Sync</title>
  <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/professional.css">
  <style>
    body { font-family: 'Tajawal', sans-serif; min-height: 100vh; padding: 28px 16px; }
    .editor { max-width: 900px; margin: auto; }
    .editor-header, .editor-card { padding: 22px; border: 1px solid var(--gs-border); border-radius: 18px; background: #fff; box-shadow: var(--gs-shadow); margin-bottom: 18px; }
    .editor-header { display: flex; justify-content: space-between; align-items: center; gap: 16px; }
    .editor-header h1 { font-size: 24px; color: var(--gs-ink); }
    .editor-header a { color: var(--gs-primary); text-decoration: none; font-weight: 700; }
    .search-form, .editor-form { display: grid; gap: 12px; }
    .search-form { grid-template-columns: 1fr auto; }
    .editor-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .editor-form label { display: grid; gap: 6px; color: var(--gs-ink); font-weight: 700; }
    .editor-form input, .editor-form select, .search-form input { width: 100%; min-height: 46px; padding: 9px 12px; border: 1px solid var(--gs-border); border-radius: 10px; font: inherit; background: #f8fafc; }
    .editor-form button, .search-form button { min-height: 44px; padding: 9px 15px; border: 0; border-radius: 10px; background: var(--gs-primary); color: #fff; font: inherit; font-weight: 800; cursor: pointer; }
    .members { display: grid; gap: 10px; }
    .member-row { display: grid; grid-template-columns: 1fr 1fr auto; gap: 8px; }
    .member-row button { background: #fee2e2; color: #991b1b; }
    .editor-message { margin-bottom: 14px; padding: 12px; border-radius: 10px; font-weight: 700; }
    .editor-message.error { background: #fef2f2; color: #991b1b; }
    .editor-message.success { background: #ecfdf5; color: #065f46; }
    .editor-actions { display: flex; gap: 10px; margin-top: 16px; }
    @media (max-width: 640px) {
      .editor-header { align-items: flex-start; flex-direction: column; }
      .editor-grid, .search-form, .member-row { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>
  <main class="editor">
    <header class="editor-header">
      <h1>إدارة ملف المستفيد</h1>
      <a href="dhad.php">العودة إلى لوحة المشرف</a>
    </header>

    <?php foreach ($errors as $error): ?><div class="editor-message error"><?= gs_h($error) ?></div><?php endforeach; ?>
    <?php if ($updated): ?><div class="editor-message success">تم حفظ التعديلات بنجاح.</div><?php endif; ?>

    <?php if (!$profile): ?>
      <section class="editor-card">
        <h2>البحث عن مستفيد</h2>
        <form class="search-form" method="get" action="admin_edit_beneficiary.php">
          <input type="search" name="q" value="<?= gs_h($query) ?>" placeholder="رقم الهوية أو الاسم الكامل" required>
          <button type="submit">بحث</button>
        </form>
      </section>
    <?php else: ?>
      <section class="editor-card">
        <form class="editor-form" method="post" action="admin_edit_beneficiary.php?id=<?= (int)$profile['id'] ?>">
          <input type="hidden" name="csrf_token" value="<?= gs_h($csrfToken) ?>">
          <input type="hidden" name="beneficiary_id" value="<?= (int)$profile['id'] ?>">
          <div class="editor-grid">
            <label>الاسم الكامل<input name="full_name" maxlength="255" required value="<?= gs_h($profile['full_name'] ?? '') ?>"></label>
            <label>رقم الهوية<input name="national_id" inputmode="numeric" maxlength="9" pattern="[0-9]{9}" required value="<?= gs_h($profile['national_id'] ?? '') ?>"></label>
            <label>رقم الهاتف<input name="phone" maxlength="15" required value="<?= gs_h($profile['phone'] ?? '') ?>"></label>
            <label>منطقة النزوح<input name="zone" maxlength="100" required value="<?= gs_h($profile['zone'] ?? '') ?>"></label>
            <label>الجنسية<input name="nationality" maxlength="100" required value="<?= gs_h($profile['nationality'] ?? '') ?>"></label>
            <label>تاريخ الميلاد<input name="birth_date" type="date" max="<?= date('Y-m-d') ?>" required value="<?= gs_h($profile['birth_date'] ?? '') ?>"></label>
            <label>الجنس<select name="gender" required><option value="">اختر</option><option value="ذكر" <?= ($profile['gender'] ?? '') === 'ذكر' ? 'selected' : '' ?>>ذكر</option><option value="أنثى" <?= ($profile['gender'] ?? '') === 'أنثى' ? 'selected' : '' ?>>أنثى</option></select></label>
            <label>الحالة الاجتماعية<select name="marital_status" required><option value="">اختر</option><?php foreach (['أعزب','متزوج','مطلق','أرمل'] as $status): ?><option value="<?= gs_h($status) ?>" <?= ($profile['marital_status'] ?? '') === $status ? 'selected' : '' ?>><?= gs_h($status) ?></option><?php endforeach; ?></select></label>
            <label>السكن السابق<input name="previous_residence" maxlength="100" required value="<?= gs_h($profile['previous_residence'] ?? '') ?>"></label>
            <label>البريد الإلكتروني<input name="email" type="email" maxlength="254" required value="<?= gs_h($profile['email'] ?? '') ?>"></label>
            <label>كلمة مرور جديدة (اختياري)<input name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password"></label>
          </div>

          <div>
            <h2>أفراد الأسرة</h2>
            <div class="members" id="members">
              <?php foreach ($familyMembers as $member): ?>
                <div class="member-row">
                  <input name="family_name[]" maxlength="255" placeholder="اسم فرد الأسرة" required value="<?= gs_h($member['name']) ?>">
                  <input name="family_id[]" inputmode="numeric" maxlength="9" pattern="[0-9]{9}" placeholder="رقم الهوية" required value="<?= gs_h($member['id']) ?>">
                  <button type="button" class="remove-member">حذف</button>
                </div>
              <?php endforeach; ?>
            </div>
            <button type="button" id="addMember">إضافة فرد</button>
          </div>

          <div class="editor-actions">
            <button type="submit">حفظ التعديلات</button>
            <a href="dhad.php">إلغاء والعودة</a>
          </div>
        </form>
      </section>
    <?php endif; ?>
  </main>
  <script>
    const members = document.getElementById('members');
    const addMember = document.getElementById('addMember');
    if (members && addMember) {
      addMember.addEventListener('click', function () {
        if (members.children.length >= 20) return;
        const row = document.createElement('div');
        row.className = 'member-row';
        row.innerHTML = '<input name="family_name[]" maxlength="255" placeholder="اسم فرد الأسرة" required><input name="family_id[]" inputmode="numeric" maxlength="9" pattern="[0-9]{9}" placeholder="رقم الهوية" required><button type="button" class="remove-member">حذف</button>';
        members.appendChild(row);
      });
      members.addEventListener('click', function (event) {
        if (event.target.closest('.remove-member')) event.target.closest('.member-row').remove();
      });
      members.addEventListener('input', function (event) {
        if (event.target.name === 'family_id[]') event.target.value = event.target.value.replace(/[^0-9]/g, '');
      });
    }
  </script>
</body>
</html>
