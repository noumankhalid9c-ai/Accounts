# Madina Shareef Travel & Accounts ERP - Desktop Software Guide

This application is now fully configured to run as a **Native Desktop Software** on Windows while keeping your **Data 100% Safe Online** in the cloud.

---

## 🚀 Quick Start (1-Click Desktop Setup)

### Step 1: Create Your Desktop Shortcut (One-Time)
1. Go to the project folder (`d:\Mact\laravel_app`).
2. Double-click **`Create-Desktop-Shortcut.bat`**.
3. A branded desktop shortcut named **"Madina Shareef ERP"** will appear on your Windows Desktop with the company logo.

### Step 2: Launch and Use the Software Anytime
- Simply double-click the **"Madina Shareef ERP"** shortcut on your Windows desktop.
- The software will automatically:
  - Start the application engine in the background silently (no black CMD windows).
  - Open a dedicated, full-screen **Desktop Software Window** with your logo, clean navigation, and no browser URL bar or tabs.

### Step 3: Closing the Software
- Simply close the window like any normal desktop software.
- If you wish to completely stop the background engine, double-click **`Stop-Desktop-App.bat`**.

---

## ☁️ How to Connect to Online Cloud Database (Data Safe Online)

By default, the software connects to your local database (`127.0.0.1`). When you want your data saved **online in the cloud**:

1. Open your `.env` file in `d:\Mact\laravel_app\.env`.
2. Update the database section to point to your online server:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=your-cloud-domain-or-server-ip.com
   DB_PORT=3306
   DB_DATABASE=your_cloud_database_name
   DB_USERNAME=your_cloud_db_user
   DB_PASSWORD=YourSecureCloudPassword123!
   ```
3. Save the file.
4. **Benefit**:
   - Every invoice, ticket, passenger, and voucher entered in this desktop software is saved in real-time to your cloud server.
   - If your computer is lost, damaged, or Windows crashes, **0% data is lost**.
   - You can copy this folder to 5 different staff computers; all staff will see each other's updates live through the cloud database!

---

## 📱 Alternative: Install via Chrome / Edge (PWA)
The system also includes modern Progressive Web App (PWA) support:
1. Open `http://127.0.0.1:8000` (or your live domain) in Google Chrome or Microsoft Edge.
2. An **"Install App"** icon will appear on the right side of the address bar.
3. Click **Install**.
4. Windows will register the software in your Start Menu and Desktop as a native Windows App.

---

## 🛠️ Files Included in Desktop Suite:
- **`Launch-Desktop-App.vbs`**: Silent background launcher (runs with zero console flash).
- **`Launch-Desktop-App.bat`**: Desktop engine & browser launcher script.
- **`Create-Desktop-Shortcut.bat`**: Creates the Windows desktop shortcut.
- **`Stop-Desktop-App.bat`**: Cleanly stops background server processes.
- **`public/manifest.json`**: Desktop software configuration and metadata.
- **`public/sw.js`**: Background service worker for desktop window integration.
- **`public/assets/icons/`**: High-resolution application icons (64x64 to 512x512).
