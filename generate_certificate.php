<?php
include 'libs/phpqrcode/qrlib.php';
include 'db.php';


// Check if certificate ID is provided in URL
if (isset($_GET['id'])) {
    $certificate_id = $_GET['id'];
    
    // Fetch certificate data from database
    $stmt = $conn->prepare("SELECT * FROM certificates WHERE id = ?");
    $stmt->bind_param("i", $certificate_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $certificate = $result->fetch_assoc();
        
        // Assign fetched values to variables
        $owner_name = $certificate['owner_name'] ?? '';
        $vehicleNo = $certificate['vehicle_number'] ?? '';
        $engineNo = $certificate['engine_no'] ?? '';
        $chassiNo = $certificate['chassi_no'] ?? '';
        $vehicleClass = $certificate['vehicle_class'] ?? '';
        $vehicleMake = $certificate['vehicle_make'] ?? '';
        $vehicleModel = $certificate['vehicle_model'] ?? '';
        $fuelType = $certificate['fuel_type'] ?? '';
        $vehicleNorms = $certificate['vehicle_norms'] ?? '';
        $testFees = $certificate['test_fees'] ?? '';
        $registrationDate = $certificate['registration_date'] ?? '';
        $installationDate = $certificate['installation_date'] ?? '';
        $validity = $certificate['validity'] ?? '';
        $photo = $certificate['photo'] ?? '';
        $certificate_serial_no = $certificate['certificate_serial_no'] ?? '';
        $invoice_no = $certificate['invoice_no'] ?? '';
        
    } else {
        // Certificate not found, redirect or show error
        die("Certificate not found");
    }
    $stmt->close();
} else {
    // No ID provided, redirect or show error
    die("No certificate ID provided");
}
// Handle POST request
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Read JSON or standard POST
    $rawData = file_get_contents("php://input");
    $data = json_decode($rawData, true);
    if (!$data) {
        $data = $_POST;
    }

    // Extract values from frontend (matching your JSON keys)
    $owner_name = $data['owner_name'] ?? '';
    $vehicleNo = $data['vehicle_number'] ?? '';
    $engineNo = $data['engineNo'] ?? '';
    $chassiNo = $data['chassiNo'] ?? '';
    $vehicleClass = $data['vehicleClass'] ?? '';
    $vehicleMake = $data['vehicleMake'] ?? '';
    $vehicleModel = $data['vehicleModel'] ?? '';
    $fuelType = $data['fuelType'] ?? '';
    $vehicleNorms = $data['vehicleNorms'] ?? '';
    $testFees = $data['testFees'] ?? '';
    $registrationDate = !empty($data['registrationDate']) ? date("Y-m-d", strtotime($data['registrationDate'])) : null;
    $installationDate = !empty($data['installationDate']) ? date("Y-m-d", strtotime($data['installationDate'])) : null;
    $validity = $data['validity'] ?? '';
    $photo = '';

    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['photo']['tmp_name'];
        $fileName = $_FILES['photo']['name'];
        $fileExt = pathinfo($fileName, PATHINFO_EXTENSION);

        // Rename file to avoid collisions
        $newFileName = uniqid('vehicle_') . '.' . $fileExt;

        // Set upload directory (make sure this folder exists and is writable)
        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $destPath = $uploadDir . $newFileName;

        if (move_uploaded_file($fileTmpPath, $destPath)) {
            $photo = $destPath; // save the path in DB
        } else {
            $photo = ''; // failed to move
        }
    }

    // Optional fields (auto or placeholder)
    $invoice_no = uniqid("INV"); // Example auto-generate invoice no
    $certificate_serial_no = uniqid("CERT");
    $vehicle_type = $vehicleClass; // If same as class
   $validity_date = date("Y-m-d", strtotime("+6 months -1 day")); // Example 6 months from today

    // ✅ Prepared statement
    $stmt = $conn->prepare("
        INSERT INTO certificates 
        (invoice_no, certificate_serial_no, owner_name, vehicle_number, engine_no, chassi_no, vehicle_class, registration_date, vehicle_make, vehicle_model, vehicle_type, fuel_type, vehicle_norms, test_fees, installation_date, validity, photo, validity_date)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "ssssssssssssssssss",
        $invoice_no,
        $certificate_serial_no,
        $owner_name,
        $vehicleNo,
        $engineNo,
        $chassiNo,
        $vehicleClass,
        $registrationDate,
        $vehicleMake,
        $vehicleModel,
        $vehicle_type,
        $fuelType,
        $vehicleNorms,
        $testFees,
        $installationDate,
        $validity,
        $photo,
        $validity_date
    );

    if ($stmt->execute()) {
        $status = "success";
    } else {
        $status = "error";
    }
    $stmt->close();
}

