<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle POST request to store sensor data from ESP32 (auto-track)
// Only measure: Temperature, ECG Data, SpO2 Level, Heart Rate
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['auto_track'])) {
    // Retrieve sensor data from the POST request
    $temperature = $_POST['temperature'];
    $ecg_data = $_POST['ecg_data'];
    $spo2_level = $_POST['spo2_level'];
    $heart_rate = $_POST['heart_rate'];

    // Check if a record for today already exists for this user
    $check_sql = "SELECT id FROM health_metrics WHERE user_id = ? AND DATE(timestamp) = CURDATE() LIMIT 1";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows > 0) {
        // Update the existing record for today
        $row = $result->fetch_assoc();
        $id = $row['id'];
        $sql = "UPDATE health_metrics 
                SET temperature = ?, ecg_data = ?, spo2_level = ?, heart_rate = ? 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("dsddi", $temperature, $ecg_data, $spo2_level, $heart_rate, $id);
    } else {
        // Insert a new record
        $sql = "INSERT INTO health_metrics (user_id, temperature, ecg_data, spo2_level, heart_rate)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("idsdd", $user_id, $temperature, $ecg_data, $spo2_level, $heart_rate);
    }

    if ($stmt->execute()) {
        echo json_encode(['status' => 'success']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error]);
    }
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['manual_entry'])) {
    // Retrieve manual data from POST
    $temperature = $_POST['temperature'];
    $blood_pressure = $_POST['blood_pressure'];
    $stress_level = $_POST['stress_level'];
    $ecg_data = $_POST['ecg_data'];
    $glucose_level = $_POST['glucose_level'];
    $spo2_level = $_POST['spo2_level'];
    $heart_rate = $_POST['heart_rate'];

    // Check if a record for today already exists for this user
    $check_sql = "SELECT * FROM health_metrics WHERE user_id = ? AND DATE(timestamp) = CURDATE() LIMIT 1";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows > 0) {
        // Update the existing record for today—only change fields if a manual value is provided,
        // otherwise keep the current value.
        $row = $result->fetch_assoc();
        $id = $row['id'];
        $temperature = ($temperature !== '') ? $temperature : $row['temperature'];
        $blood_pressure = ($blood_pressure !== '') ? $blood_pressure : $row['blood_pressure'];
        $stress_level = ($stress_level !== '') ? $stress_level : $row['stress_level'];
        $ecg_data = ($ecg_data !== '') ? $ecg_data : $row['ecg_data'];
        $glucose_level = ($glucose_level !== '') ? $glucose_level : $row['glucose_level'];
        $spo2_level = ($spo2_level !== '') ? $spo2_level : $row['spo2_level'];
        $heart_rate = ($heart_rate !== '') ? $heart_rate : $row['heart_rate'];

        $sql = "UPDATE health_metrics 
                SET temperature = ?, blood_pressure = ?, stress_level = ?, ecg_data = ?, glucose_level = ?, spo2_level = ?, heart_rate = ? 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("dsssdiii", $temperature, $blood_pressure, $stress_level, $ecg_data, $glucose_level, $spo2_level, $heart_rate, $id);
    } else {
        // Insert a new record with the manual entry data
        $sql = "INSERT INTO health_metrics (user_id, temperature, blood_pressure, stress_level, ecg_data, glucose_level, spo2_level, heart_rate)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("idsssdii", $user_id, $temperature, $blood_pressure, $stress_level, $ecg_data, $glucose_level, $spo2_level, $heart_rate);
    }

    if ($stmt->execute()) {
        echo "<script>alert('Data submitted successfully!');</script>";
    } else {
        echo "<script>alert('Error: " . $conn->error . "');</script>";
    }
}

$data_query = $conn->query("SELECT * FROM health_metrics WHERE user_id = $user_id ORDER BY timestamp DESC LIMIT 1");
$health_data = $data_query->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Records</title>
    <link rel="icon" type="image/png" href="mc.png">
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="styles/htrack.css">
</head>

