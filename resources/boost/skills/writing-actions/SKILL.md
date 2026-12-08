---
name: writing-actions
description: Creates, changes and tests action classes and their DTOs using the wotz/laravel-enhanced-actions package. Use when the user asks to "create an action", "move this logic to an action", "add a DTO", "wrap this in a transaction", "prevent a race condition" or "add a lock", when a controller, job, Livewire component or command needs a multi-step write flow, and whenever a class in app/Actions or app/DTO is created, edited or tested. Do not use for a single-model write that stays in the controller, or for query logic (that belongs in a custom Eloquent builder).
---

# Writing Actions

An action is one write flow of the application (create a review, update a user, change a page version) in its own class, so it can be reused from controllers, jobs, Livewire components, observers and commands.

## Critical rules

1. An action extends `Wotz\EnhancedActions\Action` and has exactly one public method: `execute()`.
2. An action is always executed with the static `run()` method. Never call `execute()` or `handle()` yourself, never `new` an action and never inject one: the attributes on the class only run through `run()`.
3. An action only uses the data it receives. Never call `auth()`, `request()` or `session()` inside an action. Pass the acting user as an argument or as a DTO property.
4. An action that writes to the database has the `#[DatabaseTransaction]` attribute.
5. When an action has both, `#[CacheLock]` goes **above** `#[DatabaseTransaction]`. Attributes run in the order they are written, so this order takes the lock first and releases it after the commit. The other order releases the lock while the transaction is still open.
6. An action never decides whether the user is allowed to do something. That belongs in a policy, checked before the action is run.

```php
namespace App\Actions;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Wotz\EnhancedActions\Action;
use Wotz\EnhancedActions\Attributes\DatabaseTransaction;

#[DatabaseTransaction]
class CreateReview extends Action
{
    public function execute(
        int $rating,
        ?string $content,
        Collection $keywordIds,
        Product $product,
        User $user,
    ): Review {
        $review = Review::make([
            'rating' => $rating,
            'content' => $content,
        ]);
        $review->user()->associate($user);
        $review->product()->associate($product);
        $review->save();

        $review->keywords()->sync($keywordIds);

        DB::afterCommit(fn () => UpdateAverageRatingOfProduct::run($product));

        return $review;
    }
}
```

## Step 1: Decide whether an action is needed

Create an action when at least one of these is true:

- The flow writes more than one model, or has side effects (notifications, jobs, other actions, cache, search index).
- The flow is used from more than one place (e.g. a controller and a job).
- The flow needs a lock or a retried transaction.

When none of them is true, do not create an action. A few lines that set fields on one model and are used in one place belong in the controller or Livewire component. Wrap them in `DB::transaction(fn () => ...)` when they run more than one query.

```php
// In TaskCancellationController: too small for a CancelTask action.
public function store(StoreTaskCancellationRequest $request, Task $task): JsonResponse
{
    $task->update([
        'status' => TaskStatus::Cancelled,
        'cancellation_reason' => $request->reason(),
        'cancelled_at' => now(),
    ]);

    // ...
}
```

Three more checks before creating the class:

- **An action that does almost the same already exists.** Extend it with an argument instead of adding a second one. A `RaiseTask` next to `CreateTask` that only differs in where the values come from is one action: `CreateTask::run($subject, $type, $data, $creator)`.
- **The logic sits in a method on the model.** Models do not carry state-changing or business logic. Move it to an action when it is reused or has several steps, otherwise to the controller.
- **The logic only reads.** Read-only logic never becomes an action. Compose the query at the call site with methods of the model's custom Eloquent builder.

## Step 2: Name the action

- Location: `app/Actions`, flat, one class per flow.
- Name: verb first, no `Action` suffix: `CreateReview`, `UpdateUser`, `CreateOrUpdateSubscription`, `DeleteGoal`.
- For a part of a model use the "X of Y" form: `UpdateAverageRatingOfProduct`, `UpdateBlocksOfPage`.

## Step 3: Define the arguments

Choose between typed arguments and a DTO:

| Situation | Arguments of `execute()` |
|---|---|
| The input has up to three fields | Typed arguments: the input values, plus the models and the user involved. In an update or delete, the model that is acted on comes first. |
| The input has four or more fields, or nested data | One DTO, optionally preceded by the model that is acted on: `execute(User $user, UpdateUserData $data)`. |

Always declare the return type. Return the created or updated model, or `void`.

Never give an action an `array $attributes` argument, and never pass it `$request->validated()`. An array does not say which values the action needs, and it lets any validated field reach the database unnoticed.

### DTO rules

- Location `app/DTO`, name `{ActionName}Data`: `CreateGoalData` for `CreateGoal`. A DTO that is used by other DTOs gets a generic name: `LocationData`.
- A plain class: no base class, not `final`, not `readonly`. Promoted constructor properties, all `public`, all typed, camelCase, one per line.
- Properties hold resolved values: models, enums, `Carbon`, `Collection`, other DTOs. Not ids, not raw arrays.
- The acting user is a property of the DTO when the action needs it.
- A static `from{FormRequestName}()` method builds the DTO with named arguments. The form request gets a `DTO()` method that calls it.
- The form request has no methods that return an array of attributes (`goalAttributes()`). The DTO replaces them.
- For a request in which fields may be left out (PATCH, `sometimes` rules), a property that was not sent holds an `Undefined` value. Consult `references/partial-updates.md` before writing such a DTO.

