---
applyTo: "{app/Services/JournalAutoPostingService.php,app/Http/Controllers/PenjualanController.php,app/Http/Controllers/PembelianController.php,tests/Feature/JurnalUmumManagementTest.php,tests/Feature/TransactionFlowTest.php}"
---

# Transaction and accounting rules

- Treat a business transaction and its dependent stock and journal writes as one atomic operation wherever they are initiated together.
- If any required write fails, propagate the error so the encompassing database transaction rolls back; never leave a transaction header without its detail rows.
- Never create a sales journal for a sale that is not complete and fully paid or whose confirmed payment amount does not equal the transaction total.
- Do not recognize COD revenue until the applicable collection/recognition flow is explicitly supported.
- A purchase changes stock only for quantities actually received. Partial receipts must not duplicate stock or journal amounts.
- Journal posting must be balanced, idempotent for a source event, and tied to the originating sale or receipt.
- Resolve accounting accounts using active COA integration roles; do not hard-code account codes as business assumptions.
- Keep payment webhooks authenticated and idempotent. Do not trust client-supplied payment status or amount.
- Test successful, invalid, duplicate, and persistence-failure paths with synthetic data and fake external services.
