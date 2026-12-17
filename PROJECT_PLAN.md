# Monique Gonzalez Memorial System
## Project Plan & Design Document

**Version:** 1.0  
**Date:** November 2026  
**Project Location:** `/AdminDash/New_Project/monique_gonzalez/`  
**Parent System:** 19th Episcopal District Admin Dashboard  

---

## 1. Background & Purpose

### 1.1 The Monique Gonzalez Memorial Service

The **Monique Gonzalez Memorial Service** is a cherished tradition of the AME Church's Young People's Division (YPD). It is held at Connectional YPD Conventions as the first formal gathering of each day of business — a moment where the YPD pauses to honour the lives of members who have *gone on to glory* since the previous gathering.

The service is named after a beloved YPD leader whose memory symbolises the importance of remembering those who shaped the Division. It serves as:

- A **spiritual act of remembrance** — honouring the departed in a formal worship setting
- A **historical record** — preserving who these members were, what they contributed, and when they served
- A **living tribute** — allowing fellow YPD members, churches, and conferences to share testimonials

### 1.2 The Problem

Currently, the 19th Episcopal District has no standardised, centralised system for:

- Collecting memorial information from conferences in a consistent format
- Maintaining a continuously updated record of deceased members
- Storing media (photos, service programmes, videos) linked to individual members
- Enabling the annual Monique Gonzalez Memorial Service to be prepared efficiently and from reliable data

Information is scattered across conference secretaries, paper records, and informal emails. Each convention cycle requires manual reconstruction from scratch.

### 1.3 The Solution

This application — the **Monique Gonzalez Memorial System** — provides:

1. A **centralised database** (`monique_gonzalez`) of past, current, and future district members, with a focus on deceased member records
2. A **standardised intake form** that all conferences submit when a member passes
3. A **memorial profile** for each deceased member — personal details, service record, photos, tribute videos, funeral programme, and member tributes
4. An **admin dashboard** for the Historiographer/Statistician and Conference secretaries to manage records
5. A **reports module** that generates the memorial register for use in the Monique Gonzalez Memorial Service
6. An **export function** to produce a printable/PDF-ready memorial booklet

---

## 2. Scope

### 2.1 In Scope

| Feature | Description |
|---|---|
| Member Registry | Full member records — both living (baseline) and deceased |
| Deceased Member Profiles | Date of passing, cause (optional), church, conference, roles held |
| Media Uploads | Profile photo, funeral/memorial service photos, video tributes |
| Document Uploads | Funeral programme (PDF), Order of Service, official obituary |
| Member Tributes | Text tributes submitted by fellow members |
| Memorial Reports | Filtered lists of deceased members by year, conference, component |
| Memorial Booklet Export | Printable HTML / PDF-ready report for the annual service |
| Conference Submission Form | Public-facing intake form for conference secretaries |
| Soft Delete & Recycle Bin | Recoverable deletes for all major entities |
| Role-based Access | Superadmin, conference_admin, viewer roles |
| Audit Logging | Immutable log of sensitive operations |

### 2.2 Out of Scope (v1.0)

- Email notification system (can be added in v2)
- Public-facing memorial wall (can be added in v2)
- Integration with the main AdminDash membership database via live sync (references only via `member_no`)

---

## 3. System Architecture

### 3.1 Technology Stack

| Layer | Technology |
|---|---|
| Language | PHP 8.1+ |
| Database | MySQL 8.0 (InnoDB, utf8mb4) |
| Frontend | Bootstrap 5.3, Font Awesome 6, Vanilla JS |
| File Uploads | Server filesystem (`assets/uploads/`) |
| PDF Export | Native HTML print stylesheet (no library dependency) |
| Auth | Custom session-based auth (same pattern as AdminDash) |
| Server | XAMPP (local dev), Apache (production) |

### 3.2 Directory Structure

