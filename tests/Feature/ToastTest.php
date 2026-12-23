<?php

namespace Tests\Feature;

use App\Support\Toast;
use Tests\TestCase;

class ToastTest extends TestCase
{
    public function test_success_toast_flashes_structured_payload_without_legacy_flash(): void
    {
        Toast::success('Saved.');

        $this->assertSame([[
            'category' => 'success',
            'title' => 'Success',
            'description' => 'Saved.',
        ]], session(Toast::SESSION_KEY));

        $this->assertFalse(session()->has('medquest_flash'));
    }

    public function test_all_categories_use_default_titles_and_append_in_order(): void
    {
        Toast::success('Result saved.');
        Toast::error('Something broke.');
        Toast::warning('Be careful.');
        Toast::info('Heads up.');
        Toast::success('Account approved.', 'Approved');

        $this->assertSame([
            ['category' => 'success', 'title' => 'Success', 'description' => 'Result saved.'],
            ['category' => 'error', 'title' => 'Error', 'description' => 'Something broke.'],
            ['category' => 'warning', 'title' => 'Warning', 'description' => 'Be careful.'],
            ['category' => 'info', 'title' => 'Information', 'description' => 'Heads up.'],
            ['category' => 'success', 'title' => 'Approved', 'description' => 'Account approved.'],
        ], session(Toast::SESSION_KEY));
    }

    public function test_flash_accepts_category_description_and_optional_title(): void
    {
        Toast::flash('warning', 'Storage is nearly full.', 'Notice');

        $this->assertSame([[
            'category' => 'warning',
            'title' => 'Notice',
            'description' => 'Storage is nearly full.',
        ]], session(Toast::SESSION_KEY));
    }

    public function test_toaster_renders_native_basecoat_markup_for_multiple_toasts(): void
    {
        Toast::success('Saved.', 'Done');
        Toast::error('Boom.');

        $this->blade('<x-toaster />')
            ->assertSee('<ol id="toaster" class="toaster" role="list" aria-label="Notifications" data-align="center">', false)
            ->assertSee('data-category="success"', false)
            ->assertSee('data-category="error"', false)
            ->assertSee('<h2>Done</h2>', false)
            ->assertSee('<p>Saved.</p>', false)
            ->assertSee('role="status"', false)
            ->assertSee('role="alert"', false)
            ->assertSee('data-duration="5000"', false)
            ->assertDontSee('<h2>Error</h2>', false)
            ->assertSeeInOrder(['Done', 'Saved.', 'Boom.']);
    }

    public function test_toaster_escapes_html_in_title_and_description(): void
    {
        Toast::error('<script>alert("x")</script> & <strong>bad</strong>', '<img src=x onerror=alert(1)>');

        $this->blade('<x-toaster />')
            ->assertSee('data-category="error"', false)
            ->assertSee('role="alert"', false)
            ->assertSee('&lt;img src=x onerror=alert(1)&gt;', false)
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; &amp; &lt;strong&gt;bad&lt;/strong&gt;', false)
            ->assertDontSee('<script>alert', false)
            ->assertDontSee('<img src=x', false)
            ->assertDontSee('<strong>bad</strong>', false);
    }

    public function test_toast_component_renders_status_role_and_content(): void
    {
        $this->blade('<x-toast :toast="$toast" />', [
            'toast' => ['category' => 'info', 'title' => 'Information', 'description' => 'Heads up.'],
        ])
            ->assertSee('class="toast"', false)
            ->assertSee('data-category="info"', false)
            ->assertSee('role="status"', false)
            ->assertDontSee('<h2>Information</h2>', false)
            ->assertSee('<p>Heads up.</p>', false)
            ->assertSee('aria-hidden="true"', false);
    }
}
