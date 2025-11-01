<?php
session_start();
if (!isset($_SESSION['id']) || $_SESSION['role'] !== 'faculty') {
    header("Location: /facoms/index.php");
    exit;
}

require_once __DIR__ . '/../../controllers/ScanController.php';
require_once __DIR__ . '/../../models/UserModel.php';

$qrController = new QRController();
$userModel = new UserModel();
$user = $userModel->getUserById($_SESSION['id']);

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['qr_value'])) {
    $result = $qrController->processQRScan($_POST['qr_value'], $_SESSION['id']);
    
    if ($result['status'] === 'success') {
        $messageType = 'success';
        $message = $result['message'];
    } else {
        $messageType = 'error';
        $message = $result['message'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR Code - Faculty Companion</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f7f9;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            background-color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .back-btn {
            background-color: #0056b3;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
        }
        .qr-container {
            background-color: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .qr-scanner {
            width: 100%;
            max-width: 500px;
            margin: 0 auto;
            text-align: center;
        }
        #qr-video {
            width: 100%;
            border: 2px solid #0056b3;
            border-radius: 8px;
        }
        .manual-input {
            margin-top: 20px;
            text-align: center;
        }
        .manual-input input {
            padding: 10px;
            width: 70%;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        .manual-input button {
            background-color: #0056b3;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            margin-left: 10px;
        }
        .message {
            padding: 15px;
            border-radius: 4px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Scan QR Code</h1>
            <a href="/facoms/app/views/faculty/dashboard.php" class="back-btn">Back to Dashboard</a>
        </div>
        
        <?php if (!empty($message)): ?>
            <div class="message <?php echo $messageType; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="qr-container">
            <div class="qr-scanner">
                <h2>Scan Classroom QR Code</h2>
                <p>Point your camera at the QR code in the classroom to start or end your class.</p>
                
                <video id="qr-video" autoplay></video>
                <div id="qr-result"></div>
                
                <form id="qr-form" method="POST" action="">
                    <input type="hidden" id="qr-value" name="qr_value">
                </form>
            </div>
            
            <div class="manual-input">
                <h3>Or Enter QR Code Manually</h3>
                <form method="POST" action="">
                    <input type="text" name="qr_value" placeholder="Enter QR code value">
                    <button type="submit">Submit</button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // QR Code Scanner using browser's camera
        const video = document.getElementById('qr-video');
        const qrResult = document.getElementById('qr-result');
        const qrForm = document.getElementById('qr-form');
        const qrValue = document.getElementById('qr-value');
        
        // Check if browser supports getUserMedia
        if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
            navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } })
                .then(function(stream) {
                    video.srcObject = stream;
                    video.play();
                    
                    // Here you would typically use a QR code scanning library like jsQR
                    // For this example, we'll just simulate a scan after 5 seconds
                    setTimeout(function() {
                        // In a real implementation, this would be the detected QR code value
                        const simulatedQrCode = "ROOM_1_<?php echo time(); ?>";
                        qrResult.innerHTML = "QR Code detected! Processing...";
                        qrValue.value = simulatedQrCode;
                        qrForm.submit();
                    }, 5000);
                })
                .catch(function(error) {
                    console.error("Camera error: ", error);
                    qrResult.innerHTML = "Camera access denied or not available. Please use manual input.";
                });
        } else {
            qrResult.innerHTML = "Your browser doesn't support camera access. Please use manual input.";
        }
    </script>
</body>
</html>