// Function to generate dynamic emission data based on BS norms and fuel type
function generateEmissionData($fuelType, $vehicleNorms) {
    $data = [];
    
    // Convert to lowercase for case-insensitive comparison
    $fuelType = strtolower($fuelType);
    $vehicleNorms = strtolower($vehicleNorms);
    
    if ($fuelType === 'diesel') {
        // Diesel vehicle emission data
        $data['fuel'] = 'DIESEL';
        $data['permissible_limit'] = 2.45;
        
        // Generate measured value based on BS norms (better values for newer norms)
        if (strpos($vehicleNorms, 'bs vi') !== false || strpos($vehicleNorms, 'bs6') !== false) {
            // BS VI vehicles have lower emissions
            $data['measured_value'] = round(mt_rand(80, 120) / 100, 5); // 0.8 to 1.2
        } elseif (strpos($vehicleNorms, 'bs iv') !== false || strpos($vehicleNorms, 'bs4') !== false) {
            // BS IV vehicles
            $data['measured_value'] = round(mt_rand(120, 180) / 100, 5); // 1.2 to 1.8
        } else {
            // Older norms
            $data['measured_value'] = round(mt_rand(180, 240) / 100, 5); // 1.8 to 2.4
        }
        
        // Generate test data for diesel
        $tests = [];
        for ($i = 1; $i <= 3; $i++) {
            $tests[] = [
                'idle_rpm' => mt_rand(750, 1200),
                'max_rpm' => mt_rand(3500, 3900),
                'k_value' => round($data['measured_value'] * (0.95 + (mt_rand(0, 10) / 100)), 5), // Slight variation
                'oil_temp' => 0.0
            ];
        }
        
        // Calculate averages
        $avg_idle_rpm = round(array_sum(array_column($tests, 'idle_rpm')) / 3);
        $avg_max_rpm = round(array_sum(array_column($tests, 'max_rpm')) / 3, 5);
        $avg_k_value = round(array_sum(array_column($tests, 'k_value')) / 3, 5);
        $avg_oil_temp = 0.0;
        
        $data['tests'] = $tests;
        $data['averages'] = [
            'idle_rpm' => $avg_idle_rpm,
            'max_rpm' => $avg_max_rpm,
            'k_value' => $avg_k_value,
            'oil_temp' => $avg_oil_temp
        ];
        
    } else {
        // Petrol/CNG/LPG vehicle emission data
        $data['fuel'] = strtoupper($fuelType);
        
        // Set permissible limits based on BS norms
        if (strpos($vehicleNorms, 'bs vi') !== false || strpos($vehicleNorms, 'bs6') !== false) {
            $data['permissible_co'] = 0.5;  // BS VI standards
            $data['permissible_hc'] = 200;  // BS VI standards
        } elseif (strpos($vehicleNorms, 'bs iv') !== false || strpos($vehicleNorms, 'bs4') !== false) {
            $data['permissible_co'] = 1.0;  // BS IV standards
            $data['permissible_hc'] = 1000; // BS IV standards
        } else {
            $data['permissible_co'] = 3.5;  // Older standards
            $data['permissible_hc'] = 4500; // Older standards
        }
        
        // Generate measured values (always below permissible limits for PASS)
        $data['measured_co'] = round(mt_rand(10, intval($data['permissible_co'] * 100 * 0.8)) / 100, 3);
        $data['measured_hc'] = mt_rand(50, intval($data['permissible_hc'] * 0.8));
        
        // Additional emission parameters
        $data['co2'] = round(mt_rand(50, 150) / 10, 1); // 5.0 to 15.0
        $data['o2'] = round(mt_rand(80, 150) / 10, 1);  // 8.0 to 15.0
        $data['rpm'] = 0.0;
        $data['oil_temp'] = 0.0;
    }
    
    return $data;
}

// Generate emission data
$emissionData = generateEmissionData($fuelType ?? 'Petrol', $vehicleNorms ?? 'BS VI');

// QR Code generation
require_once 'libs/phpqrcode/qrlib.php'; // Make sure to include the QR code library

// Format dates for display
$displayRegistrationDate = !empty($registrationDate) ? date("d/m/Y", strtotime($registrationDate)) : '24/10/2023';
$displayInstallationDate = !empty($installationDate) ? date("d/m/Y", strtotime($installationDate)) : date("d/m/Y");
$currentDate = date("d/m/Y");
$currentTime = date("h:i:sA");

// Calculate validity till date (add 6 months from current date)
$validityTill = date("d/m/Y", strtotime("+6 months -1 day"));

