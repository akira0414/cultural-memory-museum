<?php

namespace Tests\Feature;

use App\Models\ArchiveItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AppApiTest extends TestCase
{
    use RefreshDatabase;

    private const LOGIN = ['email' => 'app@example.test', 'password' => 'ExampleTest2026!'];
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        $this->member = User::create(self::LOGIN + ['name' => '測試會員']);
    }

    private function login(): string
    {
        return $this->postJson('/api/v1/login', ['email' => 'APP@example.test'] + self::LOGIN)
            ->assertOk()->assertJsonPath('user.id', $this->member->id)
            ->assertJsonMissingPath('user.password')->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['expires_at', 'access_token'])->json('access_token');
    }

    public function test_only_current_device_logs_out(): void
    {
        $first = $this->login();
        $second = $this->login();
        $this->withToken($first)->postJson('/api/v1/logout')->assertNoContent();
        Auth::forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
        Auth::forgetGuards();
        $this->withToken($second)->getJson('/api/v1/me')->assertOk()
            ->assertJsonPath('data.email', self::LOGIN['email']);
    }

    public function test_expiry_and_password_change(): void
    {
        $token = $this->login();
        $this->travel(31)->days();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->travelBack();
        $this->login();
        $this->member->update(['password' => 'NewPassword2026!']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_json_errors_and_login_limit(): void
    {
        $this->get('/api/v1/collections')->assertUnauthorized()->assertJsonStructure(['message']);
        $this->post('/api/v1/login')->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', ['password' => 'wrong'] + self::LOGIN)->assertUnauthorized();
        }
        $this->postJson('/api/v1/login', self::LOGIN)->assertTooManyRequests()->assertHeader('Retry-After');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_web_and_app_share_failed_login_limit(): void
    {
        $wrong = ['email' => 'APP@example.test', 'password' => 'wrong'];
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', $wrong)->assertSessionHasErrors('email');
        }
        $this->postJson('/api/v1/login', $wrong)->assertUnauthorized();
        $this->postJson('/api/v1/login', self::LOGIN)->assertTooManyRequests();
        $this->post('/login', self::LOGIN)->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_published_only_and_filtering(): void
    {
        $this->seed();
        $this->withToken($this->login());
        $item = ArchiveItem::where('seed_key', 'demo-1')->firstOrFail();
        $this->getJson('/api/v1/collections?q=街角&type=照片&era=1960&per_page=1')
            ->assertOk()->assertJsonPath('data.0.id', $item->id)->assertJsonPath('meta.per_page', 1);
        $this->getJson('/api/v1/collections/'.$item->id)->assertOk()
            ->assertJsonPath('data.description', $item->description)
            ->assertJsonMissingPath('data.media')->assertJsonMissingPath('data.notes');
        $item->update(['status' => 'draft', 'user_id' => $this->member->id]);
        $this->getJson('/api/v1/collections/'.$item->id)->assertNotFound();
        $this->getJson('/api/v1/collections')->assertJsonMissing(['id' => $item->id]);
        $this->getJson('/api/v1/collections?yearFrom=2000&yearTo=1990')->assertUnprocessable();
        $this->getJson('/api/v1/collections?per_page=101')->assertUnprocessable();
    }
}
