<?php

include '../db-conn.php';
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
// FORM SUBMIT
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    function uploadFile($file, $folder, $personName)
    {
        if (!isset($file) || $file['error'] !== 0) {
            return null;
        }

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

        $baseName = !empty(trim($personName)) ? strtolower(preg_replace('/[^a-z0-9]/i', '_', $personName)) : 'employee';
        $filename = $baseName . '.' . $ext;
        $fullPath = $targetDir . '/' . $filename;


        $i = 1;
        $originalPath = $fullPath;

        while (file_exists($fullPath)) {
            $filename = $baseName . '_' . $i . '.' . $ext;
            $fullPath = $targetDir . '/' . $filename;
            $i++;
        }

        if (!move_uploaded_file($file['tmp_name'], $fullPath))
            return null;

        // Resize to 256x300 for ID card
        list($w, $h) = getimagesize($fullPath);
        if (!$w || !$h)
            return null; // invalid image

        $src = ($ext == 'png') ? imagecreatefrompng($fullPath) : imagecreatefromjpeg($fullPath);
        $dst = imagecreatetruecolor(256, 300);

        // For PNG transparency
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

    $personName = $_POST['name'] ?? '';
    $dob = $_POST['dob'] ?? '';

    // Create a safe base name using name + DOB
    $baseName = strtolower(preg_replace('/[^a-z0-9]/i', '_', trim($personName)));
    $dobFormatted = date('d-m-Y', strtotime($dob)); // converts 1990-01-01 → 01-01-1990
    $uniqueSuffix = $baseName . '_' . $dobFormatted;

    // Upload files using the same suffix for both photo and signature
    $photo = uploadFile($_FILES['photo'], "photos", $uniqueSuffix);
    $signature = uploadFile($_FILES['signature'], "signatures", $uniqueSuffix);


    // Check if Aadhar already exists
    $aadhar = $_POST['aadhar'] ?? '';

    $stmtCheck = $conn->prepare("SELECT id FROM employee_records WHERE aadhar = ? LIMIT 1");
    $stmtCheck->bind_param("s", $aadhar);
    $stmtCheck->execute();
    $resultCheck = $stmtCheck->get_result();

    if ($resultCheck->num_rows > 0) {
        header("Location: employee-form?token=$token&error=aadhar_duplicate");
        exit;
    }



    $stmt = $conn->prepare("
        INSERT INTO employee_records
        (user_id, name, designation, dob, mobile, blood_group, aadhar, pan,
         emergency_mobile, joining_date, resi_address, permanent_address,
         photo, signature)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
    ");

    $stmt->bind_param(
        "isssssssssssss",
        $user_id,
        $_POST['name'],
        $_POST['designation'],
        $_POST['dob'],
        $_POST['mobile'],
        $_POST['blood_group'],
        $_POST['aadhar'],
        $_POST['pan'],
        $_POST['emergency_mobile'],
        $_POST['joining_date'],
        $_POST['resi_address'],
        $_POST['permanent_address'],
        $photo,
        $signature
    );


    $stmt->execute();

    header("Location: employee-form?token=$token&success=1");
    exit;

}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <title>Employee ID Card Form - ID Card 99</title>
    <!-- SEO -->
    <meta name="description" content="Fill your Employee ID Card form securely and quickly at ID Card 99. Complete your details online and get your official ID card processed.">

    
    <meta property="og:title" content="Employee ID Card Form | ID Card 99">
    <meta property="og:description" content="Fill your Employee ID Card form easily and get your official ID card processed.">
    <meta property="og:image" content="https://idcard99.com/assets/logo/logo-t.png">
    <meta property="og:url" content="https://idcard99.com/id-card-data/public/employee-form">
    <meta name="twitter:card" content="summary_large_image">
    <!-- Canonical -->
    <link rel="canonical" href="https://idcard99.com/id-card-data/public/employee-form">

    
    <!-- Favicon -->
    <link rel="shortcut icon" href="https://idcard99.com/assets/logo/99.ico" type="image/x-icon">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.css" rel="stylesheet" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.5.13/cropper.min.js"></script>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <meta name="robots" content="index, follow">

    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "WebPage",
      "name": "Employee ID Card Form",
      "description": "Fill your Employee ID Card form securely at ID Card 99.",
      "url": "https://idcard99.com/id-card-data/public/employee-form"
    }
    </script>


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
                // Fetch user name & mobile for error popup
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
           

                <h1 class="fw-bold mb-3 text-center">Employee ID Card Form</h1>

                <form method="POST" enctype="multipart/form-data">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label for="designation">Designation</label>
                            <input type="text" id="designation" name="designation" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label for="dob">Date of Birth</label>
                            <input type="date" id="dob" name="dob" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label for="mobile">Mobile Number</label>
                            <input type="tel" id="mobile" name="mobile" class="form-control" pattern="[0-9]{10-12}" required>
                        </div>

                        <div class="col-md-4">
                            <label for="blood_group">Blood Group</label>
                            <select name="blood_group" id="blood_group" class="form-select">
                                <option value="">Select Blood Group</option>
                                <option value="">not Available</option>
                                <option value="A+ve">A+ve</option>
                                <option value="A-ve">A-ve</option>
                                <option value="B+ve">B+ve</option>
                                <option value="B-ve">B-ve</option>
                                <option value="AB+ve">AB+ve</option>
                                <option value="AB-ve">AB-ve</option>
                                <option value="O+ve">O+ve</option>
                                <option value="O-ve">O-ve</option>
                            </select>
                        </div>


                        <div class="col-md-4">
                            <label for="aadhar">Aadhar Number</label>
                            <input type="text" id="aadhar" name="aadhar" class="form-control" pattern="[0-9]{12}" required>
                        </div>
                        

                        <div class="col-md-4">
                            <label for="pan">PAN Number</label>
                            <input type="text" id="pan" name="pan" class="form-control text-uppercase" required>
                        </div>

                        <div class="col-md-6">
                            <label for="emergency_mobile">Emergency Mobile</label>
                            <input type="text" id="emergency_mobile" name="emergency_mobile" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label for="joining_date">Joining Date</label>
                            <input type="date" id="joining_date" name="joining_date" class="form-control" required>
                        </div>

                        <div class="col-md-6">
                            <label for="resi_address">Residential Address</label>
                            <textarea name="resi_address" id="resi_address" class="form-control text-uppercase" required></textarea>
                        </div>

                        <div class="col-md-6">
                            <label for="permanent_address">Permanent Address</label>
                            <textarea name="permanent_address" id="permanent_address" class="form-control text-uppercase" required></textarea>
                        </div>

                        <div class="col-md-6 text-center">
                            <label for="photoInput">Crop & Adjust Photo</label>
                            <input type="file" id="photoInput" name="photo" class="form-control" accept="image/*"
                                required>
                            <div style="width:256px;height:300px;overflow:hidden;margin-top:10px;">
                                <img src="https://idcard99.com/assets/images/demo-crop.png" id="photoPreview" alt="Employee Photo Preview" style="
  width:100%;
  height:100%;
  object-fit: cover;
  border:2px dashed #adb5bd;
  background:#f8f9fa;