```
New_Project/monique_gonzalez/
├── PROJECT_PLAN.md               ← This file
│
├── config.php                    ← App + DB config (returns array)
├── db.php                        ← Backward-compat PDO shim
├── index.php                     ← Dashboard (auth-gated)
├── login.php                     ← Login page
│
├── database/
│   └── schema.sql                ← Full CREATE TABLE + seed data
│
├── includes/
│   ├── bootstrap.php             ← Central init: config→error→session→PDO
│   ├── auth.php                  ← Session auth helpers + role enforcement
│   ├── session.php               ← Hardened session configuration
│   ├── error_handler.php         ← Global PHP error handler
│   ├── validation.php            ← Input validation functions
│   ├── soft_delete.php           ← Soft-delete + recycle bin helpers
│   ├── pagination.php            ← Paginate helper
│   ├── url_helper.php            ← base_url() helper
│   ├── header.php                ← Navbar + <head> (Bootstrap CDN)
│   └── footer.php                ← Closing scripts + </body></html>
│
├── views/
│   ├── members.php               ← Full member registry (living + deceased)
│   ├── deceased.php              ← Deceased member list with filters
│   ├── member_profile.php        ← Single deceased member profile
│   ├── media_gallery.php         ← Media gallery (photos, videos)
│   ├── tributes.php              ← All tributes across all members
│   ├── reports.php               ← Memorial reports + booklet generator
│   ├── recycle_bin.php           ← Soft-deleted items
│   └── search.php                ← Global search
│
├── forms/
│   ├── add_member.php            ← Add a living/baseline member
│   ├── edit_member.php           ← Edit member details
│   ├── mark_deceased.php         ← Mark a member as deceased + details
│   ├── add_tribute.php           ← Submit a tribute for a member
│   ├── add_media.php             ← Upload photo/video for a member
│   ├── add_document.php          ← Upload PDF document (programme etc.)
│   └── change_password.php       ← Password change form
│
├── actions/
│   ├── process_login.php         ← POST: authenticate
│   ├── logout.php                ← Session destroy + redirect
│   ├── process_member.php        ← POST: insert new member
│   ├── update_member.php         ← POST: edit member
│   ├── process_deceased.php      ← POST: mark deceased + save details
│   ├── process_media.php         ← POST: upload media file
│   ├── process_document.php      ← POST: upload PDF document
│   ├── process_tribute.php       ← POST: save tribute text
│   ├── update_tribute.php        ← POST: edit tribute
│   ├── delete_member.php         ← POST: soft-delete member
│   ├── delete_media.php          ← POST: soft-delete media
│   ├── delete_document.php       ← POST: soft-delete document
│   ├── delete_tribute.php        ← POST: soft-delete tribute
│   ├── restore_deleted.php       ← POST: restore from recycle bin
│   ├── export_memorial.php       ← GET: generate printable memorial report
│   └── change_password.php       ← POST: update password hash
│
└── assets/
    ├── css/
    │   └── styles.css            ← Custom styles (memorial theme)
    ├── js/
    │   └── scripts.js            ← UI helpers (confirmations, gallery, etc.)
    └── uploads/
        ├── profile_photos/       ← Member portrait images
        ├── media/                ← Memorial service photos + videos
        └── documents/            ← Funeral programmes, orders of service (PDF)
```

---

## 4. Database Design

### 4.1 Database Name

```
monique_gonzalez
```

A standalone MySQL database separate from `19edypd_db`. Records link back to the main district database only via soft references (`member_no`, `conference_name`) — not foreign keys — to allow independent use.

### 4.2 Table Summary

