# Bylaws Troubleshooting

Fixes for what goes wrong most with the bylaws: clauses in the wrong place, pages out of date, and renumbering that won't run.

## Who can use this

Site admins, except the last entries, which are for anyone reading the bylaws.

## How to get there

Most fixes start from wp-admin on council.owbn.net → **Bylaw Clauses**.

## The screen

Most fixes use [Bylaw Clauses](clauses.md), [Editing a Clause](clause-edit.md) and [Bulk Edit](bulk-edit.md).

## Common tasks

### Put a clause back in its place

1. In **All Bylaw Clauses**, find it with **Filter Title**.
2. Click **Quick Edit** and pick the right **Parent Clause**.
3. Click **Update**.

### Undo a change to a clause's text

1. Open the clause.
2. Open **Revisions**, pick the earlier version and restore it.

## Things to know

- Clauses sort by title, so titles need the same pattern throughout: `2`, `2_g`, `2_g_i`.
- The public pages refresh whenever a clause is saved.

## Troubleshooting

- **Clauses are out of order.** Their titles don't follow the pattern. Fix the titles, or renumber the section in [Bulk Edit](bulk-edit.md).
- **A clause is nested under the wrong one.** Its **Parent Clause** is wrong; a rename changes numbers, not parents. For one clause, use **Quick Edit**; for many, **Fix Parents from Titles** in [Bulk Edit](bulk-edit.md).
- **A clause is missing from the public page.** It's a draft, or it has no **Bylaw Group**.
- **Delete & Renumber refuses.** The clause has sub-clauses, or a number out of sequence. The message says which.
- **Searching the public page misses a clause.** The search looks in the text, not the numbers.
- **The public page looks old.** Reload it; it refreshes when a clause is saved.

## Related

- [Bylaw Clauses](clauses.md)
- [Bulk Edit](bulk-edit.md)
- [Reading the Bylaws](displaying-bylaws.md)
- [Bylaw Clause Manager Overview](../overview.md)
