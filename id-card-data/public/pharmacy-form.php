<?php
include '../db-conn.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ==============================
// TOKEN VALIDATION
// ==============================
$token = $_GET['token'] ?? '';

$stmt = $conn->prepare("
    SELECT ufl.user_id
    FROM user_form_links ufl
    JOIN users u ON u.id = ufl.user_id
    WHERE ufl.token = ?
      AND ufl.is_active = 1
      AND u.status = 'Enable'
");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("<h3 style='color:red;text-align:center'>Invalid or expired link</h3>");
}

$linkData = $result->fetch_assoc();
$user_id = $linkData['user_id'];

// ==============================
// IMAGE UPLOAD FUNCTION (same as school)
// ==============================
function uploadFile($file, $folder, $baseName)
{
    if (!isset($file) || $file['error'] !== 0)
        return null;

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png'];
    if (!in_array($ext, $allowedExt))
        return null;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, ['image/jpeg', 'image/png']))
        return null;

    $uploadBase = realpath(__DIR__ . '/../uploads');
    if (!$uploadBase)
        die('Uploads folder missing');

    $targetDir = $uploadBase . '/' . $folder;
    if (!is_dir($targetDir))
        mkdir($targetDir, 0777, true);

    $safeName = strtolower(preg_replace('/[^a-z0-9]/i', '_', $baseName));
    $filename = $safeName . '.' . $ext;
    $fullPath = $targetDir . '/' . $filename;

    $i = 1;
    while (file_exists($fullPath)) {
        $filename = $safeName . '_' . $i . '.' . $ext;
        $fullPath = $targetDir . '/' . $filename;
        $i++;
    }

    if (!move_uploaded_file($file['tmp_name'], $fullPath))
        return null;

    list($w, $h) = getimagesize($fullPath);
    if (!$w || !$h)
        return null;

    $src = ($ext == 'png') ? imagecreatefrompng($fullPath) : imagecreatefromjpeg($fullPath);
    $dst = imagecreatetruecolor(256, 300);

    if ($ext == 'png') {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, 256, 300, $transparent);
    }

    imagecopyresampled($dst, $src, 0, 0, 0, 0, 256, 300, $w, $h);

    if ($ext == 'png')
        imagepng($dst, $fullPath);
    else
        imagejpeg($dst, $fullPath, 95);

    imagedestroy($src);
    imagedestroy($dst);

    return $folder . '/' . $filename;
}

