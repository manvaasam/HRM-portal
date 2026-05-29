<?php
require_once '../../../includes/db.php';
require_once '../../../includes/auth.php';
requireEmployee();

$training_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$employee_id = $_SESSION['emp_id'] ?? 0;

if (!$training_id) {
    die("Invalid Training ID.");
}

// Check if user has completed all non-certificate modules
$stmt = $pdo->prepare("SELECT COUNT(*) FROM training_modules WHERE training_id = ? AND module_type != 'certificate'");
$stmt->execute([$training_id]);
$required_modules = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM training_progress 
    WHERE training_id = ? AND employee_id = ? AND module_id IN (
        SELECT id FROM training_modules WHERE training_id = ? AND module_type != 'certificate'
    ) AND status = 'completed'
");
$stmt->execute([$training_id, $employee_id, $training_id]);
$completed_required = $stmt->fetchColumn();

if ($required_modules > 0 && $completed_required < $required_modules) {
    die("Certificate not available. You have not completed all required modules.");
}

// Mark overall training as completed if not already
$stmt = $pdo->prepare("UPDATE training_progress SET status = 'completed', completed_at = COALESCE(completed_at, CURRENT_TIMESTAMP) WHERE training_id = ? AND employee_id = ? AND (module_id IS NULL OR module_id = 0)");
$stmt->execute([$training_id, $employee_id]);

