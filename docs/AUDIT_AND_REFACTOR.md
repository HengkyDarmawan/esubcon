# AUDIT_AND_REFACTOR.md

# Codebase Audit, Business Flow Validation, Database Refactor & Implementation Plan
## CodeIgniter 4 + PostgreSQL — Subcontract Manufacturing Management System

> **IMPORTANT FOR CLAUDE CODE**
>
> You are acting as a **Senior System Analyst, Senior Software Architect, Senior CodeIgniter 4 Engineer, Senior PostgreSQL Engineer, ERP/MRP Analyst, Inventory System Engineer, and Refactoring Specialist**.
>
> This is an **existing production/development project**, not a greenfield project.
>
> Your first job is **NOT to rewrite the application**.
>
> Your first job is to:
>
> 1. Read and understand the existing project.
> 2. Audit the current architecture and business flow.
> 3. Map existing code/database behavior against the target business rules in this document.
> 4. Identify bugs, duplicated logic, broken assumptions, security risks, data-integrity risks, and architectural weaknesses.
> 5. Produce a migration/refactor strategy.
> 6. Refactor incrementally and safely.
> 7. Preserve existing usable functionality whenever possible.
>
> Never assume the current implementation is correct simply because it already exists.
>
> Never assume this document maps one-to-one to the current tables/controllers/models.
>
> Always inspect the actual codebase first.

---

# 1. PROJECT OBJECTIVE

This system manages subcontract manufacturing activities between:

- **PT IRC** as the main/principal company and job giver.
- Multiple **Subcontract Companies** as manufacturing partners.
- Production operators/checkup users.
- QC users belonging to each subcontract company.
- A separate **Super Admin** for system administration.

The system must support:

- Schedule creation/import.
- Finished Good planning.
- BOM per subcontract company.
- Material requirement calculation.
- Material request.
- Material PO.
- MOQ adjustment.
- Unit conversion.
- Material delivery from IRC to Subcontract.
- Partial shipment.
- Partial receipt.
- Delivery discrepancy.
- Material inventory at Subcontract.
- Production in multiple production runs.
- Material issue and material return.
- Multi-stage configurable QC.
- NG/reject recording.
- Finished Goods inventory.
- FG delivery from Subcontract to IRC.
- Multi-schedule/multi-product shipment.
- IRC FG receipt.
- FG rejection.
- Schedule fulfillment.
- Document traceability.
- Immutable finalized documents.
- Audit trail.
- Settlement/invoice-related pricing.
- Historical stock movement.

The system must prioritize **traceability, correctness, data integrity, auditability, and flexibility** over shortcut implementations.

---

# 2. NON-NEGOTIABLE DEVELOPMENT RULES

Claude must obey all rules below.

## 2.1 Do not rewrite blindly

Before changing anything:

- inspect routes;
- controllers;
- models;
- entities;
- services;
- helpers;
- libraries;
- filters;
- migrations;
- seeders;
- views;
- JS/AJAX logic;
- validation;
- session/auth logic;
- PostgreSQL schema;
- indexes;
- constraints;
- triggers if any;
- existing document/PDF generators;
- code-number generators;
- inventory logic;
- schedule import logic;
- BOM logic;
- material transaction logic;
- production logic;
- QC logic.

Create a map of:

```text
CURRENT FLOW
↓
PROBLEM
↓
TARGET FLOW
↓
REFACTOR REQUIRED
```

Do not remove a working module until its replacement is validated.

---

## 2.2 Business logic must not live primarily inside Controllers

Controllers should mainly handle:

```text
Request
→ Authorization
→ Validation
→ Service
→ Response
```

Business rules belong inside dedicated domain/application services.

Preferred target services may include:

```text
ScheduleService
MaterialPlanningService
MaterialReservationService
UnitConversionService
PricingService
MaterialRequestService
MaterialPOService
MaterialShipmentService
MaterialReceiptService
InventoryService
ProductionService
QualityControlService
FinishedGoodService
DocumentService
DocumentReferenceService
AuditService
CodeGeneratorService
```

Do not force these exact names if the current structure already has a better equivalent.

---

## 2.3 PostgreSQL transaction safety

Operations affecting multiple related records MUST use DB transactions.

Examples:

### Material receipt

```text
Create GR
+ create receipt items
+ create inventory movement
+ update shipment fulfillment state
+ record discrepancy
+ update outstanding quantity
+ write audit log
```

must be atomic.

If one fails:

```text
ROLLBACK
```

Never allow cases such as:

```text
GR created but inventory not updated
```

or:

```text
Inventory updated but GR failed
```

---

# 3. COMPANY MODEL

The system already has a **Company** menu.

Use Company as the ownership/business organization layer.

Recommended conceptual model:

```text
companies
```

with fields conceptually similar to:

```text
id
company_code
company_name
company_type
is_active
created_at
updated_at
```

Company types:

```text
PRINCIPAL
SUBCON
```

Rules:

- PT IRC is the only active `PRINCIPAL`.
- Multiple `SUBCON` companies may exist.
- Do not hardcode PT IRC numeric ID in business logic.
- If PT IRC must be locked as one principal, enforce through configuration/database rules, not random controller checks.
- Company scope must be enforced for data access.

Example:

```text
PT IRC      → PRINCIPAL
Subcon A    → SUBCON
Subcon B    → SUBCON
Subcon C    → SUBCON
```

---

# 4. USER & ROLE MODEL

Target global roles:

```text
SUPER_ADMIN
PRINCIPAL
SUBCON
QC
```

Do not permanently hardcode roles such as:

```text
QC2
QC3
```

because QC stages can vary per Subcontract.

## SUPER_ADMIN

Responsibilities:

- System configuration.
- Master administrative access.
- User management.
- Company management.
- Technical/system maintenance.
- Audit visibility.

Super Admin is NOT automatically the PT IRC operational user.

This is a mandatory separation from the current design if Super Admin is currently attached to PT IRC.

## PRINCIPAL

PT IRC operational users.

Can typically:

- create/import schedule;
- manage/release schedules;
- manage master product/BOM/pricelist according to permission;
- approve material requests;
- adjust approved quantities due to MOQ;
- adjust units where valid;
- add approval notes;
- issue Material PO;
- create material shipment;
- view all subcontract transactions;
- receive Finished Goods;
- inspect discrepancies;
- access settlement-related data.

## SUBCON

Users belonging to a specific Subcontract Company.

Can typically:

- view only their own schedules;
- see material requirement;
- see available/incoming/projected material;
- create material request;
- add Other Material manually;
- receive material;
- create production runs;
- perform initial production/checkup activity if authorized;
- see their inventory;
- deliver Finished Goods.

## QC

QC users belong to their own Subcontract Company.

They can only perform QC stages assigned to their user/employee/company configuration.

---

# 5. COMPANY DATA ISOLATION

Subcon users must NEVER access another Subcontract's operational data.

Example:

```text
User Company = Subcon A
```

must not be able to fetch:

```text
Subcon B schedule
Subcon B inventory
Subcon B production
Subcon B material request
Subcon B delivery
```

Enforce scope server-side.

Never rely only on hidden buttons in the UI.

Audit all:

- direct URL access;
- AJAX endpoints;
- API endpoints;
- export/download endpoints;
- PDF endpoints;
- data-table endpoints.

PT IRC can access all Subcontract data based on permission.

Super Admin can access system-wide data but should not accidentally act as operational approval user.

---

# 6. MASTER PRODUCT MODEL

The UI may continue using the term:

```text
Main Product
```

Products consist of:

```text
FG
MATERIAL
OTHER_MATERIAL
```

Prefer one product master table conceptually:

```text
products
```

with:

```text
product_type
```

instead of separate unrelated stock implementations unless existing architecture strongly requires otherwise.

## FG

Finished Good manufactured by Subcontract.

## MATERIAL

Material included in BOM and automatically calculated for requirement planning.

Examples:

```text
Coffee Powder
Sugar
Packaging
```

## OTHER_MATERIAL

Material that remains stock-tracked but is not automatically predicted from BOM.

Example:

```text
Bubble Wrap
```

Important:

```text
Can track stock          = YES
Automatically plan usage = NO
```

Recommended conceptual field:

```text
planning_method
```

Possible:

```text
AUTO
MANUAL
```

Typical:

```text
MATERIAL       → AUTO
OTHER_MATERIAL → MANUAL
```

---

# 7. UNIT CONVERSION — CRITICAL SYSTEM RULE

Unit conversion must be implemented as **one centralized engine**.

Do NOT implement different formulas independently in:

- PO controller;
- inventory controller;
- production controller;
- PDF generator;
- receipt controller;
- JavaScript;
- helper;
- report module.

All conversions must use the same source of truth.

---

# 8. UNIT DIMENSIONS

Units should have dimensions.

Examples:

```text
GRAM  → WEIGHT
KG    → WEIGHT
TON   → WEIGHT

CM    → LENGTH
METER → LENGTH

PCS   → QUANTITY
BOX   → QUANTITY
CARTON→ QUANTITY
```

