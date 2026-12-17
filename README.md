# Campus Canteen: a knowledge-based system

Campus Canteen System Built for a Knowledge-Based Systems course project. 
Stack: Laravel 12 (PHP 8.2+), Tailwind CSS, SQLite.

## Run it

Requirements: PHP 8.2+ with `pdo_sqlite`, `dom` and `mbstring`, Composer, Node 18+.

```bash
composer install
composer run setup      # creates .env, app key, SQLite database, runs migrations, builds the CSS/JS
php artisan serve       # open http://127.0.0.1:8000
```
If php artisan serve doesn't work, run PHP's own server directly to separate Laravel from PHP
```
php -S 127.0.0.1:5050 -t public
```
While you work on the front end, `composer run dev` starts the server, queue and Vite together.
Tests: `php artisan test` (50 tests).

## The problem

Students order food and drinks at a canteen. Staff serve them. The canteen has to answer questions such as:
*What is still in stock? Can this student pay for it? What should a student with Rp 30.000 eat? Is our data even consistent?*
These answers depend on rules about the domain, and the rules interact (a sold-out item cannot be ordered, an affordable item
that is sold out is still not orderable, an item that two students ordered is popular). That is what a knowledge base is good at.

## Knowledge representation

Two techniques, used together:

**1. Ontology (OWL, RDF/XML)** in `resources/knowledge/canteen.rdf`
- 20 classes: `Item` → `Food` (`NoodleDish`, `RiceDish`, `Snack`) and `Drink` (`Juice`, `Shake`, `SportsDrink`); `Person` → `Student`, `Staff`;
  `Canteen`, `Money`, `Receipt`; and classes that only the rules fill: `AvailableItem`, `LowStockItem`, `SoldOutItem`, `PopularItem`, `ActiveCustomer`.
- Object properties with domain and range (`offers`, `hasMoney`, `orders` with its inverse `orderedBy`, `canAfford`, `canOrder`, `forStudent`, `servedBy`, `includesItem`, …)
  and data properties (`itemPrice`, `stockQuantity`, `amount`, `ItemID`, `StudentID`, …) with XSD ranges, most of them functional.
- Axioms the reasoner uses: subclass hierarchy, `Food` disjoint with `Drink`, `Student` disjoint with `Staff`, `AvailableItem` disjoint with `SoldOutItem`,
  domain/range, inverse properties, functional properties, disjoint properties.
- Individuals: the menu, four students with wallets, three staff and the canteen.

**2. Rules** in `resources/knowledge/rules.rules` (Jena-like syntax, forward chaining)

| Rule | Meaning |
|---|---|
| `Available` | the canteen offers an item and `stockQuantity > 0` → the item is in stock and an `AvailableItem` |
| `SoldOut`, `LowStock` | no units left / fewer than 5 units left |
| `CanAfford` | the wallet holds at least the item price |
| `CanOrder` | affordable **and** available |
| `OrderedFromReceipt` | every item on a receipt counts as ordered by that student |
| `ActiveCustomer`, `Popular` | a student who ordered something / an item that two different students ordered |

Example: nothing in the file says that Mie ayam is *available* or that Sari *can order* it. Both are derived:
`Mie_Ayam` is a `NoodleDish` (given) → `Food` → `Item` (subclass axioms); its stock is 12 and the canteen offers it → `AvailableItem` (rule `Available`);
Sari's wallet holds 50.000 and the price is 20.000 → `canAfford` (rule `CanAfford`) → `canOrder` (rule `CanOrder`).
The menu shows the result, and a refusal states the reason (for example *costs Rp 11.000, Rp 3.000 short*).

## How knowledge and reasoning are built into the system

```
canteen.rdf ──► RdfXmlParser ──► TripleStore ◄── DatabaseStateOverlay ◄── receipts, stock and wallet changes (SQLite)
rules.rules ──► RuleParser ──┐        │
                             ▼        ▼
                         Reasoner (RDFS/OWL axioms + rules, repeated until nothing new follows)
                             │  every derived fact stores a Justification
                             ▼
                  Validator (consistency)  ──►  KnowledgeGraph  ──►  controllers and views
```

- `app/Knowledge/` is the generic engine: parser, triple store, rule language, reasoner, validator, explanations. It knows nothing about canteens. The app does not expose the rule, query or what-if screens, only the results.
- `app/Services/Canteen.php` reads conclusions from the graph for the pages. Stock status, "can order" and the reasons why not come from the rules.
- `app/Services/OrderService.php` only accepts an order when the knowledge base is consistent **and** the reasoner derived `student canOrder item`.
  Then it writes the receipt and the ledger entries. The next page load reasons over the new state, so selling the last Air_Mineral turns it into a `SoldOutItem` by itself.
- The ontology file holds the schema and the starting data. The database holds what happened afterwards (receipts and signed stock/wallet entries).
  The two are merged before every reasoning pass, so **Reset** in the app always returns to the ontology data.