<body>
    <div class="container-fluid py-4">
        <h1 class="text-center mb-4">Health Monitoring</h1>
        <!-- Toggle between Auto-Track and Manual Entry -->
        <div class="text-center mb-4">
            <button id="autoTrackBtn" class="btn btn-primary">Auto Track</button>
            <button id="manualEntryBtn" class="btn btn-secondary">Manual Entry</button>
        </div>

        <!-- Auto-Track Section -->
        <div id="autoTrackSection">
            <?php if ($health_data): ?>
                <div class="text-center mb-4">
                    <h2>Real-Time Health Monitoring</h2>
                </div>
                <!-- Health Metrics Cards (blood pressure removed) -->
                <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-4 mb-4">
                    <!-- Temperature Card -->
                    <div class="col">
                        <div class="card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="icon">
                                    <img src="assets/icons/tempreture.png" alt="Temperature Icon">
                                </div>
                                <div>
                                    <h5 class="card-title" id="temperatureValue">
                                        <?php echo htmlspecialchars($health_data['temperature']); ?> °C
                                    </h5>
                                    <p class="card-text">Temperature</p>
                                    <input type="number" step="0.01" class="form-control manual-input" id="temperatureInput"
                                        placeholder="Enter Temperature">
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- SpO2 Level Card -->
                    <div class="col">
                        <div class="card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="icon">
                                    <img src="assets/icons/spo2.png" alt="SpO2 Icon">
                                </div>
                                <div>
                                    <h5 class="card-title" id="spo2Value">
                                        <?php echo htmlspecialchars($health_data['spo2_level']); ?>%
                                    </h5>
                                    <p class="card-text">SpO2 Level</p>
                                    <input type="number" class="form-control manual-input" id="spo2Input"
                                        placeholder="Enter SpO2 Level">
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Heart Rate Card -->
                    <div class="col">
                        <div class="card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="icon">
                                    <img src="assets/icons/heart.png" alt="Heart Rate Icon">
                                </div>
                                <div>
                                    <h5 class="card-title" id="heartRateValue">
                                        <?php echo htmlspecialchars($health_data['heart_rate'] ?? 'N/A'); ?> BPM
                                    </h5>
                                    <p class="card-text">Heart Rate</p>
                                    <input type="number" class="form-control manual-input" id="heartRateInput"
                                        placeholder="Enter Heart Rate">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ECG Data Chart Section -->
                <div class="row mb-4">
                    <div class="col-12 col-md-6">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="icon">
                                        <img src="assets/icons/ecg.png" alt="ECG Icon">
                                    </div>
                                    <h4 class="card-title mb-0">ECG Data</h4>
                                </div>
                                <canvas id="ecgChart" style="width: 100%; height: 200px;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning text-center">
                    No health data available for this user.
                </div>
            <?php endif; ?>
        </div>

        <!-- Manual Entry Section (hidden by default) -->
        <div id="manualEntrySection" style="display: none;">
            <form method="POST" action="">
                <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4 mb-4">
                    <!-- Temperature Input -->
                    <div class="col">
                        <div class="card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="icon">
                                    <img src="assets/icons/tempreture.png" alt="Temperature Icon">
                                </div>
                                <div>
                                    <h5 class="card-title">Temperature (°C)</h5>
                                    <input type="number" step="0.01" class="form-control" name="temperature"
                                        placeholder="Enter Temperature">
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Blood Pressure Input (manual entry includes this) -->
                    <div class="col">
                        <div class="card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="icon">
                                    <img src="assets/icons/bloodpresure.png" alt="Blood Pressure Icon">
                                </div>
                                <div>
                                    <h5 class="card-title">Blood Pressure (mmHg)</h5>
                                    <input type="text" class="form-control" name="blood_pressure"
                                        placeholder="Enter Blood Pressure">
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- SpO2 Level Input -->
                    <div class="col">
                        <div class="card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="icon">
                                    <img src="assets/icons/spo2.png" alt="SpO2 Icon">
                                </div>
                                <div>
                                    <h5 class="card-title">SpO2 Level (%)</h5>
                                    <input type="number" class="form-control" name="spo2_level"
                                        placeholder="Enter SpO2 Level">
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Stress Level Input (Dropdown) -->
                    <div class="col">
                        <div class="card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="icon">
                                    <img src="assets/icons/stress.png" alt="Stress Icon">
                                </div>
                                <div>
                                    <h5 class="card-title">Stress Level</h5>
                                    <select class="form-control" name="stress_level">
                                        <option value="">Select Stress Level</option>
                                        <option value="Low">Low</option>
                                        <option value="Medium">Medium</option>
                                        <option value="High">High</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Glucose Level Input -->
                    <div class="col">
                        <div class="card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="icon">
                                    <img src="assets/icons/glucose.png" alt="Glucose Icon">
                                </div>
                                <div>
                                    <h5 class="card-title">Glucose Level (mg/dL)</h5>
                                    <input type="number" step="0.01" class="form-control" name="glucose_level"
                                        placeholder="Enter Glucose Level">
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- ECG Data Input -->
                    <div class="col">
                        <div class="card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="icon">
                                    <img src="assets/icons/ecg.png" alt="ECG Icon">
                                </div>
                                <div>
                                    <h5 class="card-title">ECG Data</h5>
                                    <input type="text" class="form-control" name="ecg_data"
                                        placeholder="Enter ECG Data">
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Heart Rate Input -->
                    <div class="col">
                        <div class="card h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="icon">
                                    <img src="assets/icons/heart.png" alt="Heart Rate Icon">
                                </div>
                                <div>
                                    <h5 class="card-title">Heart Rate (BPM)</h5>
                                    <input type="number" class="form-control" name="heart_rate"
                                        placeholder="Enter Heart Rate">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="submit" name="manual_entry" class="btn btn-primary">Submit</button>
            </form>
        </div>

        <!-- Connection Error Message -->
        <div id="connectionError" class="connection-error" style="display: none;">
            Failed to connect to ESP32. Please check the connection.
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle between Auto-Track and Manual Entry
        document.getElementById('autoTrackBtn').addEventListener('click', function () {
            document.getElementById('autoTrackSection').style.display = 'block';
            document.getElementById('manualEntrySection').style.display = 'none';
        });
        document.getElementById('manualEntryBtn').addEventListener('click', function () {
            document.getElementById('autoTrackSection').style.display = 'none';
            document.getElementById('manualEntrySection').style.display = 'block';
        });

        // ECG Data Chart
        var ctx = document.getElementById('ecgChart').getContext('2d');
        var ecgData = <?php echo json_encode(explode(',', $health_data['ecg_data'])); ?>;
        var ecgChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: Array.from({ length: ecgData.length }, (_, i) => i),
                datasets: [{
                    label: 'ECG Data',
                    data: ecgData,
                    borderColor: 'rgba(75, 192, 192, 1)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderWidth: 2,
                    fill: false,
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { title: { display: true, text: 'Time' } },
                    y: { title: { display: true, text: 'Amplitude' } }
                }
            }
        });

        // Function to fetch sensor data from fetch_data.php and update the UI
        function fetchData() {
            fetch('fetch_data.php')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Update UI elements
                        document.getElementById('heartRateValue').textContent = data.heart_rate + ' BPM';
                        document.getElementById('temperatureValue').textContent = data.temperature + ' °C';
                        document.getElementById('spo2Value').textContent = data.spo2_level + '%';

                        // Update ECG Chart (assuming ecg_data is a comma-separated string)
                        ecgChart.data.datasets[0].data = data.ecg_data.split(',').map(Number);
                        ecgChart.update();
                        document.getElementById('connectionError').style.display = 'none';

                        // Prepare data for auto-track storage
                        var formData = new FormData();
                        formData.append('auto_track', '1');
                        formData.append('temperature', data.temperature);
                        formData.append('ecg_data', data.ecg_data);
                        formData.append('spo2_level', data.spo2_level);
                        formData.append('heart_rate', data.heart_rate);

                        // Post the fetched sensor data to store/update in the database
                        fetch(window.location.href, {
                            method: 'POST',
                            body: formData,
                            credentials: 'same-origin'
                        })
                        .then(response => response.json())
                        .then(result => {
                            console.log("Auto-track data stored:", result);
                        })
                        .catch(error => {
                            console.error("Error storing auto-track data:", error);
                        });
                    } else {
                        document.getElementById('connectionError').style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error fetching data:', error);
                    document.getElementById('connectionError').style.display = 'block';
                });
        }

        // Set up to call fetchData every 1000 milliseconds (1 second)
        setInterval(fetchData, 1000);
    </script>
</body>

</html>
