<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function gs_delivery_json_response($status, array $data) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    gs_delivery_json_response(405, ['error' => 'طريقة الطلب غير مدعومة.']);
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$role = (string)($_SESSION['user_role'] ?? '');
if ($userId < 1 || !in_array($role, ['admin', 'field_worker'], true)) {
    gs_delivery_json_response(403, ['error' => 'يلزم تسجيل الدخول بحساب مشرف أو عامل ميداني.']);
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    gs_delivery_json_response(400, ['error' => 'بيانات الطلب غير صالحة.']);
}
$action = (string)($payload['action'] ?? '');
if ($action === 'get_bootstrap') {
    $stmt = $pdo->query("SELECT code, name, cooldown_days FROM aid_types WHERE is_active = 1 ORDER BY id");
    gs_delivery_json_response(200, [
        'csrf_token' => gs_csrf_token(),
        'aid_types' => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);
}
if (!gs_csrf_is_valid($payload['csrf_token'] ?? null)) {
    gs_delivery_json_response(419, ['error' => 'انتهت صلاحية الجلسة. حدّث الصفحة ثم أعد المحاولة.']);
}
if (!in_array($action, ['list_aid_types', 'check_eligibility', 'record_delivery'], true)) {
    gs_delivery_json_response(400, ['error' => 'الإجراء غير معروف.']);
}

if ($action === 'list_aid_types') {
    $stmt = $pdo->query("SELECT code, name, cooldown_days FROM aid_types WHERE is_active = 1 ORDER BY id");
    gs_delivery_json_response(200, ['aid_types' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

$nationalId = trim((string)($payload['national_id'] ?? ''));
$aidCode = trim((string)($payload['aid_type'] ?? ''));
if (!preg_match('/^[0-9]{9}$/', $nationalId) || !preg_match('/^[a-z0-9_-]{1,50}$/', $aidCode)) {
    gs_delivery_json_response(422, ['error' => 'أدخل رقم هوية من 9 أرقام واختر نوع مساعدة صحيحًا.']);
}

$idempotencyKey = trim((string)($payload['idempotency_key'] ?? ''));
if ($action === 'record_delivery' && !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $idempotencyKey)) {
    gs_delivery_json_response(422, ['error' => 'معرّف المزامنة غير صالح.']);
}

$quantity = filter_var($payload['quantity'] ?? 1, FILTER_VALIDATE_FLOAT);
if ($action === 'record_delivery' && ($quantity === false || $quantity <= 0 || $quantity > 1000000)) {
    gs_delivery_json_response(422, ['error' => 'الكمية يجب أن تكون أكبر من صفر.']);
}

try {
    if ($action === 'record_delivery') {
        $pdo->beginTransaction();
    }

    $identity = $pdo->prepare(
        "SELECT b.id AS beneficiary_id, b.full_name
         FROM beneficiaries b
         WHERE b.national_id = :head_id
         UNION
         SELECT b.id AS beneficiary_id, b.full_name
         FROM family_members fm
         INNER JOIN beneficiaries b ON b.id = fm.beneficiary_id
         WHERE fm.member_national_id = :member_id
         LIMIT 2"
    );
    $identity->execute([':head_id' => $nationalId, ':member_id' => $nationalId]);
    $households = $identity->fetchAll(PDO::FETCH_ASSOC);
    if (count($households) === 0) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        gs_delivery_json_response(404, ['error' => 'رقم الهوية غير مرتبط بملف أسرة مسجل.']);
    }
    if (count($households) > 1) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        gs_delivery_json_response(409, ['error' => 'رقم الهوية مرتبط بأكثر من أسرة. راجع المشرف قبل تسجيل التسليم.']);
    }
    $beneficiaryId = (int)$households[0]['beneficiary_id'];

    if ($action === 'record_delivery') {
        $existing = $pdo->prepare(
            "SELECT id, beneficiary_id, aid_type_id
             FROM aid_deliveries WHERE idempotency_key = :key LIMIT 1 FOR UPDATE"
        );
        $existing->execute([':key' => $idempotencyKey]);
        $existingDelivery = $existing->fetch(PDO::FETCH_ASSOC);
        if ($existingDelivery) {
            $aidTypeCheck = $pdo->prepare("SELECT id FROM aid_types WHERE code = :code LIMIT 1");
            $aidTypeCheck->execute([':code' => $aidCode]);
            $requestedAidId = (int)$aidTypeCheck->fetchColumn();
            if ((int)$existingDelivery['beneficiary_id'] !== $beneficiaryId || (int)$existingDelivery['aid_type_id'] !== $requestedAidId) {
                $pdo->rollBack();
                gs_delivery_json_response(409, ['error' => 'معرّف المزامنة مستخدم لعملية مختلفة.']);
            }
            $pdo->commit();
            gs_delivery_json_response(200, ['synced' => true, 'delivery_id' => (int)$existingDelivery['id']]);
        }

        $lockHousehold = $pdo->prepare("SELECT id FROM beneficiaries WHERE id = :id FOR UPDATE");
        $lockHousehold->execute([':id' => $beneficiaryId]);
        $lockHousehold->fetchColumn();
    }

    $aidType = $pdo->prepare(
        "SELECT id, name, cooldown_days FROM aid_types WHERE code = :code AND is_active = 1 LIMIT 1"
    );
    $aidType->execute([':code' => $aidCode]);
    $aidTypeRow = $aidType->fetch(PDO::FETCH_ASSOC);
    if (!$aidTypeRow) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        gs_delivery_json_response(404, ['error' => 'نوع المساعدة غير متاح.']);
    }

    $cooldownDays = (int)$aidTypeRow['cooldown_days'];
    if ($cooldownDays < 0 || $cooldownDays > 3650) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('Gaza Sync has an invalid aid cooldown setting for ' . $aidCode);
        gs_delivery_json_response(500, ['error' => 'إعداد فترة الاستحقاق لهذا النوع غير صالح.']);
    }
    $deliveryLock = $action === 'record_delivery' ? ' FOR UPDATE' : '';
    $lastDelivery = $pdo->prepare(
        "SELECT delivered_at FROM aid_deliveries
         WHERE beneficiary_id = :beneficiary_id AND aid_type_id = :aid_type_id
           AND delivered_at >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL {$cooldownDays} DAY)
         ORDER BY delivered_at DESC LIMIT 1{$deliveryLock}"
    );
    $lastDelivery->execute([
        ':beneficiary_id' => $beneficiaryId,
        ':aid_type_id' => (int)$aidTypeRow['id']
    ]);
    $lastDeliveredAt = $lastDelivery->fetchColumn();

    if ($action === 'check_eligibility') {
        gs_delivery_json_response(200, [
            'eligible' => !$lastDeliveredAt,
            'aid_type' => $aidTypeRow['name'],
            'cooldown_days' => $cooldownDays,
            'last_delivered_at' => $lastDeliveredAt ?: null
        ]);
    }

    if ($lastDeliveredAt) {
        $pdo->rollBack();
        gs_delivery_json_response(409, [
            'eligible' => false,
            'error' => 'استلمت الأسرة هذا النوع من المساعدة خلال فترة المنع.',
            'last_delivered_at' => $lastDeliveredAt,
            'cooldown_days' => $cooldownDays
        ]);
    }

    $distributionPointId = filter_var($payload['distribution_point_id'] ?? null, FILTER_VALIDATE_INT);
    if ($distributionPointId === false || $distributionPointId < 1) {
        $distributionPointId = null;
    } else {
        $pointCheck = $pdo->prepare("SELECT id FROM distribution_points WHERE id = :id AND is_active = 1 LIMIT 1");
        $pointCheck->execute([':id' => $distributionPointId]);
        if (!$pointCheck->fetchColumn()) {
            $pdo->rollBack();
            gs_delivery_json_response(422, ['error' => 'نقطة التوزيع غير موجودة أو غير نشطة.']);
        }
    }
    $source = ($payload['source'] ?? '') === 'offline' ? 'offline' : 'online';
    $insert = $pdo->prepare(
        "INSERT INTO aid_deliveries
            (beneficiary_id, recipient_national_id, aid_type_id, distribution_point_id,
             field_worker_id, quantity, idempotency_key, source)
         VALUES
            (:beneficiary_id, :recipient_national_id, :aid_type_id, :distribution_point_id,
             :field_worker_id, :quantity, :idempotency_key, :source)"
    );
    $insert->execute([
        ':beneficiary_id' => $beneficiaryId,
        ':recipient_national_id' => $nationalId,
        ':aid_type_id' => (int)$aidTypeRow['id'],
        ':distribution_point_id' => $distributionPointId,
        ':field_worker_id' => $userId,
        ':quantity' => $quantity,
        ':idempotency_key' => $idempotencyKey,
        ':source' => $source
    ]);
    $deliveryId = (int)$pdo->lastInsertId();
    $pdo->commit();
    gs_delivery_json_response(201, [
        'synced' => true,
        'eligible' => true,
        'delivery_id' => $deliveryId,
        'aid_type' => $aidTypeRow['name']
    ]);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    error_log('Gaza Sync delivery API failed: ' . $e->getMessage());
    gs_delivery_json_response(500, ['error' => 'تعذر التحقق من التسليم أو تسجيله في قاعدة البيانات.']);
}