Global conversions may include:

```text
1 KG = 1000 GRAM
1 METER = 100 CM
```

Invalid automatic conversion:

```text
KG → PCS
```

must be rejected unless an explicit product-specific conversion rule exists and the business allows it.

---

# 9. PRODUCT-SPECIFIC UNIT CONVERSION

Some conversions depend on the product.

Example:

```text
Product A:
1 BOX = 20 PCS

Product B:
1 BOX = 50 PCS
```

Bubble Wrap:

```text
1 ROLL = 100 METER
```

These must not be placed as universal unit conversions.

Recommended conceptual structure:

```text
units
unit_conversions_global
product_unit_conversions
```

or equivalent normalized structure.

---

# 10. BASE UNIT

Every product must have a base unit.

Recommended:

Use the smallest reasonable auditable unit where practical.

Examples:

```text
Coffee Powder
Base Unit = GRAM

Finished Sachet
Base Unit = PCS
```

Internal stock ledger uses base quantity.

Example:

```text
User receives: 2.5 KG
Base Qty:      2500 GRAM
```

Store both:

```text
transaction_qty
transaction_unit_id
base_qty
base_unit_id
```

---

# 11. DISPLAY UNIT, TRANSACTION UNIT & PRICING UNIT

Do not confuse the following concepts:

## Base Unit

Internal stock/storage quantity.

## Display Unit

Default user-facing display.

## Transaction Unit

Unit selected by user in a transaction.

## Pricing Unit

Unit used by the agreed price.

Example:

```text
Product        : Coffee Powder
Base Unit      : GRAM
Display Unit   : KG
Transaction    : 500 GRAM
Pricing Unit   : KG
Price          : Rp20,000 / KG
```

Correct calculation:

```text
500 GRAM
→ 0.5 KG

0.5 × Rp20,000
=
Rp10,000
```

Never calculate:

```text
500 × Rp20,000
```

---

# 12. PRICING FORMULA

Mandatory rule:

```text
Pricing Quantity
=
Convert(Transaction Quantity, Transaction Unit → Pricing Unit)

Subtotal
=
Pricing Quantity × Unit Price
```

The system must support both directions.

Example:

```text
Price = Rp20 / GRAM
Order = 2 KG

2 KG → 2000 GRAM
2000 × 20
=
Rp40,000
```

---

# 13. NUMERIC DATA TYPES

Do not use unsafe floating-point logic for stock/pricing.

Audit current schema.

Prefer PostgreSQL:

```sql
NUMERIC(20,6)
```

or another appropriate NUMERIC precision.

Price/money may require a different precision depending on the existing design.

Avoid calculations that rely on:

```text
float
double
```

for inventory balances and financially relevant quantities.

---

# 14. UNIT CONVERSION SNAPSHOT

Finalized historical documents must not change if unit conversion master changes later.

Therefore transaction items must snapshot relevant conversion information.

Conceptually store:

```text
transaction_qty
transaction_unit_id

base_qty
base_unit_id

conversion_factor_snapshot

pricing_qty
pricing_unit_id
pricing_conversion_snapshot

unit_price
subtotal
```

Example:

At transaction date:

```text
1 CARTON = 20 BOX
```

Later master changes:

```text
1 CARTON = 24 BOX
```

Old PO must remain calculated using:

```text
20 BOX
```

---

# 15. BOM MODEL

BOM is not global only by Finished Good.

BOM can differ by Subcontract Company.

Example:

```text
FG Coffee Sachet
Subcon A:
Coffee = 5g
Sugar  = 10g

Subcon B:
Coffee = 6g
Sugar  = 9g
```

Therefore BOM must conceptually be versioned by:

```text
FG
Company/Subcon
Revision
Effective Date
```

---

# 16. BOM VERSIONING

BOM must support:

```text
revision
effective_from
effective_to
status
```

Old schedules must not recalculate using new BOM.

At schedule release/requirement generation, preserve BOM revision/snapshot references needed to reproduce the original calculation.

---

# 17. PRICELIST MODEL

Pricelist may differ by Subcontract.

Example FG manufacturing price:

```text
FG Coffee
Subcon A = Rp500/PCS
Subcon B = Rp600/PCS
```

Material selling price may also differ:

```text
Coffee Powder
Subcon A = Rp200/unit
Subcon B = Rp250/unit
```

Pricelist must support:

```text
company/subcon
product
price
pricing_unit
effective_from
effective_to
revision/version
```

Historical PO must use a price snapshot.

Never regenerate old PDF value from the latest current master price.

---

# 18. SCHEDULE — ROOT BUSINESS DEMAND

All operational demand starts from PT IRC Schedule.

Schedule is created/imported by PT IRC.

A schedule is related to:

```text
Subcontract Company
Schedule Date
FG
Quantity
Commercial/Agreed Price
```

Exact columns should be mapped from current implementation.

---

# 19. SCHEDULE STATUS

Recommended lifecycle:

```text
DRAFT
RELEASED
IN_PROGRESS
COMPLETED
REVISED
VOID
```

Do not add unnecessary cancellation flows if the business does not have normal cancellation.

## DRAFT

- imported/created;
- editable based on permissions;
- does not reserve material;
- does not affect material planning.

## RELEASED

- validated by IRC;
- active operational demand;
- BOM explosion occurs;
- material requirement/reservation becomes active.

## IN_PROGRESS

Derived when production/fulfillment has started.

## COMPLETED

Schedule fulfilled according to **Accepted FG Receipt by IRC**.

## REVISED

Used when a released schedule needs correction.

Preserve prior version/history.

## VOID

Exceptional administrative error only.

Should normally be allowed only if there are no meaningful downstream transactions.

Do not physically delete business documents.

---

# 20. SCHEDULE PRIORITY

Material planning priority is based on:

```text
schedule_date / required_date
```

not random click order.

Priority rule:

```text
Earlier date first.
```

Tie-breaker:

```text
document number
or created_at
```

Use a deterministic rule.

Important:

Material planning priority does NOT mean Subcontract is forbidden from choosing another transaction to produce.

Subcontract production execution is based on selected transaction/schedule code.

Therefore distinguish:

```text
Planning Priority
```

from:

```text
Production Execution Choice
```

---

# 21. MATERIAL REQUIREMENT PLANNING

Use a simplified MRP concept.

When a schedule is `RELEASED`:

```text
Schedule Qty
× BOM per FG/Subcon
=
Gross Material Requirement
```

Example:

```text
100 PCS Coffee Sachet

1 PCS:
Coffee = 5g
Sugar  = 10g
```

Requirement:

```text
Coffee = 500g
Sugar  = 1000g
```

---

# 22. INVENTORY CONCEPTS

Do not mix these concepts.

## On Hand

Actual physical stock already received by Subcontract.

## Reserved / Required

Material demand allocated/planned for active released schedules.

## Available

Simplified:

```text
Available = On Hand - Reserved
```

Implementation may require time-phased allocation; inspect requirements carefully.

## Incoming

Material physically dispatched by IRC but not yet accepted/received by Subcontract.

Incoming is NOT physical stock.

## Projected Availability

Planning-only value:

```text
Projected Availability
=
Available
+ Confirmed Incoming
```

---

# 23. PHYSICAL SHORTAGE VS PROJECTED SHORTAGE

Do not show only one ambiguous shortage number.

Recommended logic:

```text
Physical Shortage
=
Requirement
- Available Physical Inventory
```

Planning logic:

```text
Projected Shortage
=
Requirement
- Available Physical Inventory
- Confirmed Incoming
```

Clamp negative shortage to zero.

UI should clearly distinguish:

```text
Requirement
Physical Available
Incoming
Projected Available
Projected Shortage
```

---

# 24. INCOMING MATERIAL RULE

Only quantity in an actual dispatched shipment is `INCOMING`.

Example:

Material PO:

```text
Approved = 10 KG
```

IRC has shipped only:

```text
4 KG
```

Then:

```text
Incoming = 4 KG
Not yet shipped = 6 KG
```

Never:

```text
Incoming = Approved PO Qty
```

---

# 25. RECEIPT DIFFERENCE / SHORT RECEIPT

Example:

```text
Shipment Qty = 2 KG
Actual Received = 1 KG
```

Rules:

- Inventory increases only by `1 KG`.
- Difference `1 KG` remains outstanding.
- Do not pretend fulfillment is complete.
- Do not automatically generate fake physical stock.
- Do not silently modify original shipment quantity.

Record:

```text
Shipped
Received
Variance
Outstanding
```

PT IRC must be notified/able to see the shortage.

---

# 26. OUTSTANDING MATERIAL RULE

The business decision is:

If Material PO Approved Qty is:

```text
10 KG
```

and total Subcontract received is:

```text
9 KG
```

then:

```text
Outstanding = 1 KG
```

IRC must still fulfill the missing quantity.

Commercial PO value remains based on:

```text
10 KG
```

because the missing material is still owed.

---

