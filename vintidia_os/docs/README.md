# Vintidia OS: architecture pack (for review)

Version 0.1, 6 December 2026. Status: **draft for review**. No application code will be written for the new modules until the founder approves these documents.

Vintidia OS is the central operating system for the four Vintidia divisions. It runs at **os.vintidia.com**, which replaces `admin.vintidia.com` from the master prompt. It grows out of the Vintidia Center that is already live there (projects, countries, users, roles, activity log, English / Arabic / Italian).

| # | Document | What it answers |
|---|---|---|
| 1 | [DECISIONS.md](DECISIONS.md) | What is decided, what is proposed, and what only the founder can decide. **Read first.** |
| 2 | [ARCHITECTURE.md](ARCHITECTURE.md) | System architecture, module boundaries, module dependency map, events, finance core, security, deployment |
| 3 | [SRS.md](SRS.md) | Software Requirements Specification: numbered requirements per module, with acceptance tests |
| 4 | [ERD.md](ERD.md) | Database ERD and schema rules, per module |
| 5 | [ROADMAP.md](ROADMAP.md) | Implementation phases, starting from what is live today, with exit criteria per phase |

The master prompt lists 20 deliverables (section 16). This pack covers the five it asks for first (section 17): architecture, SRS, ERD, module dependency map and roadmap. The others are produced at the start of the phase that needs them; [ROADMAP.md](ROADMAP.md) says which phase each one belongs to.

## How to review

1. Answer the open questions in [DECISIONS.md](DECISIONS.md) §3. Several of them change the schema.
2. Approve or change the proposals in [DECISIONS.md](DECISIONS.md) §2.
3. Approve Phase 1 in [ROADMAP.md](ROADMAP.md). Work starts only after that.

Tax rates, legal texts and accounting treatment in these documents are **structure only**. A qualified Egyptian accountant must review the tax and accounting configuration before any invoice is issued from the system.
