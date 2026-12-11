<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';

$error_message = '';
$success_message = $_SESSION['registration_success'] ?? '';
unset($_SESSION['registration_success']);
$csrf_token = gs_csrf_token();
$editingProfile = isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'beneficiary';
$existingProfile = null;
if ($editingProfile) {
    $profileStmt = $pdo->prepare("SELECT * FROM beneficiaries WHERE user_id = :uid LIMIT 1");
    $profileStmt->execute([':uid' => (int)$_SESSION['user_id']]);
    $existingProfile = $profileStmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!gs_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error_message = 'انتهت صلاحية النموذج، يرجى تحديث الصفحة والمحاولة مرة أخرى.';
    } else {
        $full_name   = trim($_POST['full_name'] ?? '');
        $national_id = trim($_POST['national_id'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');
        $zone        = trim($_POST['zone'] ?? '');
        $password    = (string)($_POST['password'] ?? '');
        $nationality = trim($_POST['nationality'] ?? '');
        $birth_date  = trim($_POST['birth_date'] ?? '');
        $gender      = trim($_POST['gender'] ?? '');
        $marital_status = trim($_POST['marital_status'] ?? '');
        $previous_residence = trim($_POST['previous_residence'] ?? '');
        $email       = trim($_POST['email'] ?? '');

        $family_names = $_POST['family_name'] ?? [];
        $family_ids   = $_POST['family_id'] ?? [];
        $validated_members = [];
        $birthDate = DateTime::createFromFormat('Y-m-d', $birth_date);
        $validBirthDate = $birthDate && $birthDate->format('Y-m-d') === $birth_date && $birth_date <= date('Y-m-d');

        if (
            $full_name === '' || strlen($full_name) > 255 ||
            !preg_match('/^[0-9]{9}$/', $national_id) ||
            !preg_match('/^[0-9+]{8,15}$/', $phone) ||
            $zone === '' || strlen($zone) > 100 ||
            (!$editingProfile && (strlen($password) < 8 || strlen($password) > 72)) ||
            ($editingProfile && $password !== '' && (strlen($password) < 8 || strlen($password) > 72)) ||
            $nationality === '' || strlen($nationality) > 100 ||
            !$validBirthDate ||
            !in_array($gender, ['ذكر', 'أنثى'], true) ||
            !in_array($marital_status, ['أعزب', 'متزوج', 'مطلق', 'أرمل'], true) ||
            $previous_residence === '' || strlen($previous_residence) > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254
        ) {
            $error_message = "يرجى تعبئة جميع البيانات بشكل صحيح. يجب أن يكون رقم الهوية 9 أرقام وكلمة المرور 8 أحرف على الأقل.";
        } elseif (
            !is_array($family_names) || !is_array($family_ids) ||
            count($family_names) > 20 || count($family_names) !== count($family_ids)
        ) {
            $error_message = 'بيانات أفراد الأسرة غير صحيحة.';
        } else {
            $validated_members = [];
            $seen_member_ids = [$national_id => true];
            foreach ($family_names as $index => $member_name) {
                $member_name = trim((string)$member_name);
                $member_id = trim((string)($family_ids[$index] ?? ''));
                if ($member_name === '' || strlen($member_name) > 255 || !preg_match('/^[0-9]{9}$/', $member_id)) {
                    $error_message = 'يرجى إدخال اسم ورقم هوية صحيحين لكل فرد من الأسرة.';
                    break;
                }
                if (isset($seen_member_ids[$member_id])) {
                    $error_message = 'لا يمكن تكرار رقم الهوية في بيانات الأسرة.';
                    break;
                }
                $seen_member_ids[$member_id] = true;
                $validated_members[] = ['name' => $member_name, 'id' => $member_id];
            }
        }

    foreach (['nationality', 'birth_date', 'gender', 'marital_status', 'previous_residence', 'email'] as $requiredColumn) {
        if (!gs_column_exists($pdo, 'beneficiaries', $requiredColumn)) {
            $error_message = 'قاعدة البيانات تحتاج تحديثًا. استورد ملف upgrade_existing_db.sql ثم أعد المحاولة.';
            break;
        }
    }

    if ($error_message === '' && $editingProfile && $existingProfile) {
        try {
            $identityCheck = $pdo->prepare(
                "SELECT 1 FROM users WHERE username = :new_username AND id <> :current_user_id
                 UNION
                 SELECT 1 FROM beneficiaries WHERE national_id = :new_national_id AND id <> :current_beneficiary_id
                 LIMIT 1"
            );
            $identityCheck->execute([
                ':new_username' => $national_id,
                ':current_user_id' => (int)$_SESSION['user_id'],
                ':new_national_id' => $national_id,
                ':current_beneficiary_id' => (int)$existingProfile['id']
            ]);
            if ($identityCheck->fetchColumn()) {
                $error_message = 'رقم الهوية مستخدم بالفعل لحساب آخر.';
            }
        } catch (PDOException $e) {
            error_log('Gaza Sync profile identity check failed: ' . $e->getMessage());
            $error_message = 'تعذر التحقق من رقم الهوية في قاعدة البيانات.';
        }
    }

    if ($error_message === '') {
        try {
            if ($editingProfile && $existingProfile) {
                $pdo->beginTransaction();
                $updateBeneficiary = $pdo->prepare(
                    "UPDATE beneficiaries SET full_name=:fname, national_id=:nid, phone=:phone, zone=:zone,
                     nationality=:nationality, birth_date=:birth_date, gender=:gender,
                     marital_status=:marital_status, previous_residence=:previous_residence, email=:email
                     WHERE user_id=:uid"
                );
                $updateBeneficiary->execute([
                    ':uid' => (int)$_SESSION['user_id'],
                    ':fname' => $full_name,
                    ':nid' => $national_id,
                    ':phone' => $phone,
                    ':zone' => $zone,
                    ':nationality' => $nationality,
                    ':birth_date' => $birth_date,
                    ':gender' => $gender,
                    ':marital_status' => $marital_status,
                    ':previous_residence' => $previous_residence,
                    ':email' => $email
                ]);
                $memberDelete = $pdo->prepare("DELETE FROM family_members WHERE beneficiary_id=:bid");
                $memberDelete->execute([':bid'=>(int)$existingProfile['id']]);
                if ($validated_members) {
                    $insertMember = $pdo->prepare("INSERT INTO family_members (beneficiary_id, member_name, member_national_id) VALUES (:bid,:mname,:mnid)");
                    foreach ($validated_members as $member) {
                        $insertMember->execute([
                            ':bid'=>(int)$existingProfile['id'],
                            ':mname'=>$member['name'],
                            ':mnid'=>$member['id']
                        ]);
                    }
                }
                if ($password !== '') {
                    $updatePassword = $pdo->prepare("UPDATE users SET password=:pass WHERE id=:uid");
                    $updatePassword->execute([
                        ':pass'=>password_hash($password, PASSWORD_BCRYPT),
                        ':uid'=>(int)$_SESSION['user_id']
                    ]);
                }
                $updateUsername = $pdo->prepare("UPDATE users SET username=:nid WHERE id=:uid");
                $updateUsername->execute([
                    ':nid'=>$national_id,
                    ':uid'=>(int)$_SESSION['user_id']
                ]);
                $pdo->commit();
                $_SESSION['username'] = $national_id;
                $_SESSION['display_name'] = $full_name;
                $_SESSION['first_name'] = $full_name;
                $_SESSION['registration_success'] = 'تم تحديث بيانات المستفيد بنجاح.';
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: dhbuser.php');
                exit();
            } else {
            $checkUser = $pdo->prepare(
                "SELECT 1 FROM users WHERE username = :user_id
                 UNION SELECT 1 FROM beneficiaries WHERE national_id = :beneficiary_id
                 UNION SELECT 1 FROM family_members WHERE member_national_id = :member_id
                 LIMIT 1"
            );
            $checkUser->execute([
                ':user_id' => $national_id,
                ':beneficiary_id' => $national_id,
                ':member_id' => $national_id
            ]);

            if ($checkUser->fetchColumn()) {
                $error_message = "رقم الهوية هذا مسجل بالفعل، يمكنك الرجوع لصفحة الدخول أو تحديث ملف العائلة.";
            } else {
                $memberCheck = $pdo->prepare(
                    "SELECT 1 FROM users WHERE username = :user_nid
                     UNION SELECT 1 FROM beneficiaries WHERE national_id = :beneficiary_nid
                     UNION SELECT 1 FROM family_members WHERE member_national_id = :member_nid
                     LIMIT 1"
                );
                foreach ($validated_members as $member) {
                    $memberCheck->execute([
                        ':user_nid' => $member['id'],
                        ':beneficiary_nid' => $member['id'],
                        ':member_nid' => $member['id']
                    ]);
                    if ($memberCheck->fetchColumn()) {
                        $error_message = 'رقم هوية أحد أفراد الأسرة مسجل مسبقاً.';
                        break;
                    }
                }

                if ($error_message === '') {
                    $pdo->beginTransaction();

                $hashed_password = password_hash($password, PASSWORD_BCRYPT);

                $insertUser = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (:uname, :pass, 'beneficiary')");
                $insertUser->execute([
                    ':uname' => $national_id,
                    ':pass'  => $hashed_password
                ]);
                $user_id = $pdo->lastInsertId();

                $insertBeneficiary = $pdo->prepare("INSERT INTO beneficiaries (user_id, full_name, national_id, phone, zone, nationality, birth_date, gender, marital_status, previous_residence, email, status) VALUES (:uid, :fname, :nid, :phone, :zone, :nationality, :birth_date, :gender, :marital_status, :previous_residence, :email, 'pending')");
                $insertBeneficiary->execute([
                    ':uid'   => $user_id,
                    ':fname' => $full_name,
                    ':nid'   => $national_id,
                    ':phone' => $phone,
                    ':zone'  => $zone,
                    ':nationality' => $nationality,
                    ':birth_date' => $birth_date,
                    ':gender' => $gender,
                    ':marital_status' => $marital_status,
                    ':previous_residence' => $previous_residence,
                    ':email' => $email
                ]);
                $beneficiary_id = $pdo->lastInsertId();

                if ($validated_members) {
                    $insertMember = $pdo->prepare("INSERT INTO family_members (beneficiary_id, member_name, member_national_id) VALUES (:bid, :mname, :mnid)");
                    foreach ($validated_members as $member) {
                        $insertMember->execute([
                            ':bid'   => $beneficiary_id,
                            ':mname' => $member['name'],
                            ':mnid'  => $member['id']
                        ]);
                    }
                }

                $pdo->commit();
                $_SESSION['registration_success'] = "تم تسجيل المستفيد وملف العائلة بنجاح. يمكنك الآن تسجيل الدخول.";
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: register.php');
                exit();
                }
            }
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Gaza Sync registration/profile update failed: ' . $e->getMessage());
            $error_message = "فشل التسجيل بسبب خطأ في معالجة البيانات.";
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
    <title>تسجيل مستخدم جديد</title>
        <link rel="stylesheet" href="../css/register.css">
<link rel="stylesheet" href="../css/professional.css">
</head>
<body>

    <div class="container">
        <!-- Header -->
        <div class="form-header">
            <div class="logo-icon"><img src="../assets/logo.jpg" alt="Gaza Sync Logo"></div>
            <h1>تسجيل مستخدم جديد</h1>
            <p>يرجى تعبئة جميع البيانات المطلوبة بدقة</p>
        </div>

        <!-- Main Form Card -->
        <div class="main-card">
            <div class="section-title">
                <div class="icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z"/></svg>
                </div>
                البيانات الشخصية
            </div>

            <?php if (!empty($success_message)): ?><div class="server-alert ok"><?= htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if (!empty($error_message)): ?><div class="server-alert bad"><?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<form id="registrationForm" method="POST" action="register.php" novalidate>
<input type="hidden" name="csrf_token" value="<?= gs_h($csrf_token) ?>">
                <div class="form-grid">

                    <!-- اسم المستخدم -->
                    <div class="form-group">
                        <label><span class="required">*</span> الاسم الكامل</label>
                        <input type="text" id="username" name="full_name" placeholder="أدخل الاسم الكامل" maxlength="255" autocomplete="name">
                        <div class="error-message" id="usernameError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- رقم الهوية -->
                    <div class="form-group">
                        <label><span class="required">*</span> رقم الهوية</label>
                        <input type="text" id="nationalId" name="national_id" placeholder="أدخل رقم الهوية" maxlength="20" autocomplete="off">
                        <div class="error-message" id="nationalIdError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- الجنسية -->
                    <div class="form-group">
                        <label><span class="required">*</span> الجنسية</label>
                        <select id="nationality" name="nationality">
                            <option value="">اختر الجنسية</option>
                            <option value="سوري">سوري</option>
                            <option value="فلسطيني">فلسطيني</option>
                            <option value="لبناني">لبناني</option>
                            <option value="عراقي">عراقي</option>
                            <option value="يمني">يمني</option>
                            <option value="ليبي">ليبي</option>
                            <option value="سوداني">سوداني</option>
                            <option value="مصري">مصري</option>
                            <option value="أردني">أردني</option>
                            <option value="سعودي">سعودي</option>
                            <option value="إماراتي">إماراتي</option>
                            <option value="كويتي">كويتي</option>
                            <option value="قطري">قطري</option>
                            <option value="بحريني">بحريني</option>
                            <option value="عماني">عماني</option>
                            <option value="أخرى">أخرى</option>
                        </select>
                        <div class="error-message" id="nationalityError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- تاريخ الميلاد -->
                    <div class="form-group">
                        <label><span class="required">*</span> تاريخ الميلاد</label>
                        <input type="date" id="birthDate" name="birth_date">
                        <div class="error-message" id="birthDateError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- الجنس -->
                    <div class="form-group">
                        <label><span class="required">*</span> الجنس</label>
                        <select id="gender" name="gender">
                            <option value="">اختر الجنس</option>
                            <option value="ذكر">ذكر</option>
                            <option value="أنثى">أنثى</option>
                        </select>
                        <div class="error-message" id="genderError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- الحالة الاجتماعية -->
                    <div class="form-group">
                        <label><span class="required">*</span> الحالة الاجتماعية</label>
                        <select id="maritalStatus" name="marital_status">
                            <option value="">اختر الحالة</option>
                            <option value="أعزب">أعزب</option>
                            <option value="متزوج">متزوج</option>
                            <option value="مطلق">مطلق</option>
                            <option value="أرمل">أرمل</option>
                        </select>
                        <div class="error-message" id="maritalStatusError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- مكان النزوح -->
                    <div class="form-group">
                        <label><span class="required">*</span> مكان النزوح</label>
                        <input type="text" id="displacementLocation" name="zone" placeholder="أدخل مكان النزوح">
                        <div class="error-message" id="displacementLocationError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- المكان السكن السابق -->
                    <div class="form-group">
                        <label><span class="required">*</span> المكان السكن السابق</label>
                        <input type="text" id="previousResidence" name="previous_residence" maxlength="100" placeholder="أدخل السكن السابق">
                        <div class="error-message" id="previousResidenceError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- رقم الهاتف -->
                    <div class="form-group">
                        <label><span class="required">*</span> رقم الهاتف</label>
                        <input type="tel" id="phone" name="phone" placeholder="أدخل رقم الهاتف" maxlength="15">
                        <div class="error-message" id="phoneError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- البريد الإلكتروني -->
                    <div class="form-group">
                        <label><span class="required">*</span> البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" maxlength="254" placeholder="example@email.com" dir="ltr" style="text-align: left;">
                        <div class="error-message" id="emailError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- كلمة المرور -->
                    <div class="form-group">
                        <label><span class="required">*</span> كلمة المرور (8 أحرف على الأقل)</label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" placeholder="أدخل كلمة مرور قوية" minlength="8" maxlength="72" autocomplete="new-password">
                            <button type="button" class="password-toggle" onclick="togglePassword()">
                                <svg id="eyeIcon" viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                            </button>
                        </div>
                        <div class="password-hint">استخدم 8 أحرف أو أكثر، ولا تستخدم رقم هويتك.</div>
                        <div class="error-message" id="passwordError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                </div>
            </form>
        </div>

        <!-- Family Members Section -->
        <div class="family-section">
            <div class="section-title">
                <div class="icon">
                    <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
                </div>
                بيانات أفراد الأسرة
            </div>

            <div class="family-count-group">
                <label>عدد أفراد الأسرة:</label>
                <input type="number" id="familyCount" min="0" max="20" value="0">
                <button type="button" class="btn-generate" onclick="generateMemberCards()">
                    <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                    إنشاء الحقول
                </button>
            </div>

            <div class="members-container" id="membersContainer">
                <!-- Member cards will be generated here -->
            </div>
        </div>

        <!-- Register Button -->
        <div class="register-btn-container">
            <button type="button" class="btn-register" onclick="submitRegistration()">
                تسجيل
            </button>
        </div>
    </div>

    <!-- ===== MODALS ===== -->

    <!-- Modal: ID Already Registered -->
    <div class="modal-overlay" id="duplicateIdModal">
        <div class="modal-box">
            <div class="modal-icon warning">
                <svg viewBox="0 0 24 24" fill="#ffc107"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>
            </div>
            <h3>⚠️ تنبيه</h3>
            <p>رقم الهوية هذا مسجل بالفعل في عائلة أخرى!</p>
            <div class="modal-id-display" id="duplicateIdDisplay"></div>
            <p>ماذا تريد أن تفعل؟</p>
            <div class="modal-buttons">
                <button class="modal-btn danger" onclick="handleDuplicate('delete')">
                    حذف التسجيل السابق
                </button>
                <button class="modal-btn warning-btn" onclick="handleDuplicate('modify')">
                    تعديل التسجيل
                </button>
                <button class="modal-btn primary" onclick="handleDuplicate('cancel')">
                    إلغاء
                </button>
            </div>
        </div>
    </div>

    <!-- Modal: Success -->
    <div class="modal-overlay" id="successModal">
        <div class="modal-box">
            <div class="modal-icon success">
                <svg viewBox="0 0 24 24" fill="#51cf66"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
            </div>
            <h3>🎉 تم بنجاح</h3>
            <p>تم تسجيلك بنجاح في النظام!</p>
            <div class="modal-buttons">
                <button class="modal-btn success-btn" onclick="goToLogin()">
                    موافق → تسجيل الدخول
                </button>
            </div>
        </div>
    </div>

    <!-- Modal: Family Member Duplicate ID -->
    <div class="modal-overlay" id="familyDuplicateModal">
        <div class="modal-box">
            <div class="modal-icon warning">
                <svg viewBox="0 0 24 24" fill="#ffc107"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>
            </div>
            <h3>⚠️ تنبيه</h3>
            <p>رقم هوية الفرد مسجل في عائلة أخرى!</p>
            <div class="modal-id-display" id="familyDuplicateIdDisplay"></div>
            <p>ماذا تريد أن تفعل؟</p>
            <div class="modal-buttons">
                <button class="modal-btn danger" onclick="handleFamilyDuplicate('delete')">
                    حذف التسجيل السابق
                </button>
                <button class="modal-btn warning-btn" onclick="handleFamilyDuplicate('modify')">
                    تعديل التسجيل
                </button>
                <button class="modal-btn primary" onclick="handleFamilyDuplicate('cancel')">
                    إلغاء
                </button>
            </div>
        </div>
    </div>

    <!-- Modal: Username Already Taken -->
    <div class="modal-overlay" id="duplicateUsernameModal">
        <div class="modal-box">
            <div class="modal-icon warning">
                <svg viewBox="0 0 24 24" fill="#ffc107"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>
            </div>
            <h3>⚠️ تنبيه</h3>
            <p>اسم المستخدم هذا مسجل بالفعل!</p>
            <div class="modal-id-display" id="duplicateUsernameDisplay"></div>
            <p>يرجى اختيار اسم مستخدم مختلف.</p>
            <div class="modal-buttons">
                <button class="modal-btn primary" onclick="closeUsernameModal()">
                    حسناً
                </button>
            </div>
        </div>
    </div>


    


  <script src="../js/register.js"></script>
</body>
</html>
