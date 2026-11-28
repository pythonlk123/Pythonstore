<?php
// Enable CORS for frontend requests
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Set maximum execution time and upload limits in script if configurable
@ini_set('upload_max_filesize', '64M');
@ini_set('post_max_size', '64M');
@ini_set('max_execution_time', '300');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['video']) && $_FILES['video']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['video']['tmp_name'];
        $fileName = $_FILES['video']['name'];
        $fileSize = $_FILES['video']['size'];
        $fileType = $_FILES['video']['type'];
        
        // 50MB Max Video File Size limit (50 * 1024 * 1024 bytes)
        $maxBytes = 50 * 1024 * 1024;
        if ($fileSize > $maxBytes) {
            echo json_encode([
                'status' => 'error', 
                'message' => 'Video size exceeds 50MB limit. Current size: ' . round($fileSize / (1024 * 1024), 2) . 'MB'
            ]);
            exit;
        }

        // Validate file extension
        $allowedExtensions = ['mp4', 'webm', 'mov', 'ogg', 'mkv', 'avi'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        if (in_array($fileExtension, $allowedExtensions)) {
            // Validate MIME type
            $allowedMimeTypes = [
                'video/mp4', 
                'video/webm', 
                'video/quicktime', 
                'video/ogg', 
                'video/x-matroska', 
                'video/x-msvideo',
                'application/octet-stream'
            ];
            
            $detectedMimeType = '';
            if (function_exists('mime_content_type')) {
                $detectedMimeType = @mime_content_type($fileTmpPath);
            }
            
            // Define upload folder path for videos
            $uploadFileDir = './uploads/videos/';
            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }
            
            // Generate unique filename
            $newFileName = 'mug_video_' . uniqid('', true) . '.' . $fileExtension;
            $dest_path = $uploadFileDir . $newFileName;
            
            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
                $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
                $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
                $scriptDir = ($scriptDir === '/' || $scriptDir === '\\') ? '' : $scriptDir;
                $fileUrl = $protocol . $host . $scriptDir . '/uploads/videos/' . $newFileName;
                
                echo json_encode([
                    'status' => 'success',
                    'url' => 'uploads/videos/' . $newFileName,
                    'full_url' => $fileUrl,
                    'filename' => $fileName,
                    'size_mb' => round($fileSize / (1024 * 1024), 2)
                ]);
                exit;
            } else {
                echo json_encode([
                    'status' => 'error', 
                    'message' => 'Failed to save the video file on the server. Please check folder permissions.'
                ]);
                exit;
            }
        } else {
            echo json_encode([
                'status' => 'error', 
                'message' => 'Invalid video format. Allowed formats: ' . implode(', ', $allowedExtensions)
            ]);
            exit;
        }
    } else {
        $errorCode = isset($_FILES['video']) ? $_FILES['video']['error'] : 'no_file';
        $errorMsg = 'No video file uploaded';
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $errorMsg = 'Video file exceeds server upload size limit (upload_max_filesize). Maximum allowed is 50MB.';
                break;
            case UPLOAD_ERR_PARTIAL:
                $errorMsg = 'Video file was only partially uploaded.';
                break;
            case UPLOAD_ERR_NO_FILE:
                $errorMsg = 'No video file was sent.';
                break;
            default:
                $errorMsg = 'Video upload error code: ' . $errorCode;
                break;
        }
        echo json_encode(['status' => 'error', 'message' => $errorMsg]);
        exit;
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}
?>