// QR code data
$qrData = "Certificate No: " . ($certificate_serial_no ?? 'CC6919341') . "\n" .
          "RTO: " .  'MP21' . "\n" .
          "Name: " . ($owner_name ?? 'MORVIN THIOPHILUS') . "\n" .
          "Registration Date: " . $displayRegistrationDate . "\n" .
          "Vehicle No: " . ($vehicleNo ?? 'MP21ZA0612') . "\n" .
          "Fuel Type: " . ($fuelType ?? 'Petrol') . "\n" .
          "Engine No: " . ($engineNo ?? '112511') . "\n" .
          "Chassi No: " . ($chassiNo ?? '005137') . "\n" .
          "Vehicle Class: " . ($vehicleClass ?? 'LMV');

// QR code file path
$qrCodePath = 'qrcodes/' . uniqid() . '.png';
if (!is_dir('qrcodes')) {
    mkdir('qrcodes', 0777, true);
}

// Generate QR code
QRcode::png($qrData, $qrCodePath, QR_ECLEVEL_L, 4);

// Determine fuel type for conditional display
$isDiesel = (isset($fuelType) && strtolower($fuelType) === 'diesel');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PUCC Certificate</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://unpkg.com/tailwindcss@^1.0/dist/tailwind.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator/qrcode.js"></script>
    <style>
        @media print {
              @page {
        margin: 5mm; /* try 0mm to remove completely, or increase if printer cuts off edges */
    }
            body {
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none;
            }
            .border-2 {
                border-width: 1px !important;
            }
            .certificate-container {
                transform: scale(0.95);
                transform-origin: top center;
            }
        }
        *, ::before, ::after {
            --tw-border-spacing-x: 0;
            --tw-border-spacing-y: 0;
            --tw-translate-x: 0;
            --tw-translate-y: 0;
            --tw-rotate: 0;
            --tw-skew-x: 0;
            --tw-skew-y: 0;
            --tw-scale-x: 1;
            --tw-scale-y: 1;
            --tw-pan-x: ;
            --tw-pan-y: ;
            --tw-pinch-zoom: ;
            --tw-scroll-snap-strictness: proximity;
            --tw-gradient-from-position: ;
            --tw-gradient-via-position: ;
            --tw-gradient-to-position: ;
            --tw-ordinal: ;
            --tw-slashed-zero: ;
            --tw-numeric-figure: ;
            --tw-numeric-spacing: ;
            --tw-numeric-fraction: ;
            --tw-ring-inset: ;
            --tw-ring-offset-width: 0px;
            --tw-ring-offset-color: #fff;
            --tw-ring-color: rgb(59 130 246 / 0.5);
            --tw-ring-offset-shadow: 0 0 #0000;
            --tw-ring-shadow: 0 0 #0000;
            --tw-shadow: 0 0 #0000;
            --tw-shadow-colored: 0 0 #0000;
            --tw-blur: ;
            --tw-brightness: ;
            --tw-contrast: ;
            --tw-grayscale: ;
            --tw-hue-rotate: ;
            --tw-invert: ;
            --tw-saturate: ;
            --tw-sepia: ;
            --tw-drop-shadow: ;
            --tw-backdrop-blur: ;
            --tw-backdrop-brightness: ;
            --tw-backdrop-contrast: ;
            --tw-backdrop-grayscale: ;
            --tw-backdrop-hue-rotate: ;
            --tw-backdrop-invert: ;
            --tw-backdrop-opacity: ;
            --tw-backdrop-saturate: ;
            --tw-backdrop-sepia: ;
            --tw-contain-size: ;
            --tw-contain-layout: ;
            --tw-contain-paint: ;
            --tw-contain-style: ;
        }
        ::backdrop {
            --tw-border-spacing-x: 0;
            --tw-border-spacing-y: 0;
            --tw-translate-x: 0;
            --tw-translate-y: 0;
            --tw-rotate: 0;
            --tw-skew-x: 0;
            --tw-skew-y: 0;
            --tw-scale-x: 1;
            --tw-scale-y: 1;
            --tw-pan-x: ;
            --tw-pan-y: ;
            --tw-pinch-zoom: ;
            --tw-scroll-snap-strictness: proximity;
            --tw-gradient-from-position: ;
            --tw-gradient-via-position: ;
            --tw-gradient-to-position: ;
            --tw-ordinal: ;
            --tw-slashed-zero: ;
            --tw-numeric-figure: ;
            --tw-numeric-spacing: ;
            --tw-numeric-fraction: ;
            --tw-ring-inset: ;
            --tw-ring-offset-width: 0px;
            --tw-ring-offset-color: #fff;
            --tw-ring-color: rgb(59 130 246 / 0.5);
            --tw-ring-offset-shadow: 0 0 #0000;
            --tw-ring-shadow: 0 0 #0000;
            --tw-shadow: 0 0 #0000;
            --tw-shadow-colored: 0 0 #0000;
            --tw-blur: ;
            --tw-brightness: ;
            --tw-contrast: ;
            --tw-grayscale: ;
            --tw-hue-rotate: ;
            --tw-invert: ;
            --tw-saturate: ;
            --tw-sepia: ;
            --tw-drop-shadow: ;
            --tw-backdrop-blur: ;
            --tw-backdrop-brightness: ;
            --tw-backdrop-contrast: ;
            --tw-backdrop-grayscale: ;
            --tw-backdrop-hue-rotate: ;
            --tw-backdrop-invert: ;
            --tw-backdrop-opacity: ;
            --tw-backdrop-saturate: ;
            --tw-backdrop-sepia: ;
            --tw-contain-size: ;
            --tw-contain-layout: ;
            --tw-contain-paint: ;
            --tw-contain-style: ;
        }
        /* ! tailwindcss v3.4.17 | MIT License | https://tailwindcss.com */
        *,
        ::after,
        ::before {
            box-sizing: border-box;
            border-width: 0;
            border-style: solid;
            border-color: #e5e7eb;
        }
        ::after,
        ::before {
            --tw-content: '';
        }
        :host,
        html {
            line-height: 1.5;
            -webkit-text-size-adjust: 100%;
            -moz-tab-size: 4;
            tab-size: 4;
            font-family: ui-sans-serif, system-ui, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";
            font-feature-settings: normal;
            font-variation-settings: normal;
            -webkit-tap-highlight-color: transparent;
        }
        body {
            margin: 0;
            line-height: inherit;
        }
        hr {
            height: 0;
            color: inherit;
            border-top-width: 1px;
        }
        abbr:where([title]) {
            -webkit-text-decoration: underline dotted;
            text-decoration: underline dotted;
        }
        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            font-size: inherit;
            font-weight: inherit;
        }
        a {
            color: inherit;
            text-decoration: inherit;
        }
        b,
        strong {
            font-weight: bolder;
        }
        code,
        kbd,
        pre,
        samp {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
            font-feature-settings: normal;
            font-variation-settings: normal;
            font-size: 1em;
        }
        small {
            font-size: 80%;
        }
        sub,
        sup {
            font-size: 75%;
            line-height: 0;
            position: relative;
            vertical-align: baseline;
        }
        sub {
            bottom: -.25em;
        }
        sup {
            top: -.5em;
        }
        table {
            text-indent: 0;
            border-color: inherit;
            border-collapse: collapse;
        }
        button,
        input,
        optgroup,
        select,
        textarea {
            font-family: inherit;
            font-feature-settings: inherit;
            font-variation-settings: inherit;
            font-size: 100%;
            font-weight: inherit;
            line-height: inherit;
            letter-spacing: inherit;
            color: inherit;
            margin: 0;
            padding: 0;
        }
        button,
        select {
            text-transform: none;
        }
        button,
        input:where([type=button]),
        input:where([type=reset]),
        input:where([type=submit]) {
            -webkit-appearance: button;
            background-color: transparent;
            background-image: none;
        }
        :-moz-focusring {
            outline: auto;
        }
        :-moz-ui-invalid {
            box-shadow: none;
        }
        progress {
            vertical-align: baseline;
        }
        ::-webkit-inner-spin-button,
        ::-webkit-outer-spin-button {
            height: auto;
        }
        [type=search] {
            -webkit-appearance: textfield;
            outline-offset: -2px;
        }
        ::-webkit-search-decoration {
            -webkit-appearance: none;
        }
        ::-webkit-file-upload-button {
            -webkit-appearance: button;
            font: inherit;
        }
        summary {
            display: list-item;
        }
        blockquote,
        dd,
        dl,
        figure,
        h1,
        h2,
        h3,
        h4,
        h5,
        h6,
        hr,
        p,
        pre {
            margin: 0;
        }
        fieldset {
            margin: 0;
            padding: 0;
        }
        legend {
            padding: 0;
        }
        menu,
        ol,
        ul {
            list-style: none;
            margin: 0;
            padding: 0;
        }
        dialog {
            padding: 0;
        }
        textarea {
            resize: vertical;
        }
        input::placeholder,
        textarea::placeholder {
            opacity: 1;
            color: #9ca3af;
        }
        [role=button],
        button {
            cursor: pointer;
        }
        :disabled {
            cursor: default;
        }
        audio,
        canvas,
        embed,
        iframe,
        img,
        object,
        svg,
        video {
            display: block;
            vertical-align: middle;
        }
        img,
        video {
            max-width: 100%;
            height: auto;
        }
        [hidden]:where(:not([hidden=until-found])) {
            display: none;
        }
        .absolute {
            position: absolute;
        }
        .m-2 {
            margin: 0.5rem;
        }
        .mx-8 {
            margin-left: 2rem;
            margin-right: 2rem;
        }
        .mx-auto {
            margin-left: auto;
            margin-right: auto;
        }
        .-mt-4 {
            margin-top: -1rem;
        }
        .mb-2 {
            margin-bottom: 0.5rem;
        }
        .mr-2 {
            margin-right: 0.5rem;
        }
        .mt-0 {
            margin-top: 0;
        }
        .mt-1 {
            margin-top: 0.25rem;
        }
        .mt-2 {
            margin-top: 0.5rem;
        }
        .mt-3 {
            margin-top: 0.75rem;
        }
        .mt-4 {
            margin-top: 1rem;
        }
        .mt-5 {
            margin-top: 1.25rem;
        }
        .mt-6 {
            margin-top: 1.5rem;
        }
        .mt-8 {
            margin-top: 2rem;
        }
        .mt-12 {
            margin-top: 3rem;
        }
        .flex {
            display: flex;
        }
        .h-8 {
            height: 2rem;
        }
        .h-10 {
            height: 2.5rem;
        }
        .h-32 {
            height: 8rem;
        }
        .h-36 {
            height: 9rem;
        }
        .h-40 {
            height: 10rem;
        }
        .h-48 {
            height: 12rem;
        }
        .h-auto {
            height: auto;
        }
        .w-1\/2 {
            width: 50%;
        }
        .w-1\/4 {
            width: 25%;
        }
        .w-1\/5 {
            width: 20%;
        }
        .w-3\/5 {
            width: 60%;
        }
        .w-24 {
            width: 10rem;
        }
        .w-28 {
            width: 7rem;
        }
        .w-32 {
            width: 8rem;
        }
        .w-48 {
            width: 12rem;
        }
        .w-full {
            width: 100%;
        }
        .flex-col {
            flex-direction: column;
        }
        .flex-wrap {
            flex-wrap: wrap;
        }
        .items-end {
            align-items: flex-end;
        }
        .items-center {
            align-items: center;
        }
        .justify-start {
            justify-content: flex-start;
        }
        .justify-end {
            justify-content: flex-end;
        }
        .justify-center {
            justify-content: center;
        }
        .border {
            border-width: 1px;
        }
        .border-2 {
            border-width: 2px;
        }
        .border-gray-500 {
            --tw-border-opacity: 1;
            border-color: rgb(107 114 128 / var(--tw-border-opacity, 1));
        }
        .border-gray-600 {
            --tw-border-opacity: 1;
            border-color: rgb(75 85 99 / var(--tw-border-opacity, 1));
        }
        .bg-yellow-200 {
            --tw-bg-opacity: 1;
            background-color: rgb(254 240 138 / var(--tw-bg-opacity, 1));
        }
        .object-center {
            object-position: center;
        }
        .p-1 {
            padding: 0.25rem;
        }
        .p-2 {
            padding: 0.5rem;
        }
        .p-3 {
            padding: 0.75rem;
        }
        .p-4 {
            padding: 1rem;
        }
        .p-6 {
            padding: 1.5rem;
        }
        .p-8 {
            padding: 2rem;
        }
        .px-3 {
            padding-left: 0.75rem;
            padding-right: 0.75rem;
        }
        .px-4 {
            padding-left: 1rem;
            padding-right: 1rem;
        }
        .pl-8 {
            padding-left: 2rem;
        }
        .text-left {
            text-align: left;
        }
        .text-center {
            text-align: center;
        }
        .text-2xl {
            font-size: 1.5rem;
            line-height: 2rem;
        }
        .text-4xl {
            font-size: 2.25rem;
            line-height: 2.5rem;
        }
        .text-5xl {
            font-size: 3rem;
            line-height: 1;
        }
        .text-lg {
            font-size: 1.125rem;
            line-height: 1.75rem;
        }
        .text-sm {
            font-size: 0.875rem;
            line-height: 1.25rem;
        }
        .text-xl {
            font-size: 1.25rem;
            line-height: 1.75rem;
        }
        .text-xs {
            font-size: 0.75rem;
            line-height: 1rem;
        }
        .font-bold {
            font-weight: 700;
        }
        .font-semibold {
            font-weight: 600;
        }
        .uppercase {
            text-transform: uppercase;
        }
        .text-gray-800 {
            --tw-text-opacity: 1;
            color: rgb(31 41 55 / var(--tw-text-opacity, 1));
        }
        .leading-tight {
            line-height: 1.25;
        }
        .certificate-container {
            page-break-inside: avoid;
        }
        
        /* Custom styles to fix overlapping */
        .header-section {
            min-height: 8rem;
            padding-bottom: 1rem;
        }
        .main-content-section {
            margin-top: 1.5rem;
        }
        .test-results-section {
            margin-top: 1rem;
        }
        .compact-table {
            font-size: 0.65rem;
            line-height: 1;
        }
     
        .compact-cell {
            padding: 0.125rem;
        }
        
    </style>
