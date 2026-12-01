# Action attributes

Attributes on an action class behave like middleware on a route. `Action::run()` sends the action through every attribute, in the order they are written, and then calls `execute()`. The first attribute is the outermost wrapper.

## Order

```php
#[CacheLock(key: 'user:{user.id}:subscription', duration: 15, waitDuration: 5)]
#[DatabaseTransaction]
class CreateOrUpdateSubscription extends Action
```

What happens at runtime:

1. The lock is taken.
2. The transaction starts.
3. `execute()` runs.
4. The transaction commits.
5. The lock is released.

With the attributes the other way around, the lock is released before the commit. A second request can then take the lock and read data that the first request has not committed yet.

## DatabaseTransaction

`#[DatabaseTransaction(attempts: 1)]` wraps the action in `DB::transaction()`.

- `attempts` is the number of times the transaction is tried when a deadlock occurs. The default is 1 (no retry).
- Only raise `attempts` when running `execute()` a second time is safe: no external API calls, no notifications sent outside `DB::afterCommit()`.
- A nested action with `#[DatabaseTransaction]` joins the transaction of its parent as a savepoint.

## CacheLock

`#[CacheLock(duration, waitDuration, key, shareWithChildActions)]` wraps the action in an atomic cache lock.

| Parameter | Meaning |
|---|---|
| `key` | Lock name. Placeholders in curly braces are replaced with values of the `execute()` arguments. |
| `duration` | Seconds after which the lock expires by itself. Choose it longer than the action can take. |
| `waitDuration` | Seconds a second caller waits for the lock before a `LockTimeoutException` is thrown. |
| `shareWithChildActions` | When `true`, nested actions with the same key do not try to take the lock again. Default `false`. |

### Key with placeholders

A placeholder is a dot path that starts with the name of an `execute()` argument. A model without a property path resolves to its primary key.

```php
#[CacheLock(key: 'page:{page.id}:versions', duration: 15, waitDuration: 5)]
class CreateNextPageVersion extends Action
{
    public function execute(Page $page): PageVersion
```

### Key from a method

When the key cannot be read from the arguments with a dot path, leave `key` out and define a public `cacheLockKey()` method. It receives the same arguments as `execute()`.

```php
#[CacheLock(duration: 15, waitDuration: 5)]
#[DatabaseTransaction]
class CreateOrUpdateSubscription extends Action
{
    public function cacheLockKey(User $user): string
    {
        return $user->exists
            ? "user:{$user->id}:subscription"
            : 'user:' . hash('sha256', $user->email) . ':subscription';
    }

    public function execute(User $user): ?Subscription
```

`cacheLockKey()` is the only public method allowed next to `execute()`.

### Sharing a lock with nested actions

```php
#[CacheLock(key: 'page:{page.id}:versions', duration: 15, waitDuration: 5, shareWithChildActions: true)]
#[DatabaseTransaction]
class UpdateBlocksOfPage extends Action
{
    public function execute(Page $page, Collection $blocks): void
    {
        CreateNextPageVersion::run($page);
    }
}
```

`CreateNextPageVersion` keeps its own `#[CacheLock]` with the same key, so it is still protected when it is run on its own.

## Project-specific attributes

Create an attribute when the same wrapping behaviour is needed on several actions (for example: pause search indexing during the action).

- Location: `app/Actions/Attributes`.
- The class has `#[Attribute(Attribute::TARGET_CLASS)]` and implements `Wotz\EnhancedActions\Contracts\ActionAttribute`.
- `handle()` must return the result of `$next($action)`.

```php
namespace App\Actions\Attributes;

use Attribute;
use Closure;
use Wotz\EnhancedActions\Action;
use Wotz\EnhancedActions\Contracts\ActionAttribute;

#[Attribute(Attribute::TARGET_CLASS)]
class WithoutSyncingToSearch implements ActionAttribute
{
    public function __construct(
        public string $class,
    ) {
    }

    public function handle(Action $action, Closure $next): mixed
    {
        return $this->class::withoutSyncingToSearch(fn () => $next($action));
    }
}
```

The arguments of the running action are available through `$action->getArguments()`, keyed by argument name.