# 27. MATERIAL PO COMMERCIAL VALUE

Material PO is a real commercial/settlement transaction.

Commercial value:

```text
Approved Qty
→ convert to Pricing Unit
× Approved Price
```

It is NOT recalculated downward simply because the first shipment/receipt is short.

Example:

```text
Approved = 10 KG
Price = Rp20,000/KG

PO Value = Rp200,000
```

If only 9 KG is initially received:

```text
PO Value remains Rp200,000
Outstanding delivery = 1 KG
```

---

# 28. MATERIAL REQUEST

Material Request is created by Subcontract after reviewing:

- requirement;
- on-hand stock;
- reserved stock;
- incoming stock;
- projected shortage.

The system should recommend quantities but user may add/edit according to allowed rules.

Other Material can be added manually.

---

# 29. MULTI-SCHEDULE MATERIAL REQUEST

A Material Request MAY combine requirement from multiple schedules.

Example:

```text
SCH-001 Coffee = 2 KG
SCH-002 Coffee = 3 KG
SCH-003 Coffee = 1 KG

MRQ-001 Coffee = 6 KG
```

However, source allocation must remain traceable.

Do not lose:

```text
MRQ Item
→ Schedule source allocations
```

Conceptually:

```text
material_request_item_allocations
```

or equivalent.

This preserves:

```text
WHY WAS THIS MATERIAL REQUESTED?
```

without forcing physical stock to be permanently locked to those schedules.

---

# 30. REFERENCE DOES NOT MEAN STOCK LOCK

Critical principle:

```text
Reference Traceability ≠ Physical Stock Lock
```

Example:

```text
MPO-001
Reference:
SCH-001
```

means:

```text
The material was requested because of SCH-001.
```

It does NOT automatically mean:

```text
This material can never be used by another schedule.
```

---

# 31. SHARED MATERIAL STOCK

Default material inventory policy:

```text
SHARED
```

If extra material remains due to MOQ or over-ordering, it becomes Free Stock for the same Subcontract.

Example:

```text
Need = 2 KG
MOQ = 10 KG
Received = 10 KG
Used = 2 KG

Free Stock = 8 KG
```

Future schedules may consume the 8 KG.

This avoids stock being trapped by old transaction codes.

---

# 32. OPTIONAL DEDICATED MATERIAL

Prepare architecture so a material may optionally be dedicated if business later requires it.

Possible policy:

```text
SHARED
DEDICATED
```

Typical dedicated examples:

```text
customer-specific printed packaging
special label
unique campaign packaging
special batch
```

Do not force dedicated logic into every normal material.

If the current business does not need it now, support can remain dormant/configurable.

---

# 33. MOQ RULE

Subcontract may request:

```text
2 KG
```

PT IRC may approve:

```text
10 KG
```

due to MOQ.

Subcontract does NOT need to approve again.

Preserve both values:

```text
requested_qty = 2 KG
approved_qty  = 10 KG
```

and reason such as:

```text
MOQ
```

Never overwrite historical requested quantity.

---

# 34. MATERIAL FLOW

Target conceptual flow:

```text
Released Schedule
      ↓
Material Requirement
      ↓
Material Request
      ↓
IRC Review
      ↓
Material PO
      ↓
Material Shipment
      ↓
IN TRANSIT
      ↓
Subcontract Receipt / GR
      ↓
Subcontract Inventory
```

PT IRC material inventory is NOT managed in this application.

IRC has another external system which is not integrated.

Therefore DO NOT implement:

```text
IRC Material Stock Deduction
```

unless existing business requirements explicitly change.

System only knows:

```text
IRC approved
IRC shipped
Subcontract received
Outstanding
```

---

# 35. PT IRC INVENTORY

Current rule:

PT IRC does not have Material Inventory in this application.

However, PT IRC can have Finished Goods Inventory after accepted receipt from Subcontract.

Conceptually:

```text
PT IRC
→ Finished Goods Inventory

Subcontract
→ Material Inventory
→ Other Material Inventory
→ Finished Goods Inventory
```

Do not force the UI to show empty Material warehouse for IRC.

---

# 36. MATERIAL SHIPMENT

One Material Shipment may contain items from multiple Material POs.

Example:

```text
MPO-001 → Coffee 2 KG
MPO-002 → Coffee 2 KG
```

Shipment:

```text
MSJ-001
Coffee total 4 KG
```

But underlying item references must preserve the PO allocations.

The system must support partial shipment.

---

# 37. MATERIAL RECEIPT / GR

When Subcontract receives shipment:

- user checks actual received quantity;
- actual received may differ from shipped;
- receipt creates inventory;
- discrepancy is recorded;
- missing quantity remains outstanding.

Inventory must be updated based on:

```text
RECEIVED QTY
```

not:

```text
SHIPPED QTY
```

---

# 38. OTHER MATERIAL

Other Material remains inventory-tracked.

It is simply excluded from automatic BOM-based material requirement planning.

Example Bubble Wrap:

```text
Purchase Unit = ROLL
Usage Unit = CM
```

If product-specific conversion exists:

```text
1 ROLL = 100 METER
1 METER = 100 CM
```

then stock can still be normalized.

Planning:

```text
MANUAL
```

Inventory:

```text
TRACKED
```

---

# 39. PRODUCTION MODEL

One schedule may have multiple Production Runs.

Example:

```text
SCH-001 Target = 1,000 PCS

PRO-001 = 300
PRO-002 = 400
PRO-003 = 350
```

Overproduction is allowed.

---

# 40. PRODUCTION RUN

Production must be tied to a schedule/transaction code.

Subcontract chooses which schedule transaction to produce.

Each Production Run should preserve:

```text
production_code
company/subcon
schedule reference
FG
planned/input qty
production date/time
operator
machine
material issue references
QC workflow reference
status
```

Adjust based on current system.

---

# 41. EMPLOYEES & MACHINE

Employees and machine data are part of production traceability.

When a QC/checkup user submits:

```text
checker user
employee
company
timestamp
```

must be derived from authenticated session/configuration where possible.

Do not allow user to impersonate another checker through editable request fields.

---

# 42. MATERIAL ISSUE TO PRODUCTION

This is critical.

BOM requirement is a PLAN.

Material Issue is ACTUAL inventory movement.

Example:

Schedule:

```text
100 PCS
```

BOM:

```text
Coffee 5g/PCS
```

Planned requirement:

```text
500g
```

When production starts, system may prefill:

```text
Recommended Issue = 500g
```

Subcontract confirms actual issue.

If actual issue:

```text
520g
```

then inventory decreases by:

```text
520g
```

with optional reason.

---

# 43. MATERIAL RETURN

If material issued to production is not fully consumed:

```text
Issued = 500g
Returned = 20g

Actual Consumption = 480g
```

Inventory ledger:

```text
PRODUCTION_ISSUE  -500g
PRODUCTION_RETURN +20g
Net Consumption   -480g
```

Do not hide this by editing the original issue quantity.

---

# 44. DO NOT CALCULATE CONSUMPTION FROM FINAL GOOD OUTPUT

Example:

```text
Start production = 100 PCS
Final Good = 90 PCS
NG = 10 PCS
```

If BOM requires 5g coffee/PCS, do NOT assume only:

```text
90 × 5g = 450g
```

was consumed.

The rejected 10 PCS may already have consumed material.

Inventory consumption must come from:

```text
Actual Material Issue
- Actual Material Return
```

not final good count.

---

# 45. QUALITY CONTROL WORKFLOW

QC stages are configurable per Subcontract Company.

Do NOT hardcode exactly two stages.

Typical current business:

```text
Initial Checkup
QC Stage 2
QC Stage 3
```

but another Subcontract may have:

```text
Initial Checkup
Final QC
```

or more stages.

Recommended conceptual tables:

```text
quality_workflows
quality_workflow_steps
employee/user stage assignments
```

Each workflow belongs to a Company/Subcontract.

Each step has:

```text
sequence
stage_name
is_final
allowed role/user/employee mapping
```

---

# 46. INITIAL CHECKUP

Initial production/checkup can be performed by authorized Subcontract user.

It is part of the production run.

Example:

```text
Production Input = 100

Initial Checkup:
Good = 98
NG = 2
```

---

# 47. QC PER PRODUCTION RUN

QC must occur per Production Run.

Do not combine separate Production Runs into one QC record if it destroys traceability.

Example:

```text
PRO-001 300 PCS
PRO-002 200 PCS
```

should normally have independent QC chains.

---

# 48. QC FLOW EXAMPLE

Example:

```text
Production Input = 100

Initial Checkup:
Good = 98
NG = 2

QC Stage 2:
Input = 98
Good = 95
NG = 3

QC Stage 3:
Input = 95
Good = 90
NG = 5

Final Good = 90
Total NG = 10
```

Each stage must validate:

```text
input qty
good qty
ng qty
```

and prevent impossible arithmetic.

---

# 49. QC REVISION / CORRECTION

Finalized QC history must not be overwritten.

Example original:

