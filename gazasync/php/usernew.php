
<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit();
}
require_once 'db.php';
$redirectQuery = http_build_query($_GET);
header('Location: register.php' . ($redirectQuery !== '' ? '?' . $redirectQuery : ''));
exit();
$displayName = $_SESSION['display_name'] ?? $_SESSION['first_name'] ?? $_SESSION['username'] ?? 'admin';
$firstNameParts = preg_split('/\s+/', trim((string)$displayName));
$firstName = $firstNameParts[0] ?? $displayName;
?>


<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل مستخدم جديد</title>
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
            display: flex;
            justify-content: center;
            align-items: flex-start;

            padding: 30px 15px;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 50%, rgba(120, 119, 198, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 115, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 50% 80%, rgba(76, 190, 243, 0.1) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        .container {
            width: 100%;
            max-width: 900px;
            position: relative;
            z-index: 1;
        }

        /* ===== Header ===== */
        .form-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .form-header .logo-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 18px;
            box-shadow: 0 10px 40px rgba(102, 126, 234, 0.4);
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); box-shadow: 0 10px 40px rgba(102, 126, 234, 0.4); }
            50% { transform: scale(1.05); box-shadow: 0 15px 50px rgba(102, 126, 234, 0.6); }
        }

        .form-header .logo-icon svg {
            width: 40px;
            height: 40px;
            fill: white;
        }

        .form-header h1 {
            color: #fff;
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 6px;
            letter-spacing: 1px;
        }

        .form-header p {
            color: rgba(255, 255, 255, 0.5);
            font-size: 14px;
        }

        /* ===== Main Card ===== */
        .main-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            padding: 40px 35px;
            margin-bottom: 25px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s ease;
        }

        .main-card:hover {
            transform: translateY(-2px);
        }

        .section-title {
            color: #fff;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 25px;
            padding-bottom: 12px;
            border-bottom: 2px solid rgba(102, 126, 234, 0.3);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title .icon {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .section-title .icon svg {
            width: 18px;
            height: 18px;
            fill: white;
        }

        /* ===== Form Grid ===== */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .form-group {
            position: relative;
        }

        /* .form-group.full-width {
            grid-column: 1 / -1;
        } */

        .form-group label {
            display: block;
            color: rgba(255, 255, 255, 0.7);
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 8px;
            transition: color 0.3s;
        }

        .form-group label .required {
            color: #ff6b6b;
            margin-right: 3px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 14px 18px;
            background: rgba(255, 255, 255, 0.06);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 14px;
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 14px;
            transition: all 0.3s ease;
            outline: none;
        }

        .form-group input::placeholder {
            color: rgba(255, 255, 255, 0.25);
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.08);
            box-shadow: 0 0 20px rgba(102, 126, 234, 0.15);
        }

        .form-group input.error,
        .form-group select.error {
            border-color: #ff6b6b;
            background: rgba(255, 107, 107, 0.08);
            animation: shake 0.5s ease;
        }

        .form-group input.success,
        .form-group select.success {
            border-color: #51cf66;
            background: rgba(81, 207, 102, 0.08);
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-8px); }
            75% { transform: translateX(8px); }
        }

        .form-group select {
            cursor: pointer;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='rgba(255,255,255,0.4)'%3E%3Cpath d='M7 10l5 5 5-5z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: left 12px center;
            background-size: 24px;
            padding-left: 40px;
        }

        .form-group select option {
            background: #1a1a2e;
            color: #fff;
            padding: 10px;
        }

        .error-message {
            color: #ff6b6b;
            font-size: 11px;
            margin-top: 5px;
            display: none;
            align-items: center;
            gap: 5px;
        }

        .error-message.show {
            display: flex;
        }

        .error-message svg {
            width: 14px;
            height: 14px;
            fill: #ff6b6b;
            flex-shrink: 0;
        }

        /* ===== Family Members Section ===== */
        .family-section {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 35px;
            margin-bottom: 25px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
        }

        .family-count-group {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .family-count-group label {
            color: rgba(255, 255, 255, 0.7);
            font-size: 14px;
            font-weight: 600;
            white-space: nowrap;
        }

        .family-count-group input {
            width: 100px;
            padding: 12px 18px;
            background: rgba(255, 255, 255, 0.06);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 14px;
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 16px;
            font-weight: 700;
            text-align: center;
            outline: none;
            transition: all 0.3s ease;
        }

        .family-count-group input:focus {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.08);
        }

        .btn-generate {
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 14px;
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-generate:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-generate svg {
            width: 18px;
            height: 18px;
            fill: white;
        }

        /* Family Member Cards */
        .members-container {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .member-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 18px;
            padding: 22px;
            position: relative;
            animation: slideDown 0.4s ease;
            transition: all 0.3s ease;
        }

        .member-card:hover {
            border-color: rgba(102, 126, 234, 0.3);
            background: rgba(255, 255, 255, 0.06);
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .member-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .member-card-header .member-number {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            padding: 6px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
        }

        .member-card-actions {
            display: flex;
            gap: 8px;
        }

        .btn-edit, .btn-delete {
            padding: 8px 16px;
            border: none;
            border-radius: 10px;
            font-family: 'Cairo', sans-serif;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-edit {
            background: rgba(102, 126, 234, 0.15);
            color: #667eea;
            border: 1px solid rgba(102, 126, 234, 0.3);
        }

        .btn-edit:hover {
            background: rgba(102, 126, 234, 0.25);
        }

        .btn-delete {
            background: rgba(255, 107, 107, 0.15);
            color: #ff6b6b;
            border: 1px solid rgba(255, 107, 107, 0.3);
        }

        .btn-delete:hover {
            background: rgba(255, 107, 107, 0.25);
        }

        .btn-edit svg, .btn-delete svg {
            width: 14px;
            height: 14px;
            fill: currentColor;
        }

        .member-card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .member-card-grid .form-group label {
            font-size: 12px;
        }

        .member-card-grid .form-group input,
        .member-card-grid .form-group select {
            padding: 11px 14px;
            font-size: 13px;
            border-radius: 12px;
        }

        .member-card-grid .form-group input:disabled,
        .member-card-grid .form-group select:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* ===== Register Button ===== */
        .register-btn-container {
            text-align: center;
            margin-top: 10px;
        }

        .btn-register {
            padding: 16px 60px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            border-radius: 16px;
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .btn-register::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-register:hover::before {
            left: 100%;
        }

        .btn-register:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.5);
        }

        .btn-register:active {
            transform: translateY(-1px);
        }

        /* ===== MODALS ===== */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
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
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            padding: 40px;
            max-width: 450px;
            width: 90%;
            text-align: center;
            animation: modalSlide 0.4s ease;
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.5);
        }

        @keyframes modalSlide {
            from { opacity: 0; transform: scale(0.8) translateY(30px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }

        .modal-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .modal-icon.warning {
            background: rgba(255, 193, 7, 0.15);
            border: 2px solid rgba(255, 193, 7, 0.3);
        }

        .modal-icon.success {
            background: rgba(81, 207, 102, 0.15);
            border: 2px solid rgba(81, 207, 102, 0.3);
        }

        .modal-icon svg {
            width: 35px;
            height: 35px;
        }

        .modal-box h3 {
            color: #fff;
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .modal-box p {
            color: rgba(255, 255, 255, 0.6);
            font-size: 14px;
            line-height: 1.8;
            margin-bottom: 25px;
        }

        .modal-box .modal-id-display {
            background: rgba(102, 126, 234, 0.1);
            border: 1px solid rgba(102, 126, 234, 0.3);
            border-radius: 12px;
            padding: 12px;
            margin-bottom: 20px;
            color: #667eea;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 3px;
            direction: ltr;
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
            transition: all 0.3s ease;
            min-width: 120px;
        }

        .modal-btn:hover {
            transform: translateY(-2px);
        }

        .modal-btn.primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
        }

        .modal-btn.primary:hover {
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .modal-btn.danger {
            background: rgba(255, 107, 107, 0.15);
            color: #ff6b6b;
            border: 1px solid rgba(255, 107, 107, 0.3);
        }

        .modal-btn.danger:hover {
            background: rgba(255, 107, 107, 0.25);
        }

        .modal-btn.warning-btn {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
            border: 1px solid rgba(255, 193, 7, 0.3);
        }

        .modal-btn.warning-btn:hover {
            background: rgba(255, 193, 7, 0.25);
        }

        .modal-btn.success-btn {
            background: linear-gradient(135deg, #51cf66, #2ecc71);
            color: #fff;
        }

        .modal-btn.success-btn:hover {
            box-shadow: 0 8px 25px rgba(81, 207, 102, 0.4);
        }

        /* ===== Password Strength ===== */
        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-left: 50px;
            letter-spacing: 8px;
            text-align: center;
            font-size: 22px !important;
            font-weight: 700;
        }

        .password-toggle {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            padding: 5px;
        }

        .password-toggle svg {
            width: 20px;
            height: 20px;
            fill: rgba(255, 255, 255, 0.4);
            transition: fill 0.3s;
        }

        .password-toggle:hover svg {
            fill: rgba(255, 255, 255, 0.7);
        }

        .password-hint {
            color: rgba(255, 255, 255, 0.35);
            font-size: 11px;
            margin-top: 5px;
        }

        /* ===== Responsive ===== */
        @media (max-width: 768px) {
            .main-card, .family-section {
                padding: 25px 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .member-card-grid {
                grid-template-columns: 1fr;
            }

            .family-count-group {
                flex-wrap: wrap;
            }

            .form-header h1 {
                font-size: 22px;
            }

            .modal-buttons {
                flex-direction: column;
            }

            .modal-btn {
                min-width: 100%;
            }
        }

        /* ===== Scrollbar ===== */
        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.05);
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(102, 126, 234, 0.3);
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(102, 126, 234, 0.5);
        }

        /* ===== Tooltip ===== */
        .info-tip {
            position: relative;
            display: inline-flex;
            cursor: help;
            margin-right: 5px;
        }

        .info-tip svg {
            width: 14px;
            height: 14px;
            fill: rgba(255, 255, 255, 0.3);
        }

        /* Remove number arrows */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type="number"] {
            -moz-appearance: textfield;
        }
    </style>
</head>
<body>

    <div class="container">
        <!-- Header -->
        <div class="form-header">
            <div class="logo-icon">
                <svg viewBox="0 0 24 24"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
            </div>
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

            <form id="registrationForm" novalidate>
                <div class="form-grid">

                    <!-- اسم المستخدم -->
                    <div class="form-group">
                        <label><span class="required">*</span> اسم المستخدم</label>
                        <input type="text" id="username" placeholder="أدخل اسم المستخدم" maxlength="30" autocomplete="off" dir="ltr" style="text-align: left;">
                        <div class="error-message" id="usernameError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- رقم الهوية -->
                    <div class="form-group">
                        <label><span class="required">*</span> رقم الهوية</label>
                        <input type="text" id="nationalId" placeholder="أدخل رقم الهوية" maxlength="20" autocomplete="off">
                        <div class="error-message" id="nationalIdError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- الجنسية -->
                    <div class="form-group">
                        <label><span class="required">*</span> الجنسية</label>
                        <select id="nationality">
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
                        <input type="date" id="birthDate">
                        <div class="error-message" id="birthDateError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- الجنس -->
                    <div class="form-group">
                        <label><span class="required">*</span> الجنس</label>
                        <select id="gender">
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
                        <select id="maritalStatus">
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
                        <input type="text" id="displacementLocation" placeholder="أدخل مكان النزوح">
                        <div class="error-message" id="displacementLocationError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- المكان السكن السابق -->
                    <div class="form-group">
                        <label><span class="required">*</span> المكان السكن السابق</label>
                        <input type="text" id="previousResidence" placeholder="أدخل السكن السابق">
                        <div class="error-message" id="previousResidenceError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- رقم الهاتف -->
                    <div class="form-group">
                        <label><span class="required">*</span> رقم الهاتف</label>
                        <input type="tel" id="phone" placeholder="أدخل رقم الهاتف" maxlength="15">
                        <div class="error-message" id="phoneError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- البريد الإلكتروني -->
                    <div class="form-group">
                        <label><span class="required">*</span> البريد الإلكتروني</label>
                        <input type="email" id="email" placeholder="example@email.com" dir="ltr" style="text-align: left;">
                        <div class="error-message" id="emailError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- كلمة المرور -->
                    <div class="form-group">
                        <label><span class="required">*</span> كلمة المرور (4 أرقام)</label>
                        <div class="password-wrapper">
                            <input type="password" id="password" placeholder="••••" maxlength="4" dir="ltr" inputmode="numeric">
                            <button type="button" class="password-toggle" onclick="togglePassword()">
                                <svg id="eyeIcon" viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                            </button>
                        </div>
                        <div class="password-hint">يجب أن تكون كلمة المرور 4 أرقام فقط</div>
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


    <script>
        // ===== Database Simulation (in-memory) =====
        let registeredUsers = JSON.parse(localStorage.getItem('registeredUsers') || '[]');
        let editingMemberIndex = -1;

        // ===== Password Toggle =====
        function togglePassword() {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.innerHTML = '<path d="M12 7c2.76 0 5 2.24 5 5 0 .65-.13 1.26-.36 1.83l2.92 2.92c1.51-1.26 2.7-2.89 3.43-4.75-1.73-4.39-6-7.5-11-7.5-1.4 0-2.74.25-3.98.7l2.16 2.16C10.74 7.13 11.35 7 12 7zM2 4.27l2.28 2.28.46.46C3.08 8.3 1.78 10.02 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM7.53 9.8l1.55 1.55c-.05.21-.08.43-.08.65 0 1.66 1.34 3 3 3 .22 0 .44-.03.65-.08l1.55 1.55c-.67.33-1.41.53-2.2.53-2.76 0-5-2.24-5-5 0-.79.2-1.53.53-2.2zm4.31-.78l3.15 3.15.02-.16c0-1.66-1.34-3-3-3l-.17.01z"/>';
            } else {
                pwd.type = 'password';
                icon.innerHTML = '<path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>';
            }
        }

        // ===== Only numbers for password =====
        document.getElementById('password').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        // ===== Only numbers for national ID =====
        document.getElementById('nationalId').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        // ===== Generate Member Cards =====
        function generateMemberCards() {
            const count = parseInt(document.getElementById('familyCount').value) || 0;
            const container = document.getElementById('membersContainer');
            container.innerHTML = '';

            if (count <= 0) {
                container.innerHTML = '<p style="color: rgba(255,255,255,0.3); text-align: center; padding: 20px;">لم يتم إضافة أي فرد من الأسرة</p>';
                return;
            }

            for (let i = 0; i < count; i++) {
                const card = document.createElement('div');
                card.className = 'member-card';
                card.id = `member-card-${i}`;
                card.innerHTML = `
                    <div class="member-card-header">
                        <span class="member-number">فرد ${i + 1}</span>
                        <div class="member-card-actions">
                            <button type="button" class="btn-edit" onclick="editMember(${i})">
                                <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                                تعديل
                            </button>
                            <button type="button" class="btn-delete" onclick="deleteMember(${i})">
                                <svg viewBox="0 0 24 24"><path d="M6 19c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7H6v12zM19 4h-3.5l-1-1h-5l-1 1H5v2h14V4z"/></svg>
                                حذف
                            </button>
                        </div>
                    </div>
                    <div class="member-card-grid">
                        <div class="form-group">
                            <label>رقم الهوية</label>
                            <input type="text" id="member-id-${i}" placeholder="رقم الهوية" maxlength="20" disabled>
                        </div>
                        <div class="form-group">
                            <label>تاريخ الميلاد</label>
                            <input type="date" id="member-birth-${i}" disabled>
                        </div>
                        <div class="form-group">
                            <label>الجنس</label>
                            <select id="member-gender-${i}" disabled>
                                <option value="">اختر الجنس</option>
                                <option value="ذكر">ذكر</option>
                                <option value="أنثى">أنثى</option>
                            </select>
                        </div>
                    </div>
                `;
                container.appendChild(card);

                // Allow only numbers for member ID
                document.getElementById(`member-id-${i}`).addEventListener('input', function() {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }
        }

        // ===== Edit Member =====
        function editMember(index) {
            const fields = [
                document.getElementById(`member-id-${index}`),
                document.getElementById(`member-birth-${index}`),
                document.getElementById(`member-gender-${index}`)
            ];

            const isEditing = !fields[0].disabled;

            if (isEditing) {
                // Save mode
                fields.forEach(f => f.disabled = true);
                event.target.closest('.btn-edit').innerHTML = `
                    <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                    تعديل
                `;
            } else {
                // Edit mode
                fields.forEach(f => f.disabled = false);
                event.target.closest('.btn-edit').innerHTML = `
                    <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                    حفظ
                `;
            }
        }

        // ===== Delete Member =====
        function deleteMember(index) {
            const card = document.getElementById(`member-card-${index}`);
            if (card) {
                card.style.animation = 'fadeIn 0.3s ease reverse';
                setTimeout(() => {
                    card.remove();
                    // Re-index remaining cards
                    reindexMembers();
                }, 300);
            }
        }

        function reindexMembers() {
            const container = document.getElementById('membersContainer');
            const cards = container.querySelectorAll('.member-card');
            cards.forEach((card, i) => {
                card.querySelector('.member-number').textContent = `فرد ${i + 1}`;
                // Update IDs and onclick handlers
                const editBtn = card.querySelector('.btn-edit');
                const deleteBtn = card.querySelector('.btn-delete');
                editBtn.setAttribute('onclick', `editMember(${i})`);
                deleteBtn.setAttribute('onclick', `deleteMember(${i})`);
            });
            document.getElementById('familyCount').value = cards.length;
        }

        // ===== Check if ID exists in system =====
        function checkIdExists(id) {
            return registeredUsers.find(user => user.nationalId === id);
        }

        // ===== Check if username exists =====
        function checkUsernameExists(username) {
            return registeredUsers.find(user => user.username && user.username.toLowerCase() === username.toLowerCase());
        }

        function checkMemberIdExists(id, excludeMainId) {
            return registeredUsers.find(user => {
                if (user.nationalId === id) return true;
                if (user.familyMembers) {
                    return user.familyMembers.some(m => m.id === id);
                }
                return false;
            });
        }

        // ===== Validate Main Form =====
        function validateMainForm() {
            let isValid = true;
            const fields = [
                { id: 'username', errorId: 'usernameError', msg: 'يرجى إدخال اسم المستخدم', validate: (v) => v.length >= 3 && /^[a-zA-Z0-9_\u0600-\u06FF]+$/.test(v) },
                { id: 'nationalId', errorId: 'nationalIdError', msg: 'يرجى إدخال رقم الهوية', validate: (v) => v.length > 0 },
                { id: 'nationality', errorId: 'nationalityError', msg: 'يرجى اختيار الجنسية', validate: (v) => v.length > 0 },
                { id: 'birthDate', errorId: 'birthDateError', msg: 'يرجى إدخال تاريخ الميلاد', validate: (v) => v.length > 0 },
                { id: 'gender', errorId: 'genderError', msg: 'يرجى اختيار الجنس', validate: (v) => v.length > 0 },
                { id: 'maritalStatus', errorId: 'maritalStatusError', msg: 'يرجى اختيار الحالة الاجتماعية', validate: (v) => v.length > 0 },
                { id: 'displacementLocation', errorId: 'displacementLocationError', msg: 'يرجى إدخال مكان النزوح', validate: (v) => v.length > 0 },
                { id: 'previousResidence', errorId: 'previousResidenceError', msg: 'يرجى إدخال السكن السابق', validate: (v) => v.length > 0 },
                { id: 'phone', errorId: 'phoneError', msg: 'يرجى إدخال رقم هاتف صحيح', validate: (v) => /^[0-9+]{8,15}$/.test(v) },
                { id: 'email', errorId: 'emailError', msg: 'يرجى إدخال بريد إلكتروني صحيح', validate: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) },
                { id: 'password', errorId: 'passwordError', msg: 'كلمة المرور يجب أن تكون 4 أرقام', validate: (v) => /^\d{4}$/.test(v) }
            ];

            fields.forEach(field => {
                const input = document.getElementById(field.id);
                const error = document.getElementById(field.errorId);
                let value = input.value.trim();
                let fieldValid = true;

                if (!value) {
                    fieldValid = false;
                } else if (field.validate && !field.validate(value)) {
                    fieldValid = false;
                }

                if (!fieldValid) {
                    input.classList.add('error');
                    input.classList.remove('success');
                    error.querySelector('span').textContent = field.msg;
                    error.classList.add('show');
                    isValid = false;
                } else {
                    input.classList.remove('error');
                    input.classList.add('success');
                    error.classList.remove('show');
                }
            });

            return isValid;
        }

        // ===== Submit Registration =====
        function submitRegistration() {
            if (!validateMainForm()) return;

            const nationalId = document.getElementById('nationalId').value.trim();
            const username = document.getElementById('username').value.trim();

            // Check if username exists
            const existingUsername = checkUsernameExists(username);
            if (existingUsername) {
                document.getElementById('duplicateUsernameDisplay').textContent = username;
                document.getElementById('duplicateUsernameModal').classList.add('active');
                return;
            }

            // Check if main ID exists
            const existingUser = checkIdExists(nationalId);
            if (existingUser) {
                document.getElementById('duplicateIdDisplay').textContent = nationalId;
                document.getElementById('duplicateIdModal').classList.add('active');
                return;
            }

            // Collect family members and check their IDs
            const familyCount = parseInt(document.getElementById('familyCount').value) || 0;
            const familyMembers = [];

            for (let i = 0; i < familyCount; i++) {
                const memberId = document.getElementById(`member-id-${i}`)?.value.trim();
                const memberBirth = document.getElementById(`member-birth-${i}`)?.value;
                const memberGender = document.getElementById(`member-gender-${i}`)?.value;

                if (memberId) {
                    // Check if member ID exists
                    const existingMember = checkMemberIdExists(memberId, nationalId);
                    if (existingMember) {
                        document.getElementById('familyDuplicateIdDisplay').textContent = memberId;
                        document.getElementById('familyDuplicateModal').classList.add('active');
                        return;
                    }

                    familyMembers.push({
                        id: memberId,
                        birthDate: memberBirth,
                        gender: memberGender
                    });
                }
            }

            // All good - register
            completeRegistration(familyMembers);
        }

        // ===== Complete Registration =====
        function completeRegistration(familyMembers) {
            const userData = {
                username: document.getElementById('username').value.trim(),
                nationalId: document.getElementById('nationalId').value.trim(),
                nationality: document.getElementById('nationality').value,
                birthDate: document.getElementById('birthDate').value,
                gender: document.getElementById('gender').value,
                maritalStatus: document.getElementById('maritalStatus').value,
                displacementLocation: document.getElementById('displacementLocation').value.trim(),
                previousResidence: document.getElementById('previousResidence').value.trim(),
                phone: document.getElementById('phone').value.trim(),
                email: document.getElementById('email').value.trim(),
                password: document.getElementById('password').value,
                familyMembers: familyMembers,
                registeredAt: new Date().toISOString()
            };

            registeredUsers.push(userData);
            localStorage.setItem('registeredUsers', JSON.stringify(registeredUsers));

            // Show success modal
            document.getElementById('successModal').classList.add('active');
        }

        // ===== Close Username Modal =====
        function closeUsernameModal() {
            document.getElementById('duplicateUsernameModal').classList.remove('active');
            document.getElementById('username').focus();
            document.getElementById('username').select();
        }

        // ===== Handle Duplicate ID =====
        function handleDuplicate(action) {
            const nationalId = document.getElementById('nationalId').value.trim();

            if (action === 'delete') {
                // Remove the user from registeredUsers
                registeredUsers = registeredUsers.filter(u => u.nationalId !== nationalId);
                localStorage.setItem('registeredUsers', JSON.stringify(registeredUsers));
                document.getElementById('duplicateIdModal').classList.remove('active');
                // Proceed with registration
                const familyCount = parseInt(document.getElementById('familyCount').value) || 0;
                const familyMembers = [];
                for (let i = 0; i < familyCount; i++) {
                    const memberId = document.getElementById(`member-id-${i}`)?.value.trim();
                    if (memberId) {
                        familyMembers.push({
                            id: memberId,
                            birthDate: document.getElementById(`member-birth-${i}`)?.value,
                            gender: document.getElementById(`member-gender-${i}`)?.value
                        });
                    }
                }
                completeRegistration(familyMembers);
            } else if (action === 'modify') {
                document.getElementById('duplicateIdModal').classList.remove('active');
                // Focus on the ID field for editing
                document.getElementById('nationalId').focus();
                document.getElementById('nationalId').select();
            } else {
                document.getElementById('duplicateIdModal').classList.remove('active');
            }
        }

        // ===== Handle Family Duplicate ID =====
        function handleFamilyDuplicate(action) {
            const duplicateId = document.getElementById('familyDuplicateIdDisplay').textContent;

            if (action === 'delete') {
                // Remove from all users' family members
                registeredUsers.forEach(user => {
                    if (user.familyMembers) {
                        user.familyMembers = user.familyMembers.filter(m => m.id !== duplicateId);
                    }
                });
                localStorage.setItem('registeredUsers', JSON.stringify(registeredUsers));
                document.getElementById('familyDuplicateModal').classList.remove('active');
                // Re-submit
                const familyCount = parseInt(document.getElementById('familyCount').value) || 0;
                const familyMembers = [];
                for (let i = 0; i < familyCount; i++) {
                    const memberId = document.getElementById(`member-id-${i}`)?.value.trim();
                    if (memberId && memberId !== duplicateId) {
                        familyMembers.push({
                            id: memberId,
                            birthDate: document.getElementById(`member-birth-${i}`)?.value,
                            gender: document.getElementById(`member-gender-${i}`)?.value
                        });
                    }
                }
                completeRegistration(familyMembers);
            } else if (action === 'modify') {
                document.getElementById('familyDuplicateModal').classList.remove('active');
            } else {
                document.getElementById('familyDuplicateModal').classList.remove('active');
            }
        }

        // ===== Go to Login =====
        function goToLogin() {
            document.getElementById('successModal').classList.remove('active');

            // ===== ضع مسار صفحة تسجيل الدخول هنا =====
             window.location.href = 'user1.html';
            
            // alert('سيتم تحويلك إلى صفحة تسجيل الدخول\n(ضع المسار الصحيح في الدالة goToLogin)');

            // مثال:
            // window.location.href = '/pages/login.html';
        }

        // ===== Remove error class on input =====
        document.querySelectorAll('input, select').forEach(el => {
            el.addEventListener('input', function() {
                this.classList.remove('error');
                const errorDiv = this.closest('.form-group')?.querySelector('.error-message');
                if (errorDiv) errorDiv.classList.remove('show');
            });
            el.addEventListener('change', function() {
                this.classList.remove('error');
                const errorDiv = this.closest('.form-group')?.querySelector('.error-message');
                if (errorDiv) errorDiv.classList.remove('show');
            });
        });
    </script>

</body>
</html>