// Fetch training and employee data
$stmt = $pdo->prepare("
    SELECT t.title, tp.completed_at, e.first_name, e.last_name 
    FROM trainings t
    JOIN training_progress tp ON t.id = tp.training_id
    JOIN employees e ON tp.employee_id = e.id
    WHERE t.id = ? AND tp.employee_id = ? AND (tp.module_id IS NULL OR tp.module_id = 0)
");
$stmt->execute([$training_id, $employee_id]);
$data = $stmt->fetch();

if (!$data) {
    die("Certificate not available. You have not completed this training yet.");
}

$employeeName = sanitize($data['first_name'] . ' ' . $data['last_name']);
$courseName = sanitize($data['title']);
$dateCompleted = date('F j, Y', strtotime($data['completed_at']));

// Bug 5 Fix: Use 4-digit segments to support training_id and employee_id up to 9999
// Format: MNV-YY-TTTT-EEEE (YY=completion year, TTTT=training ID padded to 4, EEEE=employee ID padded to 4)
$cert_id = sprintf("MNV-%s%04d%04d", date('y', strtotime($data['completed_at'])), $training_id, $employee_id);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate of Completion - <?= $courseName ?></title>
    <!-- Ultra Premium Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&family=Poppins:wght@300;400;500;600&family=Allura&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --navy-dark: #050d1f;
            --navy-main: #0B1C3D;
            --navy-light: #162b54;
            --gold-light: #fdf0a6;
            --gold-mid: #D4AF37;
            --gold-dark: #b59226;
            --gold-gradient: linear-gradient(135deg, #FDE68A 0%, #D4AF37 50%, #B8860B 100%);
            --metallic-gold: conic-gradient(#D4AF37, #FDE68A, #B8860B, #FDE68A, #D4AF37);
            --ivory: #FAF8F2;
            --ivory-dark: #f0eee6;
            --text-dark: #0f172a;
            --text-grey: #475569;
        }

        body {
            margin: 0;
            padding: 0;
            background: #111827; /* Dark background for the browser viewer */
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            color: var(--text-dark);
            -webkit-font-smoothing: antialiased;
        }

        /* The Main Certificate Canvas */
        .certificate-wrapper {
            background: var(--ivory);
            width: 1122px; /* A4 Landscape 96dpi */
            height: 793px;
            position: relative;
            box-shadow: 0 40px 100px -20px rgba(0, 0, 0, 0.7);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            z-index: 1;
        }

        /* ---------------- BACKGROUND EFFECTS ---------------- */
        .bg-mesh {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: 
                radial-gradient(circle at 0% 0%, rgba(212, 175, 55, 0.04) 0%, transparent 40%),
                radial-gradient(circle at 100% 100%, rgba(11, 28, 61, 0.05) 0%, transparent 50%),
                radial-gradient(circle at 50% 50%, rgba(250, 248, 242, 1) 0%, rgba(240, 238, 230, 0.3) 100%);
            z-index: 2;
        }

        /* Faint Gold Light Streaks */
        .light-streak {
            position: absolute;
            width: 150%;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(212, 175, 55, 0.2), transparent);
            transform: rotate(-35deg);
            z-index: 3;
        }
        .streak-1 { top: 20%; left: -20%; }
        .streak-2 { bottom: 20%; right: -20%; }

        /* The Massive Glowing Spotlight Behind Name */
        .name-spotlight {
            position: absolute;
            top: 45%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 800px;
            height: 400px;
            background: radial-gradient(ellipse at center, rgba(212, 175, 55, 0.15) 0%, rgba(250, 248, 242, 0) 70%);
            z-index: 3;
            pointer-events: none;
        }

        /* Elegant Centered Watermark */
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 550px;
            opacity: 0.08;
            filter: grayscale(100%) contrast(150%);
            z-index: 4;
            pointer-events: none;
        }

        /* ---------------- BORDER & FRAME ---------------- */
        /* Layered Premium Frame */
        .frame-outer {
            position: absolute;
            top: 15px; left: 15px; right: 15px; bottom: 15px;
            border: 1px solid rgba(11, 28, 61, 0.1);
            z-index: 5;
            pointer-events: none;
        }
        .frame-inner {
            position: absolute;
            top: 25px; left: 25px; right: 25px; bottom: 25px;
            border: 2px solid rgba(212, 175, 55, 0.4);
            box-shadow: inset 0 0 40px rgba(212, 175, 55, 0.05);
            z-index: 5;
            pointer-events: none;
        }

        /* Modern Corner Accents (Gold & Navy) */
        .modern-corner {
            position: absolute;
            width: 80px;
            height: 80px;
            z-index: 6;
            pointer-events: none;
        }
        .corner-tl { top: 25px; left: 25px; border-top: 4px solid var(--navy-main); border-left: 4px solid var(--navy-main); }
        .corner-tr { top: 25px; right: 25px; border-top: 4px solid var(--navy-main); border-right: 4px solid var(--navy-main); }
        .corner-bl { bottom: 25px; left: 25px; border-bottom: 4px solid var(--navy-main); border-left: 4px solid var(--navy-main); }
        .corner-br { bottom: 25px; right: 25px; border-bottom: 4px solid var(--navy-main); border-right: 4px solid var(--navy-main); }
        
        /* Gold inner corner dots */
        .corner-dot { position: absolute; width: 6px; height: 6px; background: var(--gold-mid); border-radius: 50%; }
        .corner-tl .corner-dot { top: 6px; left: 6px; }
        .corner-tr .corner-dot { top: 6px; right: 6px; }
        .corner-bl .corner-dot { bottom: 6px; left: 6px; }
        .corner-br .corner-dot { bottom: 6px; right: 6px; }


        /* ---------------- MAIN CONTENT LAYER ---------------- */
        .content-layer {
            position: relative;
            z-index: 10;
            padding: 55px 90px;
            height: 100%;
            display: flex;
            flex-direction: column;
            box-sizing: border-box;
        }

        /* HEADER */
        .cert-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        .header-left {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .header-logo {
            width: 48px;
            height: auto;
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.1));
        }
        .header-brand {
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            font-weight: 600;
            color: var(--navy-main);
            letter-spacing: 3px;
            text-transform: uppercase;
            border-left: 1px solid rgba(11, 28, 61, 0.2);
            padding-left: 15px;
        }
        .cert-id-badge {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            border: 1px solid rgba(212, 175, 55, 0.4);
            padding: 8px 24px;
            border-radius: 50px; /* Pill shape */
            font-family: 'Inter', sans-serif;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 2px;
            color: var(--text-grey);
            box-shadow: 0 6px 15px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .cert-id-badge span { color: var(--navy-main); font-weight: 700; }
        .cert-id-badge i { color: var(--gold-mid); font-size: 12px; }

        /* BODY / TEXT */
        .cert-body {
            text-align: center;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        /* Cinematic Title */
        .main-title {
            font-family: 'Playfair Display', serif;
            font-size: 48px;
            font-weight: 800;
            color: var(--navy-main);
            letter-spacing: 6px;
            text-transform: uppercase;
            margin: 0 0 5px 0;
            line-height: 1.1;
            text-shadow: 2px 2px 4px rgba(11, 28, 61, 0.05);
        }
        
        /* Gold shine effect on title */
        .main-title span {
            background: var(--gold-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
        }

        .subtitle {
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            color: var(--gold-dark);
            letter-spacing: 6px;
            text-transform: uppercase;
            font-weight: 500;
            margin-top: 5px;
            margin-bottom: 25px;
        }

        /* Hero Employee Name */
        .employee-name {
            font-family: 'Cormorant Garamond', serif;
            font-size: 75px;
            font-weight: 700;
            font-style: italic;
            color: var(--navy-main);
            line-height: 1.1;
            margin: 0;
            position: relative;
            text-shadow: 0 0 20px rgba(212, 175, 55, 0.4), 2px 4px 8px rgba(11, 28, 61, 0.08);
            letter-spacing: 1px;
            border-bottom: 2px solid rgba(212, 175, 55, 0.5);
            padding-bottom: 5px;
            margin-bottom: 25px;
            display: inline-block;
        }

        .description {
            font-family: 'Cormorant Garamond', serif;
            font-size: 20px;
            font-style: italic;
            color: var(--text-secondary);
            max-width: 700px;
            margin: 0 auto 20px auto;
            line-height: 1.5;
        }

        /* Premium Course Pill/Ribbon */
        .course-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(250, 248, 242, 0.9));
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 2px solid rgba(212, 175, 55, 0.5);
            padding: 15px 50px;
            border-radius: 50px; /* Pill style */
            box-shadow: 0 15px 35px rgba(11, 28, 61, 0.06), inset 0 0 20px rgba(255, 255, 255, 0.8);
            display: inline-block;
            position: relative;
        }

        .course-name {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: var(--navy-main);
            margin: 0;
            letter-spacing: 1px;
        }

        /* FOOTER */
        .cert-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
            padding: 0 30px;
            position: relative;
        }

        .footer-block {
            width: 240px;
            text-align: center;
        }

        /* Digital Signature Style (Realistic Ink) */
        .signature-img {
            font-family: 'Allura', cursive;
            font-size: 40px;
            color: #0f2b5b; /* Realistic blue ink */
            margin-bottom: 4px;
            line-height: 0.7;
            transform: rotate(-4deg);
            display: inline-block;
            opacity: 0.9;
            text-shadow: 0 1px 1px rgba(0,0,0,0.1);
        }

        .date-display {
            font-family: 'Cormorant Garamond', serif;
            font-size: 22px;
            font-weight: 600;
            color: var(--navy-main);
            margin-bottom: 15px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .footer-line {
            width: 100%;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(11, 28, 61, 0.4), transparent);
            margin-bottom: 10px;
        }

        .footer-label {
            font-family: 'Poppins', sans-serif;
            font-size: 11px;
            color: var(--text-grey);
            letter-spacing: 2px;
            text-transform: uppercase;
            font-weight: 500;
        }
        .footer-role {
            font-family: 'Inter', sans-serif;
            font-size: 10px;
            color: var(--gold-dark);
            letter-spacing: 1px;
            margin-top: 3px;
        }

        /* MASSIVE EMBOSSED METALLIC GOLD SEAL */
        .seal-wrapper {
            position: relative;
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: var(--metallic-gold);
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 
                0 20px 40px rgba(0,0,0,0.2),
                inset 0 4px 8px rgba(255,255,255,0.9),
                inset 0 -6px 15px rgba(0,0,0,0.4);
            margin-bottom: 0; 
        }

        /* Layered rings for 3D depth */
        .seal-ring-1 {
            width: 124px; height: 124px;
            border-radius: 50%;
            border: 2px solid rgba(255,255,255,0.5);
            box-shadow: inset 0 0 12px rgba(0,0,0,0.3);
            display: flex; justify-content: center; align-items: center;
            background: var(--navy-main);
        }
        
        .seal-ring-2 {
            width: 110px; height: 110px;
            border-radius: 50%;
            border: 1px solid var(--gold-mid);
            background: linear-gradient(135deg, var(--navy-light) 0%, #030814 100%);
            display: flex; justify-content: center; align-items: center;
            box-shadow: inset 0 5px 15px rgba(0,0,0,0.6);
            flex-direction: column;
            text-align: center;
            position: relative;
        }

        /* Inner Seal Decorations */
        .seal-stars {
            color: var(--gold-mid);
            font-size: 10px;
            letter-spacing: 4px;
            margin-bottom: 6px;
        }
        .seal-text-top {
            font-family: 'Playfair Display', serif;
            font-size: 12px;
            font-weight: 700;
            color: var(--gold-light);
            letter-spacing: 2px;
            margin-bottom: 5px;
            text-shadow: 0 1px 2px rgba(0,0,0,0.8);
        }
        .seal-center-icon {
            font-size: 32px;
            background: var(--metallic-gold);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.5));
            margin-bottom: 5px;
        }
        .seal-text-bottom {
            font-family: 'Poppins', sans-serif;
            font-size: 8px;
            font-weight: 500;
            color: #fff;
            letter-spacing: 3px;
            opacity: 0.9;
        }

        /* Laurel Wreaths inside seal */
        .laurel {
            position: absolute;
            font-size: 14px;
            color: rgba(212, 175, 55, 0.5);
        }
        .laurel-left { left: 12px; top: 50%; transform: translateY(-50%); }
        .laurel-right { right: 12px; top: 50%; transform: translateY(-50%) scaleX(-1); }

        /* QR Code Verification Section */
        .qr-section {
            position: absolute;
            bottom: 40px;
            left: 55px;
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 10;
        }
        .qr-img {
            width: 55px;
            height: 55px;
            border: 1px solid var(--gold-mid);
            padding: 3px;
            background: #fff;
            border-radius: 4px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .qr-text {
            font-family: 'Inter', sans-serif;
            font-size: 8px;
            color: var(--text-grey);
            text-transform: uppercase;
            letter-spacing: 1px;
            line-height: 1.4;
        }
        .qr-text span {
            display: block;
            font-weight: 600;
            color: var(--navy-main);
        }

        /* Print Optimization */
        @media print {
            @page { size: A4 landscape; margin: 0; }
            body { background: none; display: block; }
            .certificate-wrapper { 
                width: 100%; 
                height: 100vh; 
                box-shadow: none; 
                -webkit-print-color-adjust: exact; 
                print-color-adjust: exact; 
            }
            .name-spotlight { display: none; } /* Gradients can be tricky in print, but CSS mesh usually works. Disabling large glow just in case it artifacts */
            .course-card { background: #fff !important; }
        }
    </style>
</head>
<body>

<div class="certificate-wrapper">
    <!-- Background Layers -->
    <div class="bg-mesh"></div>
    <div class="light-streak streak-1"></div>
    <div class="light-streak streak-2"></div>
    <div class="name-spotlight"></div>
    <img src="../../../assets/images/manvaasam-removebg-preview.png" class="watermark" alt="Watermark">

    <!-- Premium Frame -->
    <div class="frame-outer"></div>
    <div class="frame-inner"></div>

    <!-- Modern Geometric Corners -->
    <div class="modern-corner corner-tl"><div class="corner-dot"></div></div>
    <div class="modern-corner corner-tr"><div class="corner-dot"></div></div>
    <div class="modern-corner corner-bl"><div class="corner-dot"></div></div>
    <div class="modern-corner corner-br"><div class="corner-dot"></div></div>

    <!-- Main Content -->
    <div class="content-layer">
        
        <!-- Header Section -->
        <div class="cert-header">
            <div class="header-left">
                <img src="../../../assets/images/manvaasam-removebg-preview.png" class="header-logo" alt="Logo">
                <div class="header-brand">Manvaasam Solutions</div>
            </div>
            <div class="cert-id-badge">
                <i class="fas fa-shield-check"></i>
                CREDENTIAL ID: <span><?= $cert_id ?></span>
            </div>
        </div>

        <!-- Body Section -->
        <div class="cert-body">
            <h1 class="main-title"><span>Certificate</span> of Completion</h1>
            <div class="subtitle">This executive credential is proudly presented to</div>
            
            <div class="employee-name"><?= $employeeName ?></div>
            
            <div class="description">
                In recognition of exceptional performance, dedication, and the successful mastery of the comprehensive requirements for the specialized professional program:
            </div>
            
            <div class="course-card">
                <h2 class="course-name"><?= $courseName ?></h2>
            </div>
        </div>

        <!-- Footer Section -->
        <div class="cert-footer">
            <div class="footer-block">
                <div class="date-display">
                    <i class="far fa-calendar-alt" style="color: var(--gold-mid); margin-right: 8px; font-size: 16px;"></i>
                    <?= $dateCompleted ?>
                </div>
                <div class="footer-line"></div>
                <div class="footer-label">Date of Issuance</div>
            </div>

            <div class="seal-wrapper">
                <div class="seal-ring-1">
                    <div class="seal-ring-2">
                        <i class="fas fa-leaf laurel laurel-left"></i>
                        <i class="fas fa-leaf laurel laurel-right"></i>
                        <div class="seal-stars">★★★</div>
                        <div class="seal-text-top">OFFICIAL</div>
                        <i class="fas fa-crown seal-center-icon"></i>
                        <div class="seal-text-bottom">EXCELLENCE</div>
                    </div>
                </div>
            </div>

            <div class="footer-block">
                <div class="signature-img">Karthik</div>
                <div class="footer-line"></div>
                <div class="footer-label">Karthik</div>
                <div class="footer-role">Training Director</div>
            </div>
        </div>

        <!-- QR Verification Block -->
        <div class="qr-section">
            <?php 
                // Dynamically build absolute URL for QR verification
                $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
                $domainName = $_SERVER['HTTP_HOST'];
                $verifyUrl = $protocol . $domainName . BASE_URL . "/verify.php?id=" . $cert_id;
            ?>
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?= urlencode($verifyUrl) ?>&color=0B1C3D" class="qr-img" alt="QR Code">
            <div class="qr-text">
                Scan to verify<br>
                <span>Authenticity</span>
            </div>
        </div>

    </div>
</div>

<script>
    // Automatically trigger print dialog
    window.onload = function() {
        setTimeout(function() {
            window.print();
        }, 800);
    };
</script>

</body>
</html>
