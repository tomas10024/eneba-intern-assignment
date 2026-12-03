<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'amoeba river 42';

    private const string EMAIL = 'buyer@example.com';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Referer', 'http://localhost:5173/');
    }

    public function test_registering_creates_the_user_and_signs_in(): void
    {
        $this->register(['email' => '  Buyer@Example.com '])->assertCreated()->assertExactJson(['email' => self::EMAIL]);

        $user = User::sole();
        $this->assertSame(self::EMAIL, $user->email);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertAuthenticatedAs($user, 'web');
        $this->getJson('/api/user')->assertOk()->assertExactJson(['email' => self::EMAIL]);
    }

    public function test_a_taken_email_is_a_normal_field_error(): void
    {
        User::factory()->create(['email' => self::EMAIL]);

        $this->register(['email' => 'BUYER@example.com'])->assertJsonValidationErrors(['email' => 'already registered']);

        $this->assertGuest('web');
        $this->assertSame(1, User::count());
    }

    #[TestWith(['short 1', 'at least 8'])]
    #[TestWith(['Password123', 'too common'])]
    #[TestWith(['Buyer@Example.com', 'must not be your email'])]
    #[TestWith(["with null\0byte", 'cannot be used'])]
    public function test_weak_passwords_are_refused(string $password, string $message): void
    {
        $this->register(['password' => $password, 'password_confirmation' => $password])
            ->assertJsonValidationErrors(['password' => $message]);
    }

    public function test_the_name_part_of_the_email_is_refused_as_a_password(): void
    {
        $this->register(['email' => 'amoebafan@example.com', 'password' => 'AmoebaFan', 'password_confirmation' => 'AmoebaFan'])
            ->assertJsonValidationErrors(['password' => 'must not be your email']);
    }

    public function test_the_password_limit_is_72_bytes(): void
    {
        $fits = str_repeat('ą', 36);
        $tooLong = $fits.'a';

        $this->register(['password' => $tooLong, 'password_confirmation' => $tooLong])->assertJsonValidationErrors(['password' => 'at most 72']);
        $this->register(['password' => $fits, 'password_confirmation' => $fits])->assertCreated();
    }

    public function test_the_two_passwords_must_match(): void
    {
        $this->register(['password_confirmation' => 'something else'])->assertJsonValidationErrors(['password' => 'different']);
        $this->register(['password_confirmation' => null])->assertJsonValidationErrors(['password' => 'different']);
    }

    public function test_spaces_around_a_password_are_kept(): void
    {
        $password = '  spaces matter  ';
        $this->register(['password' => $password, 'password_confirmation' => $password])->assertCreated();
        $this->postJson('/api/logout');

        $this->signIn(password: trim($password))->assertUnprocessable();
        $this->signIn(password: $password)->assertOk();
    }

    #[TestWith([['email' => 'not an email']])]
    #[TestWith([['email' => ['a@example.com']]])]
    #[TestWith([['email' => null]])]
    #[TestWith([['password' => ['x']]])]
    #[TestWith([['password' => null]])]
    public function test_wrong_shapes_are_field_errors(array $values): void
    {
        $this->register($values)->assertJsonValidationErrors(array_keys($values));
        $this->postJson('/api/login', ['email' => self::EMAIL, 'password' => self::PASSWORD, ...$values])
            ->assertJsonValidationErrors(array_keys($values));
    }

    public function test_the_password_is_never_sent_back(): void
    {
        $this->assertStringNotContainsString('password', $this->register()->getContent());
        $this->assertStringNotContainsString(self::PASSWORD, $this->register(['password_confirmation' => 'x'])->getContent());
    }

    public function test_signing_in_ignores_capital_letters_in_the_email(): void
    {
        $user = $this->user();

        $this->signIn('BUYER@example.com')->assertOk()->assertExactJson(['email' => self::EMAIL]);
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_a_wrong_password_and_an_unknown_email_get_the_same_answer(): void
    {
        $this->user();

        $wrong = $this->signIn(password: 'wrong password')->assertUnprocessable();
        $unknown = $this->signIn('nobody@example.com')->assertUnprocessable();

        $this->assertSame($wrong->getContent(), $unknown->getContent());
        $this->assertGuest('web');
    }

    public function test_an_unknown_email_is_hashed_too_so_it_is_not_faster(): void
    {
        $hasher = Hash::spy();
        $this->signIn('nobody@example.com')->assertUnprocessable();
        $hasher->shouldHaveReceived('make')->once();
    }

    public function test_a_password_longer_than_bcrypt_reads_does_not_match_its_beginning(): void
    {
        $password = str_repeat('a1', 36);
        $this->user($password);

        $this->signIn(password: $password.'more')->assertUnprocessable();
        $this->signIn(password: $password)->assertOk();
    }

    public function test_signing_in_replaces_the_session_so_an_old_id_is_useless(): void
    {
        $this->user();
        $guest = $this->guestSession();

        $this->signIn()->assertOk();

        $this->assertSessionReplaced($guest);
    }

    public function test_registering_replaces_the_session_too(): void
    {
        $guest = $this->guestSession();

        $this->register()->assertCreated();

        $this->assertSessionReplaced($guest);
    }

    public function test_signing_out_ends_the_session(): void
    {
        $this->user();
        $this->guestSession();
        $this->signIn()->assertOk();
        $id = session()->getId();
        $this->withCookie(config('session.cookie'), $id);
        Auth::forgetGuards();
        $this->getJson('/api/user')->assertOk();

        $this->postJson('/api/logout')->assertNoContent();

        // The same cookie again, as if someone had copied it.
        $this->assertFalse(DB::table('sessions')->where('id', $id)->exists());
        Auth::forgetGuards();
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_signing_out_twice_is_fine(): void
    {
        $this->postJson('/api/logout')->assertNoContent();
        $this->postJson('/api/logout')->assertNoContent();
    }

    public function test_signing_in_as_someone_else_replaces_the_user(): void
    {
        $this->user();
        $other = User::factory()->create(['email' => 'other@example.com', 'password' => self::PASSWORD]);

        $this->signIn()->assertOk();
        $this->signIn('other@example.com')->assertOk();

        $this->assertAuthenticatedAs($other, 'web');
    }

    /** Laravel's test client forgets cookies, so the session has to be sent back by hand. */
    private function guestSession(): array
    {
        config(['session.driver' => 'database']);
        $this->withCredentials()->getJson('/api/user')->assertUnauthorized();
        $session = ['id' => session()->getId(), 'token' => session()->token()];
        $this->withCookie(config('session.cookie'), $session['id']);
        $this->assertTrue(DB::table('sessions')->where('id', $session['id'])->exists());

        return $session;
    }

    private function assertSessionReplaced(array $old): void
    {
        $this->assertNotSame($old['id'], session()->getId());
        $this->assertNotSame($old['token'], session()->token());
        $this->assertFalse(DB::table('sessions')->where('id', $old['id'])->exists());
        $this->assertTrue(DB::table('sessions')->where('id', session()->getId())->whereNotNull('user_id')->exists());
    }

    private function user(string $password = self::PASSWORD): User
    {
        return User::factory()->create(['email' => self::EMAIL, 'password' => $password]);
    }

    private function register(array $values = []): TestResponse
    {
        return $this->postJson('/api/register', [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            ...$values,
        ]);
    }

    private function signIn(string $email = self::EMAIL, string $password = self::PASSWORD): TestResponse
    {
        return $this->postJson('/api/login', ['email' => $email, 'password' => $password]);
    }
}