```text
Good = 98
NG = 2
```

Correction:

```text
Good = 97
NG = 3
Reason = Incorrect count
```

Preserve:

```text
Revision 0
Revision 1
```

The system may mark latest revision as active/current, but old values remain auditable.

---

# 50. NG REASON

NG reasons are dynamic.

Do not hardcode only one list in source code.

Examples:

```text
Seal leak
Packaging defect
Weight mismatch
Printing defect
Contamination
Other
```

Possible structure:

```text
ng_reasons
```

May be global or company-scoped depending on current requirements.

A QC stage may record multiple NG reasons and quantities.

---

# 51. FINAL QC → FG INVENTORY

When final configured QC stage is completed:

```text
Final Good Qty
```

immediately becomes Finished Good inventory of the Subcontract.

It does not need to wait until the entire schedule is complete.

Inventory movement:

```text
FG_PRODUCTION + Final Good Qty
```

---

# 52. OVERPRODUCTION

Overproduction is allowed.

Example:

```text
Schedule target = 100
Final Good produced = 105
```

Then:

```text
100 can fulfill schedule demand
5 become Free FG Stock
```

Do not discard the extra 5.

---

# 53. SHARED FG INVENTORY

FG with the same product/SKU may be used to fulfill another schedule.

Example:

```text
SCH-001 overproduced 5 PCS
SCH-002 requires same FG
```

The 5 PCS may be allocated to SCH-002.

However preserve traceability:

```text
Original Production Run
→ FG Inventory
→ Fulfillment Allocation
→ Schedule eventually fulfilled
```

Again:

```text
Origin Reference ≠ Permanent Stock Lock
```

---

# 54. FG SHIPMENT

One Finished Goods shipment may contain:

- multiple schedules;
- multiple FG products;
- partial quantities.

Example:

```text
FSJ-001

SCH-001 / FG-A = 10 PCS
SCH-002 / FG-A = 5 PCS
SCH-003 / FG-B = 8 PCS
```

Keep item-level allocation.

---

# 55. FG SHIPMENT UNIT CONVERSION

FG shipment may use alternate valid units.

Example:

```text
1 BOX = 20 PCS
```

User may ship:

```text
2 BOX
```

Inventory must normalize:

```text
40 PCS
```

Document may display:

```text
2 BOX
```

while preserving:

```text
base_qty = 40 PCS
```

---

# 56. FG RECEIPT AT IRC

Schedule fulfillment is based on:

```text
ACCEPTED FG RECEIPT BY IRC
```

not:

```text
Subcontract shipped qty
```

Example:

```text
Schedule target = 100
Subcontract shipped = 10
IRC accepted = 8

Fulfilled = 8
Outstanding = 92
```

Do NOT implement destructive logic:

```text
100
- 10 shipped
+ 2 rollback
```

Instead derive:

```text
Outstanding
=
Schedule Qty
- Total Accepted Receipt
```

This is safer and easier to audit.

---

# 57. IRC FG REJECTION

IRC may physically receive 100 PCS but accept only 95.

Example:

```text
Physical Received = 100
Accepted = 95
Rejected = 5
```

Rules:

```text
IRC FG Inventory +95
Schedule Fulfilled +95
Rejected = 5
Outstanding Schedule remains 5
```

Rejected quantity must NOT count as successful fulfillment.

---

# 58. REJECTED FG DISPOSITION

Prepare business-safe statuses such as:

```text
RETURN_TO_SUBCON
REWORK
SCRAP
ACCEPT_WITH_DEVIATION
```

If the current scope needs simpler options, use a smaller set but design extensibly.

Do not silently add rejected items to normal IRC FG stock.

A quarantine/rejected state is preferred.

---

# 59. INVENTORY LEDGER — SOURCE OF TRUTH

Do not rely only on mutable:

```text
products.stock
```

Main Product UI may show current balance, but inventory must be derived from or synchronized through auditable movement records.

Recommended concept:

```text
inventory_movements
```

Examples:

```text
MATERIAL_RECEIPT    +10000g
PRODUCTION_ISSUE      -500g
PRODUCTION_RETURN       +20g
FG_PRODUCTION           +90pcs
FG_SHIPMENT             -20pcs
FG_RECEIPT_IRC          +18pcs
STOCK_ADJUSTMENT        -0.2kg equivalent
```

Every movement should preserve:

```text
company
product
movement type
base qty
document reference
document item reference
timestamp
user
```

---

# 60. STOCK ADJUSTMENT

Users should not manually edit stock balance.

If physical count differs:

```text
System Qty   = 12.5 KG
Physical Qty = 12.3 KG
```

create:

```text
Stock Adjustment = -0.2 KG
```

with:

```text
reason
user
date
reference code
```

---

# 61. INVENTORY HISTORY

Main Product view should allow tracing:

```text
Opening
+ GR
- Production Issue
+ Production Return
+ FG Production
- Shipment
± Adjustment
```

Every row should provide clickable document reference where possible.

---

# 62. DOCUMENT NUMBERING

Document numbers are auto-generated and immutable.

Suggested pattern:

```text
SCH-YYYYMM-000001
MRQ-YYYYMM-000001
MPO-YYYYMM-000001
MSJ-YYYYMM-000001
MGR-YYYYMM-000001
PRO-YYYYMM-000001
QC-YYYYMM-000001
FSJ-YYYYMM-000001
FGR-YYYYMM-000001
STA-YYYYMM-000001
```

Existing naming may be retained if already established.

Requirements:

- generated server-side;
- unique;
- race-condition safe;
- PostgreSQL unique constraint;
- never editable by user.

Audit existing number generation for concurrent request collision.

---

# 63. DOCUMENT REFERENCE CHAIN

Every document should clearly display its source/reference documents.

Example:

```text
SCH-202608-000001
      ↓
MRQ-202608-000015
      ↓
MPO-202608-000009
      ↓
MSJ-202608-000021
      ↓
MGR-202608-000018
      ↓
PRO-202608-000031
      ↓
QC...
      ↓
FSJ-202608-000012
      ↓
FGR-202608-000010
```

---

# 64. MULTIPLE REFERENCES

Do not depend on one column:

```text
reference_code
```

because one document may reference multiple upstream documents.

Example:

```text
MSJ-025
→ MPO-001
→ MPO-002
→ MPO-005
```

Use normalized document reference relations or equivalent item-level reference architecture.

Conceptually:

```text
document_references
```

with:

```text
source_document_type
source_document_id
target_document_type
target_document_id
relation_type
```

Or a domain-specific normalized approach if more appropriate.

---

# 65. DOCUMENT TRACE UI

Provide or prepare a clear trace view.

Example:

```text
SCH-001
  ↓
MRQ-005
  ↓
MPO-001 ─┐
MPO-002 ─┼── MSJ-025
MPO-005 ─┘
             ↓
          MGR-018
             ↓
          PRO-030
             ↓
          QC
             ↓
          FSJ-010
             ↓
          FGR-008
```

Reference code should be clickable from views/PDF detail page where applicable.

---

# 66. FINAL DOCUMENT IMMUTABILITY

Once business document reaches `FINAL`, it must not be directly edited.

Applies especially to:

```text
Material PO
Material Shipment
GR
Production confirmation
Final QC
FG Shipment
FG Receipt
Settlement-related documents
```

Forbidden after final:

```text
edit qty
edit price
edit unit
edit date
edit references
delete
```

Corrections use:

```text
REVISION
CORRECTION
REVERSAL
VOID
```

depending on document type.

---

# 67. PDF IMMUTABILITY

Once a final PDF is generated, historical content must remain unchanged.

Store at minimum:

```text
document id
document number
PDF path/object reference
generated_at
generated_by
document revision/version
```

Recommended:

```text
SHA-256 hash
```

so modification can be detected.

Old document PDFs must not change because:

- pricelist changed;
- BOM changed;
- company name changed;
- unit conversion changed;
- master data changed.

Use transaction snapshots.

---

# 68. MASTER DATA EFFECTIVE DATE

At minimum audit/version:

```text
BOM
Pricelist
Product-specific unit conversions
```

with effective dates.

Master changes must not retroactively alter historical transactions.

---

# 69. AUDIT LOG

Create/strengthen audit logging.

Recommended conceptual data:

```text
user_id
company_id
action
entity_type
entity_id
document_code
before_data
after_data
reason
ip_address
user_agent
created_at
```

Especially audit:

```text
price changes
MOQ changes
approval changes
approved qty change
unit changes
receipt discrepancies
QC revisions
stock adjustment
document revision
void
settlement changes
permission changes
```

PostgreSQL JSONB may be appropriate for before/after snapshots.

---

# 70. STATUS DESIGN

Avoid inconsistent arbitrary statuses across modules.

Use clear state machines.

## Material Request example

```text
DRAFT
SUBMITTED
APPROVED
CONVERTED_TO_PO
CLOSED
```

## Material PO example

```text
APPROVED
PARTIALLY_SHIPPED
PARTIALLY_RECEIVED
FULFILLED
CLOSED
```

