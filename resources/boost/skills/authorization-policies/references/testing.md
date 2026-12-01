# Testing policies

Authorization is tested in two places, each with its own job.

| Test | Proves | Policy |
|---|---|---|
| Policy test, one class per ability | Every rule of the ability, with message and code | Real |
| Two tests in each endpoint test class | The endpoint invokes the ability and handles both outcomes | Mocked |

Both use traits of `wotz/laravel-test-helpers`: `MakesGateAssertions` and `MocksPolicies`. Check that the base `TestCase` uses them before adding them to a test class.

## Policy test

- File: `tests/Policies/{Model}/{Ability}{Model}PolicyTest.php`, for example `tests/Policies/Review/DeleteReviewPolicyTest.php`.
- `setUp()` creates the user and the model in the state that is **allowed**, and logs the user in with `$this->actingAs()`.
- Allow tests come first, deny tests after. Names start with `it_allows_if_` and `it_denies_if_`.
- Each deny test changes one thing and asserts both the code and the message.
- Fixtures come from factories and faker. Compare the message with its translation key, never with the literal text.

```php
class DeleteReviewPolicyTest extends TestCase
{
    public User $user;

    public Review $review;

    public function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->review = Review::factory()->for($this->user)->create();

        $this->actingAs($this->user);
    }

    #[Test]
    public function it_allows_if_review_belongs_to_auth_user()
    {
        $this->assertGate('delete', $this->review)->isAllowed();
    }

    #[Test]
    public function it_denies_if_review_belongs_to_other_user()
    {
        $this->review->user()->associate(User::factory()->create())->save();

        $this->assertGate('delete', $this->review)
            ->isDenied()
            ->withCode('belongs_to_other_user')
            ->withMessage(__('policies.review.delete.belongs_to_other_user'));
    }
}
```

For an ability that receives a parent, pass the class and the parent: `$this->assertGate('create', [Review::class, $this->product])`.

### Permission-based abilities

A seeder may already give roles and permissions to every created user. Remove them first, then grant exactly what the test needs. Otherwise the test passes or fails because of seeder data.

```php
public function setUp(): void
{
    parent::setUp();

    collect(Role::cases())->each(fn (Role $role) => RoleModel::findByName($role)->syncPermissions([]));

    $this->authUser = User::factory()->create();
    $this->authUser->syncRoles([]);
    $this->authUser->syncPermissions([]);

    $this->actingAs($this->authUser);
}

#[Test]
public function it_denies_if_auth_user_has_no_delete_any_user_permission()
{
    $this->assertGate('delete', $this->user)
        ->isDenied()
        ->withCode('no_permission')
        ->withMessage(__('policies.admin_dashboard.user.delete.no_permission'));
}
```

When several roles lead to the same outcome, use one test with a `#[DataProvider]` and named datasets instead of one test per role.

### Policies of another context

The policies of a context are only registered when its event fires. Log in on the guard of the context and fire the event at the end of `setUp()`:

```php
$this->actingAs($this->authUser, 'partner-api');

event(new ServingPartnerApi(request()));
```

Without the event, the default policy of the model is tested instead, and the test fails or passes for the wrong reason.

## Endpoint tests

Add exactly two tests, as the last two of the class. They are identical except for the outcome.

```php
#[Test]
public function it_returns_successful_response_if_allowed_by_policy()
{
    $this->mockPolicy(ReviewPolicy::class)->forUser($this->user)->shouldAllow('delete', $this->review);

    $this->actingAsOAuthUser()
        ->deleteJson("/api/review/{$this->review->id}")
        ->assertValidRequest()
        ->assertValidResponse(200);
}

#[Test]
public function it_returns_unauthorized_response_if_denied_by_policy()
{
    $this->mockPolicy(ReviewPolicy::class)->forUser($this->user)->shouldDeny('delete', $this->review);

    $this->actingAsOAuthUser()
        ->deleteJson("/api/review/{$this->review->id}")
        ->assertValidRequest()
        ->assertValidResponse(403);
}
```

- `forUser()` and the model argument make the mock fail when the endpoint authorizes for another user or another model.
- For an ability that receives a parent, pass the parent only: `->shouldAllow('create', $this->product)`.
- Do not test the individual rules of the policy through the endpoint. That is the job of the policy test.
- Every ability that is mocked in an endpoint test must have a policy test. Otherwise the rule is not tested anywhere.
- The other tests of the endpoint run against the real policy, so their fixtures must be in the allowed state.

### Livewire components

A page usually checks several abilities of the same policy. A full mock would break the others, so use a partial mock:

```php
$this->partialMockPolicy(ReviewPolicy::class)->forUser($this->user)->shouldDeny('delete', $this->review);

Livewire::test(DeleteReviewModal::class, ['reviewId' => $this->review->id])
    ->assertForbidden();
```

## Gates

Test a gate in `tests/Providers/{Tool}ServiceProviderTest.php` or next to the provider that defines it: one test with the permission (`isAllowed()`), one without (`isDenied()`).