">
                            </div>
                            <button type="button" id="photoCropOk" class="btn btn-success btn-sm mt-2"
                                style="display:none;">OK</button>
                        </div>

                        <div class="col-md-6 text-center">
                            <label for="signInput">Crop & Adjust Signature</label>
                            <input type="file" id="signInput" name="signature" class="form-control" accept="image/*"
                                required>
                            <div style="width:256px;height:300px;overflow:hidden;margin-top:10px;">
                                <img src="https://idcard99.com/assets/images/signature.avif" id="signPreview" alt="Employee Signature Preview" 
                                style="
  width:100%;
  height:100%;
  object-fit: cover;
  border:2px dashed #adb5bd;
  background:#f8f9fa;
"
>
                            </div>
                            <button type="button" id="signCropOk" class="btn btn-success btn-sm mt-2"
                                style="display:none;">OK</button>
                        </div>



                    </div>

                    <div class="text-center mt-4">
                        <button class="btn btn-primary px-5">Submit</button>
                    </div>

                </form>

            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>

    <script>
        let photoCropper, signCropper;
        let croppedPhotoBlob, croppedSignBlob;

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
                    if (!isPhoto && signCropper) signCropper.destroy();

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
                    else signCropper = cropper;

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
                } else if (!isPhoto && signCropper) {
                    blob = await getCroppedBlob(signCropper);
                    signCropper.destroy();
                    signCropper = null;
                    croppedSignBlob = blob;
                }

                // Update preview with cropped image
                const url = URL.createObjectURL(blob);
                preview.src = url;

                // Update file input with cropped file
                const dataTransfer = new DataTransfer();
                const fileName = isPhoto ? 'photo.jpg' : 'signature.jpg';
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
                    width: 256,   // client requested
                    height: 300   // client requested
                });

                canvas.toBlob(blob => {
                    resolve(blob);
                }, 'image/jpeg', 0.95); // high quality
            });
        }



        // Initialize cropper for photo and signature
        initCropper('photoInput', 'photoPreview', 'photoCropOk', true);
        initCropper('signInput', 'signPreview', 'signCropOk', false);

        // Intercept form submit
        document.querySelector('form').addEventListener('submit', function (e) {
            if ((photoCropper && !croppedPhotoBlob) || (signCropper && !croppedSignBlob)) {
                e.preventDefault();
                alert("Please crop both Photo and Signature by clicking OK.");
            }
            // otherwise, form submits normally
        });


    </script>