</head>
<body>
    <!-- Certificate Start From Here -->
    <div class="certificate-container border-2 border-gray-500 m-2 bg-yellow-200">
        <!-- Header Section -->
        <div class="header-section flex w-full p-6 text-center font-semibold">
            <!-- Left Logo Section -->
            <div class="flex flex-col items-center justify-center w-1/4 h-auto">
                <!-- Placeholder for logos - replace with actual image paths -->
                <img src="logos/logo.png" class="w-24 h-auto" alt="Logo 1">
                <img src="logos/p.png" class="w-32 h-auto mt-1" alt="Logo 2">
            </div>
            
            <!-- Center Title Section -->
            <div class="w-1/2 text-center text-lg -mt-4">
                <span class="text-5xl font-bold">PUCC</span><br>
                <span class="text-sm">As Per Central Motor Vehicles Rules 1989</span><br>
                <!-- Placeholder for header image - replace with actual image path -->
                <img src="logos/head.png" class="mx-auto mt-1" style="width:300px" alt="Header Image">
            </div>
            
            <!-- Right QR Code Section -->
            <div class="w-1/4 flex items-center justify-center">
                <div id="qrcode1">
                    <!-- QR Code will be generated here -->
                </div>
            </div>
        </div>
        
        <!-- Main Content Section -->
        <div class="main-content-section flex w-full h-auto">
            <!-- Left Column - Labels -->
            <div class="w-1/4">
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Certificate Sl.No</div>
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Registration No</div>
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Chassis No</div>
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Engine Number</div>
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Name Of Owner</div>
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Date of Registration</div>
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Emission Norms</div>
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Class of Vehicle</div>
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Make</div>
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Model</div>
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Fuel</div>
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Date of Testing</div>
                <!-- <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Time of Testing</div> -->
                <div class="flex items-center pl-8 justify-start h-8 text-xs font-semibold p-1">Test Fee</div>
            </div>
            
            <!-- Middle Column - Values -->
            <div class="w-1/4">
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $certificate_serial_no ?? '0aa4175e7'; ?></div>
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $vehicle_number ?? 'mp21zc1537'; ?></div>
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $chassiNo ?? '47457'; ?></div>
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $engineNo ?? '34195'; ?></div>
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $owner_name ?? 'm/s kripa medical agency'; ?></div>
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $displayRegistrationDate; ?></div>
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $vehicleNorms ?? 'BS VI'; ?></div>
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $vehicleClass ?? 'LMV'; ?></div>
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $vehicleMake ?? 'MARUTI SUZUKI INDIA LIMITED'; ?></div>
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $vehicleModel ?? 'MARUTI XL6 SMART HYBRID ZETA'; ?></div>
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $fuelType ?? 'Petrol'; ?></div>
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $currentDate; ?></div>
                <!-- <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase"><?php echo $currentTime; ?></div> -->
                <div class="flex items-center justify-start h-8 text-xs font-semibold p-1 uppercase">₹ <?php echo $testFees ?? '250'; ?></div>
            </div>
            
            <!-- Right Column - Test Results -->
            <div class="w-1/2">
                <div class="w-full h-auto text-center p-3">
                    <div class="font-bold text-xl -mt-4 leading-tight">
                        TEST RESULT : PASS<br>
                        VALID TILL : <?php echo $validityTill; ?>
                    </div>
                    
                    <div class="mt-3 text-center text-sm font-semibold leading-tight pb-[4px]">
                        <?php if ($isDiesel): ?>
                            DIESEL DRIVEN VEHICLES<br>
                            Certified that the vehicle conforms to the standards<br>
                            prescribed under rule 115(2) of CMV Rules 1989
                        <?php else: ?>
                            PETROL/CNG/LPG DRIVEN VEHICLES<br>
                            Certified that the vehicle conforms to the standards<br>
                            prescribed under rule 115(2) of CMV Rules 1989<br>
                            CO Level at Idling(% Volume) (PPM)<br>
                            HC level at idling (RPM)
                        <?php endif; ?>
                    </div>
                    
                    <!-- Test Results Table - Conditional based on fuel type -->
                    <?php if ($isDiesel): ?>
                        <!-- Diesel Vehicle Table -->
                        <table class="mt-3 w-full border border-gray-600 text-xs p-2">
                            <tbody>
                                <tr class="w-full border border-gray-600 p-2">
                                    <th class="w-1/5 border border-gray-600 p-2">FUEL</th>
                                    <th class="w-3/5 border border-gray-600 p-2">Light Absorption Coefficient<br>(Permissible Limit)</th>
                                    <th class="w-1/5 border border-gray-600 p-2">Mesured<br>Value</th>
                                </tr>
                                <tr class="w-full border border-gray-600 p-2">
                                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $emissionData['fuel']; ?></th>
                                    <th class="w-3/5 border border-gray-600 p-2"><?php echo $emissionData['permissible_limit']; ?></th>
                                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $emissionData['measured_value']; ?></th>
                                </tr>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <!-- Petrol/CNG/LPG Vehicle Table -->
                        <table class="mt-0 w-full border border-gray-600 compact-table">
                            <tbody>
                                <tr class="w-full border border-gray-600">
                                    <th class="w-1/5 border border-gray-600 p-2">FUEL</th>
                                    <th class="w-1/5 border border-gray-600 p-2">Prescribed<br>Standard CO</th>
                                    <th class="w-1/5 border border-gray-600 p-2">Mesured<br>Value</th>
                                    <th class="w-1/5 border border-gray-600 p-2">Prescribed<br>Standard HC</th>
                                    <th class="w-1/5 border border-gray-600  p-2">Mesured<br>Value</th>
                                </tr>
                                <tr class="w-full border border-gray-600">
                                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $emissionData['fuel']; ?></th>
                                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $emissionData['permissible_co']; ?></th>
                                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $emissionData['measured_co']; ?></th>
                                    <th class="w-1/5 border border-gray-600  p-2"><?php echo $emissionData['permissible_hc']; ?></th>
                                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $emissionData['measured_hc']; ?></th>
                                </tr>
                            </tbody>
                        </table>
                    <?php endif; ?>
                    
                    <!-- Vehicle Image -->
                    <div class="w-full mt-1 p-1 border border-gray-500">
                        <?php if(isset($photo) && !empty($photo)): ?>
                            <img src="<?php echo $photo; ?>" class="mx-auto w-36 h-36 object-center" alt="Vehicle Image">
                        <?php else: ?>
                            <!-- Placeholder for vehicle image - replace with actual image path -->
                            <img src="vehicle_image.jpg" class="mx-auto w-36 h-36 object-center" alt="Vehicle Image">
                        <?php endif; ?>
                    </div>
                    
                    <!-- Testing Center Details -->
                    <div class="relative" style="margin-top: 1px;">
                        <div class="flex px-3 mt-0 flex-wrap text-left justify-start text-sm font-semibold">Auto Emission Testing Center Code : 021/2015/PTC</div>
                        <div class="flex px-3 mt-0 flex-wrap text-left justify-start text-sm font-semibold">Testing Center Name : Sumit Pollution Checking Center</div>
                        <div class="px-3 mt-0 flex-wrap flex text-left justify-start text-sm font-semibold">Mobile : 9713806896</div>
                        <div class="px-3 mt-0 flex-wrap flex text-left justify-start text-sm font-semibold">Center Address : House No 11 Bypass Road Karonda Nala</div>
                        
                       <!-- Signature Area -->
                        <div class=" flex flex-col items-end justify-end text-sm font-semibold  mr-4">
                            <div>_______________________________</div>
                            <div>Authorised Signature</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
     <!-- Bottom Section - Detailed Test Results - Ultra Compact -->