Exact semantics must reflect existing UI.

## Shipment example

```text
DRAFT
DISPATCHED
PARTIALLY_RECEIVED
RECEIVED
CLOSED
```

## Production example

```text
DRAFT
IN_PROGRESS
WAITING_QC
QC_IN_PROGRESS
COMPLETED
REVISED
```

Do not duplicate derived states unnecessarily if they can be calculated safely.

---

# 71. DO NOT STORE DERIVED BALANCES CARELESSLY

Avoid mutable columns such as:

```text
remaining_qty
available_qty
fulfilled_qty
```

being manually increased/decreased in many controllers without reconciliation.

Prefer derived formulas where reasonable.

Examples:

```text
Material Outstanding
=
Approved Qty
- Total Valid Received Qty
```

```text
Schedule Outstanding
=
Schedule Qty
- Total Accepted IRC FG Qty
```

If caching derived values for performance, treat them as cached projections and provide reconciliation mechanisms.

---

# 72. CONCURRENCY & RACE CONDITIONS

Audit situations where two users could:

- approve same request simultaneously;
- generate duplicate document numbers;
- allocate same material stock;
- receive same shipment twice;
- submit same QC stage twice;
- ship same FG inventory twice.

Use:

- transactions;
- row-level locking where appropriate;
- PostgreSQL constraints;
- unique indexes;
- status validation inside transaction;
- idempotency safeguards where useful.

---

# 73. SOFT DELETE VS BUSINESS DOCUMENT DELETE

Master data may use soft-delete/inactive status where appropriate.

Business transactional documents should generally NOT be physically deleted.

Use status/reversal/correction.

Audit current delete endpoints.

---

# 74. SECURITY AUDIT

Audit at minimum:

- authentication;
- session handling;
- CSRF;
- authorization;
- role validation;
- company ownership;
- IDOR;
- direct download authorization;
- SQL injection risks;
- unsafe raw queries;
- validation;
- mass assignment;
- file upload;
- import validation;
- PDF endpoint access;
- XSS;
- logging of sensitive data;
- exposed production errors.

Use CodeIgniter 4 best practices.

---

# 75. IMPORT AUDIT

Schedule import is a high-risk entry point.

Audit:

- file type;
- header validation;
- row validation;
- duplicate transaction;
- invalid company;
- invalid product;
- invalid unit;
- invalid quantity;
- invalid price;
- missing BOM;
- missing pricelist;
- invalid effective date;
- duplicate schedule code;
- partial import behavior.

Recommended:

```text
Upload
→ Parse
→ Validate Entire File
→ Preview
→ User Confirm
→ Commit Transaction
```

Do not commit half-valid data unless explicitly designed.

---

# 76. IMPORT PREVIEW

Before schedule release show:

- target Subcontract;
- FG;
- qty;
- price;
- BOM revision;
- calculated material requirement;
- validation warnings/errors.

Imported schedule remains:

```text
DRAFT
```

until explicitly released.

---

# 77. MATERIAL PLANNING RECALCULATION

Planning data changes when events occur.

Recalculate/projection update when relevant:

```text
Schedule Released
Schedule Revised
Material GR posted
Material shipment dispatched
Material shipment received
Inventory adjustment
Production issue
Production return
```

Be careful:

Actual historical requirement snapshot must remain reproducible even if projected availability changes.

---

# 78. WHEN RECEIPT IS LOWER THAN EXPECTED

Mandatory example test:

Initial:

```text
Requirement = 5 KG
Physical Available = 2 KG
Incoming = 1 KG
Projected Shortage = 2 KG
```

Later incoming actual receipt is only:

```text
0.5 KG
```

Then system must update physical stock to:

```text
2.5 KG
```

and projected/physical shortage must recalculate accordingly.

Do not preserve an obsolete “enough material” status from before receipt.

---

# 79. PRODUCTION MATERIAL AVAILABILITY

Before Production Run confirmation:

show material availability based on actual Subcontract stock.

If requirement is not enough:

- warning;
- block or allow override depending on business policy discovered in existing system;
- do not assume incoming is already consumable.

Incoming shipment is not usable until GR.

---

# 80. PRODUCTION MATERIAL PREFILL

To reduce user burden:

Production material issue screen may prefill recommended quantities from BOM × production run qty.

Example:

```text
Production Run Qty = 100 PCS
BOM Coffee = 5g/PCS

Recommended Issue = 500g
```

User confirms or modifies actual issue.

All modification must be validated and auditable.

---

# 81. PRODUCTION YIELD

System can calculate:

```text
Yield %
=
Final Good
/ Production Input
× 100
```

Example:

```text
Input = 100
Final Good = 90

Yield = 90%
```

NG analysis can be derived separately.

Do not confuse yield with material consumption.

---

# 82. SETTLEMENT & PRICING TRACEABILITY

Because Material PO value is used for settlement/invoice:

store commercial snapshots.

At transaction item level preserve:

```text
approved_qty
approved_unit
pricing_qty
pricing_unit
unit_price
subtotal
tax/discount if applicable
price_source/pricelist revision
```

Do not depend on current pricelist during settlement calculation.

Audit any current recalculation that joins directly to live master prices.

---

# 83. CODEIGNITER 4 ARCHITECTURE REVIEW

Audit current project for:

```text
app/Controllers
app/Models
app/Entities
app/Services
app/Libraries
app/Helpers
app/Filters
app/Database/Migrations
app/Database/Seeds
app/Views
app/Config
public assets
```

Check for:

- fat controllers;
- duplicated SQL;
- business calculations in views;
- repeated conversion code;
- repeated pricing code;
- repeated status mutation code;
- model callbacks with hidden side effects;
- direct DB calls scattered everywhere.

---

# 84. TARGET LAYERING

Prefer something similar to:

```text
Controller
↓
Application/Domain Service
↓
Repository/Model
↓
PostgreSQL
```

Business policies can be centralized.

Possible:

```text
UnitConversionService
PricingService
InventoryService
MaterialPlanningService
DocumentReferenceService
```

Do not introduce unnecessary enterprise abstraction if it makes the existing CI4 application harder to maintain.

Balance clean architecture with practical maintainability.

---

# 85. DATABASE CONSTRAINTS

PostgreSQL should protect data integrity.

Audit/add where suitable:

```text
NOT NULL
FOREIGN KEY
UNIQUE
CHECK
INDEX
```

Examples:

Quantity:

```text
qty >= 0
```

QC:

```text
good_qty >= 0
ng_qty >= 0
good_qty + ng_qty <= input_qty
```

Company type rules as applicable.

Document code unique.

Prevent duplicate receipt posting.

---

# 86. INDEX AUDIT

Add indexes based on actual query patterns.

Likely candidates:

```text
company_id
product_id
schedule_id
document_code
status
schedule_date
created_at
reference ids
shipment_id
production_run_id
inventory movement product/company/date
```

Use PostgreSQL `EXPLAIN ANALYZE` for slow queries if environment/data permits.

Do not blindly add indexes to every column.

---

# 87. INVENTORY RECONCILIATION

Provide a way to validate:

```text
Opening
+ Incoming movements
- Outgoing movements
=
Current balance
```

Audit any existing stock column against ledger.

If current system stores direct stock and no ledger, migration must be carefully planned.

---

# 88. MIGRATION OF EXISTING STOCK

Do not reset current stock blindly.

Before migrating inventory:

1. Inspect how existing stock is currently calculated.
2. Determine source of truth.
3. Export snapshot.
4. Identify transaction history reliability.
5. Create opening balance migration if full reconstruction is impossible.
6. Record migration reference.
7. Reconcile old balance vs new ledger balance.

Example migration movement:

```text
OPENING_BALANCE_MIGRATION
```

with:

```text
product
company
qty
migration timestamp
legacy source
```

---

# 89. LEGACY DATA

Never assume old data has all new required references.

Migration may need nullable legacy references plus migration metadata.

Do not fabricate historical facts that cannot be proven.

Mark where necessary:

```text
legacy_unlinked
legacy_reference
migration_note
```

---

# 90. DOCUMENT SNAPSHOT STRATEGY

Final transactional documents should snapshot important display/commercial information.

Examples:

```text
company name
company address if needed
product code
product name
transaction unit
conversion
price
pricing unit
tax
notes
approver
dates
```

This prevents old PDFs from changing when master data changes.

Do not duplicate every master field unnecessarily; snapshot only historical facts required for document correctness.

---

# 91. PDF GENERATION AUDIT

Audit current PDFs:

```text
PO
Surat Jalan Material
GR Material
Production/QC documents
Surat Jalan FG
GR FG
```

Validate:

- source quantity;
- units;
- price conversion;
- reference code;
- company;
- dates;
- status;
- immutable snapshot;
- authorization.

PDF must not query live master price/BOM in a way that changes finalized historical data.

---

# 92. DOCUMENT HEADER REFERENCES

Every document view/PDF should clearly show relevant upstream reference(s).

