# Curriculum rollout

The regular Laravel migration adds versioned curricula and keeps the old columns synchronized while both releases can access the database. Published workload versions retain their stored snapshots.

## Expand and reconcile

1. Take a PostgreSQL backup. Rehearse the migration on a restored copy before upgrading an existing deployment.
2. Run `php artisan migrate --force` from `backend`.
3. Run `php artisan curriculum:reconcile` to list unresolved IDs. This command is read-only by default.
4. Run `php artisan curriculum:reconcile --apply` to import verified program placements, pin sections with existing program and term links, and record legacy reasons on unmatched offerings. Review every remaining ID. Confirm missing program and term values with the registrar before correcting them. Do not infer curriculum placements from catalog year or semester values.
5. Deploy the API and frontend together and restart queue workers. New sections require a published curriculum. Existing sections can continue using a retired curriculum. Use the preview to add curriculum offerings and the individual form for an off-cycle class.

## Verify before cleanup

Compare section, offering, and workload IDs and counts, including soft-deleted rows. Confirm that derived teaching course and term values agree with the previous columns. Download the three export types for a published version and compare their workbook contents. Test an offering preview, an idempotent bulk retry, and a workload generation run.

Pause application writers and queue workers, run the read-only reconciliation again, and take a fresh backup. Run the cleanup only after reconciliation passes and every installed application and queue worker uses the updated code.

```sh
php artisan migrate --path=database/cleanup --force
```

Cleanup archives the old catalog placement metadata and removes the synchronized teaching columns. It refuses to run if unresolved records or mismatches remain. Recovery after cleanup uses the pre-cleanup backup. It is safe to leave the expanded schema deployed while reviewing historical records.
