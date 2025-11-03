# 🛡️ PhishGuard: A Web-Based Phishing Email Detection System  

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Python](https://img.shields.io/badge/Python-3776AB?style=for-the-badge&logo=python&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![Machine Learning](https://img.shields.io/badge/ML-Logistic%20Regression-brightgreen?style=for-the-badge)

---

## 📘 Overview  

**PhishGuard** is a **web-based phishing email detection system** that combines **Machine Learning (ML)** and **rule-based analysis** to detect potentially harmful emails.  
It scans email text and embedded URLs, evaluates risk indicators, and classifies the threat level as **Low**, **Medium**, or **High**.  

---

## 🚀 Features  

| Feature | Description |
|----------|-------------|
| 🔍 **Email Scanning** | Analyzes text and URLs to detect phishing patterns. |
| 🤖 **Machine Learning Integration** | Uses Logistic Regression trained on phishing datasets. |
| ⚙️ **Rule-Based Detection** | Identifies suspicious links, domains, and keywords. |
| 🧾 **Threat Classification** | Displays overall risk level with reason breakdowns. |
| 🔐 **User Authentication** | Includes OTP email verification and password encryption. |
| 📊 **Threat Analytics Dashboard** | Tracks historical scans and threat levels. |
| 👤 **Profile Management** | Update username and password securely. |

---

## 🧠 System Architecture  

```text
+---------------------------+
|       Web Interface       |
|   (HTML, CSS, JS, PHP)    |
+------------+--------------+
             |
             v
+---------------------------+
|  PHP Logic (scan.php)     |
|  - Extract email content  |
|  - Run predict.py (ML)    |
|  - Rule-based scoring     |
+------------+--------------+
             |
             v
+---------------------------+
|  Python ML Model          |
|  - TF-IDF Vectorizer      |
|  - Logistic Regression    |
|  - Outputs risk score     |
+------------+--------------+
             |
             v
+---------------------------+
|  MySQL Database           |
|  - Users, Scans, Results  |
+---------------------------+
```

---

## ⚙️ Tech Stack  

| Component | Technology |
|------------|-------------|
| **Frontend** | HTML, CSS, Bootstrap, JavaScript |
| **Backend** | PHP 8.x |
| **Database** | MySQL |
| **Machine Learning** | Python (Scikit-learn, Pandas, NumPy, Joblib) |
| **Server** | XAMPP (Apache + MySQL + PHP) |
| **Model** | Logistic Regression with TF-IDF |
| **Security** | OTP Email Verification, Password Hashing |

---

## 🧩 Modules Overview  

<details>
<summary>🔐 1. Login & Registration</summary>

- Secure user authentication with `password_hash()`  
- Email OTP verification before first login  
- Session timeout handling for security  
</details>

<details>
<summary>📧 2. Email Scanning</summary>

- Paste or upload email text for scanning  
- System extracts URLs and keywords  
- Passes content to Python model (`predict.py`) for classification  
</details>

<details>
<summary>🧠 3. Threat Analysis</summary>

- ML and rule-based combined scoring  
- Classifies results as **Low / Medium / High**  
- Displays reasons and recommendations  
</details>

<details>
<summary>📊 4. Dashboard</summary>

- Displays past scans with timestamps  
- Visual threat analytics (bar & line graphs)  
- Modal pop-up for full email details  
</details>

<details>
<summary>👤 5. Profile Management</summary>

- Update username and password  
- Logout confirmation modal  
</details>

---

## 🤖 Machine Learning  

### 🧩 Training (`train_model.py`)  
- Uses **TF-IDF vectorization** and **Logistic Regression**.  
- Dataset includes synthetic + collected phishing emails.  
- Exports:
  - `phish_model.pkl` → trained model  
  - `vectorizer.pkl` → feature vectorizer  

### 🔍 Prediction (`predict.py`)  
- Loads saved model and vectorizer.  
- Returns JSON output to PHP:  
```json
{
  "prediction": 1,
  "score": 0.84,
  "reasons": [
    "Phishing keywords detected: verify, login, account",
    "Suspicious URL structure found"
  ]
}
```

---

## 📁 Folder Structure  

```bash
phishguard/
│
├── includes/
│   ├── db.php
│   └── mailer.php
│
├── ml/
│   ├── train_model.py
│   ├── predict.py
│   ├── phish_model.pkl
│   └── vectorizer.pkl
│
├── dashboard.php
├── scan.php
├── login.php
├── register.php
├── profile.php
└── index.php
```

---

## 🧪 How to Run  

### 🔧 Requirements  
- XAMPP (Apache + MySQL + PHP 8+)  
- Python 3.10+  
- Required Python packages:
  ```bash
  pip install scikit-learn pandas numpy joblib
  ```

### 🚀 Setup  
1. Clone or extract into `htdocs/` (e.g. `C:\xampp\htdocs\phishguard`).  
2. Create MySQL DB `phishguard_db` and import the SQL file.  
3. Update credentials in `includes/db.php`.  
4. Train model (if not yet trained):
   ```bash
   python ml/train_model.py
   ```
5. Start Apache & MySQL from XAMPP.  
6. Access via:
   ```
   http://localhost/phishguard/
   ```

---

## 📊 Post-Development Evaluation  

A **user survey** (52 respondents) was conducted after development to evaluate performance and usability:

| Question | Key Result |
|-----------|-------------|
| Does PhishGuard detect phishing as expected? | ✅ 82.7% said *Yes* |
| Were tasks completed easily (scanning, viewing results)? | ✅ 86.5% said *Yes* |
| Were results easy to understand? | ✅ 100% said *Very clear* or *Somewhat clear* |
| Was design suitable for its purpose? | 👍 78.9% agreed |
| Was scanning easy to perform? | ✅ 75% found it *Easy or Very Easy* |
| Any confusion during navigation? | ❌ 67% said *Not at all* |

💡 **Overall Feedback:**  
> “PhishGuard is functional, accurate, and user-friendly with minimal confusion.”

---

## 🔮 Future Enhancements  

- 🌐 **Domain Reputation APIs** – Integrate Google Safe Browsing / VirusTotal lookups.  
- ✉️ **SPF & DKIM Validation** – Analyze email headers for sender authenticity.  
- 🧠 **Larger ML Dataset** – Include real phishing corpora to improve model accuracy.  
- 🗣️ **Multi-Language Detection** – Add non-English email support.  
- 🧩 **Browser Plugin** – Quick scan feature for Gmail / Outlook.  

---

## 👨‍💻 Developer  

**Name:** Ahmad Haikal  
**Project Title:** *PhishGuard – A Web-Based Phishing Email Detection System*  
**Course:** Bachelor of Computer Science (Cybersecurity)  
**Institution:** [Insert your University Name]  
**Supervisor:** [Insert Supervisor Name]  

---

## 📜 License  

This project is created for **academic and educational purposes**.  
Feel free to use or adapt it with proper credit to the original author.

> © 2025 Ahmad Haikal. All Rights Reserved.

---

⭐ If you find this project helpful, please **star** this repository and share it with others!
