<?php
namespace Tests\Feature;

use App\Models\Content;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_only_shows_api_videos(): void
    {
        Content::create(['section'=>'karya','slug'=>'manual','title'=>'Manual','status'=>'published']);
        Content::create(['section'=>'karya','slug'=>'api','title'=>'Video API','status'=>'published','date'=>'2025-01-01','metadata'=>['source'=>'youtube_api']]);
        $this->get('/kegiatan')->assertOk()->assertSee('Video API')->assertDontSee('Manual');
        $this->get('/kegiatan?q=Video')->assertOk()->assertSee('Video API');
        $this->get('/karya')->assertRedirect('/kegiatan');
        $this->get('/kegiatan/manual')->assertNotFound();
    }

    public function test_editor_can_manage_albums_but_not_users(): void
    {
        $editor=User::factory()->create(['role'=>'editor']);
        $this->actingAs($editor)->get('/masboy/pengguna')->assertForbidden();
        $this->post('/masboy/galeri/simpan',['title'=>'Album Uji','status'=>'published','metadata'=>['lokasi'=>'Jember']])->assertRedirect('/masboy/galeri');
        $this->get('/galeri-karya/album-uji')->assertOk();
    }
}