| # | Table | Purpose |
|---|---|---|
| 1 | `mg_conferences` | Conference registry (mirrors the 19th District's conferences) |
| 2 | `mg_members` | Full member registry (living and deceased) |
| 3 | `mg_deceased_details` | Extended deceased-only record (1-to-1 with mg_members) |
| 4 | `mg_tributes` | Text tributes submitted for a deceased member |
| 5 | `mg_media` | Photos and videos linked to a member |
| 6 | `mg_documents` | PDF documents (funeral programme, obituary, etc.) |
| 7 | `mg_users` | Admin users (superadmin, conference_admin, viewer) |
| 8 | `mg_deleted_items` | Soft-delete recycle bin |

### 4.3 Detailed Column Definitions

#### `mg_conferences`
| Column | Type | Notes |
|---|---|---|
| `conference_id` | INT PK AUTO_INCREMENT | |
| `conference_name` | VARCHAR(255) NOT NULL | |
| `conference_president` | VARCHAR(255) NULL | |
| `conference_director` | VARCHAR(255) NULL | |
| `created_at` | TIMESTAMP DEFAULT NOW | |

#### `mg_members`
| Column | Type | Notes |
|---|---|---|
| `member_id` | INT PK AUTO_INCREMENT | |
| `member_no` | VARCHAR(30) NULL | From the AdminDash source of truth |
| `conference_id` | INT NULL | FK → mg_conferences |
| `church_name` | VARCHAR(255) NULL | Stored as text (no FK dependency) |
| `area_name` | VARCHAR(255) NULL | Stored as text |
| `name` | VARCHAR(120) NOT NULL | First name |
| `surname_name` | VARCHAR(120) NOT NULL | Last name |
| `preferred_name` | VARCHAR(120) NULL | Nickname/known as |
| `gender` | ENUM('M','F','Other') NULL | |
| `dob` | DATE NULL | Date of birth |
| `contact` | VARCHAR(30) NULL | Phone number |
| `email` | VARCHAR(255) NULL | |
| `component` | ENUM('MB','AS','Y','YA') NULL | YPD component |
| `joined_ypd` | ENUM('Yes','No') NULL | |
| `full_member_of_church` | ENUM('Yes','No') NULL | |
| `robbed` | ENUM('Yes','No') DEFAULT 'No' | |
| `year_robbed` | INT NULL | |
| `current_status` | ENUM('Active','Inactive','Deceased','Unknown') DEFAULT 'Active' | |
| `profile_photo_path` | VARCHAR(255) NULL | Relative path to portrait |
| `notes` | TEXT NULL | General notes |
| `created_at` | TIMESTAMP DEFAULT NOW | |
| `updated_at` | DATETIME NULL ON UPDATE | |
| `deleted_at` | DATETIME NULL | Soft delete |

#### `mg_deceased_details`
| Column | Type | Notes |
|---|---|---|
| `detail_id` | INT PK AUTO_INCREMENT | |
| `member_id` | INT NOT NULL UNIQUE | FK → mg_members |
| `date_of_passing` | DATE NOT NULL | |
| `place_of_passing` | VARCHAR(255) NULL | City, country |
| `cause_of_passing` | VARCHAR(255) NULL | Optional — entered at family consent |
| `date_of_funeral` | DATE NULL | |
| `place_of_funeral` | VARCHAR(255) NULL | Church/funeral home name & location |
| `officiating_minister` | VARCHAR(255) NULL | Minister who presided |
| `age_at_passing` | INT NULL | Calculated or manually entered |
| `years_in_ypd` | INT NULL | Total years of YPD membership |
| `roles_held` | TEXT NULL | Leadership roles, positions held |
| `achievements` | TEXT NULL | Key contributions and achievements |
| `tribute_summary` | TEXT NULL | Official summarised tribute for the memorial service booklet |
| `memorial_year` | INT NULL | Year included in the Monique Gonzalez Memorial Service |
| `included_in_service` | ENUM('Yes','No','Pending') DEFAULT 'Pending' | Whether approved for the service |
| `created_at` | TIMESTAMP DEFAULT NOW | |
| `updated_at` | DATETIME NULL ON UPDATE | |

#### `mg_tributes`
| Column | Type | Notes |
|---|---|---|
| `tribute_id` | INT PK AUTO_INCREMENT | |
| `member_id` | INT NOT NULL | FK → mg_members |
| `submitted_by_name` | VARCHAR(255) NOT NULL | Full name of tribute author |
| `submitted_by_church` | VARCHAR(255) NULL | Church of author |
| `submitted_by_conference` | VARCHAR(255) NULL | Conference of author |
| `relationship` | VARCHAR(120) NULL | e.g. "Fellow YPDer", "Friend", "Mentor" |
| `tribute_text` | TEXT NOT NULL | The tribute content |
| `is_approved` | TINYINT(1) DEFAULT 0 | Admin approval before display |
| `created_at` | TIMESTAMP DEFAULT NOW | |
| `deleted_at` | DATETIME NULL | Soft delete |

#### `mg_media`
| Column | Type | Notes |
|---|---|---|
| `media_id` | INT PK AUTO_INCREMENT | |
| `member_id` | INT NOT NULL | FK → mg_members |
| `title` | VARCHAR(255) NOT NULL | |
| `media_type` | ENUM('image','video') NOT NULL | |
| `category` | VARCHAR(120) NULL | e.g. "Memorial Service", "Portrait", "Life Event" |
| `caption` | TEXT NULL | |
| `file_path` | VARCHAR(255) NOT NULL | Relative path |
| `file_size_bytes` | INT NULL | |
| `taken_date` | DATE NULL | When the photo/video was taken |
| `uploaded_by` | INT NULL | FK → mg_users |
| `uploaded_at` | TIMESTAMP DEFAULT NOW | |
| `deleted_at` | DATETIME NULL | Soft delete |

#### `mg_documents`
| Column | Type | Notes |
|---|---|---|
| `document_id` | INT PK AUTO_INCREMENT | |
| `member_id` | INT NOT NULL | FK → mg_members |
| `document_type` | ENUM('funeral_programme','order_of_service','obituary','tribute_booklet','other') NOT NULL | |
| `title` | VARCHAR(255) NOT NULL | |
| `description` | TEXT NULL | |
| `file_path` | VARCHAR(255) NOT NULL | Relative path to PDF |
| `file_size_bytes` | INT NULL | |
| `uploaded_by` | INT NULL | FK → mg_users |
| `uploaded_at` | TIMESTAMP DEFAULT NOW | |
| `deleted_at` | DATETIME NULL | Soft delete |

#### `mg_users`
| Column | Type | Notes |
|---|---|---|
| `user_id` | INT PK AUTO_INCREMENT | |
| `username` | VARCHAR(80) NOT NULL UNIQUE | |
| `password_hash` | VARCHAR(255) NOT NULL | bcrypt |
| `role` | ENUM('superadmin','conference_admin','viewer') DEFAULT 'viewer' | |
| `conference_id` | INT NULL | For conference_admin scoping |
| `full_name` | VARCHAR(255) NULL | |
| `email` | VARCHAR(255) NULL | |
| `must_change_password` | TINYINT(1) DEFAULT 1 | Force change on first login |
| `last_login_at` | DATETIME NULL | |
| `created_at` | TIMESTAMP DEFAULT NOW | |

#### `mg_deleted_items`
| Column | Type | Notes |
|---|---|---|
| `deleted_id` | INT PK AUTO_INCREMENT | |
| `entity_table` | VARCHAR(80) NOT NULL | Table the row came from |
| `entity_id` | INT NOT NULL | Original PK |
| `source_path` | VARCHAR(255) NULL | File path if applicable |
| `data_json` | LONGTEXT NOT NULL | Full row snapshot |
| `deleted_by` | INT NULL | FK → mg_users |
| `deleted_at` | TIMESTAMP DEFAULT NOW | |
| `restored_at` | DATETIME NULL | |

---

## 5. User Roles & Access Control

| Role | Capabilities |
|---|---|
| `superadmin` | Full access — all CRUD, all conferences, users management, export, reports |
| `conference_admin` | Manage members and deceased records for their own conference only; submit media and documents |
| `viewer` | Read-only — view profiles, gallery, tributes; cannot add/edit/delete |

---

## 6. Key Workflows

### 6.1 Adding a Deceased Member Record

1. Admin searches for existing member in `mg_members`
2. If found → click **"Mark as Deceased"** → opens `forms/mark_deceased.php`
3. If not found → click **"Add New Member"** then mark deceased in same form
4. Form captures: date of passing, funeral details, roles held, achievements, tribute summary
5. Admin uploads: profile photo (if not already on file), funeral programme PDF, memorial photos/videos
6. Record status set to `included_in_service = 'Pending'` until reviewed by Historiographer
7. Superadmin approves → `included_in_service = 'Yes'`

### 6.2 Conference Submission Workflow

1. Conference secretary logs in with `conference_admin` credentials
2. Navigates to **"Submit Memorial Record"**
3. Completes the standardised intake form (mirrors `mg_members` + `mg_deceased_details`)
4. Uploads supporting documents (programme, photos)
5. Record created with `included_in_service = 'Pending'`
6. Superadmin reviews and approves

### 6.3 Generating the Memorial Service Register

1. Admin navigates to **Reports → Memorial Register**
2. Filters by: memorial_year, conference, component, included_in_service status
3. Generates a printable HTML page formatted as the memorial register
4. Print stylesheet produces a clean, paginated, black-and-white document
5. Each entry shows: photo, name, date of birth/passing, church, component, tribute summary

---

## 7. UI & Design Guidelines

### 7.1 Colour Theme

The memorial system uses a **deep navy and gold** palette — dignified and sombre, distinct from the main AdminDash's green theme.

| Token | Hex | Usage |
|---|---|---|
| `--mg-primary` | `#1a2a4a` | Navbar, section headers |
| `--mg-gold` | `#c9a84c` | Accents, highlights, icons |
| `--mg-light` | `#f5f3ef` | Page background |
| `--mg-card` | `#ffffff` | Card backgrounds |
| `--mg-muted` | `#6b7280` | Secondary text |
| `--mg-danger` | `#b91c1c` | Delete actions |

### 7.2 Typography

- Body: system-ui / `Segoe UI`
- Headings: `Georgia` serif — memorial/heritage feel
- Quote/tribute blocks: italic, slightly larger line height

### 7.3 Layout Principles

- Bootstrap 5.3 grid — consistent with the parent AdminDash
- Each deceased member profile is a "memorial card" with portrait left, details right
- Gallery uses a CSS masonry-style grid
- Reports view has a print-only stylesheet for clean output

---

## 8. File Upload Specifications

| Type | Allowed Formats | Max Size | Storage Path |
|---|---|---|---|
| Profile Photo | jpg, jpeg, png, webp | 5 MB | `assets/uploads/profile_photos/` |
| Memorial Photos | jpg, jpeg, png, webp, gif | 15 MB | `assets/uploads/media/` |
| Memorial Videos | mp4, webm, mov | 100 MB | `assets/uploads/media/` |
| Documents (PDF) | pdf | 25 MB | `assets/uploads/documents/` |

All filenames are sanitised and prefixed with `YYYYMMDDHHIISS_<safe_basename>_<4-byte-hex>.<ext>` to prevent collisions and path traversal.

---

## 9. Security Considerations

Inheriting all security patterns from the parent AdminDash:

- **PDO with `ATTR_EMULATE_PREPARES=false`** — parameterised queries only
- **bcrypt** (`password_hash()` / `password_verify()`) for all passwords
- **CSRF via POST enforcement** — all destructive operations require POST
- **Session hardening** — `session.use_strict_mode`, `HttpOnly`, `SameSite=Lax`, timeout
- **Input validation** — every field validated via `validation.php` before DB insert
- **MIME-type verification** on all uploads — extension + `finfo` MIME check
- **Double-extension blocking** on filenames
- **Rate-limited login** — 5 attempts per 15 minutes per IP
- **Audit log** — immutable `logs/audit.log` entries for: login, delete, export, approval changes
- **Forced password change** on first login for seeded accounts
- **Role-scoping** — conference_admin queries always include `AND conference_id = ?`

---

## 10. Build Plan (Phased Delivery)

### Phase 1 — Foundation (Build First)
- [x] `PROJECT_PLAN.md` ← this document
- [ ] `database/schema.sql` — full schema with seed data
- [ ] `config.php`
- [ ] `includes/` — all helper files
- [ ] `login.php` + `actions/process_login.php` + `actions/logout.php`

### Phase 2 — Core Member Management
- [ ] `forms/add_member.php` + `actions/process_member.php`
- [ ] `forms/edit_member.php` + `actions/update_member.php`
- [ ] `views/members.php` — searchable, filterable member list
- [ ] `index.php` — dashboard with key stats

### Phase 3 — Deceased Member Module
- [ ] `forms/mark_deceased.php` + `actions/process_deceased.php`
- [ ] `views/deceased.php` — filtered list of deceased members
- [ ] `views/member_profile.php` — full memorial profile page

### Phase 4 — Media & Documents
- [ ] `forms/add_media.php` + `actions/process_media.php`
- [ ] `forms/add_document.php` + `actions/process_document.php`
- [ ] `views/media_gallery.php`

### Phase 5 — Tributes
- [ ] `forms/add_tribute.php` + `actions/process_tribute.php`
- [ ] Tribute approval workflow
- [ ] `views/tributes.php`

### Phase 6 — Reports & Export
- [ ] `views/reports.php`
- [ ] `actions/export_memorial.php` — printable memorial register

### Phase 7 — Housekeeping
- [ ] `views/recycle_bin.php` + `actions/restore_deleted.php`
- [ ] `views/search.php`
- [ ] `assets/css/styles.css` — full custom theme
- [ ] `assets/js/scripts.js` — UI enhancements

---

## 11. Naming Conventions

Consistent with the parent AdminDash codebase:

| Element | Convention | Example |
|---|---|---|
| DB tables | `mg_` prefix, snake_case | `mg_deceased_details` |
| DB columns | snake_case | `date_of_passing` |
| PHP files | snake_case | `mark_deceased.php` |
| PHP functions | snake_case | `validate_string()` |
| CSS variables | kebab-case with `--mg-` prefix | `--mg-primary` |
| JS functions | camelCase | `confirmDelete()` |
| URL params | snake_case | `?member_id=5` |

---

## 12. Future Enhancements (v2 Roadmap)

| Feature | Notes |
|---|---|
| Public memorial wall | A read-only public page (no auth) showing approved profiles |
| Email notifications | Notify Historiographer when a new record is submitted |
| Live sync with AdminDash | Pull member data from `19edypd_db.members` by `member_no` |
| Candle/flower tribute UI | Interactive tribute page with virtual candles |
| Annual report PDF | Auto-generated PDF using DOMPDF or wkhtmltopdf |
| Multi-language support | English + isiZulu / Sesotho labels |

---

*This document is the authoritative design reference for the Monique Gonzalez Memorial System. All implementation must conform to the structure, naming conventions, and security guidelines described here.*
