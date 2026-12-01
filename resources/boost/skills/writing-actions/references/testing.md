# Testing actions

## Where each thing is tested

| What | Where | How |
|---|---|---|
| The logic of the action: result, every branch, boundaries | `tests/Actions/{ActionName}ActionTest.php` | Run `ActionName::run(...)` and read the database again. |
| That a caller uses the action | The test of the endpoint, job or Livewire component | `ActionName::mock()->passthru()` |
| That an action runs a nested action | The test of the parent action | `NestedAction::mock()` with expectations |

A simple action that is used by one endpoint does not need its own test class: the endpoint tests cover it.

## Testing the action itself

```php
#[Test]
public function it_updates_average_rating_of_product()
{
    Review::factory()->for($this->product)->create(['rating' => 2]);
    Review::factory()->for($this->product)->create(['rating' => 5]);

    UpdateAverageRatingOfProduct::run($this->product);

    $dbProduct = Product::find($this->product->id);

    $this->assertSame('3.5', $dbProduct->average_rating);
}
```

- Execute with `::run()`, as production code does, so the attributes are part of the test.
- Assert on a fresh instance named `$db{Model}`.
- Write one test for every `if` in the action, including the "does nothing" paths.

## Mocking an action

`ActionName::mock()` replaces the action in the container and returns a Mockery expectation that the action is run **exactly once**. Every Mockery expectation method can be chained.

| Goal | Code |
|---|---|
| Prove the action is used, and still run it | `CreateReview::mock()->passthru();` |
| Prove the action is used, without running it | `CreateReview::mock();` |
| Prove the action is not used | `CreateReview::mock()->never();` |
| Prove the action is used a number of times | `CreateReview::mock()->times(2);` |
| Stub the return value | `CreateOrUpdateSubscription::mock()->andReturn($subscription);` |
| Simulate a failure | `CreateOrUpdateSubscription::mock()->andThrow(new PaymentException());` |
| Check the arguments | `->withArgs(fn ($team, $role) => $team->is($this->team) && $role === $this->role)` |

Rules:

- Place the mock before the code that runs the action.
- A mock without `passthru()` returns `null`. Add `->andReturn(...)` when the caller uses the result.
- In a test of a validation or authorization failure, use `->never()` to prove the action was not reached.
- Compare models in `withArgs()` with `->is()`, not with `===`: the caller passes a different instance of the same record.

```php
#[Test]
public function it_creates_review()
{
    CreateReview::mock()->passthru();

    $this->actingAsOAuthUser()
        ->postJson("/api/product/{$this->product->id}/review", [
            'rating' => $this->rating,
        ])
        ->assertValidRequest()
        ->assertValidResponse(201);

    $dbReview = $this->product->reviews()->first();

    $this->assertSame($this->rating, $dbReview->rating);
}

#[Test]
public function it_returns_validation_error_response_if_rating_is_higher_than_maximum()
{
    CreateReview::mock()->never();

    $this->actingAsOAuthUser()
        ->postJson("/api/product/{$this->product->id}/review", [
            'rating' => 6,
        ])
        ->assertValidRequest()
        ->assertValidResponse(422)
        ->assertOnlyJsonValidationErrors(['rating']);
}
```

## Common failures

### `Method handle() should be called exactly 1 times but called 0 times`

Cause: the mocked action was not run by the code under test.
Solution: if that is the expected behaviour, use `->never()`. Otherwise the caller does not use the action through `::run()`.

### The transaction or lock does not run in a test

Cause: a mock without `passthru()` replaces the whole action, including its attributes.
Solution: chain `->passthru()`. The attributes then run as in production.