Examples:

Material PO:

```text
Reference:
MRQ-...
SCH-...
```

Material Shipment:

```text
Reference PO:
MPO-...
MPO-...
```

GR:

```text
Reference Shipment:
MSJ-...
```

Production:

```text
Reference Schedule:
SCH-...
```

FG Shipment:

```text
Reference Schedule/Production:
...
```

Do not overload PDF with unnecessary chain detail; direct references are enough while the application trace page can show the full graph.

---

# 93. REPORTING / ANALYTICS READY

Architecture should make future reports possible:

```text
Material consumption per Subcon
Material variance
MOQ excess inventory
Outstanding Material PO
Material shipment discrepancy
Production yield
NG by reason
NG by company
NG by machine
NG by employee
FG production vs schedule
Outstanding schedule
FG rejection at IRC
Inventory aging
Stock movement history
Settlement value
```

Do not necessarily build all reports now.

Ensure data model does not make them impossible.

---

# 94. PHASE 1 — DISCOVERY / AUDIT

Before implementation, generate:

```text
docs/audit/
```

or equivalent documentation.

Required output:

## A. Current Architecture Map

List major:

- routes;
- controllers;
- models;
- services;
- DB tables;
- modules.

## B. Current Business Flow

Document existing behavior.

## C. Gap Analysis

For every rule in this document classify:

```text
ALREADY CORRECT
PARTIALLY CORRECT
INCORRECT
NOT IMPLEMENTED
UNKNOWN / NEED CODE INSPECTION
```

## D. Risk Register

Classify:

```text
CRITICAL
HIGH
MEDIUM
LOW
```

Examples:

- double stock deduction;
- invalid pricing conversion;
- cross-company access;
- mutable final PO;
- destructive QC edit;
- lost references;
- duplicate document numbering.

## E. Database Audit

Include:

- schema problem;
- missing FK;
- invalid data types;
- duplicate fields;
- broken normalization;
- direct stock risks;
- index issues.

Do not change code before producing this analysis unless a critical syntax/runtime issue prevents inspection.

---

# 95. PHASE 2 — TARGET DESIGN

After audit, produce a target design.

Include:

```text
Target Module Architecture
Target ERD
State Machines
Reference Chain
Inventory Movement Types
Unit Conversion Model
Pricing Model
Schedule/MRP Model
Production/QC Model
Migration Plan
```

Do not implement until the target design is internally consistent with existing project constraints.

---

# 96. PHASE 3 — DATABASE MIGRATION PLAN

Create incremental CodeIgniter 4 migrations.

Never manually alter production DB without migration unless explicitly requested.

Migration strategy:

```text
Add new structures
↓
Backfill/migrate legacy data
↓
Dual-read/compatibility if required
↓
Switch service logic
↓
Validate
↓
Deprecate old fields
```

Avoid huge destructive migration where incremental migration is safer.

---

# 97. PHASE 4 — CENTRAL SERVICES FIRST

Recommended refactor order:

```text
1. Company scope/auth
2. Unit Conversion Engine
3. Pricing Engine
4. Document Code Generator
5. Document Reference Engine
6. Inventory Ledger
7. Schedule Release / Material Planning
8. Material Request
9. Material PO
10. Material Shipment
11. Material Receipt / GR
12. Production Material Issue/Return
13. Configurable QC
14. FG Inventory
15. FG Shipment
16. IRC FG Receipt
17. Settlement integration
18. PDF immutability
19. Audit log
```

The final order may change after code audit, but core engines should be centralized before dependent modules.

---

# 98. PHASE 5 — MODULE-BY-MODULE REFACTOR

For every module:

1. Document current behavior.
2. Identify existing tables/code.
3. Identify target rule.
4. Write migration if necessary.
5. Implement service.
6. Update controller.
7. Update view/API.
8. Add validation.
9. Add authorization.
10. Add audit.
11. Add tests.
12. Test backward compatibility.
13. Reconcile database.
14. Only then continue.

---

# 99. DO NOT DO BIG-BANG REWRITE

Forbidden approach:

```text
Delete old modules
Create entirely new ERP
Hope it works
```

Preferred:

```text
Audit
→ isolate logic
→ migrate
→ reconcile
→ switch
→ validate
```

---

# 100. REQUIRED AUTOMATED TESTS

Where test infrastructure exists or can reasonably be added, cover:

## Unit conversion

```text
KG → GRAM
GRAM → KG
ROLL → CM product-specific
invalid KG → PCS
```

## Pricing

```text
500g × price/kg
2kg × price/gram
```

## Schedule planning

```text
BOM × qty
priority by schedule date
```

## Material receipt shortage

```text
shipped 2kg
received 1kg
inventory +1kg
outstanding 1kg
```

## MOQ

```text
request 2kg
approve 10kg
price uses 10kg
```

## Production

```text
issue
return
consumption
```

## QC

```text
multiple stages
revision
NG totals
```

## FG

```text
overproduction
shared FG
partial shipment
partial receipt
IRC reject
```

## Schedule fulfillment

```text
target 100
shipped 10
accepted 8
outstanding 92
```

---

# 101. REQUIRED EDGE CASE TEST MATRIX

At minimum test:

### Case 1

```text
No stock
No incoming
Full shortage
```

### Case 2

```text
Enough physical stock
No request needed
```

### Case 3

```text
Physical shortage
Incoming makes projected enough
```

### Case 4

```text
Incoming arrives short
Shortage becomes active again
```

### Case 5

```text
MOQ creates excess free stock
```

### Case 6

```text
Same material used by two schedules
```

### Case 7

```text
Earlier schedule priority
```

### Case 8

```text
Subcontract chooses later production transaction
```

### Case 9

```text
Material Request combines schedules
```

### Case 10

```text
One Material Shipment combines multiple POs
```

### Case 11

```text
One PO fulfilled by multiple shipments
```

### Case 12

```text
Shipment received less than shipped
```

### Case 13

```text
Gram transaction priced per KG
```

### Case 14

```text
KG transaction priced per gram
```

### Case 15

```text
Unit master changed after final PO
Old PO remains unchanged
```

### Case 16

```text
BOM changed after old schedule
Old schedule remains unchanged
```

### Case 17

```text
Multiple production runs
```

### Case 18

```text
Production issue > recommended BOM
```

### Case 19

```text
Production material returned
```

### Case 20

```text
QC stage revision
```

### Case 21

```text
Different QC workflow per Subcon
```

### Case 22

```text
Overproduction → Free FG
```

### Case 23

```text
Free FG used for new schedule
```

### Case 24

```text
FG shipment combines schedules/products
```

### Case 25

```text
IRC receives less than shipment
```

### Case 26

```text
IRC physically receives all but rejects some
```

---

# 102. REQUIRED DATABASE INVARIANTS

The implementation must protect invariants such as:

```text
Inventory cannot be increased from a shipment without GR.
```

```text
Accepted IRC FG cannot exceed physically received FG.
```

```text
QC Good + NG cannot exceed QC stage input.
```

```text
Final FG cannot be created before final QC.
```

```text
Material commercial price cannot use raw transaction qty without pricing-unit conversion.
```

```text
Subcon A cannot modify Subcon B transaction.
```

```text
Finalized documents cannot be silently overwritten.
```

```text
Material receipt cannot be posted twice.
```

---

# 103. OPENING BALANCE & TRACEABILITY

If migrating legacy inventory into ledger:

Create an explicit movement:

```text
OPENING_BALANCE
```

Do not pretend historical movements exist if they are unavailable.

Preserve legacy IDs/code for audit.

---

# 104. CODE QUALITY RULES

Prefer:

- small methods;
- clear names;
- strict validation;
- centralized enums/constants;
- DTO/value objects where genuinely useful;
- no magic numbers;
- no duplicated SQL;
- no duplicated conversion formulas;
- no duplicated pricing formulas.

Avoid overengineering.

The team must still be able to maintain the project.

---

# 105. CONFIG / CONSTANTS

Centralize business document/status/type identifiers.

Do not scatter:

```php
if ($status == 3)
```

across controllers.

Use named constants/enums/config:

```text
RELEASED
FINAL
PARTIALLY_RECEIVED
```

compatible with the CI4/PHP version used by the project.

---

# 106. DATE/TIME RULES

Audit timezone usage.

Use consistent application timezone.

Database timestamps should be consistent.

Document dates and schedule dates must not accidentally change due to timezone conversion.

---

# 107. ERROR HANDLING

Do not expose raw DB errors in production.

User-facing errors should explain business failure.

Example:

```text
Cannot finalize receipt because this shipment has already been fully received.
```

not:

```text
duplicate key...
```

Log technical details securely.

---

# 108. VALIDATION RULES

Server-side validation is mandatory even if JavaScript already validates.

Examples:

```text
quantity > 0
valid unit for product
valid company
valid schedule
valid document status
price >= 0
received <= allowed physical context
QC arithmetic valid
```

---

# 109. IMPORT & PDF SECURITY