## Pages

| Page | What it does | Where the knowledge comes in |
|---|---|---|
| Menu & order | Menu with stock status and prices, pick a student, place an order | Status badges and "can order" per item are inferred; refusals explain themselves |
| Meal advisor | Suggests a food and a drink for a budget | Only combines items the rules allow |
| Receipts | Receipts of all orders | Receipts become individuals in the knowledge base |
| Stock & wallets | Restock items, top up a wallet, reset to the ontology data | Changes are recorded in the database and reasoned over again |
| Ontology | Class hierarchy, properties, individuals and a knowledge graph | The schema behind everything above (inferred links dashed) |

### A five-minute demo

1. **Home**: what the system is and how it works. 2. **Menu** as Sari, then switch to Citra: same menu, different conclusions, with reasons.
3. Order two items, open **Receipts**: stock and wallet changed. 4. **Meal advisor** with a budget of 30.000, then with Citra's 8.000.
5. **Stock & wallets**: restock Es campur and watch it come back on the menu without anyone changing a status by hand.
6. Order Jus alpukat as Budi: it becomes **Popular** (Andi already ordered it in the ontology). 7. **Ontology**: the violet badges are inferred types.

## Evaluation

**Competency questions** the knowledge base must answer (all checked by automated tests in `tests/Feature/CanteenKnowledgeTest.php` and `OrderingTest.php`):

| Question | Answer from the sample data |
|---|---|
| Which items are sold out / running low? | Es campur / Sate ayam and Air mineral |
| What can Andi (Rp 15.000) order? | Es teh, Jus alpukat, Air mineral (Es campur costs 15.000 but is sold out) |
| Why can Citra (Rp 8.000) not order Air mineral? | It costs Rp 11.000, Rp 3.000 short |
| Which items are popular? | None at first, Jus alpukat after a second student orders it |
| Does selling the last unit change the status? | Yes: Air mineral becomes `SoldOutItem` and the next order is refused |
| What if the ontology contradicts itself? | Ordering is blocked and the header shows "Knowledge base inconsistent" |

**Tests:** 50 PHPUnit tests, 172 assertions: RDF/XML parsing, reasoning and rule chaining, rule syntax errors, consistency checks,
every page, ordering rules (refusals and successes), reset, a broken ontology file and an inconsistent knowledge base blocking orders.

**Performance:** loading, reasoning and validating about 400 triples takes roughly 10 ms on the development machine, so the knowledge base is rebuilt on every request.

**Limitations** (worth saying in a report)
- The reasoner implements the RDFS/OWL features listed above, not full OWL 2 DL. OWL restrictions, `equivalentClass` with class expressions and `sameAs` are read but not reasoned over,
  so a DL reasoner such as HermiT in Protégé can conclude more than this app.
- Rules are monotonic. "Can not" is explained by comparing against the derived facts (see `Canteen::whyNot`), not by negation in the rule language.
- The knowledge base is rebuilt per request and kept in memory, which suits a campus canteen but not millions of triples.
- Sample stock and wallet values are invented for the demo.

## Editing the knowledge

1. Open `resources/knowledge/canteen.rdf` in Protégé, change it and save as **RDF/XML**.
2. Reload the app. A syntax problem shows a readable error page instead of a stack trace. If the file contradicts itself, ordering is blocked and the header shows a red badge.
3. Rules live in `resources/knowledge/rules.rules`: `[Name: (?s :property ?o) greaterThan(?x 5) -> (?s rdf:type :SomeClass)]`.
   Builtins: `greaterThan lessThan greaterThanOrEqual lessThanOrEqual equal notEqual sum difference product`.
4. Add a student or an item by adding an individual with an ID, a wallet (`hasMoney` → a `Money` individual with `amount`) or a price and `stockQuantity`, and for items an `offers` link from the canteen.

### Modelling notes

- `itemPrice` is an `xsd:integer` (rupiah, no decimals).
- `Student` and `Staff` are disjoint classes, and `StaffID` / `StudentID` are disjoint properties, so no person can be both and no ID can be shared.
- Classes that only the rules fill (`AvailableItem`, `LowStockItem`, `SoldOutItem`, `PopularItem`, `ActiveCustomer`) are never asserted by hand.
- The file is plain RDF/XML, so it opens in Protégé. A DL reasoner such as HermiT in Protégé can conclude more than this app does.

## Project structure

```
app/Knowledge/        generic engine: parser, triple store, rules, reasoner, validator
app/Services/         Canteen (reads conclusions), OrderService, MealAdvisor, DatabaseStateOverlay
app/Http/Controllers/ one controller per page
resources/knowledge/  canteen.rdf (ontology) and rules.rules
resources/views/      Blade templates, resources/js/graph.js draws the knowledge graph
database/migrations/  receipts, receipt lines, ledger entries
tests/                Unit (engine) and Feature (pages, ordering, knowledge)
```
