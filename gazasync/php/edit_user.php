<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit();
}
require_once 'db.php';
$redirectQuery = http_build_query($_GET);
header('Location: admin_edit_beneficiary.php' . ($redirectQuery !== '' ? '?' . $redirectQuery : ''));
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
    <title>Gaza Sync - تعديل البيانات</title>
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

        .form-header .logo-img {
            width: 150px;
            
            border-radius: 50%;
            margin: 0 auto 18px;
            box-shadow: 0 10px 40px rgba(30, 100, 200, 0.4);
            animation: pulse 2s ease-in-out infinite;
            object-fit: contain;
            background: rgba(255,255,255,0.05);
            padding: 8px;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); box-shadow: 0 10px 40px rgba(30, 100, 200, 0.4); }
            50% { transform: scale(1.05); box-shadow: 0 15px 50px rgba(30, 100, 200, 0.6); }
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

        /* ===== Search Section ===== */
        .search-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            padding: 35px;
            margin-bottom: 25px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            text-align: center;
        }

        .search-card h2 {
            color: #fff;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .search-card h2 .icon {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .search-card h2 .icon svg {
            width: 18px;
            height: 18px;
            fill: white;
        }

        .search-row {
            display: flex;
            gap: 12px;
            align-items: stretch;
        }

        .search-row select,
        .search-row input {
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

        .search-row select {
            min-width: 180px;
            cursor: pointer;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='rgba(255,255,255,0.4)'%3E%3Cpath d='M7 10l5 5 5-5z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: left 12px center;
            background-size: 24px;
            padding-left: 40px;
        }

        .search-row select option {
            background: #1a1a2e;
            color: #fff;
        }

        .search-row input {
            flex: 1;
        }

        .search-row input::placeholder {
            color: rgba(255, 255, 255, 0.25);
        }

        .search-row select:focus,
        .search-row input:focus {
            border-color: #1e88e5;
            background: rgba(30, 136, 229, 0.08);
            box-shadow: 0 0 20px rgba(30, 136, 229, 0.15);
        }

        .btn-search {
            padding: 14px 30px;
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
            border: none;
            border-radius: 14px;
            color: #fff;
            font-family: 'Cairo', sans-serif;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(30, 136, 229, 0.4);
        }

        .btn-search svg {
            width: 18px;
            height: 18px;
            fill: white;
        }

        .search-error {
            color: #ff6b6b;
            font-size: 13px;
            margin-top: 12px;
            display: none;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .search-error.show {
            display: flex;
        }

        .search-error svg {
            width: 16px;
            height: 16px;
            fill: #ff6b6b;
        }

        .search-success {
            color: #51cf66;
            font-size: 13px;
            margin-top: 12px;
            display: none;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .search-success.show {
            display: flex;
        }

        .search-success svg {
            width: 16px;
            height: 16px;
            fill: #51cf66;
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
            display: none;
            animation: slideDown 0.4s ease;
        }

        .main-card.visible {
            display: block;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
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
            border-bottom: 2px solid rgba(30, 136, 229, 0.3);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title .icon {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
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

        .form-group.full-width {
            grid-column: 1 / -1;
        }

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
            border-color: #1e88e5;
            background: rgba(30, 136, 229, 0.08);
            box-shadow: 0 0 20px rgba(30, 136, 229, 0.15);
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

        /* ===== Family Section ===== */
        .family-section {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            padding: 35px;
            margin-bottom: 25px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            display: none;
            animation: slideDown 0.4s ease;
        }

        .family-section.visible {
            display: block;
        }

        .family-count-group {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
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
            border-color: #1e88e5;
            background: rgba(30, 136, 229, 0.08);
        }

        .btn-generate {
            padding: 12px 24px;
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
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
            box-shadow: 0 8px 25px rgba(30, 136, 229, 0.4);
        }

        .btn-generate svg {
            width: 18px;
            height: 18px;
            fill: white;
        }

        /* Member Cards */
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
            border-color: rgba(30, 136, 229, 0.3);
            background: rgba(255, 255, 255, 0.06);
        }

        .member-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .member-card-header .member-number {
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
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
            background: rgba(30, 136, 229, 0.15);
            color: #1e88e5;
            border: 1px solid rgba(30, 136, 229, 0.3);
        }

        .btn-edit:hover {
            background: rgba(30, 136, 229, 0.25);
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

        /* ===== Buttons ===== */
        .buttons-row {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 30px;
        }

        .btn-save {
            padding: 16px 60px;
            background: linear-gradient(135deg, #51cf66, #2ecc71);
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
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-save::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-save:hover::before {
            left: 100%;
        }

        .btn-save:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 40px rgba(81, 207, 102, 0.5);
        }

        .btn-save svg {
            width: 22px;
            height: 22px;
            fill: white;
        }

        .btn-cancel {
            padding: 16px 40px;
            background: rgba(255, 107, 107, 0.15);
            border: 2px solid rgba(255, 107, 107, 0.3);
            border-radius: 16px;
            color: #ff6b6b;
            font-family: 'Cairo', sans-serif;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-cancel:hover {
            transform: translateY(-3px);
            background: rgba(255, 107, 107, 0.25);
            box-shadow: 0 10px 30px rgba(255, 107, 107, 0.3);
        }

        .btn-cancel svg {
            width: 20px;
            height: 20px;
            fill: #ff6b6b;
        }

        /* ===== Password ===== */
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
            background: linear-gradient(135deg, #1e88e5, #00bcd4);
            color: #fff;
        }

        .modal-btn.primary:hover {
            box-shadow: 0 8px 25px rgba(30, 136, 229, 0.4);
        }

        .modal-btn.success-btn {
            background: linear-gradient(135deg, #51cf66, #2ecc71);
            color: #fff;
        }

        .modal-btn.success-btn:hover {
            box-shadow: 0 8px 25px rgba(81, 207, 102, 0.4);
        }

        /* ===== Responsive ===== */
        @media (max-width: 768px) {
            .main-card, .family-section, .search-card {
                padding: 25px 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .member-card-grid {
                grid-template-columns: 1fr;
            }

            .search-row {
                flex-direction: column;
            }

            .search-row select {
                min-width: auto;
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

            .buttons-row {
                flex-direction: column;
                align-items: center;
            }

            .btn-save, .btn-cancel {
                width: 100%;
                justify-content: center;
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
            background: rgba(30, 136, 229, 0.3);
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(30, 136, 229, 0.5);
        }

        /* Remove number arrows */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type="number"] {
            -moz-appearance ال: textfield;
        }

        /* ===== Loading Spinner ===== */
        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .user-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(81, 207, 102, 0.15);
            border: 1px solid rgba(81, 207, 102, 0.3);
            border-radius: 12px;
            padding: 8px 16px;
            color: #51cf66;
            font-size: 13px;
            font-weight: 600;
            margin-top: 12px;
        }

        .user-badge svg {
            width: 16px;
            height: 16px;
            fill: #51cf66;
        }
    
.logo-icon img{width:100%!important;height:100%!important;object-fit:contain!important;display:block!important;border-radius:50%}
.logo-box img,.logo-container img,.logo-img,.header-logo img,.navbar-brand .logo-img{object-fit:contain!important}
</style>
</head>
<body>

    <div class="container">
        <!-- Header -->
        <div class="form-header">
            <img src="../assets/logo.jpg" alt="Gaza Sync Logo" class="logo-img">
            <h1>تعديل البيانات الشخصية</h1>
            <p>ابحث عن بياناتك وعدّلها حسب الحاجة</p>
        </div>

        <!-- Search Section -->
        <div class="search-card" id="searchCard">
            <h2>
                <span class="icon">
                    <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                </span>
                البحث عن السجل
            </h2>
            <div class="search-row">
                <select id="searchType">
                    <option value="username">اسم المستخدم</option>
                    <option value="nationalId">رقم الهوية</option>
                </select>
                <input type="text" id="searchInput" placeholder="أدخل اسم المستخدم أو رقم الهوية للبحث..." autocomplete="off">
                <button type="button" class="btn-search" onclick="searchUser()">
                    <svg viewBox="0 0 24 24"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>
                    بحث
                </button>
            </div>
            <div class="search-error" id="searchError">
                <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                <span id="searchErrorText"></span>
            </div>
            <div class="search-success" id="searchSuccess">
                <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                <span>تم العثور على السجل! يمكنك الآن تعديل البيانات</span>
            </div>
        </div>

        <!-- Main Form Card (hidden until search) -->
        <div class="main-card" id="mainCard">
            <div class="section-title">
                <div class="icon">
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z"/></svg>
                </div>
                البيانات الشخصية
                <span class="user-badge" id="userBadge" style="margin-right: auto;">
                    <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z"/></svg>
                    <span id="badgeUsername"></span>
                </span>
            </div>

            <form id="editForm" novalidate>
                <div class="form-grid">

                    <!-- اسم المستخدم -->
                    <div class="form-group">
                        <label><span class="required">*</span> اسم المستخدم</label>
                        <input type="text" id="editUsername" placeholder="أدخل اسم المستخدم" maxlength="30" autocomplete="off" dir="ltr" style="text-align: left;">
                        <div class="error-message" id="editUsernameError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- رقم الهوية -->
                    <div class="form-group">
                        <label><span class="required">*</span> رقم الهوية</label>
                        <input type="text" id="editNationalId" placeholder="أدخل رقم الهوية" maxlength="20" autocomplete="off">
                        <div class="error-message" id="editNationalIdError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- الجنسية -->
                    <div class="form-group">
                        <label><span class="required">*</span> الجنسية</label>
                        <select id="editNationality">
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
                        <div class="error-message" id="editNationalityError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- تاريخ الميلاد -->
                    <div class="form-group">
                        <label><span class="required">*</span> تاريخ الميلاد</label>
                        <input type="date" id="editBirthDate">
                        <div class="error-message" id="editBirthDateError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- الجنس -->
                    <div class="form-group">
                        <label><span class="required">*</span> الجنس</label>
                        <select id="editGender">
                            <option value="">اختر الجنس</option>
                            <option value="ذكر">ذكر</option>
                            <option value="أنثى">أنثى</option>
                        </select>
                        <div class="error-message" id="editGenderError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- الحالة الاجتماعية -->
                    <div class="form-group">
                        <label><span class="required">*</span> الحالة الاجتماعية</label>
                        <select id="editMaritalStatus">
                            <option value="">اختر الحالة</option>
                            <option value="أعزب">أعزب</option>
                            <option value="متزوج">متزوج</option>
                            <option value="مطلق">مطلق</option>
                            <option value="أرمل">أرمل</option>
                        </select>
                        <div class="error-message" id="editMaritalStatusError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- مكان النزوح -->
                    <div class="form-group">
                        <label><span class="required">*</span> مكان النزوح</label>
                        <input type="text" id="editDisplacementLocation" placeholder="أدخل مكان النزوح">
                        <div class="error-message" id="editDisplacementLocationError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- المكان السكن السابق -->
                    <div class="form-group">
                        <label><span class="required">*</span> المكان السكن السابق</label>
                        <input type="text" id="editPreviousResidence" placeholder="أدخل السكن السابق">
                        <div class="error-message" id="editPreviousResidenceError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- رقم الهاتف -->
                    <div class="form-group">
                        <label><span class="required">*</span> رقم الهاتف</label>
                        <input type="tel" id="editPhone" placeholder="أدخل رقم الهاتف" maxlength="15">
                        <div class="error-message" id="editPhoneError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- البريد الإلكتروني -->
                    <div class="form-group">
                        <label><span class="required">*</span> البريد الإلكتروني</label>
                        <input type="email" id="editEmail" placeholder="example@email.com" dir="ltr" style="text-align: left;">
                        <div class="error-message" id="editEmailError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                    <!-- كلمة المرور -->
                    <div class="form-group">
                        <label><span class="required">*</span> كلمة المرور (4 أرقام)</label>
                        <div class="password-wrapper">
                            <input type="password" id="editPassword" placeholder="••••" maxlength="4" dir="ltr" inputmode="numeric">
                            <button type="button" class="password-toggle" onclick="togglePassword()">
                                <svg id="eyeIcon" viewBox="0 0 24 24"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                            </button>
                        </div>
                        <div class="password-hint">يجب أن تكون كلمة المرور 4 أرقام فقط</div>
                        <div class="error-message" id="editPasswordError">
                            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                            <span></span>
                        </div>
                    </div>

                </div>
            </form>
        </div>

        <!-- Family Members Section -->
        <div class="family-section" id="familySection">
            <div class="section-title">
                <div class="icon">
                    <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
                </div>
                بيانات أفراد الأسرة
            </div>

            <div class="family-count-group">
                <label>عدد أفراد الأسرة:</label>
                <input type="number" id="editFamilyCount" min="0" max="20" value="0">
                <button type="button" class="btn-generate" onclick="generateEditMemberCards()">
                    <svg viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
                    تحديث الحقول
                </button>
            </div>

            <div class="members-container" id="editMembersContainer">
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="buttons-row" id="buttonsRow" style="display: none;">
            <button type="button" class="btn-save" onclick="saveChanges()">
                <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                حفظ التعديلات
            </button>
            <button type="button" class="btn-cancel" onclick="cancelEdit()">
                <svg viewBox="0 0 24 24"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
                إلغاء
            </button>
        </div>
    </div>

    <!-- ===== Success Modal ===== -->
    <div class="modal-overlay" id="successModal">
        <div class="modal-box">
            <div class="modal-icon success">
                <svg viewBox="0 0 24 24" fill="#51cf66"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
            </div>
            <h3>🎉 تم بنجاح</h3>
            <p>تم تحديث البيانات بنجاح!</p>
            <div class="modal-buttons">
                <button class="modal-btn success-btn" onclick="goToHome()">
                    موافق
                </button>
            </div>
        </div>
    </div>


    <script>
        // ===== Database =====
        let registeredUsers = JSON.parse(localStorage.getItem('registeredUsers') || '[]');
        let currentUserIndex = -1;
        let currentOriginalId = '';

        // ===== Password Toggle =====
        function togglePassword() {
            const pwd = document.getElementById('editPassword');
            const icon = document.getElementById('eyeIcon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.innerHTML = '<path d="M12 7c2.76 0 5 2.24 5 5 0 .65-.13 1.26-.36 1.83l2.92 2.92c1.51-1.26 2.7-2.89 3.43-4.75-1.73-4.39-6-7.5-11-7.5-1.4 0-2.74.25-3.98.7l2.16 2.16C10.74 7.13 11.35 7 12 7zM2 4.27l2.28 2.28.46.46C3.08 8.3 1.78 10.02 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM7.53 9.8l1.55 1.55c-.05.21-.08.43-.08.65 0 1.66 1.34 3 3 3 .22 0 .44-.03.65-.08l1.55 1.55c-.67.33-1.41.53-2.2.53-2.76 0-5-2.24-5-5 0-.79.2-1.53.53-2.2zm4.31-.78l3.15 3.15.02-.16c0-1.66-1.34-3-3-3l-.17.01z"/>';
            } else {
                pwd.type = 'password';
                icon.innerHTML = '<path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/>';
            }
        }

        // ===== Password & National ID: Only numbers =====
        document.getElementById('editPassword').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
        document.getElementById('editNationalId').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        // ===== Search User =====
        function searchUser() {
            const searchType = document.getElementById('searchType').value;
            const searchValue = document.getElementById('searchInput').value.trim();
            const errorEl = document.getElementById('searchError');
            const successEl = document.getElementById('searchSuccess');

            errorEl.classList.remove('show');
            successEl.classList.remove('show');

            if (!searchValue) {
                document.getElementById('searchErrorText').textContent = 'يرجى إدخال قيمة للبحث';
                errorEl.classList.add('show');
                return;
            }

            let foundIndex = -1;

            if (searchType === 'username') {
                foundIndex = registeredUsers.findIndex(u => u.username && u.username.toLowerCase() === searchValue.toLowerCase());
            } else {
                foundIndex = registeredUsers.findIndex(u => u.nationalId === searchValue);
            }

            if (foundIndex === -1) {
                document.getElementById('searchErrorText').textContent = 'لم يتم العثور على سجل بهذا البيانات';
                errorEl.classList.add('show');
                return;
            }

            successEl.classList.add('show');
            loadUserData(foundIndex);
        }

        // ===== Load User Data =====
        function loadUserData(index) {
            currentUserIndex = index;
            const user = registeredUsers[index];
            currentOriginalId = user.nationalId;

            // Fill personal data
            document.getElementById('editUsername').value = user.username || '';
            document.getElementById('editNationalId').value = user.nationalId || '';
            document.getElementById('editNationality').value = user.nationality || '';
            document.getElementById('editBirthDate').value = user.birthDate || '';
            document.getElementById('editGender').value = user.gender || '';
            document.getElementById('editMaritalStatus').value = user.maritalStatus || '';
            document.getElementById('editDisplacementLocation').value = user.displacementLocation || '';
            document.getElementById('editPreviousResidence').value = user.previousResidence || '';
            document.getElementById('editPhone').value = user.phone || '';
            document.getElementById('editEmail').value = user.email || '';
            document.getElementById('editPassword').value = user.password || '';

            // Update badge
            document.getElementById('badgeUsername').textContent = user.username;

            // Show form sections
            document.getElementById('mainCard').classList.add('visible');
            document.getElementById('familySection').classList.add('visible');
            document.getElementById('buttonsRow').style.display = 'flex';

            // Load family members
            const familyMembers = user.familyMembers || [];
            document.getElementById('editFamilyCount').value = familyMembers.length;
            generateEditMemberCards();

            // Pre-fill member data
            familyMembers.forEach((member, i) => {
                const idField = document.getElementById(`edit-member-id-${i}`);
                const birthField = document.getElementById(`edit-member-birth-${i}`);
                const genderField = document.getElementById(`edit-member-gender-${i}`);
                if (idField) idField.value = member.id || '';
                if (birthField) birthField.value = member.birthDate || '';
                if (genderField) genderField.value = member.gender || '';
            });

            // Scroll to form
            document.getElementById('mainCard').scrollIntoView({ behavior: 'smooth', block: 'start' });

            // Enable member fields for editing
            enableMemberEditing();
        }

        // ===== Generate Member Cards (Edit Mode) =====
        function generateEditMemberCards() {
            const count = parseInt(document.getElementById('editFamilyCount').value) || 0;
            const container = document.getElementById('editMembersContainer');
            container.innerHTML = '';

            if (count <= 0) {
                container.innerHTML = '<p style="color: rgba(255,255,255,0.3); text-align: center; padding: 20px;">لم يتم إضافة أي فرد من الأسرة</p>';
                return;
            }

            for (let i = 0; i < count; i++) {
                const card = document.createElement('div');
                card.className = 'member-card';
                card.id = `edit-member-card-${i}`;
                card.innerHTML = `
                    <div class="member-card-header">
                        <span class="member-number">فرد ${i + 1}</span>
                        <div class="member-card-actions">
                            <button type="button" class="btn-edit" onclick="editMember(${i})" id="edit-member-btn-${i}">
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
                            <input type="text" id="edit-member-id-${i}" placeholder="رقم الهوية" maxlength="20" disabled>
                        </div>
                        <div class="form-group">
                            <label>تاريخ الميلاد</label>
                            <input type="date" id="edit-member-birth-${i}" disabled>
                        </div>
                        <div class="form-group">
                            <label>الجنس</label>
                            <select id="edit-member-gender-${i}" disabled>
                                <option value="">اختر الجنس</option>
                                <option value="ذكر">ذكر</option>
                                <option value="أنثى">أنثى</option>
                            </select>
                        </div>
                    </div>
                `;
                container.appendChild(card);

                // Only numbers for member ID
                document.getElementById(`edit-member-id-${i}`).addEventListener('input', function() {
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }
        }

        // ===== Edit Member Toggle =====
        function editMember(index) {
            const fields = [
                document.getElementById(`edit-member-id-${index}`),
                document.getElementById(`edit-member-birth-${index}`),
                document.getElementById(`edit-member-gender-${index}`)
            ];

            const btn = document.getElementById(`edit-member-btn-${index}`);
            const isEditing = !fields[0].disabled;

            if (isEditing) {
                // Save mode - disable fields
                fields.forEach(f => f.disabled = true);
                btn.innerHTML = `
                    <svg viewBox="0 0 24 24"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.39-.39-1.02-.39-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/></svg>
                    تعديل
                `;
            } else {
                // Edit mode - enable fields
                fields.forEach(f => f.disabled = false);
                btn.innerHTML = `
                    <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                    حفظ
                `;
            }
        }

        // ===== Enable all member fields for initial editing =====
        function enableMemberEditing() {
            const count = parseInt(document.getElementById('editFamilyCount').value) || 0;
            for (let i = 0; i < count; i++) {
                const fields = [
                    document.getElementById(`edit-member-id-${i}`),
                    document.getElementById(`edit-member-birth-${i}`),
                    document.getElementById(`edit-member-gender-${i}`)
                ];
                fields.forEach(f => {
                    if (f) f.disabled = false;
                });
                const btn = document.getElementById(`edit-member-btn-${i}`);
                if (btn) {
                    btn.innerHTML = `
                        <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
                        حفظ
                    `;
                }
            }
        }

        // ===== Delete Member =====
        function deleteMember(index) {
            const card = document.getElementById(`edit-member-card-${index}`);
            if (card) {
                card.style.animation = 'fadeIn 0.3s ease reverse';
                setTimeout(() => {
                    card.remove();
                    reindexMembers();
                }, 300);
            }
        }

        function reindexMembers() {
            const container = document.getElementById('editMembersContainer');
            const cards = container.querySelectorAll('.member-card');
            cards.forEach((card, i) => {
                card.querySelector('.member-number').textContent = `فرد ${i + 1}`;
                card.id = `edit-member-card-${i}`;
                const editBtn = card.querySelector('.btn-edit');
                const deleteBtn = card.querySelector('.btn-delete');
                editBtn.id = `edit-member-btn-${i}`;
                editBtn.setAttribute('onclick', `editMember(${i})`);
                deleteBtn.setAttribute('onclick', `deleteMember(${i})`);

                const idInput = card.querySelector('input[type="text"]');
                const birthInput = card.querySelector('input[type="date"]');
                const genderSelect = card.querySelector('select');
                if (idInput) idInput.id = `edit-member-id-${i}`;
                if (birthInput) birthInput.id = `edit-member-birth-${i}`;
                if (genderSelect) genderSelect.id = `edit-member-gender-${i}`;
            });
            document.getElementById('editFamilyCount').value = cards.length;
        }

        // ===== Validate Edit Form =====
        function validateEditForm() {
            let isValid = true;
            const fields = [
                { id: 'editUsername', errorId: 'editUsernameError', msg: 'يرجى إدخال اسم المستخدم', validate: (v) => v.length >= 3 && /^[a-zA-Z0-9_\u0600-\u06FF]+$/.test(v) },
                { id: 'editNationalId', errorId: 'editNationalIdError', msg: 'يرجى إدخال رقم الهوية', validate: (v) => v.length > 0 },
                { id: 'editNationality', errorId: 'editNationalityError', msg: 'يرجى اختيار الجنسية', validate: (v) => v.length > 0 },
                { id: 'editBirthDate', errorId: 'editBirthDateError', msg: 'يرجى إدخال تاريخ الميلاد', validate: (v) => v.length > 0 },
                { id: 'editGender', errorId: 'editGenderError', msg: 'يرجى اختيار الجنس', validate: (v) => v.length > 0 },
                { id: 'editMaritalStatus', errorId: 'editMaritalStatusError', msg: 'يرجى اختيار الحالة الاجتماعية', validate: (v) => v.length > 0 },
                { id: 'editDisplacementLocation', errorId: 'editDisplacementLocationError', msg: 'يرجى إدخال مكان النزوح', validate: (v) => v.length > 0 },
                { id: 'editPreviousResidence', errorId: 'editPreviousResidenceError', msg: 'يرجى إدخال السكن السابق', validate: (v) => v.length > 0 },
                { id: 'editPhone', errorId: 'editPhoneError', msg: 'يرجى إدخال رقم هاتف صحيح', validate: (v) => /^[0-9+]{8,15}$/.test(v) },
                { id: 'editEmail', errorId: 'editEmailError', msg: 'يرجى إدخال بريد إلكتروني صحيح', validate: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) },
                { id: 'editPassword', errorId: 'editPasswordError', msg: 'كلمة المرور يجب أن تكون 4 أرقام', validate: (v) => /^\d{4}$/.test(v) }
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

        // ===== Save Changes =====
        function saveChanges() {
            if (currentUserIndex === -1) return;
            if (!validateEditForm()) return;

            const newNationalId = document.getElementById('editNationalId').value.trim();
            const newUsername = document.getElementById('editUsername').value.trim();

            // Check if username changed and conflicts with another user
            const originalUser = registeredUsers[currentUserIndex];
            if (newUsername.toLowerCase() !== originalUser.username.toLowerCase()) {
                const existingUsername = registeredUsers.find((u, idx) => 
                    idx !== currentUserIndex && u.username && u.username.toLowerCase() === newUsername.toLowerCase()
                );
                if (existingUsername) {
                    alert('اسم المستخدم هذا مسجل بالفعل لمستخدم آخر!');
                    document.getElementById('editUsername').classList.add('error');
                    document.getElementById('editUsernameError').querySelector('span').textContent = 'اسم المستخدم مسجل بالفعل';
                    document.getElementById('editUsernameError').classList.add('show');
                    return;
                }
            }

            // Check if national ID changed and conflicts with another user
            if (newNationalId !== originalUser.nationalId) {
                const existingId = registeredUsers.find((u, idx) => 
                    idx !== currentUserIndex && u.nationalId === newNationalId
                );
                if (existingId) {
                    alert('رقم الهوية هذا مسجل بالفعل لمستخدم آخر!');
                    document.getElementById('editNationalId').classList.add('error');
                    document.getElementById('editNationalIdError').querySelector('span').textContent = 'رقم الهوية مسجل بالفعل';
                    document.getElementById('editNationalIdError').classList.add('show');
                    return;
                }
            }

            // Collect family members
            const familyCount = parseInt(document.getElementById('editFamilyCount').value) || 0;
            const familyMembers = [];

            for (let i = 0; i < familyCount; i++) {
                const memberId = document.getElementById(`edit-member-id-${i}`)?.value.trim();
                const memberBirth = document.getElementById(`edit-member-birth-${i}`)?.value;
                const memberGender = document.getElementById(`edit-member-gender-${i}`)?.value;

                if (memberId) {
                    familyMembers.push({
                        id: memberId,
                        birthDate: memberBirth,
                        gender: memberGender
                    });
                }
            }

            // Update user data
            registeredUsers[currentUserIndex] = {
                ...registeredUsers[currentUserIndex],
                username: newUsername,
                nationalId: newNationalId,
                nationality: document.getElementById('editNationality').value,
                birthDate: document.getElementById('editBirthDate').value,
                gender: document.getElementById('editGender').value,
                maritalStatus: document.getElementById('editMaritalStatus').value,
                displacementLocation: document.getElementById('editDisplacementLocation').value.trim(),
                previousResidence: document.getElementById('editPreviousResidence').value.trim(),
                phone: document.getElementById('editPhone').value.trim(),
                email: document.getElementById('editEmail').value.trim(),
                password: document.getElementById('editPassword').value,
                familyMembers: familyMembers,
                updatedAt: new Date().toISOString()
            };

            localStorage.setItem('registeredUsers', JSON.stringify(registeredUsers));

            // Show success
            document.getElementById('successModal').classList.add('active');
        }

        // ===== Cancel Edit =====
        function cancelEdit() {
            if (confirm('هل أنت متأكد من إلغاء التعديلات؟')) {
                // Hide all sections
                document.getElementById('mainCard').classList.remove('visible');
                document.getElementById('familySection').classList.remove('visible');
                document.getElementById('buttonsRow').style.display = 'none';
                document.getElementById('searchSuccess').classList.remove('show');
                document.getElementById('searchError').classList.remove('show');
                document.getElementById('searchInput').value = '';
                currentUserIndex = -1;

                // Clear form
                document.querySelectorAll('#mainCard input, #mainCard select').forEach(el => {
                    el.value = '';
                    el.classList.remove('error', 'success');
                });
                document.querySelectorAll('.error-message').forEach(el => el.classList.remove('show'));
            }
        }

        // ===== Go to Home =====
        function goToHome() {
            document.getElementById('successModal').classList.remove('active');
            // Hide edit sections
            document.getElementById('mainCard').classList.remove('visible');
            document.getElementById('familySection').classList.remove('visible');
            document.getElementById('buttonsRow').style.display = 'none';
            document.getElementById('searchSuccess').classList.remove('show');
            document.getElementById('searchInput').value = '';
            currentUserIndex = -1;

            // Clear form
            document.querySelectorAll('#mainCard input, #mainCard select').forEach(el => {
                el.value = '';
                el.classList.remove('error', 'success');
            });
            document.querySelectorAll('.error-message').forEach(el => el.classList.remove('show'));
        }

        // ===== Clear errors on input =====
        document.querySelectorAll('#editForm input, #editForm select').forEach(el => {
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

        // ===== Enter key to search =====
        document.getElementById('searchInput').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                searchUser();
            }
        });
    </script>

</body>
</html>