Audit file paths and download endpoints.

Ensure users cannot manipulate:

```text
/document/download?id=...
```

to access another company’s PDF.

Check authorization before streaming any document.

---

# 110. REFERENCE CODE USABILITY

Views should prominently display:

```text
Document Code
Reference Code(s)
Company
Status
Date
```

References should be clickable where practical.

Do not expose only UUID/internal numeric IDs to operational users.

---

# 111. MAIN PRODUCT VIEW

Main Product should act as a readable inventory view.

Suggested information:

```text
Product
Product Type
Display Unit
On Hand
Reserved
Available
Incoming
Projected
Last Movement Date
```

Not all columns must be shown at once.

Company scope is mandatory.

For PT IRC:

show only relevant FG inventory according to business scope.

---

# 112. MATERIAL PLANNING VIEW

For each material/schedule:

```text
Requirement
Physical Available
Reserved
Incoming
Projected Availability
Projected Shortage
Recommended Request Qty
```

Clearly label projected values.

Do not tell user “STOCK ENOUGH” if only incoming stock makes it enough without indicating that goods are still in transit.

---

# 113. MATERIAL REQUEST UI

Should support:

- recommended material rows;
- manually added Other Material;
- selectable transaction unit;
- automatic conversion preview;
- pricing preview if appropriate;
- source schedules;
- request note.

When unit changes, quantity/pricing preview must recalculate safely using backend rules.

Frontend result must be revalidated server-side.

---

# 114. IRC MATERIAL APPROVAL UI

IRC must be able to:

- see requested qty;
- see requested unit;
- set approved qty;
- select valid approved unit;
- see normalized/base qty;
- apply MOQ;
- add notes;
- see price/pricing unit;
- see subtotal;
- finalize PO.

UI should make visible:

```text
Requested vs Approved
```

---

# 115. DELIVERY MATERIAL UI

Must support:

- multiple PO references;
- partial PO item shipment;
- unit conversion;
- shipped qty;
- remaining outstanding;
- surat jalan generation.

Do not allow shipment beyond business-valid outstanding qty unless there is an explicit approved over-delivery process.

---

# 116. MATERIAL GR UI

Subcontract receives:

```text
Shipped Qty
Actual Received Qty
Difference
Notes
```

If difference:

highlight discrepancy.

After confirmation:

- inventory changes;
- outstanding recalculates;
- shipment status updates;
- reference remains immutable.

---

# 117. PRODUCTION UI

Production Run should show:

```text
Schedule Code
FG
Target Schedule Qty
Already Produced
Already Accepted IRC
Current FG Stock
Production Run Qty
Recommended Material Issue
Actual Material Issue
Machine
Operator
```

Do not overwhelm user; organize into clear sections.

---

# 118. QC UI

QC UI should load configured workflow stage.

Show:

```text
Production Code
Stage
Input Qty
Good Qty
NG Qty
NG Reason(s)
Notes
Checker
Timestamp
```

Next stage input should derive from prior valid stage Good Qty.

---

# 119. FG SHIPMENT UI

Allow allocation from available FG stock.

User can select:

```text
FG
Schedule Reference
Qty
Unit
```

May combine multiple rows into one shipment.

Prevent double allocation beyond actual FG stock.

---

# 120. IRC FG RECEIPT UI

Display:

```text
Shipped
Physical Received
Accepted
Rejected
Reject Reason
```

Accepted:

```text
+ IRC FG Stock
+ Schedule Fulfillment
```

Rejected:

```text
Quarantine/Disposition
```

---

# 121. SCHEDULE DASHBOARD

Per schedule show at minimum:

```text
Schedule Qty
Produced Good
FG Available at Subcon
Shipped
Accepted IRC
Rejected IRC
Outstanding
```

Do not calculate completion only from shipped quantity.

---

# 122. PERFORMANCE

Do not run expensive repeated BOM/stock calculations from N+1 queries.

Audit:

- loops with DB query;
- nested AJAX;
- repeated inventory SUM;
- full table scans.

Use aggregated queries/services/cached projections where safe.

Correctness first, then optimize.

---

# 123. MATERIALIZED/CACHED BALANCE

If inventory movement grows large, a current balance table/cache may be introduced.

If used:

```text
inventory_balances
```

is a projection/cache.

The authoritative audit history remains:

```text
inventory_movements
```

Balance updates must occur transactionally.

Provide reconciliation command/service.

---

# 124. CLI / MAINTENANCE COMMANDS

Consider CI4 CLI commands for:

```text
inventory:reconcile
documents:verify-hash
references:validate
schedule:recalculate-projection
audit:check-integrity
```

Only implement commands that provide real maintenance value.

---

# 125. LOGGING

Add meaningful logs for critical failures.

Do not log passwords, full session tokens, secrets, or sensitive payload unnecessarily.

---

# 126. REFACTOR REPORT FORMAT

After initial audit, Claude must respond/create a report with this structure:

```markdown
# Audit Result

## 1. Executive Summary

## 2. Current Architecture

## 3. Current Database Map

## 4. Current Business Flow

## 5. Critical Problems

## 6. High Risk Problems

## 7. Medium/Low Risk Problems

## 8. Gap Against Target Business Rules

## 9. Proposed Target Architecture

## 10. Proposed ERD Changes

## 11. Migration Strategy

## 12. Refactor Sequence

## 13. Files To Change

## 14. Tests Required

## 15. Data Migration Risks

## 16. Recommended First Implementation Phase
```

---

# 127. BEFORE MODIFYING EACH MODULE

For every module, Claude must state internally/document:

```text
Existing behavior:
Target behavior:
Tables involved:
Files involved:
Migration needed:
Risk:
Backward compatibility:
Test cases:
```

Then implement.

---

# 128. NEVER MAKE THESE ASSUMPTIONS

Do NOT assume:

```text
Incoming = Stock
```

Do NOT assume:

```text
Shipped = Received
```

Do NOT assume:

```text
Received = Accepted
```

Do NOT assume:

```text
PO Reference = Permanent Inventory Lock
```

Do NOT assume:

```text
Final Good Qty determines material consumption
```

Do NOT assume:

```text
Transaction Unit = Pricing Unit
```

Do NOT assume:

```text
Current master price = historical transaction price
```

Do NOT assume:

```text
Current BOM = historical schedule BOM
```

Do NOT assume:

```text
One schedule = one production run
```

Do NOT assume:

```text
One PO = one shipment
```

Do NOT assume:

```text
One shipment = one PO
```

Do NOT assume:

```text
One QC configuration fits all Subcontracts
```

---

# 129. CANONICAL BUSINESS EXAMPLE — MATERIAL

Use this example to validate implementation.

Schedule:

```text
SCH-001
FG Coffee = 100 PCS
```

BOM:

```text
Coffee Powder = 50g per PCS
```

Requirement:

```text
5 KG
```

Current Subcontract:

```text
Physical Available = 2 KG
Incoming = 1 KG
Projected Shortage = 2 KG
```

Subcontract creates MR:

```text
2 KG
```

IRC MOQ:

```text
10 KG
```

Approved PO:

```text
10 KG
```

Price:

```text
Rp20,000/KG
```

PO value:

```text
Rp200,000
```

IRC ships first:

```text
4 KG
```

Subcontract actually receives:

```text
3 KG
```

Inventory:

```text
+3 KG
```

Difference:

```text
1 KG
```

Outstanding overall PO based on received:

```text
7 KG
```

IRC later sends remaining deliveries.

When cumulative actual receipt reaches:

```text
10 KG
```

PO fulfillment is complete.

Excess over schedule requirement remains shared Subcontract stock.

---

# 130. CANONICAL BUSINESS EXAMPLE — PRICING UNIT

Product:

```text
Coffee Powder
Base Unit = GRAM
Pricing Unit = KG
Unit Price = Rp20,000/KG
```

Order:

```text
500 GRAM
```

Calculation:

```text
500 GRAM = 0.5 KG
0.5 × Rp20,000
= Rp10,000
```

PDF must not show a nonsensical Rp10,000,000 subtotal.

---

# 131. CANONICAL BUSINESS EXAMPLE — PRODUCTION

Schedule:

```text
100 PCS
```

Production Run:

```text
Input = 100
```

Material Issue:

```text
Coffee = 500g
Sugar = 1000g
```

QC:

```text
Stage 1:
Good 98
NG 2

Stage 2:
Good 95
NG 3

Final Stage:
Good 90
NG 5
```

Final FG:

```text
90 PCS
```

Inventory material consumption is NOT recalculated to 90 × BOM.

Material consumption remains based on issue-return.

FG Inventory:

```text
+90 PCS
```

---

# 132. CANONICAL BUSINESS EXAMPLE — FG DELIVERY

Schedule:

```text
Target = 100 PCS
```

Subcontract ships:

```text
10 PCS
```

IRC physically receives:

```text
10 PCS
```

IRC accepts:

```text
8 PCS
```

IRC rejects:

```text
2 PCS
```

Schedule:

