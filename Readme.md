# MedConnect 🩺

**A Smart Telemedicine Solution for Remote Healthcare**

MedConnect is a web-based telemedicine and remote patient monitoring platform. It bridges the gap between doctors and patients by combining real-time IoT vital sign tracking, digital prescriptions, appointment scheduling, direct messaging, and an integrated AI health assistant.

---

## ✨ Key Features

### For Patients
* **Real-Time IoT Health Monitoring:** Automatically syncs live vital signs—including body temperature, heart rate, SpO2, and live ECG waveforms—from an ESP32 hardware setup.
* **Manual Health Logging:** Option to manually record daily metrics like blood pressure, glucose levels, and stress levels.
* **AI Health Assistant:** Built-in chat interface powered by Google's Gemini API for quick health-related questions and guidance.
* **Appointments & Prescriptions:** Book appointments with doctors, view consultation statuses, and access digital prescriptions.
* **Direct Messaging:** Chat directly with doctors and share photos or medical updates.

### For Doctors
* **Appointment Management:** Review incoming consultation requests and accept or decline appointments from a unified dashboard.
* **Patient Records & Vitals:** View patient profiles, medical histories, and logged health metrics.
* **Digital Prescriptions:** Create and assign medication schedules with dosage, frequency, duration, and custom instructions.
* **Availability & Messaging:** Set available consultation slots and communicate directly with accepted patients.

---

## 🛠️ Tech Stack

* **Frontend:** HTML5, CSS3, Bootstrap 4/5, JavaScript (jQuery, Chart.js)
* **Backend:** PHP (Session-based authentication, MySQLi)
* **Database:** MySQL (Web app storage) & Firebase Realtime Database (IoT sensor stream)
* **AI Integration:** Google Gemini 2.0 Flash API
* **Hardware / IoT:** ESP32 Microcontroller, MAX30105 (Pulse Oximeter & Heart Rate), MLX90614 (Infrared Temperature), Analog ECG Sensor

---

## 🚀 Getting Started

### Prerequisites
* A local server environment like **XAMPP**, **WAMP**, or **MAMP** (PHP 7.4+ and MySQL)
* **Arduino IDE** (if setting up the ESP32 hardware)
* A **Google Gemini API Key** and a **Firebase Realtime Database** URL

### 1. Web Application Setup
1. **Clone the repository** into your server's root directory (e.g., `htdocs` for XAMPP):
   ```bash
   git clone https://github.com
   ```
2. **Database Configuration:**
   * Open phpMyAdmin and create a new database (e.g., `medconnect`).
   * Import the provided SQL schema (`users`, `messages`, `health_metrics`, `appointments`, `availability`, `prescriptions`).
   * Update your database credentials in `db.php`.
3. **API Keys:**
   * Open `ai.php` and replace the placeholder API key with your own Google Gemini API key.
   * Ensure `fetch_data.php` points to your Firebase Realtime Database endpoint.

### 2. IoT Hardware Setup (Optional)
If you are using the physical sensor module:
1. Connect the **MAX30105** and **MLX90614** sensors via I2C (`SDA -> GPIO 21`, `SCL -> GPIO 22`) and the **ECG sensor** to `GPIO 34` on your ESP32.
2. Open the `.ino` firmware file in the Arduino IDE.
3. Update the Wi-Fi credentials (`ssid`, `password`) and your `firebaseHost` domain.
4. Install the required libraries (`ArduinoJson`, `SparkFun MAX3010x`, `Adafruit MLX90614`) and flash the code to your ESP32.

---

## 📄 License
This project is open-source and available under the [MIT License](LICENSE).
