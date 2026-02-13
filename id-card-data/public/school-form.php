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
if (!$stmt->execute()) {
    die("Database error: " . $stmt->error);
}
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("<h3 style='color:red;text-align:center'>Invalid or expired link</h3>");
}

$linkData = $result->fetch_assoc();
$user_id = $linkData['user_id'];

// ==============================
// FORM SUBMIT
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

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

        // Resize to 256x300 for ID card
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

    // Base name = student_name + dob
    $studentName = $_POST['student_name'] ?? '';
    $dob = $_POST['dob'] ?? '';
    $dobFormatted = date('d-m-Y', strtotime($dob));
    $baseName = strtolower(preg_replace('/[^a-z0-9]/i', '_', trim($studentName))) . '_' . $dobFormatted;

    // ==============================
    // DUPLICATE GR CHECK
    // ==============================
    $gr = $_POST['gr_no'];

    $stmtCheck = $conn->prepare("SELECT id FROM school_students WHERE gr_no = ? LIMIT 1");
    $stmtCheck->bind_param("s", $gr);
    $stmtCheck->execute();
    $resultCheck = $stmtCheck->get_result();

    if ($resultCheck->num_rows > 0) {
        header("Location: school-form.php?token=$token&error=duplicate_gr");
        exit;
    }

    // Only now upload photo
    $photo = uploadFile($_FILES['photo'], "school_photos", $baseName);
    if (!$photo) {
        header("Location: school-form.php?token=$token&error=photo_failed");
        exit;
    }

    $stmt = $conn->prepare("
        INSERT INTO school_students
        (user_id, student_name, father_name, mother_name, surname,
         father_mobile, mother_mobile, address, standard, class_section,
         gr_no, roll_no, id_no, bus_no, birth_date,
         blood_group, gender, photo)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");

    $stmt->bind_param(
        "isssssssssssssssss",
        $user_id,
        $_POST['student_name'],
        $_POST['father_name'],
        $_POST['mother_name'],
        $_POST['surname'],
        $_POST['father_mobile'],
        $_POST['mother_mobile'],
        $_POST['address'],
        $_POST['standard'],
        $_POST['class_section'],
        $_POST['gr_no'],
        $_POST['roll_no'],
        $_POST['id_no'],
        $_POST['bus_no'],
        $_POST['dob'],
        $_POST['blood_group'],
        $_POST['gender'],
        $photo
    );

    $stmt->execute();

    header("Location: school-form.php?token=$token&success=1");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>School Student ID Form - ID Card 99</title>

    <!-- SEO -->
    <meta name="description"
        content="Fill your School Student ID Card form securely and quickly at ID Card 99. Complete your details online and get your official student ID card processed.">

    <!-- Open Graph / Facebook -->
    <meta property="og:title" content="School Student ID Form | ID Card 99">
    <meta property="og:description"
        content="Fill your School Student ID Card form easily and get your official student ID card processed.">
    <meta property="og:image" content="https://idcard99.com/assets/logo/logo-t.png">
    <meta property="og:url" content="https://idcard99.com/id-card-data/public/school-form">
    <meta property="og:type" content="website">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="School Student ID Form | ID Card 99">
    <meta name="twitter:description"
        content="Fill your School Student ID Card form easily and get your official student ID card processed.">
    <meta name="twitter:image" content="https://idcard99.com/assets/logo/logo-t.png">

    <!-- Canonical URL -->
    <link rel="canonical" href="https://idcard99.com/id-card-data/public/school-form">

    <!-- Favicon -->
    <link rel="shortcut icon" href="https://idcard99.com/assets/logo/99.ico" type="image/x-icon">

    <meta name="robots" content="index, follow">

    <!-- Structured Data (JSON-LD) -->
    <script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "WebPage",
  "name": "School Student ID Form",
  "description": "Fill your School Student ID Card form securely at ID Card 99.",
  "url": "https://idcard99.com/id-card-data/public/school-form"
}
</script>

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

                $contactName = '';
                $contactMobile = '';

                if ($userRes->num_rows === 1) {
                    $row = $userRes->fetch_assoc();
                    $contactName = $row['name'];
                    $contactMobile = $row['mobile'];
                }
                ?>

                <h1 class="fw-bold mb-3 text-center">School Student ID Form</h1>
                <form method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label>Student Name</label>
                            <input type="text" name="student_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label>Father Name</label>
                            <input type="text" name="father_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label>Mother Name</label>
                            <input type="text" name="mother_name" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label>Surname</label>
                            <input type="text" name="surname" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label>Father Mobile</label>
                            <input type="text" name="father_mobile" pattern="[0-9]{10}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label>Mother Mobile</label>
                            <input type="text" name="mother_mobile" pattern="[0-9]{10}" class="form-control" required>
                        </div>

                        <div class="col-md-12">
                            <label>Address</label>
                            <textarea name="address" class="form-control" required></textarea>
                        </div>

                        <div class="col-md-6">
                            <label>Standard</label>
                            <select name="standard" class="form-select" required>
                                <option>Balvatika</option>
                                <option>Jr. KG.</option>
                                <option>Sr. KG.</option>
                                <option>1st</option>
                                <option>2nd</option>
                                <option>3rd</option>
                                <option>4th</option>
                                <option>5th</option>
                                <option>6th</option>
                                <option>7th</option>
                                <option>8th</option>
                                <option>9th</option>
                                <option>10th</option>
                                <option>11th - Commerce</option>
                                <option>11th - Science</option>
                                <option>11th - Arts</option>
                                <option>12th - Commerce</option>
                                <option>12th - Science</option>
                                <option>12th - Arts</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label>Class Section</label>
                            <select name="class_section" class="form-select" required>
                                <option>A</option>
                                <option>B</option>
                                <option>C</option>
                                <option>D</option>
                                <option>E</option>
                                <option>F</option>
                                <option>G</option>
                                <option>H</option>
                                <option>Other</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label>GR No.</label>
                            <input type="text" name="gr_no" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label>Roll No.</label>
                            <input type="text" name="roll_no" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label>ID No.</label>
                            <input type="text" name="id_no" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label>Bus No.</label>
                            <input type="text" name="bus_no" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label>Birth Date</label>
                            <input type="date" name="dob" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label>Blood Group</label>
                            <select name="blood_group" class="form-select" required>
                                <option>A+</option>
                                <option>A-</option>
                                <option>B+</option>
                                <option>B-</option>
                                <option>O+</option>
                                <option>O-</option>
                                <option>AB+</option>
                                <option>AB-</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label>Gender</label>
                            <select name="gender" class="form-select" required>
                                <option>Male</option>
                                <option>Female</option>
                            </select>
                        </div>

                        <div class="col-md-6 text-center">
                            <label>Photo (Crop & Adjust)</label>
                            <input type="file" id="photoInput" name="photo" class="form-control" accept="image/*"
                                required>
                            <div style="width:256px;height:300px;overflow:hidden;margin-top:10px;">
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
    <?php include '../includes/footer.php'; ?>

    <script>
        let photoCropper;
        let croppedPhotoBlob;

        function initCropper(inputId, previewId, okBtnId, isPhoto = true) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(previewId);
            const okBtn = document.getElementById(okBtnId);

            input.addEventListener('change', e => {
                const file = e.target.files[0];
                if (!file) return;

                const reader = new FileReader();
                reader.onload = () => {
                    preview.src = reader.result;

                    // Destroy previous cropper
                    if (isPhoto && photoCropper) photoCropper.destroy();

                    // Initialize Cropper
                    const cropper = new Cropper(preview, {
                        aspectRatio: 256 / 300,
                        viewMode: 1,
                        autoCropArea: 1,
                        movable: true,
                        zoomable: true,
                        responsive: true,
                    });

                    if (isPhoto) photoCropper = cropper;

                    // Show OK button
                    okBtn.style.display = 'inline-block';
                };
                reader.readAsDataURL(file);
            });

            // OK button click → finalize crop
            okBtn.addEventListener('click', async () => {
                let blob;
                if (isPhoto && photoCropper) {
                    blob = await getCroppedBlob(photoCropper);
                    photoCropper.destroy();
                    photoCropper = null;
                    croppedPhotoBlob = blob;
                }

                // Update preview with cropped image
                const url = URL.createObjectURL(blob);
                preview.src = url;

                // Update file input with cropped file
                const dataTransfer = new DataTransfer();
                const fileName = 'photo.jpg';
                dataTransfer.items.add(new File([blob], fileName, { type: 'image/jpeg' }));
                input.files = dataTransfer.files;

                // Hide OK button
                okBtn.style.display = 'none';
            });
        }

        // Cropper canvas → blob
        function getCroppedBlob(cropper) {
            return new Promise(resolve => {
                const canvas = cropper.getCroppedCanvas({
                    width: 256,
                    height: 300
                });

                canvas.toBlob(blob => {
                    resolve(blob);
                }, 'image/jpeg', 0.95);
            });
        }

        // Initialize cropper for photo only
        initCropper('photoInput', 'photoPreview', 'photoCropOk');

        // Intercept form submit
        document.querySelector('form').addEventListener('submit', function (e) {
            if (!croppedPhotoBlob) {
                e.preventDefault();
                alert("Please crop Photo by clicking OK.");
            }
        });

    </script>
    <?php if (isset($_GET['success'])) { ?>
    <div class="modal fade show" id="successModal" style="display:block;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Success</h5>
                </div>
                <div class="modal-body text-center">
                    <h5>Data submitted successfully</h5>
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
            // Hide the modal
            const modal = document.getElementById('successModal');
            modal.style.display = 'none';

            // Remove backdrop
            document.querySelector('.modal-backdrop').remove();

            // Remove success=1 from URL
            const url = new URL(window.location);
            url.searchParams.delete('success');
            window.history.replaceState({}, document.title, url);
        }
    </script>
<?php } ?>


    <?php if (isset($_GET['error']) && $_GET['error'] === 'duplicate_gr') { ?>
        <div class="modal fade show" id="errorModal" style="display:block;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">

                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">Duplicate GR No</h5>
                    </div>

                    <div class="modal-body text-center">
                        <h5>GR Number Already Exists</h5>
                        <p>
                            Please contact <?= htmlspecialchars($contactName) ?><br>
                            on <?= htmlspecialchars($contactMobile) ?>
                        </p>

                        <a href="tel:<?= htmlspecialchars($contactMobile) ?>" class="btn btn-success btn-sm px-4">
                            Call Now
                        </a>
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
                const modal = document.getElementById('errorModal');
                modal.style.display = 'none';
                document.querySelector('.modal-backdrop').remove();

                const url = new URL(window.location);
                url.searchParams.delete('error');
                window.history.replaceState({}, document.title, url);
            }

        </script>
    <?php } ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>