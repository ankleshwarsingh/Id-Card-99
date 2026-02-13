// ---------------- Swiper Js Start ----------------
var swiper = new Swiper(".mySwiper", {
  slidesPerView: 1,
  spaceBetween: 10,
  loop: true,
  autoplay: { delay: 2000, disableOnInteraction: false },
  pagination: { el: ".swiper-pagination", clickable: true },
  breakpoints: {
    640: { slidesPerView: 2, spaceBetween: 20 },
    768: { slidesPerView: 3, spaceBetween: 30 },
  },
});
// ---------------- Swiper Js End ----------------


// ------------------ Helper Function for Image Resizing ------------------
/**
 * Resizes an image file to a maximum width/height before processing.
 * @param {File} file The image file to resize.
 * @param {number} MAX_WIDTH The maximum width of the output image.
 * @param {number} MAX_HEIGHT The maximum height of the output image.
 * @param {function(string): void} callback The callback function to receive the resized image as a DataURL.
 */
function resizeImage(file, MAX_WIDTH, MAX_HEIGHT, callback) {
  const reader = new FileReader();
  reader.onload = (e) => {
    const img = new Image();
    img.onload = () => {
      let width = img.width;
      let height = img.height;

      if (width > height) {
        if (width > MAX_WIDTH) {
          height *= MAX_WIDTH / width;
          width = MAX_WIDTH;
        }
      } else {
        if (height > MAX_HEIGHT) {
          width *= MAX_HEIGHT / height;
          height = MAX_HEIGHT;
        }
      }

      const canvas = document.createElement("canvas");
      canvas.width = width;
      canvas.height = height;
      const ctx = canvas.getContext("2d");
      ctx.drawImage(img, 0, 0, width, height);
      callback(canvas.toDataURL(file.type));
    };
    img.src = e.target.result;
  };
  reader.readAsDataURL(file);
}


// ---------------- Circle Cropper Start ----------------
let cropper;

// Create circular cropped image
function getRoundedCanvas(sourceCanvas) {
  const canvas = document.createElement("canvas");
  const context = canvas.getContext("2d");
  const width = sourceCanvas.width;
  const height = sourceCanvas.height;
  canvas.width = width;
  canvas.height = height;
  context.imageSmoothingEnabled = true;
  context.drawImage(sourceCanvas, 0, 0, width, height);
  context.globalCompositeOperation = "destination-in";
  context.beginPath();
  context.arc(width / 2, height / 2, Math.min(width, height) / 2, 0, 2 * Math.PI);
  context.fill();
  return canvas;
}

// Initialize cropper with live preview
function initCropper() {
  if (cropper) cropper.destroy();
  cropper = new Cropper(document.getElementById("blah"), {
    aspectRatio: 1,
    viewMode: 1,
    guides: false,
    autoCropArea: 0.8,
    background: false,
    ready: updatePreview,
    crop: updatePreview,
  });
}

// Update preview automatically
function updatePreview() {
  if (!cropper) return;
  const croppedCanvas = cropper.getCroppedCanvas({ width: 260, height: 260 });
  if (!croppedCanvas) return;
  const roundedCanvas = getRoundedCanvas(croppedCanvas);
  const croppedDataURL = roundedCanvas.toDataURL();
  $("#cropped_result").attr("src", croppedDataURL);
  $("#download_button").attr("href", croppedDataURL).show();
}

// Initialize with default image
$(document).ready(initCropper);

// OPTIMIZED: Change image when file is uploaded
$("#profile").change(function (e) {
  const file = e.target.files[0];
  if (!file || !file.type.match('image.*')) return;

  // Resize image before initializing cropper for better performance
  resizeImage(file, 1024, 1024, (resizedDataUrl) => {
    $("#blah").attr("src", resizedDataUrl);
    initCropper();
  });
});
// ---------------- Circle Cropper End ----------------


// ---------------- Rectangle Cropper Start ----------------
let rectCropper;

// Initialize cropper
function initRectCropper() {
  if (rectCropper) rectCropper.destroy();
  rectCropper = new Cropper(document.getElementById("rect_blah"), {
    aspectRatio: 16 / 9,
    viewMode: 1,
    guides: true,
    autoCropArea: 0.9,
    background: false,
    ready: updateRectPreview,
    crop: updateRectPreview,
  });
}

// Update preview
function updateRectPreview() {
  if (!rectCropper) return;
  const croppedCanvas = rectCropper.getCroppedCanvas({ width: 800, height: 450 });
  const croppedDataURL = croppedCanvas.toDataURL();
  $("#rect_cropped_result").attr("src", croppedDataURL).show();
  $("#rect_download_button").attr("href", croppedDataURL).show();
}

// Initialize cropper for default image on page load
$(window).on("load", initRectCropper);

// OPTIMIZED: File input change event
$("#rect_profile").change(function (e) {
  const file = e.target.files[0];
  if (!file || !file.type.match('image.*')) return;

  // Resize image before initializing cropper for better performance
  resizeImage(file, 1280, 720, (resizedDataUrl) => {
    $("#rect_blah").attr("src", resizedDataUrl);
    initRectCropper();
  });
});
// ---------------- Rectangle Cropper End ----------------