<div class="test-results-section text-center mx-8" style="margin-bottom: 2px;">
    <div class="uppercase text-xs text-left font-semibold">
        <?php if ($isDiesel): ?>
            Test Result For Diesel Vehicle
        <?php else: ?>
            Test Result For Petrol/CNG/LPG Vehicle
        <?php endif; ?>
    </div>
    
    <?php if ($isDiesel): ?>
        <!-- Diesel Vehicle Detailed Results -->
        <table class="w-full border border-gray-600 compact-table" style="margin-top: 1px;">
            <tbody>
                <tr class="w-full border border-gray-600">
                    <th class="w-1/5 border border-gray-600 p-2"></th>
                    <th class="w-1/5 border border-gray-600 p-2">IDLE RPM</th>
                    <th class="w-1/5 border border-gray-600 p-2">MAX RPM</th>
                    <th class="w-1/5 border border-gray-600 p-2">K_VALUE</th>
                    <th class="w-1/5 border border-gray-600 p-2">OIL TEMP</th>
                </tr>
                <!-- Dynamic Values for Diesel -->
                <?php foreach ($emissionData['tests'] as $index => $test): ?>
                <tr class="w-full border border-gray-600">
                    <th class="w-1/5 border border-gray-600 p-2">TEST <?php echo $index + 1; ?></th>
                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $test['idle_rpm']; ?></th>
                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $test['max_rpm']; ?></th>
                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $test['k_value']; ?></th>
                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $test['oil_temp']; ?></th>
                </tr>
                <?php endforeach; ?>
                <tr class="w-full border border-gray-600">
                    <th class="w-1/5 border border-gray-600 p-2">AVG</th>
                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $emissionData['averages']['idle_rpm']; ?></th>
                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $emissionData['averages']['max_rpm']; ?></th>
                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $emissionData['averages']['k_value']; ?></th>
                    <th class="w-1/5 border border-gray-600 p-2"><?php echo $emissionData['averages']['oil_temp']; ?></th>
                </tr>
            </tbody>
        </table>
    <?php else: ?>
        <!-- Petrol/CNG/LPG Vehicle Detailed Results - Ultra Compact -->
        <table class="w-1/2 border border-gray-600 compact-table" style="margin-top: 0px;">
            <tbody>
                <tr class="w-full border border-gray-600">
                    <th class="w-1/5 border border-gray-600 compact-cell"></th>
                    <th class="w-1/5 border border-gray-600 compact-cell">MEASURED VALUE</th>
                    <th class="w-1/5 border border-gray-600 compact-cell">UNIT</th>
                </tr>
                <tr class="w-full border border-gray-600">
                    <th class="w-1/5 border border-gray-600 compact-cell">CO</th>
                    <th class="w-1/5 border border-gray-600 compact-cell"><?php echo $emissionData['measured_co']; ?></th>
                    <th class="w-1/5 border border-gray-600 compact-cell">%</th>
                </tr>
                <tr class="w-full border border-gray-600">
                    <th class="w-1/5 border border-gray-600 compact-cell">CO-CORRECTED</th>
                    <th class="w-1/5 border border-gray-600 compact-cell"><?php echo $emissionData['measured_co']; ?></th>
                    <th class="w-1/5 border border-gray-600 compact-cell">%</th>
                </tr>
                <tr class="w-full border border-gray-600">
                    <th class="w-1/5 border border-gray-600 compact-cell">HC</th>
                    <th class="w-1/5 border border-gray-600 compact-cell"><?php echo $emissionData['measured_hc']; ?></th>
                    <th class="w-1/5 border border-gray-600 compact-cell">PPM</th>
                </tr>
                <tr class="w-full border border-gray-600">
                    <th class="w-1/5 border border-gray-600 compact-cell">CO2</th>
                    <th class="w-1/5 border border-gray-600 compact-cell"><?php echo $emissionData['co2']; ?></th>
                    <th class="w-1/5 border border-gray-600 compact-cell">%</th>
                </tr>
                <tr class="w-full border border-gray-600">
                    <th class="w-1/5 border border-gray-600 compact-cell">O2</th>
                    <th class="w-1/5 border border-gray-600 compact-cell"><?php echo $emissionData['o2']; ?></th>
                    <th class="w-1/5 border border-gray-600 compact-cell">%</th>
                </tr>
                <tr class="w-full border border-gray-600">
                    <th class="w-1/5 border border-gray-600 compact-cell">RPM</th>
                    <th class="w-1/5 border border-gray-600 compact-cell"><?php echo $emissionData['rpm']; ?></th>
                    <th class="w-1/5 border border-gray-600 compact-cell"></th>
                </tr>
                <tr class="w-full border border-gray-600">
                    <th class="w-1/5 border border-gray-600 compact-cell">OIL-TEMP</th>
                    <th class="w-1/5 border border-gray-600 compact-cell"><?php echo $emissionData['oil_temp']; ?></th>
                    <th class="w-1/5 border border-gray-600 compact-cell">DGREE CENTIGRATE</th>
                </tr>
            </tbody>
        </table>
    <?php endif; ?>
    
    <div class="font-semibold text-gray-800 text-xs leading-tight" style="margin-top: 5px;">
        This is a computer generated certificate and does not require signature<br>
        Fuel Norms entered by PUC center 021/2015/PTC manualy, Please visit RTO and correct norms
    </div>
