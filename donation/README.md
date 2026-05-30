# Share&Care - Clothes & Household Items Donation & Reuse Platform

Share&Care is a premium, placement-ready, full-stack web application built to foster circular economy principles by enabling direct local resource reuse. Built using **PHP 8 (PDO)**, **MySQL**, and styled with a modern sustainability aesthetic (**Bootstrap 5**, **AOS**, **SweetAlert2**, and **Chart.js**), this project connects neighbors with verified receivers and NGOs to coordinate doorstep collections.

---

## 🚀 Key Project Features

### 1. Multi-Role Authentication & Access Control
- **Donor**: Add listings, manage calendar pick-up schedules, coordinate messaging, and track deliveries.
- **Receiver**: Search nearby available items, bookmark to wishlist, request claims, and message donors.
- **NGO**: Request bulk items, manage institution descriptions, and apply for verification badges.
- **Admin**: Moderation controls to block users, delete spam listings, verify NGOs, and generate system analytics reports.

### 2. Premium UX & Design Elements
- **Glassmorphism panels** and curated green/blue color tones representing eco-friendly initiatives.
- **AOS animations** providing elegant scroll fade-ins.
- **Skeleton loaders** simulating async database fetch operations.
- Collapsible responsive navigation drawer for unified dashboards.

### 3. Advanced Circular Systems
- **AI Recommendation Engine**: Promotes similar active listings under donation details pages based on category matches.
- **Nearby Donations Finder**: Client-side browser reverse-geocoding (OSM Nominatim API) to detect user's current city area and automatically filter listings.
- **Reward Points System**: Donors accumulate contribution points upon completed deliveries to progress through ranks (Bronze, Silver, Gold, Platinum).
- **Donation Certificate Generator**: Generates a downloadable, high-fidelity printable parchment certificate containing unique hash codes.
- **Live Chat Polling**: Real-time message exchange between donor and claimant utilizing async AJAX endpoints.
- **Delivery Timeline Tracking**: Interactive stepper visualizing states: `Requested -> Approved -> Pickup Scheduled -> Out for Pickup -> Delivered`.

---

## 🛠️ Security Implementations

- **Prepared Statements**: 100% of queries use PDO parameters, neutralizing SQL injection vectors.
- **XSS Prevention**: Inputs are sanitized before processing and escaped via `htmlspecialchars()` prior to rendering.
- **CSRF Tokens**: Form submissions verify randomized cryptography tokens inside sessions.
- **Session Timeout Protection**: Sessions automatically invalidate after 30 minutes of inactivity.

---

## 📂 Project Directory Layout

```
donation/
├── config/
│   ├── db.php                 # PDO database class
│   └── config.php             # Session timeout, CSRF, security sanitization
├── includes/
│   ├── header.php             # Responsive header, SweetAlert alerts, styles
│   ├── footer.php             # Sticky footer, dependency libraries (AOS, Chart.js)
│   ├── sidebar.php            # Collapsible dashboard menu sidebar
│   └── auth_check.php         # Role-based middleware verify
├── assets/
│   ├── css/
│   │   └── style.css          # Custom glassmorphism, timelines, loaders CSS
│   └── js/
│       └── main.js            # Geolocation finder, theme switch, sidebar hooks
├── uploads/
│   ├── items/                 # Uploaded item photo directory
│   └── profiles/              # User avatar profile photos
├── database.sql               # Database schemas and dummy seed entries
├── setup.php                  # Web-based database table installer interface
└── public/                    # Public marketplace files (Home, Search, Details)
```

---

## 💻 Local Setup Instructions (XAMPP Windows)

### Prerequisites
1. Install [XAMPP for Windows](https://www.apachefriends.org/) (supporting PHP 8+).
2. Start the **Apache** and **MySQL** services in the XAMPP Control Panel.

### Installation Steps
1. Clone or extract this folder directly into your XAMPP server root directory:
   `C:\xampp\htdocs\donation\`
2. Open your web browser and navigate to the database installer script:
   `http://localhost/donation/setup.php`
3. Click the **Initialize Database Tables** button. This will:
   - Create the `donation_reuse_db` database.
   - Setup all 13 normalized tables and key relationships.
   - Seed sample portfolios and dummy transactions.
   - Verify upload directories permissions.
4. Once completed successfully, click **Go to Homepage**.

---

## 🔑 Test Profile Credentials
All accounts are initialized with password: **`password123`**

| Role | Username / Name | Email Profile | Key Dashboard View |
| :--- | :--- | :--- | :--- |
| **Donor** | Aarav Mehta | `donor@example.com` | My Donations, Timeline stepper, requests manager |
| **Receiver** | Priya Sharma | `receiver@example.com` | My Requests tracker, saved wishlist bookmarks |
| **NGO** | Save Lives NGO | `savelives@ngo.org` | Bulk categories supply counts index, NGO verification badge |
| **Admin** | Administrator | `admin@shareandcare.org` | Chart.js stats, block users table, flag spam items |
