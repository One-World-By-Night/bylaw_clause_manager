# Bylaw Groups

The bylaw sets clauses belong to, such as Character or Membership.

## Who can use this

Site admins.

## How to get there

wp-admin → **Bylaw Clauses** → **Bylaw Groups** (the screen is titled **Manage Bylaw Groups**).

## The screen

- One row per group: its **Group Key** and its **Label**, with **Remove**.
- **Add Group** - an empty row for a new group.
- **Save Groups** keeps the changes.

## Common tasks

### Add a bylaw group

1. Click **Add Group**.
2. Type a short **Group Key** in lowercase, such as `membership`, and its **Label**, such as Membership.
3. Click **Save Groups**.
4. Put `[render_bylaws group="membership"]` on the page that should show it.

## Things to know

- The **Group Key** is what clauses and pages use. Changing or removing it leaves its clauses without a group.
- The **Label** is only the name shown in lists.

## Troubleshooting

- **A group's clauses vanished from the lists.** Its key was changed or removed. Put it back exactly as it was.

## Related

- [Bylaw Clauses](clauses.md)
- [Reading the Bylaws](displaying-bylaws.md)
