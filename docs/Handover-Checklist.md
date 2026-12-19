# Finora | Handover and acceptance

## Verified in the test environment

The server ran locally on Linux using PHP 8.4.28, MySQL 8.0.46 and MariaDB 11.8.9 in separate runs. Chromium 138 was used for desktop and mobile-width checks. Test records were created only in disposable databases. The installation starts with a single random-password administrator and no sample borrowers.

| Area | Checks completed |
|---|---|
| Installation | New tables, rerun without duplicating the admin, login, logout and password change |
| Sales | New lead from the browser, conversion, borrower profile, zero-interest estimate and application creation |
| Workflow | Follow-up assignment, document upload and download, approval blocked before verification, successful disbursement |
| Collections | Month-end and February dates, partial receipt, duplicate reference rejection, overpayment rejection, final closure |
| Corrections | Admin reversal reopened the loan, second reversal blocked, replacement receipt closed the loan, net total reconciled |
| Access | Agent could not retrieve another owner's document, update another customer, approve a loan or reverse a receipt |
| Reporting | Date-filtered CSV, receipt PDF output and all eleven navigation views at desktop and 390px width |
| Recovery | Encrypted backup, wrong passphrase rejection, restore into a separate database and verification of document bytes and totals |

The manager role, rejected document replacement, return for corrections and terminal rejection were also exercised on MariaDB. No browser errors were reported in the scripted workflow. These tests do not establish that every device, dataset or production deployment will behave identically.

## Acceptance on the client's Windows PC

- [ ] Operator verifies XAMPP PHP path, extensions, MySQL credentials and available port. Launch the BAT file, close it, reopen and sign in again.
- [ ] Change the administrator password. Add an individual Manager and Agent. Confirm ownership with two test customers. Test one PDF and one image from the office scanner.
- [ ] Owner signs off on mandatory document labels, loan products, eligibility process, rates, rounding, monthly due dates, disbursement authorization and payment correction permissions.
- [ ] Reconcile a sample loan and issue a PDF receipt. Run the read-only ledger checks. Record how the team will handle disputed payments.
- [ ] Verify a backup restore away from the working database. Store encryption keys separately. Document the responsible person, recovery time and backup frequency.
- [ ] Before live data, approve hosting, permissions, retention, log access, encrypted storage, file scanning and security review. Validate performance at the expected loan volume.

## Scope boundaries

In-app reminders appear on refresh or navigation. Bank transactions, external KYC, SMS, email, WhatsApp, fees, daily interest and foreclosure calculations are outside this release. The UI paginates lists in the browser. Test large portfolios before rollout. Production hosting and installation on the client's machine are separate deployment steps.

## Handover build verification

- Practice mode uses a separate database and named session. Tested the launcher PHP on port 3307 with a sample my.ini and the actual browser forms on port 8095. Chromium created a lead, completed a follow-up, converted it, attached the included PDF and verified it. A three-month INR 12,000 zero-interest application progressed through review, approval and disbursement. Four form receipts settled three instalments and closed the loan with zero balance.
- Hosting test used the generated empty-database SQL and a restricted MySQL 8 user. Login, browser and API cases, role checks, receipt reversal, reclosure and ledger diagnostics passed against a local PHP server.
- No customer domain, hosting account, Apache configuration, SSL termination, Windows batch execution or real bank movement was tested in that environment. Follow the acceptance and deployment sections before operating with client data.
