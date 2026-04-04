# Duktig PHP Microservice - Development documentation

## Models

**Table of Contents**

1. [What Are Models](#what-are-models)
2. [Model Structure](#model-structure)
3. [Database Drivers](#database-drivers)
4. [Core Methods](#core-methods)
5. [The Whitelist Pattern](#the-whitelist-pattern)
6. [Configuration](#configuration)
7. [Model Inheritance](#model-inheritance)
8. [Creating a Model](#creating-a-model)
9. [Common Patterns](#common-patterns)

---

## What Are Models

Models are the data access layer of the Duktig PHP Microservice framework. They encapsulate all interaction with databases, abstracting SQL logic away from controllers and middleware.

A model is a PHP class that:

- Extends a **database driver** (`\Lib\Db\MySQLi` or `\Lib\Db\PostgreSQL`)
- Defines which **database table** it operates on
- Declares a **whitelist** of fields that are safe to expose
- Implements **data access methods** specific to its domain

Controllers or libraries instantiate models directly, call their methods to read or write data, and receive plain PHP arrays in return.

---

## Model Structure

### File Organization

Models are organized by domain in the following directory:

```
src/app/Models/
├── Accounts/
│   ├── BaseAccount.php              # Shared base model for account domain
│   ├── Account/
│   │   └── Account.php
│   ├── Profiles/
│   │   └── Profiles.php
│   └── AccountsManagement/
│       ├── Accounts.php
│       └── Roles.php
└── Examples/
    └── PostgreSqlTestModel.php
```

### Namespace Convention

Each model must follow the namespace convention:

```php
namespace App\Models\{Domain}\{SubDomain};
```

Examples:

- `App\Models\Accounts\Account\Account`
- `App\Models\Accounts\Profiles\Profiles`
- `App\Models\Accounts\AccountsManagement\Roles`

### Class Structure

Every model extends a database driver and sets the target table and field whitelist:

```php
<?php
/**
 * Brief description of this model
 *
 * @author Your Name <your@email.com>
 * @license see License.md
 * @version 1.0.0
 */
namespace App\Models\YourDomain\YourSubdomain;

use System\Config;

/**
 * Class YourModelName
 *
 * @package App\Models\YourDomain\YourSubdomain
 */
class YourModelName extends \Lib\Db\MySQLi {

    protected string $table = 'your_table';

    protected array $whitelist = [
        'id',
        'name',
        'email'
    ];

    public function __construct() {
        parent::__construct(Config::get()['Databases']['YourConnection']);
    }
}
```

---

## Database Drivers

Models extend one of two database driver classes located in `/kernel/Lib/Db/`.

### MySQLi

**Class:** `\Lib\Db\MySQLi`  
**Use for:** MySQL / MariaDB databases

```php
class YourModel extends \Lib\Db\MySQLi { ... }
```

The driver establishes a connection in its constructor and closes it in its destructor. Parameter binding uses the `?` placeholder syntax, and types (`i`, `d`, `s`, `b`) are detected automatically from the data values.

### PostgreSQL

**Class:** `\Lib\Db\PostgreSQL`  
**Use for:** PostgreSQL databases

```php
class YourModel extends \Lib\Db\PostgreSQL { ... }
```

The PostgreSQL driver uses the `$1, $2, ...` positional placeholder syntax. It additionally supports an optional `time_zone` configuration key and a `$returnInsertIdFieldName` parameter on insert methods.

Both drivers expose the same high-level API — the choice of driver is transparent to the code that calls a model.

---

## Core Methods

The following methods are available on all models through the inherited database driver.

### INSERT

```php
// Insert a single row — returns the insert ID (int)
$id = $this->insert(string $table, array $data): int;

// Insert multiple rows inside a transaction — returns array with result info
$result = $this->insertBatch(string $table, array $fields, array $data): array;
```

### UPDATE

```php
// Update matching rows — returns number of affected rows
$affected = $this->update(string $table, array $data, array $where): int;
```

### DELETE

```php
// Delete matching rows — returns number of affected rows
$affected = $this->delete(string $table, array $where): int;
```

### SELECT — Convenience Methods

These methods build and execute `SELECT` queries from structured arguments without writing raw SQL:

```php
// Fetch all rows matching a WHERE condition
$rows = $this->fetchAllAssocByWhere(string $table, array $where): array;

// Fetch a single row matching a WHERE condition
$row = $this->fetchAssocByWhere(string $table, array $where): array;

// Fetch specific columns for all matching rows
$rows = $this->fetchAllFieldsAssocByWhere(string $table, array $fields, array $where): array;

// Fetch specific columns for a single matching row
$row = $this->fetchFieldsAssocByWhere(string $table, array $fields, array $where): array;
```

### SELECT — Raw Query Methods

For queries requiring joins, ordering, grouping, or other SQL constructs:

```php
// Fetch all result rows as associative arrays
$rows = $this->fetchAllAssoc(string $queryString, ?array $params): array;

// Fetch a single result row as an associative array
$row = $this->fetchAssoc(string $queryString, ?array $params): array;
```

### Raw Query Execution

```php
// Execute any query with parameter binding — returns bool or result object
$result = $this->query(string $queryString, ?array $params): bool|\mysqli_result;

// Execute multiple queries concurrently (MySQLi only)
$results = $this->asyncQueries(array $queries): array;
```

### Transactions

```php
$this->beginTrans(bool $autoCommit = false): void;
$this->commitTrans(): void;
$this->rollbackTrans(): void;
```

### Utility

```php
// Escape a value for safe use in a query string
$safe = $this->escape(mixed $value): string;
```

---

## The Whitelist Pattern

Every model declares a `$whitelist` property — an array of column names that are safe to return to callers.

```php
protected array $whitelist = [
    'userId',
    'displayName',
    'firstName',
    'lastName'
];
```

The whitelist serves two purposes:

1. **Security** — prevents sensitive columns (e.g., `password`, `adminComments`) from being accidentally exposed in API responses.
2. **Scope control** — different models targeting the same table can expose different subsets of columns depending on the context.

For example, the `Profiles` model exposes only public-facing fields, while the `AccountsManagement\Accounts` model exposes the full set of admin-relevant fields — both operate on the same `Users` table.

Custom model methods use `$this->whitelist` when constructing `SELECT` field lists:

```php
public function fetchRow(array $where): array {
    return $this->fetchFieldsAssocByWhere($this->table, $this->whitelist, $where);
}
```

---

## Configuration

Each model reads its database connection parameters from the application configuration. Credentials are loaded from environment variables via `Env::get()`.

**`/src/app/config/app.php`:**

```php
'Databases' => [

    'Accounts' => [
        'driver'   => 'MySQLi',
        'host'     => Env::get('MYSQL_HOST'),
        'port'     => Env::get('MYSQL_PORT'),
        'username' => Env::get('MYSQL_USER'),
        'password' => Env::get('MYSQL_PASSWORD'),
        'database' => Env::get('MYSQL_DB'),
        'charset'  => Env::get('MYSQL_CHARSET')
    ],

    'Example_PostgreSQL_SERVER_Connection' => [
        'driver'          => 'PostgreSQL',
        'host'            => Env::get('PG_HOST'),
        'port'            => Env::get('PG_PORT'),
        'database'        => Env::get('PG_DB'),
        'username'        => Env::get('PG_USER'),
        'password'        => Env::get('PG_PASSWORD'),
        'client_encoding' => Env::get('PG_CHARSET'),
        'time_zone'       => 'UTC'
    ]

]
```

In the model constructor, select the named connection:

```php
public function __construct() {
    parent::__construct(Config::get()['Databases']['Accounts']);
}
```

Multiple models can share the same connection block, or each can point to a different one. This makes it straightforward to connect to separate databases within the same application.

---

## Model Inheritance

When several models operate on the same table or share behavior, a **base model** captures the common logic. Specific models then extend it and add or restrict functionality.

```
\Lib\Db\MySQLi
    └── BaseAccount          (table: Users, shared methods: insertRow, updateRow, fetchRow, ...)
            ├── Account\Account          (adds: updateLastAuthById)
            ├── Profiles\Profiles        (restricted whitelist, adds: fetchAllByIds, fetchById)
            ├── AccountsManagement\Accounts  (full whitelist, adds: fetchRows with pagination)
            └── AccountsManagement\Roles     (overrides $table to 'roles', adds: fetchAll)
```

Key points:

- A base model is **just another PHP class** that extends a driver — it has no special framework registration.
- Child models can **override `$table`** to target a different table than the base.
- Child models can **override `$whitelist`** to broaden or narrow field exposure.
- Child models **inherit all driver methods** and the base model's custom methods.

---

## Creating a Model

### Step 1: Create the model file

Place the file under `/src/app/Models/{Domain}/{Subdomain}/`.

```php
<?php
/**
 * Orders model
 *
 * Data access for the orders table.
 *
 * @author Your Name <your@email.com>
 * @license see License.md
 * @version 1.0.0
 */
namespace App\Models\Orders;

use System\Config;

/**
 * Class Orders
 *
 * @package App\Models\Orders
 */
class Orders extends \Lib\Db\MySQLi {

    protected string $table = 'orders';

    protected array $whitelist = [
        'orderId',
        'userId',
        'status',
        'totalAmount',
        'dateCreated'
    ];

    public function __construct() {
        parent::__construct(Config::get()['Databases']['Main']);
    }

    public function fetchByUserId(int $userId): array {
        return $this->fetchAllAssocByWhere($this->table, ['userId' => $userId]);
    }

    public function fetchById(int $orderId): array {
        return $this->fetchFieldsAssocByWhere($this->table, $this->whitelist, ['orderId' => $orderId]);
    }

    public function insertRow(array $data): int {
        $data['dateCreated'] = date('Y-m-d H:i:s');
        return $this->insert($this->table, $data);
    }

    public function updateStatus(int $orderId, string $status): int {
        return $this->update($this->table, ['status' => $status], ['orderId' => $orderId]);
    }
}
```

### Step 2: Add the database connection (if new)

If the model requires a new database connection, add it to `/src/app/config/app.php`:

```php
'Databases' => [
    // ... existing connections
    'Main' => [
        'driver'   => 'MySQLi',
        'host'     => Env::get('MYSQL_HOST'),
        'port'     => Env::get('MYSQL_PORT'),
        'username' => Env::get('MYSQL_USER'),
        'password' => Env::get('MYSQL_PASSWORD'),
        'database' => Env::get('MYSQL_DB'),
        'charset'  => Env::get('MYSQL_CHARSET')
    ]
]
```

### Step 3: Use the model in a controller

```php
use App\Models\Orders\Orders as OrdersModel;

public function getOrder(Request $request, Response $response, array $middlewareData): bool {
    $orderId = (int) $request->paths(0);

    $ordersModel = new OrdersModel();
    $order = $ordersModel->fetchById($orderId);

    if (empty($order)) {
        $response->sendJson(['status' => 'error', 'message' => 'Order not found'], 404);
        return false;
    }

    $response->sendJson(['status' => 'success', 'data' => $order], 200);
    return true;
}
```

---

## Common Patterns

### Auto-setting timestamps on write

```php
public function insertRow(array $data): int {
    $data['dateCreated'] = date('Y-m-d H:i:s');
    return $this->insert($this->table, $data);
}

public function updateRow(array $data, array $where): int {
    $data['dateUpdated'] = date('Y-m-d H:i:s');
    return $this->update($this->table, $data, $where);
}
```

### Transactions

```php
public function transferFunds(int $fromId, int $toId, float $amount): bool {
    try {
        $this->beginTrans();

        $this->update('accounts', ['balance' => $balanceFrom - $amount], ['accountId' => $fromId]);
        $this->update('accounts', ['balance' => $balanceTo + $amount], ['accountId' => $toId]);

        $this->commitTrans();
        return true;
    } catch (\Exception $e) {
        $this->rollbackTrans();
        return false;
    }
}
```

### Custom SELECT with raw SQL

When a query requires joins or complex conditions, use `fetchAllAssoc` or `fetchAssoc` with a raw SQL string and bound parameters:

```php
public function fetchActiveWithRole(int $roleId): array {
    $sql = "
        SELECT u.userId, u.displayName, r.roleName
        FROM Users u
        INNER JOIN roles r ON r.roleId = u.roleId
        WHERE u.status = ?
          AND u.roleId = ?
        ORDER BY u.displayName ASC
    ";

    return $this->fetchAllAssoc($sql, [STATUS_ACTIVE, $roleId]);
}
```

### Paginated results

```php
public function fetchRows(int $offset, int $limit): array {
    $sql = "SELECT " . implode(', ', $this->whitelist)
         . " FROM {$this->table} LIMIT ? OFFSET ?";

    return $this->fetchAllAssoc($sql, [$limit, $offset]);
}
```

---

## Related Documentation

- [Controllers](./controllers.md) — How controllers instantiate and use models
- [Middleware](./middleware.md) — Request processing before controllers
- [HTTP Workflow](./http-workflow.md) — Complete HTTP request lifecycle
- [CRUD Development Tutorial](../tutorials/crud-development.md) — Step-by-step guide