```php
namespace App\DTO;

use App\Http\Requests\StoreGoalRequest;
use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;

class CreateGoalData
{
    public function __construct(
        public User $user,
        public ?string $name,
        public ?Carbon $endDate,
        public ?Event $event,
    ) {
    }

    public static function fromStoreGoalRequest(StoreGoalRequest $request): self
    {
        return new static(
            user: $request->user(),
            name: $request->filled('name') ? $request->string('name') : null,
            endDate: $request->filled('end_date') ? $request->date('end_date', 'Y-m-d') : null,
            event: $request->event(),
        );
    }
}
```

```php
// In StoreGoalRequest
public function DTO(): CreateGoalData
{
    return CreateGoalData::fromStoreGoalRequest($this);
}

// In GoalController@store
$goal = CreateGoal::run($request->DTO());
```

## Step 4: Write the body

- Create a model with relations in three moves: `Model::make([...])`, then `->relation()->associate(...)` for every foreign key, then `->save()`. Foreign keys are not fillable, so never pass them in the attribute array.
- Map DTO properties to columns one by one (`'end_date' => $data->endDate`). Do not spread or cast the DTO to an array.
- Put the unhappy path first and return early.
- Extract steps into `protected` methods below `execute()`. Never `private`.
- No comments. Name the action, its arguments and its protected methods so the flow reads without them. The reason for a step goes in the name of its test and in the commit message.
- No class constant for a value that is used once. Write the value where it is used.
- Run another action with `OtherAction::run(...)`.
- Work that must see the committed data, or that another process will pick up, goes in `DB::afterCommit(fn () => ...)`: recalculating an aggregate, updating a search index, dispatching a job. Without it, the work runs inside the open transaction and is not undone when the transaction rolls back.

## Step 5: Add attributes

| Attribute | Use when | Example |
|---|---|---|
| `#[DatabaseTransaction]` | The action writes to the database. | `#[DatabaseTransaction]` |
| `#[DatabaseTransaction(attempts: 2)]` | The action can hit a deadlock under concurrent use and may be retried safely. | `#[DatabaseTransaction(attempts: 2)]` |
| `#[CacheLock]` | Two requests running the action for the same record at the same time would corrupt data (check-then-write, counters, "create or update"). | `#[CacheLock(key: 'user:{user.id}:subscription', duration: 15, waitDuration: 5)]` |

```php
#[CacheLock(key: 'page:{page.id}:versions', duration: 15, waitDuration: 5)]
#[DatabaseTransaction]
class CreateNextPageVersion extends Action
{
    public function execute(Page $page): PageVersion
    {
        // ...
    }
}
```

Lock keys are colon-separated: `{model}:{id}:{aspect}`. A placeholder such as `{page.id}` is read from the `execute()` argument with that name.

Before writing a lock that is shared with a nested action, a key that cannot be expressed with placeholders, or a project-specific attribute, consult `references/attributes.md`.

## Step 6: Test

- The action gets its own test class `tests/Actions/{ActionName}ActionTest.php` when it has branches or is used in more than one place. Run it with `::run()` and assert the result through fresh database reads.
- A test of a caller (endpoint, job, Livewire component) proves that the action is used with `ActionName::mock()->passthru()`.

Before mocking an action, consult `references/testing.md` for:

- What a bare `mock()` asserts and returns
- Proving an action is not run
- Checking the arguments an action receives

## Examples

### Example 1: "Move the logic of this controller method to an action"

Actions:

1. Check Step 1. If the method only does one write on one model, say so and leave it in place.
2. Create `app/Actions/{Verb}{Noun}.php` with `execute()` and `#[DatabaseTransaction]`.
3. Replace `auth()->user()` and `$request->...` calls by arguments or a DTO.
4. Replace the controller body by `{Verb}{Noun}::run(...)`.
5. Add `{Verb}{Noun}::mock()->passthru();` to the first test of the endpoint and run the endpoint tests.

Result: the controller only handles the request and the response, the endpoint tests still pass.

### Example 2: "Two requests at the same time create two subscriptions for one user"

Actions:

1. Add `#[CacheLock(key: 'user:{user.id}:subscription', duration: 15, waitDuration: 5)]` above `#[DatabaseTransaction]`.
2. Check that the argument of `execute()` is named `$user`, as the placeholder reads it by name.
3. Run the tests of the action.

Result: the second request waits until the first one has committed.

## Common mistakes

### The transaction or lock is not applied

Cause: the action was executed with `app(CreateReview::class)->execute(...)`, `(new CreateReview())->execute(...)` or through constructor injection.
Solution: execute it with `CreateReview::run(...)`.

### `Unable to evaluate cache key placeholder: {user.id}`

Cause: the placeholder does not match the name of an `execute()` argument, or the property path does not exist.
Solution: rename the placeholder or the argument so they match, or define a `cacheLockKey()` method (see `references/attributes.md`).

### `LockTimeoutException` in a nested action

Cause: a parent action holds the lock that the nested action tries to take.
Solution: set `shareWithChildActions: true` on the `#[CacheLock]` of the parent (see `references/attributes.md`).

### A job or notification fires for data that was rolled back

Cause: it was dispatched inside the transaction.
Solution: dispatch it in `DB::afterCommit()`, or call `$this->afterCommit()` in the constructor of the job or notification.

### The action returns `null` in a test

Cause: `ActionName::mock()` without `passthru()` replaces the action and returns nothing.
Solution: chain `->passthru()` to run the real code, or `->andReturn(...)` to return a value.
