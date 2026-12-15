<?php

namespace Tests\Feature;

use App\Models\ArchiveItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_selection_persists_and_ignores_invalid_values(): void
    {
        $this->get('/')->assertOk()->assertSee('<html lang="zh-Hant">', false);
        $this->get('/?lang=en')->assertOk()->assertSee('Preserve local memories.')
            ->assertSee('<html lang="en">', false)->assertSessionHas('locale', 'en');
        $this->get('/login')->assertOk()->assertSee('Forgot password?');
        $this->get('/about?lang=xx')->assertOk()->assertSee('About the project');
        $this->get('/register?lang=ja')->assertOk()->assertSee('公開表示名')
            ->assertSee('<html lang="ja">', false);
        $this->get('/login?lang[]=en')->assertOk()->assertSee('会員ログイン');
        $this->get('/?lang=zh_TW')->assertOk()->assertSee('精選公開館藏');
    }

    public function test_translated_controls_keep_original_filter_and_submission_values(): void
    {
        $this->seed();
        $this->get('/collections?lang=en&type='.urlencode('照片'))
            ->assertOk()->assertSee('Photos')->assertSee('value="照片"', false)
            ->assertSee('街角的日常，老城的時光')->assertSee('1965 (demo)');
        $user = User::create(['name' => 'Test', 'email' => 'test@example.test', 'password' => 'Test12345']);
        $user->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($user)->get('/upload?lang=ja')->assertOk()
            ->assertSee('下書き保存')->assertSee('公開時の利用条件')
            ->assertSee('value="'.ArchiveItem::LICENSES[0].'"', false)->assertSee('閲覧のみ可');
    }

    public function test_client_translations_are_complete(): void
    {
        foreach (['en', 'ja'] as $locale) {
            $messages = json_decode(file_get_contents(lang_path($locale.'.json')), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame([], array_diff(config('client_messages'), array_keys($messages)));
        }
    }
}