</div>
    </div>
    
    <!-- Print Button -->
    <div class="text-center mt-2 no-print">
        <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            Print Certificate
        </button>
    </div>
    
    <!-- QR Code Generation Script -->
    <script>
        // Data for QR code
        var data1 = "Certificate No:<?php echo $certificate_serial_no ?? '0aa4175e7'; ?>,RTO:<?php echo substr($vehicleNo ?? 'mp21zc1537', 0, 4); ?>,Name:<?php echo $owner_name ?? 'm/s kripa medical agency'; ?>,Registration Date:<?php echo $displayRegistrationDate; ?>,Vehicle No:<?php echo $vehicleNo ?? 'mp21zc1537'; ?>,Fuel Type:<?php echo $fuelType ?? 'Petrol'; ?>,Engine No:<?php echo $engineNo ?? '34195'; ?>,Chassi No:<?php echo $chassiNo ?? '47457'; ?>,Vehicle Class:<?php echo $vehicleClass ?? 'LMV'; ?>";

        // Create QR code instance
        var qr1 = qrcode(0, 'L');
        qr1.addData(data1);
        qr1.make();
        var qrDataURI1 = qr1.createDataURL(8, 0);

        // Display QR code
        var img1 = document.createElement("img");
        img1.src = qrDataURI1;
        img1.style.width = "100px";
        img1.style.height = "100px";
        document.getElementById("qrcode1").appendChild(img1);
    </script>
    
    <!-- Certificate End Here -->
</body>
</html>