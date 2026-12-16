<?php

namespace Tests\Feature;

use App\Models\ArchiveItem;
use App\Models\StoredMedia;
use App\Models\User;
use App\Services\CollectionWriter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MuseumTest extends TestCase
{
    private int $sequence = 0;
    private const PASSWORD = 'MuseumTest2026!';

    protected function setUp(): void
    {
        parent::setUp();
        Model::clearBootedModels();
        Artisan::call('migrate:fresh', ['--force' => true]);
        Artisan::call('db:seed', ['--force' => true]);
        Storage::fake('local');
    }

    private function user(bool $admin = false): User
    {
        $user = User::create(['name' => '測試會員', 'email' => 'member'.(++$this->sequence).'@example.test', 'password' => self::PASSWORD]);
        $user->forceFill(['email_verified_at' => now()])->save();
        if ($admin) $user->forceFill(['is_admin' => true])->save();
        return $user;
    }

    private function photo(string $name = 'photo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge(['intent' => 'submit', 'title' => '地方文化測試投稿', 'type' => '照片', 'quantity' => 1,
            'time' => '約 1990 年代', 'year_start' => 1990, 'place' => '新竹市', 'source' => '本人拍攝',
            'keywords' => '老街,生活', 'description' => '記錄在地日常', 'notes' => '整理備註',
            'license' => ArchiveItem::LICENSES[0], 'agreement' => '1', 'media_file' => $this->photo()], $overrides);
    }

    private function upload(User $user, array $overrides = []): ArchiveItem
    {
        $this->actingAs($user)->post('/upload', $this->payload($overrides))->assertRedirect(route('member'));
        return ArchiveItem::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    public function test_home_and_filters_use_seeded_database_records(): void
    {
        $this->get('/')->assertOk()->assertSee('留存地方生活記憶')->assertViewHas('total', 8);
        $this->get('/collections?q='.urlencode('港口'))->assertOk()->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [2, 7]);
        $this->get('/collections?'.http_build_query(['q' => '港口 基隆市', 'era' => '1970', 'type' => '影片']))
            ->assertOk()->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [2]);
        $this->get('/collections?yearFrom=1980')->assertOk()->assertViewHas('items', fn ($items) => $items->count() === 3);
        $this->get('/collections?yearFrom=2000&yearTo=1900')->assertStatus(422);
        $this->get('/collections?q[]=wrong')->assertStatus(422);
        $this->get('/collections?type=unknown')->assertStatus(422);
    }

    public function test_seed_is_idempotent_and_does_not_create_accounts(): void
    {
        Artisan::call('db:seed', ['--force' => true]);
        $this->assertDatabaseCount('archive_items', 8);
        $this->assertDatabaseCount('users', 0);
        $this->get('/demo/login')->assertNotFound();
        $this->post('/demo/login')->assertNotFound();
    }

    public function test_catalogue_type_and_decade_links_preserve_search_and_reset_pagination(): void
    {
        $response = $this->get('/collections?'.http_build_query(['q' => '港口', 'type' => '影片', 'era' => 1970, 'place' => '基隆市', 'page' => 2]));
        $response->assertOk()->assertViewHas('archiveTotal', 8)->assertViewHas('typeCounts', fn ($counts) => $counts['影片'] === 1);
        $response->assertSee('館藏類型索引')->assertSee('館藏年代索引');
        $response->assertSee(route('collections.index', ['q' => '港口', 'type' => '照片', 'era' => '1970', 'place' => '基隆市', 'sort' => 'default', 'yearFrom' => '', 'yearTo' => '', 'page' => 1]));
        $this->get('/collections?type='.urlencode('影片').'&era=1970')->assertOk()
            ->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [2]);
        $this->get('/collections?era=1990')->assertOk()->assertViewHas('items', fn ($items) => $items->isEmpty());
        $this->get('/collections?era=1978')->assertStatus(422);
        $this->get('/collections?era=9990')->assertStatus(422);
    }

    public function test_registration_requires_at_least_eight_characters_with_letters_and_numbers(): void
    {
        $this->get('/register')->assertOk()->assertSee('minlength="8"', false)
            ->assertSee('密碼至少要有 8 個字元，請同時使用英文字母和數字。');
        $account = ['name' => 'Test', 'email' => 'length@example.test'];
        foreach (['Abc1234', 'abcdefgh', '12345678'] as $password) {
            $this->post('/register', $account + ['password' => $password, 'password_confirmation' => $password])
                ->assertSessionHasErrors('password');
        }
        $this->post('/register', $account + ['password' => 'Abcd1234', 'password_confirmation' => 'Abcd1234'])
            ->assertRedirect(route('verification.notice'));
    }

    public function test_registration_persists_a_hashed_password_and_cannot_set_admin(): void
    {
        $this->post('/register', ['name' => '公開名稱', 'email' => 'NEW@EXAMPLE.TEST', 'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD, 'is_admin' => true])->assertRedirect(route('verification.notice'));
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->is_admin);
        $this->assertNotSame(self::PASSWORD, $user->password);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->get('/member')->assertOk()->assertSee('公開名稱');
    }

    public function test_registration_rejects_duplicates_weak_and_unconfirmed_passwords(): void
    {
        $user = $this->user();
        $this->post('/register', ['name' => 'Other', 'email' => $user->email, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])
            ->assertSessionHasErrors('email');
        $this->post('/register', ['name' => 'Other', 'email' => 'other@example.test', 'password' => 'short', 'password_confirmation' => 'different'])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_login_logout_and_intended_upload_destination(): void
    {
        $user = $this->user();
        $this->get('/upload')->assertRedirect(route('login'));
        $this->post('/login', ['email' => strtoupper($user->email), 'password' => self::PASSWORD])->assertRedirect(route('upload'));
        $this->assertAuthenticatedAs($user);
        $this->get('/upload')->assertOk()->assertSee('enctype="multipart/form-data"', false)->assertSee('送出審核');
        $this->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get('/member')->assertRedirect(route('login'));
    }

    public function test_login_uses_generic_errors_and_limits_repeated_failures(): void
    {
        $user = $this->user();
        for ($i = 0; $i < 6; $i++) $response = $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('嘗試次數過多', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_guest_cannot_create_or_edit_collections(): void
    {
        $this->post('/upload', $this->payload())->assertRedirect(route('login'));
        $this->assertDatabaseCount('stored_media', 0);
        $this->assertDatabaseCount('archive_items', 8);
    }

    public function test_real_upload_persists_metadata_and_private_file_bytes(): void
    {
        $user = $this->user(); $file = $this->photo(); $bytes = file_get_contents($file->getPathname());
        $item = $this->upload($user, ['media_file' => $file]);
        $this->assertSame('pending', $item->status);
        $this->assertSame('新竹市', $item->place);
        $this->assertSame(['老街', '生活'], $item->keywords);
        $this->assertFalse($item->is_demo);
        $this->assertTrue($item->rights_confirmed);
        $media = $item->media;
        Storage::disk('local')->assertExists($media->path);
        $this->assertSame($bytes, Storage::disk('local')->get($media->path));
        $this->assertNotSame('photo.png', basename($media->path));
        $this->assertSame(hash('sha256', $bytes), $media->checksum);
        $this->get('/member')->assertOk()->assertSee($item->title)->assertSee('待審核');
    }

    public function test_pending_items_and_files_are_hidden_from_guests_and_other_members(): void
    {
        $owner = $this->user(); $other = $this->user(); $item = $this->upload($owner);
        $this->get('/collections/'.$item->id)->assertOk();
        $this->get(route('media.preview', $item->media))->assertOk();
        $this->actingAs($other)->get('/collections/'.$item->id)->assertNotFound();
        $this->get(route('media.preview', $item->media))->assertNotFound();
        $this->get(route('media.download', $item->media))->assertNotFound();
        $this->get('/member')->assertDontSee($item->title);
        Auth::logout();
        $this->get('/collections/'.$item->id)->assertNotFound();
        $this->get('/collections?q='.urlencode('地方文化測試投稿'))->assertViewHas('items', fn ($items) => $items->isEmpty());
    }

    public function test_drafts_can_be_saved_without_a_file_and_submitted_later(): void
    {
        $owner = $this->user();
        $this->actingAs($owner)->post('/upload', ['intent' => 'draft', 'title' => '尚未整理的草稿', 'quantity' => 1])->assertRedirect(route('member'));
        $item = $owner->items()->firstOrFail();
        $this->assertSame('draft', $item->status); $this->assertNull($item->media);
        $this->get(route('member.edit', $item))->assertOk()->assertSee('尚未整理的草稿');
        $this->patch(route('member.update', $item), $this->payload())->assertRedirect(route('member'));
        $this->assertSame('pending', $item->fresh()->status); $this->assertNotNull($item->fresh()->media);
    }

    public function test_only_the_owner_can_edit_a_draft_and_pending_items_are_locked(): void
    {
        $owner = $this->user(); $other = $this->user();
        $item = $this->upload($owner, ['intent' => 'draft']);
        $this->actingAs($other)->get(route('member.edit', $item))->assertForbidden();
        $this->patch(route('member.update', $item), $this->payload(['intent' => 'draft']))->assertForbidden();
        $this->actingAs($owner)->patch(route('member.update', $item), $this->payload())->assertRedirect();
        $this->get(route('member.edit', $item))->assertForbidden();
    }

    public function test_upload_rejects_svg_mime_mismatch_oversize_and_category_mismatch(): void
    {
        $this->actingAs($this->user());
        $this->post('/upload', $this->payload(['media_file' => UploadedFile::fake()->createWithContent('evil.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')]))->assertSessionHasErrors('media_file');
        $this->post('/upload', $this->payload(['media_file' => UploadedFile::fake()->createWithContent('fake.jpg', 'this is plain text')]))->assertSessionHasErrors('media_file');
        $this->post('/upload', $this->payload(['media_file' => $this->photo()->size(102401)]))->assertSessionHasErrors('media_file');
        $this->post('/upload', $this->payload(['type' => '音檔']))->assertSessionHasErrors('type');
        $this->assertDatabaseCount('stored_media', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles('originals'));
    }

    public function test_submit_requires_source_rights_and_confirmed_license(): void
    {
        $this->actingAs($this->user())->post('/upload', $this->payload(['source' => '', 'agreement' => '0', 'license' => ArchiveItem::LICENSES[3]]))
            ->assertSessionHasErrors(['source', 'agreement', 'license']);
        $this->assertDatabaseCount('stored_media', 0);
    }

    public function test_text_and_docx_uploads_have_safe_text_reading_previews(): void
    {
        $user = $this->user();
        $item = $this->upload($user, ['type' => '文檔', 'media_file' => UploadedFile::fake()->createWithContent('notes.txt', '<script>alert(1)</script> 文字紀錄')]);
        $this->assertSame('<script>alert(1)</script> 文字紀錄', $item->media->preview_text);
        $this->get('/collections/'.$item->id)->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $temp = tempnam(sys_get_temp_dir(), 'museum_word_'); $zip = new \ZipArchive;
        $zip->open($temp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>地方 Word 文件</w:t></w:r></w:p></w:body></w:document>');
        $zip->close(); $file = UploadedFile::fake()->createWithContent('story.docx', file_get_contents($temp)); unlink($temp);
        $word = $this->upload($user, ['type' => '文檔', 'media_file' => $file]);
        $this->assertSame('地方 Word 文件', $word->media->preview_text);
        $this->get('/collections/'.$word->id)->assertOk()->assertSee('地方 Word 文件');
    }

    public function test_video_audio_and_pdf_uploads_use_authorized_binary_endpoints(): void
    {
        $user = $this->user();
        foreach ([['影片', 'harbor.webm', 'public/assets/harbor-demo.webm', 'video/webm'], ['音檔', 'sound.wav', 'public/assets/sound-demo.wav', 'audio/wav']] as [$type, $name, $asset, $mime]) {
            $item = $this->upload($user, ['type' => $type, 'media_file' => UploadedFile::fake()->createWithContent($name, file_get_contents(base_path($asset)))]);
            $this->get(route('media.preview', $item->media))->assertOk()->assertHeader('Content-Type', $mime);
            $this->get('/collections/'.$item->id)->assertOk()->assertSee(route('media.preview', $item->media));
        }
        $pdf = $this->upload($user, ['type' => '文檔', 'media_file' => UploadedFile::fake()->createWithContent('file.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF")]);
        $this->get('/collections/'.$pdf->id)->assertOk()->assertSee('pdf-frame');
        $this->get(route('media.preview', $pdf->media))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_only_admin_can_publish_and_published_items_become_searchable(): void
    {
        $owner = $this->user(); $admin = $this->user(true); $item = $this->upload($owner);
        $this->get('/admin')->assertForbidden();
        $this->post(route('admin.review', $item), ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee($item->title);
        $this->post(route('admin.review', $item), ['decision' => 'approve'])->assertRedirect(route('admin'));
        $this->assertSame('published', $item->fresh()->status);
        Auth::logout();
        $this->get('/collections?'.http_build_query(['q' => '地方文化 老街', 'place' => '新竹市', 'yearFrom' => 1989, 'yearTo' => 1991]))
            ->assertOk()->assertViewHas('items', fn ($items) => $items->pluck('id')->all() === [$item->id]);
        $this->get('/collections/'.$item->id)->assertOk()->assertDontSee('DEMO-'.$item->id);
        $this->get(route('media.preview', $item->media))->assertOk();
        $this->get(route('media.download', $item->media))->assertRedirect(route('login'));
    }

    public function test_rejected_items_can_be_corrected_and_resubmitted(): void
    {
        $owner = $this->user(); $admin = $this->user(true); $item = $this->upload($owner);
        $this->actingAs($admin)->post(route('admin.review', $item), ['decision' => 'reject'])->assertSessionHasErrors('review_note');
        $this->post(route('admin.review', $item), ['decision' => 'reject', 'review_note' => '請補充資料來源'])->assertRedirect();
        $this->assertSame('rejected', $item->fresh()->status);
        $this->actingAs($owner)->get(route('member.edit', $item))->assertOk()->assertSee('請補充資料來源');
        $data = $this->payload(['source' => '本人於地方活動拍攝']); unset($data['media_file']);
        $this->patch(route('member.update', $item), $data)->assertRedirect(route('member'));
        $this->assertSame('pending', $item->fresh()->status);
    }

    public function test_search_treats_percent_and_underscore_as_literal_characters(): void
    {
        $this->get('/collections?q=%25')->assertOk()->assertViewHas('items', fn ($items) => $items->isEmpty());
        $this->get('/collections?q=_')->assertOk()->assertViewHas('items', fn ($items) => $items->isEmpty());
        $this->get('/collections?q='.urlencode('<script>'))->assertOk()->assertDontSee('<script>', false);
    }

    public function test_pagination_only_counts_published_records(): void
    {
        for ($i = 0; $i < 25; $i++) ArchiveItem::create(['title' => '公開資料 '.$i, 'status' => 'published', 'media_type' => '文檔', 'published_at' => now(), 'is_demo' => false]);
        $this->get('/collections')->assertOk()->assertViewHas('pagination', fn ($pager) => $pager->total() === 33 && $pager->count() === 24);
        $this->get('/collections?page=2')->assertOk()->assertViewHas('items', fn ($items) => $items->count() === 9);
    }

    public function test_zoom_document_pagination_and_return_context_remain_correct(): void
    {
        $response = $this->get('/collections/1')->assertOk();
        preg_match('/data-src="([^"]+)"/', $response->getContent(), $zoom);
        preg_match('/<section class="viewer"[^>]*>\s*<img src="([^"]+)"/s', $response->getContent(), $image);
        $this->assertSame($image[1], $zoom[1]);
        $this->get('/collections/3?page=2')->assertOk()->assertSee('街坊與日常');
        $return = '/collections?q='.urlencode('港口');
        $this->get('/collections/2?'.http_build_query(['return' => $return]))->assertOk()->assertViewHas('returnTo', $return);
        $this->get('/collections/2?return=https://example.invalid')->assertViewHas('returnTo', '/collections');
        $this->get('/collections/999')->assertNotFound();
    }

    public function test_replacing_a_draft_file_removes_only_the_old_file(): void
    {
        $user = $this->user(); $item = $this->upload($user, ['intent' => 'draft']);
        $oldPath = $item->media->path;
        $this->patch(route('member.update', $item), $this->payload(['intent' => 'draft', 'media_file' => $this->photo('replacement.png')]))->assertRedirect(route('member'));
        $item->refresh();
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($item->media->path);
        $this->assertSame('replacement.png', $item->media->original_name);
        $this->assertDatabaseCount('stored_media', 1);
    }

    public function test_pending_file_must_exist_before_publication(): void
    {
        $owner = $this->user(); $admin = $this->user(true); $item = $this->upload($owner);
        Storage::disk('local')->delete($item->media->path);
        $this->actingAs($admin)->post(route('admin.review', $item), ['decision' => 'approve'])->assertStatus(422);
        $this->assertSame('pending', $item->fresh()->status);
    }

    public function test_file_is_removed_if_database_transaction_fails(): void
    {
        $user = $this->user(); $user->delete(); $data = $this->payload(); unset($data['media_file']);
        try {
            app(CollectionWriter::class)->save($user, $data, $this->photo());
            $this->fail('Expected a foreign-key failure.');
        } catch (\Illuminate\Database\QueryException $exception) {
            $this->assertCount(0, Storage::disk('local')->allFiles('originals'));
            $this->assertDatabaseCount('stored_media', 0);
        }
    }
}