<?php if (isset($_GET['success'])) { ?>
    <div class="modal fade show" id="successModal" tabindex="-1" style="display:block;">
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
                    <button class="btn btn-success" onclick="closeModal()">OK</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-backdrop fade show"></div>

    <script>
function closeModal() {
    // Hide modal
    document.getElementById('successModal').style.display = 'none';

    // Remove backdrop
    const backdrop = document.querySelector('.modal-backdrop');
    if (backdrop) backdrop.remove();

    // Remove success=1 from URL
    const url = new URL(window.location);
    url.searchParams.delete('success');
    window.history.replaceState({}, document.title, url);
}
</script>

<?php } ?>

<!-- POPUP for aadhar already present -->
<?php if (isset($_GET['error']) && $_GET['error'] === 'aadhar_duplicate') { ?>
    
    <!-- Error Modal -->
    <div class="modal fade show" id="aadharErrorModal" tabindex="-1" style="display:block;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Duplicate Aadhaar</h5>
                    <button type="button" class="btn-close" onclick="closeAadharModal()"></button>
                </div>
    
                <div class="modal-body text-center">
                    <h5>Aadhaar Already Exists</h5>
                    <div class="text-center">
                        <p>
                            This Aadhaar number is already submitted.<br>
                            Please contact <?= htmlspecialchars($contactName) ?> 
                            on <?= htmlspecialchars($contactMobile) ?>.
                        </p>
                    
                        <a href="tel:<?= htmlspecialchars($contactMobile) ?>" 
                           class="btn btn-success btn-sm px-4">
                            Call Now
                        </a>
                    </div>


                </div>
    
                <div class="modal-footer justify-content-center">
                    <button class="btn btn-danger" onclick="closeAadharModal()">OK</button>
                </div>
    
            </div>
        </div>
    </div>
    
    <!-- Backdrop -->
    <div class="modal-backdrop fade show"></div>
    
    <script>
    function closeAadharModal() {
        // Hide modal
        document.getElementById('aadharErrorModal').style.display = 'none';
    
        // Remove backdrop
        const backdrop = document.querySelector('.modal-backdrop');
        if (backdrop) backdrop.remove();
    
        // Clean URL (remove ?error=aadhar_duplicate)
        const url = new URL(window.location);
        url.searchParams.delete('error');
        window.history.replaceState({}, document.title, url);
    }
    </script>
    
    <?php } ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>    



</body>


</html>