```text
Fulfilled = 8
Outstanding = 92
```

IRC FG Inventory:

```text
+8
```

Rejected:

```text
2 in rejected/quarantine disposition
```

Do not add all 10 to normal IRC FG inventory.

---

# 133. DEFINITION OF DONE — SYSTEM LOGIC

Refactor is not considered successful until:

- unit conversion is centralized;
- pricing unit logic is correct;
- schedule requirement is reproducible;
- material planning distinguishes physical/incoming/projected;
- Material Request can trace schedules;
- MOQ does not destroy original request history;
- material PO supports commercial snapshot;
- partial shipment works;
- short receipt remains outstanding;
- inventory changes only from valid movements;
- production supports multiple runs;
- material issue/return works;
- QC is configurable by Subcontract;
- QC correction is versioned;
- NG is traceable;
- FG goes to inventory after final QC;
- overproduction creates free FG;
- FG delivery can mix schedules/products;
- schedule fulfillment uses IRC accepted receipt;
- IRC rejection does not count as fulfilled;
- final documents are immutable;
- document reference chain works;
- Company isolation is enforced;
- Super Admin is separated from PT IRC operational role;
- PostgreSQL integrity constraints exist;
- existing legacy data is safely migrated/reconciled.

---

# 134. FIRST ACTION CLAUDE MUST TAKE

When receiving this document, DO NOT immediately modify files.

First:

1. Scan project structure.
2. Read `composer.json`.
3. Identify CodeIgniter version.
4. Identify PHP version.
5. Inspect `.env.example` / config safely without exposing secrets.
6. Inspect PostgreSQL connection/config.
7. Read routes.
8. Map authentication.
9. Map companies/users/roles.
10. Map products/units/BOM/pricelist.
11. Map schedules/import.
12. Map material transaction flow.
13. Map delivery/receipt.
14. Map production/QC.
15. Map FG delivery/receipt.
16. Map PDF generators.
17. Inspect all migrations/schema.
18. Search all stock mutation code.
19. Search all quantity conversion code.
20. Search all price calculation code.
21. Search all document code/reference generation.
22. Search all role/company filtering.
23. Produce the audit report.
24. Only then propose the first refactor phase.

---

# 135. SEARCH TERMS TO USE DURING CODE AUDIT

Search the codebase for terms similar to:

```text
stock
qty
quantity
unit
convert
conversion
price
subtotal
bom
material
schedule
transaction
delivery
shipment
receive
receipt
gr
po
production
checkup
qc
ng
reject
warehouse
company
subcon
irc
role
permission
reference
code
pdf
invoice
settlement
status
approve
approved
```

Also search SQL statements modifying:

```text
stock
qty
remaining
received
shipped
produced
```

---

# 136. REQUIRED AUDIT OF EXISTING DIRECT STOCK UPDATES

Find patterns such as:

```php
$productModel->update($id, ['stock' => ...]);
```

or SQL equivalent.

For each:

- identify trigger business event;
- check transaction safety;
- check duplicate execution;
- map to future inventory movement type.

Do not replace all blindly until migration strategy is ready.

---

# 137. REQUIRED AUDIT OF CONVERSION LOGIC

Find every location where code:

```text
× 1000
÷ 1000
unit == 'kg'
unit == 'gram'
```

or similar exists.

Replace duplicated hardcoded conversion with centralized UnitConversionService after mapping.

---

# 138. REQUIRED AUDIT OF PRICE LOGIC

Find every:

```text
qty * price
```

and confirm whether qty has already been normalized to pricing unit.

This is a CRITICAL financial audit item.

---

# 139. REQUIRED AUDIT OF DOCUMENT MUTABILITY

Identify whether finalized:

```text
PO
SJ
GR
QC
FG GR
```

can still be edited/deleted.

Classify as HIGH/CRITICAL depending on settlement/inventory impact.

---

# 140. REQUIRED AUDIT OF REFERENCES

Map existing transaction code chain.

Identify:

- where reference exists;
- where it is lost;
- where one-to-many references currently cannot be represented;
- where PDF lacks reference.

Propose normalized trace structure without unnecessarily replacing readable operational codes.

---

# 141. REQUIRED AUDIT OF AUTHORIZATION

For every major endpoint classify:

```text
SUPER_ADMIN
PRINCIPAL
SUBCON
QC
```

and company ownership.

Create permission matrix.

Example format:

| Module | Action | Super Admin | IRC | Subcon | QC |
|---|---|---:|---:|---:|---:|
| Schedule | View all | Yes | Yes | No | No |
| Schedule | View own | Yes | Yes | Yes | Conditional |
| Schedule | Create | Conditional | Yes | No | No |
| Material Request | Create | Conditional | No | Yes | No |
| Material PO | Approve | Conditional | Yes | No | No |

Do not assume this example is final; map actual requirements.

---

# 142. REQUIRED AUDIT OF QC CONFIGURATION

Inspect current:

- employees;
- checkup users;
- QC roles;
- QC stages;
- current hardcoding.

Migrate toward company-configurable stages.

Do not destroy existing QC history.

---

# 143. REQUIRED AUDIT OF PDF CALCULATION

For every PDF item verify:

```text
display qty
display unit
base qty
pricing qty
pricing unit
unit price
subtotal
```

Check whether document recalculates from current DB master at download time.

Historical finalized PDF must use snapshot.

---

# 144. DATA REPAIR STRATEGY

If audit finds inconsistent existing data:

Do not silently repair.

Produce:

```text
Data Issue
Affected Records
Cause
Proposed Fix
Risk
Reconciliation Rule
```

For financial/inventory differences, generate repair migrations/scripts with logs.

---

# 145. BACKUP & SAFETY

Before destructive migration:

- require database backup;
- create migration checkpoint;
- avoid dropping columns immediately;
- prefer deprecation period;
- verify data count before/after.

Claude must explicitly identify any migration that could lose data.

---

# 146. LEGACY COMPATIBILITY

If current UI depends on old columns:

Use temporary compatibility adapters if necessary.

Example:

```text
old stock field
```

may temporarily be synchronized/read from new balance service during migration.

Do not leave permanent dual sources of truth.

Document the cleanup stage.

---

# 147. REFACTOR COMMIT SIZE

Changes should be conceptually small enough to review.

Preferred logical batches:

```text
Unit conversion
Pricing
Inventory ledger
Material receipt
Production issue
QC
...
```

Avoid changing 50 unrelated files in one step without justification.

---

# 148. COMMENTS & DOCUMENTATION

Comments should explain:

```text
WHY
```

not repeat obvious code.

Add technical docs for:

- inventory calculation;
- unit conversion;
- pricing calculation;
- schedule fulfillment;
- reference chain.

---

# 149. NO INVENTED BUSINESS RULES

If existing code conflicts with this document:

1. identify conflict;
2. treat this document as target business direction;
3. do not silently invent a third behavior;
4. document migration impact.

If a missing detail blocks implementation, choose the safest non-destructive behavior and clearly mark the decision.

---

# 150. FINAL GOAL

The target system must be understandable as this chain:

```text
COMPANY / MASTER DATA
        ↓
PT IRC SCHEDULE
        ↓
RELEASE
        ↓
BOM EXPLOSION
        ↓
MATERIAL REQUIREMENT
        ↓
AVAILABLE / RESERVED / INCOMING / SHORTAGE
        ↓
MATERIAL REQUEST
        ↓
IRC APPROVAL + MOQ + PRICE
        ↓
MATERIAL PO
        ↓
MATERIAL SHIPMENT
        ↓
SUBCON GR
        ↓
SUBCON MATERIAL INVENTORY
        ↓
PRODUCTION RUN
        ↓
MATERIAL ISSUE / RETURN
        ↓
CONFIGURABLE QC
        ↓
FG INVENTORY SUBCON
        ↓
FG SHIPMENT
        ↓
IRC FG RECEIPT / ACCEPT / REJECT
        ↓
IRC FG INVENTORY
        ↓
SCHEDULE FULFILLMENT
```

Everything must remain traceable through document codes and references.

Stock must reflect physical truth.

Planning must reflect projected truth.

Commercial value must reflect approved transaction truth.

Historical documents must remain immutable.

That distinction is the core design principle of this system.

---

# 151. EXECUTION INSTRUCTION FOR CLAUDE CODE

Start your work with the following output:

```text
STEP 1 — PROJECT DISCOVERY
```

Then inspect the entire project.

Do not make major code changes yet.

After discovery, create:

```text
PROJECT_AUDIT_REPORT.md
```

and:

```text
TARGET_REFACTOR_PLAN.md
```

Then present the recommended first implementation phase.

After the audit, refactor incrementally according to dependency and risk.

Do not skip the audit.
Do not perform a blind rewrite.
Do not destroy legacy data.
Do not change finalized transaction history without migration/revision.
Do not implement stock calculations before understanding the current stock source of truth.
Do not implement pricing before auditing unit conversion.

---

# END OF AUDIT_AND_REFACTOR.md
