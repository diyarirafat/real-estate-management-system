# Real Estate Management System

CMPE 410 · December 20 checkpoint · Diyari and Mateen

## Client interview notes

The client runs a real estate business with four branches. At our first meeting, we showed a working demo and discussed how staff handle contracts, receipts and weekly financial reviews. The client liked the ease of use and gave us permission to start development.

| Topic           | What we learned                                                                                | How it shaped the project                                                                         |
| --------------- | ---------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------- |
| Contracts       | The client wants to move contracts from paper into the system.                                 | Link each sale or rental agreement to a property, a customer and the staff member who created it. |
| Receipts        | The client wants to keep paper receipts.                                                       | Leave the paper receipt process in place.                                                         |
| Weekly finances | The client reviews finances on paper each week and wants to track income, expenses and profit. | Record dated income and expense entries by branch so the weekly balance can be calculated.        |

## University project scope

We use fictional records for the demonstration. The team designed four roles to control access. The checkpoint demonstrates the `users.manage` permission at `/admin/check`. The Owner and Admin see a welcome message. The Branch Manager and Employee receive HTTP 403 Forbidden. All four active roles have dashboard access.

## Entity relationship diagram

[Open the editable diagram with all fields and keys](ERD.drawio)

The diagram below summarizes the nine tables. A user has one role and may belong to a branch. The `permission_role` table connects roles and permissions. Each agreement belongs to a property, and that property identifies its branch.

```mermaid
erDiagram
    roles ||--o{ users : "assigned to"
    roles ||--o{ permission_role : "grants"
    permissions ||--o{ permission_role : "linked through"
    branches o|--o{ users : "has staff"
    branches ||--o{ properties : "manages"
    branches ||--o{ transactions : "records"
    properties ||--o{ agreements : "covered by"
    customers ||--o{ agreements : "sign"
    users ||--o{ agreements : "create"
```
