# Handang Komunidad

**Handang Komunidad** is a web-based disaster preparedness, hazard mapping, and community response platform built for the Municipality of **Morong, Rizal** (developed for a DOST hackathon). It bridges official Local Government Unit (LGU) advisories with real-time barangay-level safe-zone navigation, emergency hotlines, and resident coordination.

---

## Key Features

### Resident & Public Portal (`user/`)
* **Official Advisories Feed (`index.php`):** Displays severity-coded announcements (`Urgent`, `Warning`, `Notice`) filtered by barangay with image attachment previews and a lightbox viewer.
* **Interactive Evacuation & Hazard Map (`map.php`):** Built with **Leaflet.js** and OpenStreetMap, highlighting safe evacuation shelters (green), moderate warning areas (yellow), and high-risk flood/landslide zones (red) across Morong's 8 barangays, complete with one-click **PDF export** (`html2pdf.js`) for offline access.
* **Emergency Hotlines Directory (`map.php`):** Searchable and barangay-filterable contact directory for MDRRMO Morong, PNP, BFP, and Morong General Hospital.
* **Community Forum (`forum.php`, `create_topic.php`, `view_post.php`):** Authenticated discussion board where residents share localized ground updates, attach photos, react to threads, and post comments.
* **Resident Profiles & Direct Messaging (`profile.php`, `user_profile.php`, `messages.php`):** Follow neighbors across barangays and coordinate directly through one-on-one messaging.

### LGU Admin Dashboard (`admin/`)
* **Advisory Publisher (`admin.php`):** Create, attach media to, and bulk-manage municipal or barangay-specific disaster advisories.
* **Shelter & Risk Zone Control (`shelters.php`):** Add or remove evacuation centers and hazard zones with exact latitude/longitude coordinates, capacities, and risk levels.
* **Hotlines Management (`hotlines.php`):** Full CRUD control over municipal and barangay emergency numbers.
* **Forum Moderation & Account Control (`forum_control.php`, `accounts.php`):** Moderate community posts and manage resident/admin role permissions.

---

## Tech Stack
* **Backend:** PHP 8+ (`mysqli` prepared statements, session-based RBAC)
* **Database:** MySQL / MariaDB (9-table relational schema)
* **Frontend:** HTML5, CSS3 (custom responsive layouts), Vanilla JavaScript
* **Mapping & Export:** Leaflet.js, OpenStreetMap, html2pdf.js

---

## Screenshots

### Resident & Public Experience
| Landing Page & Advisories | Interactive Evacuation & Hazard Map |
| :---: | :---: |
| ![Landing Page](screenshots/01-landing.jpg) | ![Evacuation Map](screenshots/02-map.jpg) |

| Community Forum | Emergency Hotlines Directory |
| :---: | :---: |
| ![Community Forum](screenshots/03-forum.jpg) | ![Emergency Hotlines](screenshots/04-hotlines.jpg) |

### LGU Admin Dashboard
| Advisory Publisher & Management | Shelter & Risk Zone Control |
| :---: | :---: |
| ![Admin Dashboard](screenshots/05-admin-dashboard.jpg) | ![Shelter Control](screenshots/06-admin-shelter.jpg) |

| Emergency Hotlines Control |
| :---: |
| ![Hotlines Control](screenshots/07-admin-hotlines.jpg) |

---

## Local Setup & Installation

1. **Clone or download** this repository into your local server directory (e.g., `C:\xampp\htdocs\HandangKomunidad`) or run via PHP's built-in server.
2. **Start Apache and MySQL** in the XAMPP Control Panel.
3. **Import the database:**
   * Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
   * Click **Import**, choose `database/handang_komunidad.sql`, and click **Go**.
   * This creates the `handangkomunidad` database, all 9 tables, and initial seed records for Morong's evacuation centers and emergency hotlines.
4. **Verify database credentials** in `user/db.php` (defaults to `localhost`, user `root`, empty password `""`, database `handangkomunidad`).
5. **Launch the app:**
   * Open `http://localhost/HandangKomunidad/user/index.php` (or `http://localhost:3000/user/index.php` if using VS Code PHP Server).
   * **Default Admin Login:** Username `admin` | Password `password` *(change after first login)*.

---

## Role & Contributions
* **UI/UX Design & Quality Assurance (QA):** Designed responsive user/admin interfaces, color-coded severity/risk indicators, and conducted end-to-end functional and database testing.