// ==============================
// FORM SUBMIT
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $enroll = $_POST['enrollment'];

    // ==============================
    // DUPLICATE ENROLLMENT CHECK
    // ==============================
    $stmtCheck = $conn->prepare("SELECT id FROM pharmacy_students WHERE enrollment_no = ? LIMIT 1");
    $stmtCheck->bind_param("s", $enroll);
    $stmtCheck->execute();
    $resultCheck = $stmtCheck->get_result();
    if ($resultCheck->num_rows > 0) {
        header("Location: pharmacy-form.php?token=$token&error=duplicate_enroll");
        exit;
    }

    $name = $_POST['name'];
    $dob = $_POST['dob'];
    $baseName = strtolower(preg_replace('/[^a-z0-9]/i', '_', trim($name))) . '_' . date('d-m-Y', strtotime($dob));

    $photo = uploadFile($_FILES['photo'], 'pharmacy_photos', $baseName);
    if (!$photo) {
        header("Location: pharmacy-form.php?token=$token&error=photo_failed");
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO pharmacy_students
        (user_id, course_type, enrollment_no, name, address,
         student_mobile, parents_mobile, birth_date, blood_group,
         gender, duration, photo)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
    ");

    $stmt->bind_param(
        "isssssssssss",
        $user_id,
        $_POST['course'],
        $enroll,
        $name,
        $_POST['address'],
        $_POST['student_mobile'],
        $_POST['parents_mobile'],
        $dob,
        $_POST['blood'],
        $_POST['gender'],
        $_POST['duration'],
        $photo
    );

    $stmt->execute();
    header("Location: pharmacy-form.php?token=$token&success=1");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pharmacy Student ID Form | Submit B. Pharm & D. Pharm Details</title>

    <link rel="shortcut icon" href="https://idcard99.com/assets/logo/99.ico" type="image/x-icon">
    <meta name="description"
        content="Submit your Pharmacy Student ID form for B. Pharm or D. Pharm courses. Upload photo, enter enrollment details, and get your student ID processed easily.">
    <meta name="robots" content="index, follow">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>

    <style>
        body {
            background: #f8f9fa;
        }

        label {
            font-weight: 600;
        }
    </style>
</head>

<body>
    <div class="container my-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <?php
                $userStmt = $conn->prepare("SELECT name, mobile FROM users WHERE id = ? LIMIT 1");
                $userStmt->bind_param("i", $user_id);
                $userStmt->execute();
                $userRes = $userStmt->get_result();
                $row = $userRes->fetch_assoc();
                $contactName = $row['name'];
                $contactMobile = $row['mobile'];
                ?>
                <h1 class="fw-bold mb-3 text-center">Pharmacy Student ID Form</h1>
                <form method="POST" enctype="multipart/form-data">
                    <div class="row g-3">

                        <div class="col-md-6">
                            <label>Course Type</label>
                            <select name="course" class="form-select" required>
                                <option value="">Select</option>
                                <option>B. Pharm</option>
                                <option>D. Pharm</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label>Enrollment Number</label>
                            <input type="text" name="enrollment" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label>Name</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label>Address</label>
                            <input type="text" name="address" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label>Student Mobile No.</label>
                            <input type="text" name="student_mobile" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label>Parents Mobile No.</label>
                            <input type="text" name="parents_mobile" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label>Birth Date</label>
                            <input type="date" name="dob" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label>Blood Group</label>
                            <input type="text" name="blood" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label>Gender</label>
                            <select name="gender" class="form-select" required>
                                <option value="">Select</option>
                                <option>Male</option>
                                <option>Female</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label>Duration</label>
                            <select name="duration" class="form-select" required>
                                <option value="">Select</option>
                                <option>2025 - 2029</option>
                            </select>
                        </div>

                        <div class="col-md-6 text-center">
                            <label>Photo (Crop & Adjust)</label>
                            <input type="file" id="photoInput" name="photo" class="form-control" accept="image/*"
                                required>
                            <div style="width:256px;height:300px;overflow:hidden;margin-top:10px;margin:auto;">
                                <img src="https://idcard99.com/assets/images/demo-crop.png" id="photoPreview"
                                    style="width:100%;height:100%;object-fit:cover;border:2px dashed #adb5bd;background:#f8f9fa;">
                            </div>
                            <button type="button" id="photoCropOk" class="btn btn-success btn-sm mt-2"
                                style="display:none;">OK</button>
                        </div>

                        <div class="col-12 text-center mt-4">
                            <button class="btn btn-primary px-5">Submit</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if (isset($_GET['error']) && $_GET['error'] === 'duplicate_enroll') { ?>
        <div class="modal fade show" id="errorModal" style="display:block;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">Duplicate Enrollment</h5>
                    </div>
                    <div class="modal-body text-center">
                        Enrollment Number Already Exists<br>
                        Contact <?= htmlspecialchars($contactName) ?><br>
                        <?= htmlspecialchars($contactMobile) ?>
                        <a href="tel:<?= htmlspecialchars($contactMobile) ?>" class="btn btn-success btn-sm px-4 mt-2">Call
                            Now</a>
                    </div>
                    <div class="modal-footer justify-content-center">
                        <button class="btn btn-danger" onclick="closeModal()">OK</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
        <script>
            function closeModal() {
                document.getElementById('errorModal').style.display = 'none';
                document.querySelector('.modal-backdrop').remove();
                const url = new URL(window.location);
                url.searchParams.delete('error');
                window.history.replaceState({}, document.title, url);
            }
        </script>
    <?php } ?>

    <?php if (isset($_GET['error']) && $_GET['error'] === 'photo_failed') { ?>
        <div class="modal fade show" style="display:block;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5>Photo Upload Failed</h5>
                    </div>
                    <div class="modal-body text-center">
                        Please upload a valid JPG/PNG image and crop properly.
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    <?php } ?>

    <?php if (isset($_GET['success'])) { ?>
        <div class="modal fade show" id="successModal" style="display:block;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title">Success</h5>
                    </div>
                    <div class="modal-body text-center">
                        <h5>Form Submitted Successfully!</h5>
                        <p>You may now close this page.</p>
                    </div>
                    <div class="modal-footer justify-content-center">
                        <button class="btn btn-success" onclick="closeSuccessModal()">OK</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
        <script>
            function closeSuccessModal() {
                document.getElementById('successModal').style.display = 'none';
                const backdrop = document.querySelector('.modal-backdrop'); if (backdrop) backdrop.remove();
                const url = new URL(window.location); url.searchParams.delete('success'); window.history.replaceState({}, document.title, url);
            }
        </script>
    <?php } ?>

    <?php include '../includes/footer.php'; ?>

    <script>
        let photoCropper, croppedPhotoBlob;

        const photoInput = document.getElementById('photoInput');
        const photoPreview = document.getElementById('photoPreview');
        const photoCropOk = document.getElementById('photoCropOk');

        photoInput.addEventListener('change', e => {
            const file = e.target.files[0]; if (!file) return;
            const reader = new FileReader();
            reader.onload = () => {
                photoPreview.src = reader.result;
                if (photoCropper) photoCropper.destroy();
                photoCropper = new Cropper(photoPreview, {
                    aspectRatio: 256 / 300,
                    viewMode: 1,
                    autoCropArea: 1,
                    movable: true,
                    zoomable: true,
                    responsive: true,
                });
                photoCropOk.style.display = 'inline-block';
            };
            reader.readAsDataURL(file);
        });

        photoCropOk.addEventListener('click', async () => {
            if (photoCropper) {
                const canvas = photoCropper.getCroppedCanvas({ width: 256, height: 300 });
                canvas.toBlob(blob => {
                    croppedPhotoBlob = blob;
                    const url = URL.createObjectURL(blob);
                    photoPreview.src = url;

                    const dt = new DataTransfer();
                    dt.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
                    photoInput.files = dt.files;

                    photoCropper.destroy();
                    photoCropper = null;
                    photoCropOk.style.display = 'none';
                }, 'image/jpeg', 0.95);
            }
        });

        document.querySelector('form').addEventListener('submit', function (e) {
            if (!croppedPhotoBlob) {
                e.preventDefault();
                alert("Please crop Photo by clicking OK.");
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>