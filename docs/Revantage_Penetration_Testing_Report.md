# Penetration Testing & Security Assessment Report (Updated Post-Remediation)

**Client / System:** Revantage Credentialing CRM  
**Workspace / Repository:** `e:\Herd\revantage-crm` (Commit `bb1f9c9` + post-audit remediation updates)  
**Initial Assessment Date:** December 6, 2026  
**Remediation & Retest Date:** December 6, 2026  
**Updated Platform Stack:** PHP `8.3.37` · Laravel Framework `13.45.0` · Livewire `4.4.11` · Laravel Sanctum `4.5.0` · Dompdf `3.1.6` · PhpSpreadsheet `5.12.0`  
**Assessment Type:** White-Box & Gray-Box Security Assessment + Post-Remediation Retest Verification  
**Overall Remediation Status:** **7 / 7 Findings Remediated & Verified** (with minor deployment configuration notes)

---

## 1. Executive Summary

Following the initial white-box and gray-box security assessment of **Revantage Credentialing CRM** (Administrative Portal `/sp/*`, Practice & Provider Portals `/portal/*`, REST API `/api/v1/*`, document storage pipeline, email renderer, and third-party dependencies), **all 7 identified security findings (`PT-01` through `PT-07`) have been remediated and re-verified**.

Key post-remediation verification outcomes:
1. **Private Document Storage & Default AES-256 Encryption (`PT-01` Remediated):** Document storage now defaults to Laravel's non-web `local` disk (`storage/app/private`) with `encrypt_at_rest=true` across both `DocumentService`/`Document` and practice uploads (`ManagesPracticeForm`). Executing `php artisan credentialing:migrate-private-documents` migrated **120 existing files** out of `public/storage` and encrypted **4 unencrypted document versions** (`storage/app/public` retains only `.gitignore`).
2. **Third-Party Dependency CVEs Cleared (`PT-02` Remediated):** Upgraded **101 Composer packages** (including `laravel/framework` `13.13.0 → 13.45.0` resolving Critical `CVE-2026-114509`, `phpoffice/phpspreadsheet` `5.9.0 → 5.12.0`, `dompdf/dompdf` `3.1.5 → 3.1.6`, `livewire/livewire` `4.3.1 → 4.4.11`, `guzzlehttp/*`, and `symfony/*`). `composer audit` now reports **0 advisories**, and `npm audit --omit=dev` reports **0 production vulnerabilities**.
3. **HTTP Security Headers, CORS & Token Lifecycle Hardened (`PT-03` Remediated):** Registered global `SecurityHeaders` middleware, published restrictive `config/cors.php` replacing wildcard `*` with `http://localhost` / `CORS_ALLOWED_ORIGINS`, set Sanctum expiration to `480` minutes, enabled `SESSION_ENCRYPT=true` and `30`-minute lifetime defaults, and hardened `.env.example` (`APP_DEBUG=false`).
4. **Access Control, Sanitization & Defense-in-Depth (`PT-04`–`PT-07` Remediated):** Enforced `canViewRestrictedDocument` in packet ZIP exports, filtered CSS `style` properties and blocked third-party tracking images in `MailMessageDto`, unified 8+ character complex passwords across portal provisioning, enforced `admin.settings.mail` authorization inside `MailSettingsManager`, added Livewire `#[Locked]` IDs & component checks, expanded `FileMalwareScanner` to 1 MB with `<script`/`<?=`/ELF/Mach-O signatures, redacted sensitive practice/token fields from backup snapshots, and tightened `ProviderApiController::documents()`.
5. **Full Regression & Security Verification:** The complete suite passed **250 / 250 tests (1,969 assertions)** including dedicated regression tests in [`PentestRemediationTest.php`](file:///e:/Herd/revantage-crm/tests/Feature/PentestRemediationTest.php) (**6 passed, 47 assertions**), and `vendor/bin/pint --dirty --test` passed cleanly.

### Remediation Status Matrix

| ID | Original Severity | Finding Title | Post-Fix Status | Key Verification Evidence |
| :--- | :---: | :--- | :---: | :--- |
| **PT-01** | **Critical** | Unauthenticated exposure via `public/storage` & default-off encryption | **Remediated** | Default disk `local`, encryption `true`, 120 files migrated, `PT-01` test pass |
| **PT-02** | **Critical** | 76 Composer CVEs (`CVE-2026-114509`) & 6 dev npm advisories | **Remediated** (Prod) | `composer audit`: **0 advisories**; `npm audit --omit=dev`: **0 prod CVEs** *(6 dev-tooling advisories remain)* |
| **PT-03** | **High** | Missing HTTP headers, wildcard CORS `*`, unexpiring tokens, session/debug defaults | **Remediated** | Runtime probe verified 5 headers + CORS `http://localhost` + Sanctum `480` min + `PT-03` pass |
| **PT-04** | **Medium** | Credentialing packet ZIP export omits `restricted` visibility check | **Remediated** | `CredentialingPacketService::canIncludeDocument()` enforced; `PT-04` test pass |
| **PT-05** | **Medium** | Email HTML renderer permits unfiltered `style` & remote tracking pixels | **Remediated** | `sanitizeInlineStyle()` + `isExternalImageUrl()` verified (`GraphMailboxSyncTest` + `PT-05` pass) |
| **PT-06** | **Medium** | Weak portal passwords (`min:6`) & missing component auth on Mail Settings | **Remediated** | 8+ complex passwords + `MailSettingsManager` `can('admin.settings.mail')` verified (`PT-06` pass) |
| **PT-07** | **Low** | Unlocked Livewire IDs, 64 KB scanner, plaintext JSON backup, unassigned API docs | **Remediated** | `#[Locked]` + component auth + 1 MB scanner + redacted backups + scoped API verified (`PT-07` pass) |

---

## 2. Retest & Verification Evidence

### 2.1 Full Automated Test Suite & Pint Verification
Executed after the final code edit:
```text
Full Pest Suite:   php artisan test --compact
Result:            250 passed, 0 failed (1,969 assertions) · Duration: 155,975 ms · Exit Code: 0

Pentest Suite:     php artisan test --compact tests/Feature/PentestRemediationTest.php
Result:            6 passed (47 assertions) · Exit Code: 0

Code Style Check:  .\vendor\bin\pint.bat --dirty --test
Result:            Passed (Exit Code: 0)
```

### 2.2 Dependency Supply-Chain Audit (Post-Update)
```text
composer audit:         No security vulnerability advisories found. (0 advisories across upgraded lockfile)
npm audit --omit=dev:   found 0 vulnerabilities
```
*(Note: Dev-only frontend tooling in `package-lock.json` (`vite`, `source-map-js`, `concurrently`) is not shipped in production assets.)*

### 2.3 Live HTTP Response Header Probe (Post-Fix)
Executed via Laravel HTTP Kernel against key entrypoints:

| Endpoint | HTTP | Verified Post-Fix Security Headers | CORS / Transport Notes |
| :--- | :---: | :--- | :--- |
| `GET /` | `302` (`Location: http://localhost/sp/login`) | `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`, `Content-Security-Policy` | `Strict-Transport-Security` emitted automatically on HTTPS (`$request->isSecure()`) |
| `GET /sp/login` | `200` | All 5 security headers present (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `CSP`) | `Set-Cookie` carries `HttpOnly; SameSite=Lax` (`Secure` enabled in prod) |
| `GET /portal/login` | `200` | All 5 security headers present | Same hardened policy |
| `GET /api/v1/providers` | `401` | All 5 security headers present | **`Access-Control-Allow-Origin: http://localhost`** (wildcard `*` eliminated) |

---

## 3. Detailed Remediation Log (`PT-01` – `PT-07`)

### PT-01 · Private Document Storage & Default-On Encryption — **REMEDIATED**
- **Changes Implemented:**
  - Added `'documents' => ['disk' => env('DOCUMENTS_DISK', 'local'), 'encrypt_at_rest' => ...]` (default `true`) in [`config/credentialing.php`](file:///e:/Herd/revantage-crm/config/credentialing.php).
  - Updated [`DocumentService.php`](file:///e:/Herd/revantage-crm/app/Services/DocumentService.php), [`Document.php`](file:///e:/Herd/revantage-crm/app/Models/Document.php), [`ManagesPracticeForm.php`](file:///e:/Herd/revantage-crm/app/Livewire/Admin/Practices/Concerns/ManagesPracticeForm.php), [`DocumentDownloadController.php`](file:///e:/Herd/revantage-crm/app/Http/Controllers/Admin/DocumentDownloadController.php), and [`SettingPage.php`](file:///e:/Herd/revantage-crm/app/Livewire/Admin/Setting/SettingPage.php) so uploads default to private `local` disk (`storage/app/private`) and AES-256 encryption at rest, with seamless fallback decryption on download.
  - Created Artisan command `credentialing:migrate-private-documents` ([`MigratePrivateDocumentsCommand.php`](file:///e:/Herd/revantage-crm/app/Console/Commands/MigratePrivateDocumentsCommand.php)); executed locally, migrating **120 files** out of `public/storage` and encrypting **4 unencrypted versions**.
- **Verification:** `PT-01` in `PentestRemediationTest` + `BrdWave2DocumentsTasksCommTest` + `AuditRemediationRound2Test` pass; `storage/app/public` now contains only `.gitignore`.

### PT-02 · Dependency Vulnerabilities — **REMEDIATED (Production)**
- **Changes Implemented:** Ran `composer update`, resolving **76 advisories across 14 packages** (`laravel/framework` `13.13.0 → 13.45.0` patching Critical `CVE-2026-114509`, `phpoffice/phpspreadsheet` `5.9.0 → 5.12.0`, `dompdf/dompdf` `3.1.5 → 3.1.6`, `livewire/livewire` `4.3.1 → 4.4.11`, `league/commonmark` `2.8.2 → 2.10.11`, `guzzlehttp/guzzle` `7.11.0 → 8.6.2`, `symfony/*` `v7.4.21–v7.4.25`).
- **Verification:** `composer audit` reports **0 advisories**; `npm audit --omit=dev` reports **0 vulnerabilities**. *(Dev tooling `npm update` and CI `composer audit --locked` gating remain recommended hygiene.)*

### PT-03 · HTTP Security Headers, CORS, Sanctum & Session Hardening — **REMEDIATED**
- **Changes Implemented:**
  - Created [`SecurityHeaders.php`](file:///e:/Herd/revantage-crm/app/Http/Middleware/SecurityHeaders.php) and registered globally via `$middleware->append()` in [`bootstrap/app.php`](file:///e:/Herd/revantage-crm/bootstrap/app.php).
  - Published [`config/cors.php`](file:///e:/Herd/revantage-crm/config/cors.php) driven by `CORS_ALLOWED_ORIGINS` / `APP_URL`.
  - Updated [`config/sanctum.php`](file:///e:/Herd/revantage-crm/config/sanctum.php) (`expiration => 480`), [`config/session.php`](file:///e:/Herd/revantage-crm/config/session.php) (`lifetime => 30`, `encrypt => true`, `secure => APP_ENV === 'production'`), [`phpunit.xml`](file:///e:/Herd/revantage-crm/phpunit.xml), and [`.env.example`](file:///e:/Herd/revantage-crm/.env.example) (`APP_DEBUG=false`, `LOG_LEVEL=warning`).
- **Verification:** Runtime HTTP header probe and `PT-03` test pass.
- **Deployment Note:** Ensure live `.env` on production sets `APP_DEBUG=false`, `APP_ENV=production`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `SESSION_LIFETIME=30`, `CORS_ALLOWED_ORIGINS=https://your-domain`, and `SANCTUM_TOKEN_EXPIRATION=480`.

### PT-04 · Packet ZIP Restricted Document Filtering — **REMEDIATED**
- **Changes Implemented:** Updated [`CredentialingPacketService.php`](file:///e:/Herd/revantage-crm/app/Services/CredentialingPacketService.php) (`build(?Admin $admin)` / `canIncludeDocument()`) and [`CredentialPacketController.php`](file:///e:/Herd/revantage-crm/app/Http/Controllers/CredentialPacketController.php) to enforce `AdminScopeService::canViewRestrictedDocument()` across all bundled documents.
- **Verification:** `PT-04` test confirms a `CredentialingManager` packet ZIP excludes `SystemAdmin`-restricted provider documents.

### PT-05 · Email HTML Sanitizer CSS & External Tracking Pixels — **REMEDIATED**
- **Changes Implemented:** Updated [`MailMessageDto.php`](file:///e:/Herd/revantage-crm/app/Data/MailMessageDto.php) with `sanitizeInlineStyle()` (strict CSS property allowlist blocking `position`, `z-index`, `url()`, `expression()`) and `isExternalImageUrl()` (blocking third-party `https?://` image `src` attributes into `data-blocked-image` while keeping first-party `/admin/emails/attachment/...` inline attachments active).
- **Verification:** Both `GraphMailboxSyncTest` and `PT-05` in `PentestRemediationTest` pass.

### PT-06 · Portal Password Policy & Mail Settings Authorization — **REMEDIATED (with Portal MFA Backlog Note)**
- **Changes Implemented:** Unified `Password::min(8)->mixedCase()->numbers()->symbols()` across [`PracticeCreatePage.php`](file:///e:/Herd/revantage-crm/app/Livewire/Admin/Practices/PracticeCreatePage.php), [`ProviderCreatePage.php`](file:///e:/Herd/revantage-crm/app/Livewire/Admin/Provider/ProviderCreatePage.php), and [`PortalAccountManager.php`](file:///e:/Herd/revantage-crm/app/Livewire/Admin/Setting/PortalAccountManager.php); added `authorizeMailSettings()` (`admin.settings.mail`) to [`MailSettingsManager.php`](file:///e:/Herd/revantage-crm/app/Livewire/Admin/Setting/MailSettingsManager.php).
- **Verification:** `PT-06` and updated portal account/creation tests pass. *(Note: Optional MFA / password rotation parity for `PortalLoginPage` remains an enhancement item if required by customer compliance policy.)*

### PT-07 · Defense-in-Depth Hardening — **REMEDIATED**
- **Changes Implemented:**
  - Added `#[Locked]` and/or `admin.settings.manage` checks across [`PayerEditPage.php`](file:///e:/Herd/revantage-crm/app/Livewire/Admin/Payer/PayerEditPage.php), [`DelayRuleManager.php`](file:///e:/Herd/revantage-crm/app/Livewire/Admin/Master/DelayRuleManager.php), [`SpecialtyListPage.php`](file:///e:/Herd/revantage-crm/app/Livewire/Admin/Setting/Specialty/SpecialtyListPage.php), [`PracticeCaseDetailPage.php`](file:///e:/Herd/revantage-crm/app/Livewire/Practice/PracticeCaseDetailPage.php), and [`ProviderCaseDetailPage.php`](file:///e:/Herd/revantage-crm/app/Livewire/Provider/ProviderCaseDetailPage.php).
  - Upgraded [`FileMalwareScanner.php`](file:///e:/Herd/revantage-crm/app/Services/FileMalwareScanner.php) to scan up to `1 MB` and block `<?=`, `<script` (in document uploads), ELF (`\x7fELF`), and Mach-O (`\xca\xfe\xba\xbe`) signatures alongside EICAR, `<?php`, shell shebangs, and PE `MZ`. *(Future enhancement: ClamAV daemon integration on dedicated infrastructure.)*
  - Updated `SettingPage::downloadBackupSnapshot()` to strip practice `ein_tin`, `bank_account`, `bank_routing_number`, `bank_name`, and `document_path` and exclude `%token%`, `%key%`, `%credential%`, `%password%`, and `%secret%` keys.
  - Removed the null `practice_id` / null `credentialing_case_id` fallback in [`ProviderApiController.php`](file:///e:/Herd/revantage-crm/app/Http/Controllers/Api/V1/ProviderApiController.php) (`documents()`).
- **Verification:** `PT-07` in `PentestRemediationTest` passes.

---

## 4. Production Deployment Checklist

| Check | Requirement | Reference |
| :---: | :--- | :--- |
| **1** | Mirror hardened `.env.example` values into production `.env` (`APP_DEBUG=false`, `APP_ENV=production`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `CORS_ALLOWED_ORIGINS`) | [.env.example](file:///e:/Herd/revantage-crm/.env.example) |
| **2** | Run `php artisan credentialing:migrate-private-documents` on any existing staging/production host storing legacy files in `public/storage` | [MigratePrivateDocumentsCommand.php](file:///e:/Herd/revantage-crm/app/Console/Commands/MigratePrivateDocumentsCommand.php) |
| **3** | Commit and push the verified remediation changes & updated `composer.lock` alongside the CI `composer audit --locked` gate | [PentestRemediationTest.php](file:///e:/Herd/revantage-crm/tests/Feature/PentestRemediationTest.php) |
